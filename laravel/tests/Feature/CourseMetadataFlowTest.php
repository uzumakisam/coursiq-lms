<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CourseMetadataFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_instructor_can_create_course_with_category_seo_and_sync_tags(): void
    {
        [$tenant, $instructor] = $this->seedInstructorContext();

        $category = Category::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Backend Development',
            'slug' => 'backend-development',
            'icon' => 'server',
            'parent_id' => null,
        ]);

        Sanctum::actingAs($instructor);

        $tagOne = $this->postJson('/api/v1/courses/tags', [
            'name' => 'Laravel',
            'slug' => 'laravel',
        ])->assertCreated();

        $tagTwo = $this->postJson('/api/v1/courses/tags', [
            'name' => 'API',
            'slug' => 'api',
        ])->assertCreated();

        $course = $this->postJson('/api/v1/courses', [
            'title' => 'Laravel API Mastery',
            'slug' => 'laravel-api-mastery',
            'description' => 'Build production-grade APIs.',
            'category_id' => $category->id,
            'seo_title' => 'Laravel API Course',
            'seo_description' => 'Learn to build secure, scalable Laravel APIs quickly.',
            'seo_keywords' => ['laravel', 'api', 'backend'],
            'price_minor' => 12000,
            'currency' => 'USD',
        ])->assertCreated()->assertJsonPath('data.category.slug', 'backend-development');

        $courseId = (int) $course->json('data.id');
        $tagOneId = (int) $tagOne->json('data.id');
        $tagTwoId = (int) $tagTwo->json('data.id');

        $this->putJson("/api/v1/courses/{$courseId}/tags", [
            'tag_ids' => [$tagOneId, $tagTwoId],
        ])->assertOk()->assertJsonCount(2, 'data.tags');

        $this->putJson("/api/v1/courses/{$courseId}", [
            'seo_title' => 'Advanced Laravel API Course',
            'seo_description' => 'Master advanced Laravel API architecture and security.',
            'seo_keywords' => ['laravel', 'api', 'architecture'],
        ])->assertOk()->assertJsonPath('data.seo_title', 'Advanced Laravel API Course');

        $this->assertDatabaseHas('courses', [
            'id' => $courseId,
            'tenant_id' => $tenant->id,
            'category_id' => $category->id,
            'seo_title' => 'Advanced Laravel API Course',
        ]);

        $this->assertDatabaseHas('course_tag_map', [
            'course_id' => $courseId,
            'tag_id' => $tagOneId,
        ]);

        $this->assertDatabaseHas('course_tag_map', [
            'course_id' => $courseId,
            'tag_id' => $tagTwoId,
        ]);
    }

    /**
     * @return array{Tenant, User}
     */
    private function seedInstructorContext(): array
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
            'email' => 'metadata-instructor@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);
        $instructor->roles()->sync([$instructorRole->id]);

        return [$tenant, $instructor];
    }
}
