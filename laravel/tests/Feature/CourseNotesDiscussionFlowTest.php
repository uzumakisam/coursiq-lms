<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CourseNotesDiscussionFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_create_note_discussion_and_reply_when_enrolled(): void
    {
        [$student, $course, $lesson] = $this->seedEnrolledLessonContext();

        Sanctum::actingAs($student);

        $this->postJson('/api/v1/students/notes', [
            'course_id' => $course->id,
            'lesson_id' => $lesson->id,
            'note' => 'Remember to revise service container bindings.',
        ])->assertCreated()->assertJsonPath('success', true);

        $discussion = $this->postJson('/api/v1/students/discussions', [
            'course_id' => $course->id,
            'lesson_id' => $lesson->id,
            'title' => 'Question about IoC container',
            'body' => 'When should I bind singleton vs scoped?',
        ])->assertCreated()->assertJsonPath('success', true);

        $discussionId = (int) $discussion->json('data.id');

        $this->postJson("/api/v1/students/discussions/{$discussionId}/replies", [
            'body' => 'Use singleton for app-wide shared stateless services.',
        ])->assertCreated()->assertJsonPath('success', true);

        $this->getJson("/api/v1/courses/{$course->id}/discussions")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.replies_count', 1);
    }

    public function test_student_cannot_create_note_or_discussion_without_enrollment(): void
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

        $instructor = User::query()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Ina',
            'last_name' => 'Structor',
            'email' => 'instructor-notes@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);

        $student = User::query()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Stu',
            'last_name' => 'Dent',
            'email' => 'student-notes@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);

        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'instructor_id' => $instructor->id,
            'title' => 'Laravel Mastery',
            'slug' => 'laravel-mastery-noenroll',
            'description' => null,
            'status' => 'published',
            'price_minor' => 9900,
            'currency' => 'USD',
            'published_at' => now(),
        ]);

        $section = CourseSection::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'Section 1',
            'sort_order' => 1,
        ]);

        $lesson = CourseLesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'section_id' => $section->id,
            'title' => 'Lesson 1',
            'slug' => 'lesson-1-noenroll',
            'type' => 'text',
            'content_json' => ['body' => '...'],
            'duration_minutes' => 10,
            'sort_order' => 1,
            'is_free_preview' => false,
            'is_published' => true,
            'published_at' => now(),
        ]);

        Sanctum::actingAs($student);

        $this->postJson('/api/v1/students/notes', [
            'course_id' => $course->id,
            'lesson_id' => $lesson->id,
            'note' => 'This should fail',
        ])->assertForbidden();

        $this->postJson('/api/v1/students/discussions', [
            'course_id' => $course->id,
            'lesson_id' => $lesson->id,
            'title' => 'This should fail',
            'body' => 'No enrollment',
        ])->assertForbidden();
    }

    /**
     * @return array{User, Course, CourseLesson}
     */
    private function seedEnrolledLessonContext(): array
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

        $instructor = User::query()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Ina',
            'last_name' => 'Structor',
            'email' => 'instructor-discussion@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);

        $student = User::query()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Stu',
            'last_name' => 'Dent',
            'email' => 'student-discussion@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);

        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'instructor_id' => $instructor->id,
            'title' => 'Laravel Mastery',
            'slug' => 'laravel-mastery-discussion',
            'description' => null,
            'status' => 'published',
            'price_minor' => 9900,
            'currency' => 'USD',
            'published_at' => now(),
        ]);

        $section = CourseSection::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'Section 1',
            'sort_order' => 1,
        ]);

        $lesson = CourseLesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'section_id' => $section->id,
            'title' => 'Lesson 1',
            'slug' => 'lesson-1-discussion',
            'type' => 'text',
            'content_json' => ['body' => '...'],
            'duration_minutes' => 10,
            'sort_order' => 1,
            'is_free_preview' => false,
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

        return [$student, $course, $lesson];
    }
}
