<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LearnerWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_account_can_login_and_complete_a_real_course(): void
    {
        $login = $this->demoLogin();
        $token = $this->postJson('/api/v1/auth/login', $login)
            ->assertOk()->json('data.access_token');
        $this->withToken($token);

        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.email', $login['email']);
        $catalog = $this->getJson('/api/v1/courses')->assertOk()->assertJsonCount(3, 'data');
        $courseId = $catalog->json('data.0.id');
        $this->assertSame(3, $catalog->json('data.0.published_lessons_count'));

        $outline = $this->getJson("/api/v1/courses/{$courseId}/lessons")
            ->assertOk()->assertJsonCount(3, 'data');
        $lessonId = $outline->json('data.1.id');
        $this->assertArrayNotHasKey('content_json', $outline->json('data.1'));
        $this->getJson("/api/v1/courses/lessons/{$lessonId}")->assertForbidden();
        $this->postJson("/api/v1/courses/lessons/{$lessonId}/complete")->assertForbidden();

        $this->postJson('/api/v1/enrollments', ['course_id' => $courseId])->assertCreated()->assertJsonPath('data.progress_percent', 0);
        $this->getJson("/api/v1/courses/lessons/{$lessonId}")->assertOk()
            ->assertJsonStructure(['data' => ['content_json' => ['body']]]);
        foreach ($outline->json('data') as $lesson) {
            $this->postJson("/api/v1/courses/lessons/{$lesson['id']}/complete")->assertOk();
        }
        $items = $this->getJson('/api/v1/enrollments/me')->assertOk()->assertJsonCount(1, 'data');
        $items->assertJsonPath('data.0.progress_percent', 100);
        $this->getJson("/api/v1/courses/{$courseId}/lessons")->assertOk()->assertJsonPath('data.0.completed', true);
        $this->postJson('/api/v1/enrollments', ['course_id' => $courseId])->assertOk()->assertJsonPath('data.progress_percent', 100);
        $this->postJson("/api/v1/courses/lessons/{$lessonId}/complete")->assertOk()->assertJsonPath('data.enrollment.progress_percent', 100);
        $this->postJson('/api/v1/auth/logout')->assertOk();
    }

    public function test_unpublished_content_cross_tenant_access_and_revoked_enrollment_are_denied(): void
    {
        $login = $this->demoLogin();
        $student = User::query()->where('email', $login['email'])->firstOrFail();
        $course = Course::query()->where('tenant_id', $student->tenant_id)->firstOrFail();
        $lesson = CourseLesson::query()->where('course_id', $course->id)->where('is_free_preview', false)->firstOrFail();
        $lesson->forceFill(['is_published' => false])->save();

        Sanctum::actingAs($student);
        $this->getJson("/api/v1/courses/{$course->id}/lessons")->assertOk()->assertJsonCount(2, 'data');
        $this->postJson('/api/v1/enrollments', ['course_id' => $course->id])->assertCreated();
        $this->getJson("/api/v1/courses/lessons/{$lesson->id}")->assertForbidden();
        $this->postJson("/api/v1/courses/lessons/{$lesson->id}/complete")->assertForbidden();
        Enrollment::query()->where('course_id', $course->id)->where('student_id', $student->id)->update(['status' => 'canceled']);
        $this->postJson('/api/v1/enrollments', ['course_id' => $course->id])->assertForbidden();

        $course->forceFill(['status' => 'draft'])->save();
        $this->getJson('/api/v1/courses')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson("/api/v1/courses/{$course->id}")->assertForbidden();

        $otherTenant = Tenant::query()->create(['slug' => 'different-academy', 'name' => 'Different Academy', 'billing_email' => 'other@example.test', 'status' => 'active']);
        $other = User::query()->create(['tenant_id' => $otherTenant->id, 'first_name' => 'Other', 'last_name' => 'Learner', 'email' => 'other@example.test', 'password' => 'test-password', 'status' => 'active']);
        Sanctum::actingAs($other);
        $this->getJson("/api/v1/courses/{$course->id}/lessons")->assertForbidden();
    }

    public function test_instructors_cannot_edit_other_instructors_courses(): void
    {
        $this->seed();
        $login = $this->demoLogin();
        $student = User::query()->where('email', $login['email'])->firstOrFail();
        $course = Course::query()->where('tenant_id', $student->tenant_id)->firstOrFail();
        $instructor = User::query()->create([
            'tenant_id' => $student->tenant_id, 'first_name' => 'Another', 'last_name' => 'Instructor',
            'email' => 'another-instructor@example.test', 'password' => 'test-password', 'status' => 'active',
        ]);
        $instructor->roles()->sync([Role::query()->whereNull('tenant_id')->where('slug', 'instructor')->firstOrFail()->id]);
        Sanctum::actingAs($instructor);
        $this->putJson("/api/v1/courses/{$course->id}", ['title' => 'Not mine'])->assertForbidden();
        $lesson = CourseLesson::query()->where('course_id', $course->id)->firstOrFail();
        $this->deleteJson("/api/v1/courses/lessons/{$lesson->id}")->assertForbidden();
    }


    public function test_browser_api_is_limited_to_the_local_frontend_origin(): void
    {
        $this->withHeaders([
            'Origin' => 'http://127.0.0.1:3000',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'authorization,content-type',
        ])->options('/api/v1/auth/login')->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:3000');

        $untrusted = $this->withHeaders([
            'Origin' => 'https://untrusted.example.test',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'authorization,content-type',
        ])->options('/api/v1/auth/login')->assertNoContent();

        // A single fixed allow-listed origin can be returned regardless of request origin.
        // The browser denies the response unless the header matches its own origin.
        $allowedOrigin = $untrusted->headers->get('Access-Control-Allow-Origin');
        $this->assertTrue($allowedOrigin === null || $allowedOrigin === 'http://127.0.0.1:3000');
        $this->assertNotSame('https://untrusted.example.test', $allowedOrigin);
        $this->assertNotSame('*', $allowedOrigin);
    }

    private function demoLogin(): array
    {
        $this->assertSame(0, Artisan::call('coursiq:demo', ['--json' => true]));
        return json_decode(trim(Artisan::output()), true, 512, JSON_THROW_ON_ERROR);
    }
}
