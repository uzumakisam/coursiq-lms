<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseSection;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CurriculumBuilderFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_instructor_can_reorder_curriculum_and_duplicate_lesson(): void
    {
        [$course, $sectionA, $sectionB, $lessonA1, $lessonA2, $lessonB1, $instructor] = $this->seedCurriculum();

        Sanctum::actingAs($instructor);

        $this->patchJson("/api/v1/courses/{$course->id}/curriculum/reorder", [
            'sections' => [
                ['id' => $sectionA->id, 'sort_order' => 2],
                ['id' => $sectionB->id, 'sort_order' => 1],
            ],
            'lessons' => [
                ['id' => $lessonA1->id, 'section_id' => $sectionB->id, 'sort_order' => 1],
                ['id' => $lessonA2->id, 'section_id' => $sectionA->id, 'sort_order' => 1],
                ['id' => $lessonB1->id, 'section_id' => $sectionB->id, 'sort_order' => 2],
            ],
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertDatabaseHas('course_sections', [
            'id' => $sectionA->id,
            'sort_order' => 2,
        ]);
        $this->assertDatabaseHas('course_sections', [
            'id' => $sectionB->id,
            'sort_order' => 1,
        ]);
        $this->assertDatabaseHas('course_lessons', [
            'id' => $lessonA1->id,
            'section_id' => $sectionB->id,
            'sort_order' => 1,
        ]);

        $duplicateResponse = $this->postJson("/api/v1/courses/lessons/{$lessonA1->id}/duplicate")
            ->assertCreated()
            ->assertJsonPath('success', true);

        $duplicatedId = (int) $duplicateResponse->json('data.id');

        $this->assertDatabaseHas('course_lessons', [
            'id' => $duplicatedId,
            'course_id' => $course->id,
            'section_id' => $sectionB->id,
            'is_published' => false,
        ]);
    }

    /**
     * @return array{Course, CourseSection, CourseSection, CourseLesson, CourseLesson, CourseLesson, User}
     */
    private function seedCurriculum(): array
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
            'email' => 'curriculum-instructor@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);
        $instructor->roles()->sync([$instructorRole->id]);

        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'instructor_id' => $instructor->id,
            'title' => 'Laravel Mastery',
            'slug' => 'laravel-mastery-curriculum',
            'description' => null,
            'status' => 'published',
            'price_minor' => 0,
            'currency' => 'USD',
            'published_at' => now(),
        ]);

        $sectionA = CourseSection::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'Section A',
            'sort_order' => 1,
        ]);
        $sectionB = CourseSection::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'Section B',
            'sort_order' => 2,
        ]);

        $lessonA1 = CourseLesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'section_id' => $sectionA->id,
            'title' => 'Lesson A1',
            'slug' => 'lesson-a1',
            'type' => 'text',
            'content_json' => ['body' => 'a1'],
            'duration_minutes' => 10,
            'sort_order' => 1,
            'is_free_preview' => false,
            'is_published' => true,
            'published_at' => now(),
        ]);

        $lessonA2 = CourseLesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'section_id' => $sectionA->id,
            'title' => 'Lesson A2',
            'slug' => 'lesson-a2',
            'type' => 'text',
            'content_json' => ['body' => 'a2'],
            'duration_minutes' => 12,
            'sort_order' => 2,
            'is_free_preview' => false,
            'is_published' => true,
            'published_at' => now(),
        ]);

        $lessonB1 = CourseLesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'section_id' => $sectionB->id,
            'title' => 'Lesson B1',
            'slug' => 'lesson-b1',
            'type' => 'text',
            'content_json' => ['body' => 'b1'],
            'duration_minutes' => 8,
            'sort_order' => 1,
            'is_free_preview' => false,
            'is_published' => true,
            'published_at' => now(),
        ]);

        return [$course, $sectionA, $sectionB, $lessonA1, $lessonA2, $lessonB1, $instructor];
    }
}
