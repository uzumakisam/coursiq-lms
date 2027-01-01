<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CourseEnrollmentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_instructor_can_create_course_and_student_can_enroll(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'Acme Academy',
            'slug' => 'acme-academy',
            'status' => 'active',
            'owner_user_id' => null,
            'billing_email' => 'billing@acme.com',
            'default_locale' => 'en',
            'default_timezone' => 'UTC',
        ]);

        $permission = Permission::query()->create([
            'module' => 'courses',
            'action' => 'publish',
            'code' => 'courses.publish',
            'description' => null,
        ]);

        $instructorRole = Role::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Instructor',
            'slug' => 'instructor',
            'description' => null,
            'is_system' => true,
        ]);
        $instructorRole->permissions()->sync([$permission->id]);

        $instructor = User::query()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Ina',
            'last_name' => 'Structor',
            'email' => 'instructor@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);
        $instructor->roles()->sync([$instructorRole->id]);

        Sanctum::actingAs($instructor);

        $createResponse = $this->postJson('/api/v1/courses', [
            'title' => 'Laravel Mastery',
            'slug' => 'laravel-mastery',
            'description' => 'Deep dive Laravel',
            'price_minor' => 9900,
            'currency' => 'USD',
        ]);
        $createResponse->assertCreated()->assertJsonPath('data.slug', 'laravel-mastery');

        $courseId = (int) $createResponse->json('data.id');

        $this->putJson("/api/v1/courses/{$courseId}", [
            'status' => 'published',
        ])->assertOk();

        $student = User::query()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Stu',
            'last_name' => 'Dent',
            'email' => 'student@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);

        Sanctum::actingAs($student);
        $this->postJson('/api/v1/enrollments', ['course_id' => $courseId])->assertUnprocessable();
        $this->assertDatabaseMissing('enrollments', ['course_id' => $courseId, 'student_id' => $student->id]);

        Sanctum::actingAs($instructor);
        $this->putJson("/api/v1/courses/{$courseId}", ['price_minor' => 0])->assertOk();

        Sanctum::actingAs($student);
        $this->postJson('/api/v1/enrollments', ['course_id' => $courseId])
            ->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('enrollments', [
            'course_id' => $courseId,
            'student_id' => $student->id,
            'tenant_id' => $tenant->id,
        ]);

        $course = Course::query()->findOrFail($courseId);
        $this->assertSame('published', $course->status);
    }
}
