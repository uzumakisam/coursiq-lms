<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LessonProgressFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_complete_lesson_and_progress_is_recalculated(): void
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

        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'instructor_id' => $instructor->id,
            'title' => 'Laravel Mastery',
            'slug' => 'laravel-mastery',
            'description' => null,
            'status' => 'published',
            'price_minor' => 0,
            'currency' => 'USD',
            'published_at' => now(),
        ]);

        $section = CourseSection::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'Getting Started',
            'sort_order' => 1,
        ]);

        $lesson = CourseLesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'section_id' => $section->id,
            'title' => 'Install Laravel',
            'slug' => 'install-laravel',
            'type' => 'text',
            'content_json' => ['body' => 'lesson body'],
            'duration_minutes' => 10,
            'sort_order' => 1,
            'is_published' => true,
            'published_at' => now(),
        ]);

        Enrollment::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'active',
            'enrolled_at' => now(),
            'progress_percent' => 0,
        ]);

        Sanctum::actingAs($student);

        $this->postJson("/api/v1/courses/lessons/{$lesson->id}/complete")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.enrollment.progress_percent', 100);

        $this->assertDatabaseHas('lesson_progresses', [
            'lesson_id' => $lesson->id,
            'student_id' => $student->id,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('enrollments', [
            'course_id' => $course->id,
            'student_id' => $student->id,
            'progress_percent' => 100,
        ]);
    }
}
