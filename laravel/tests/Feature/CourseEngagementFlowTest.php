<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CourseEngagementFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_categories_reviews_and_wishlist_flow(): void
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
            'email' => 'instructor@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);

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
            'description' => 'Deep dive Laravel',
            'status' => 'published',
            'price_minor' => 9900,
            'currency' => 'USD',
            'published_at' => now(),
        ]);

        Category::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Programming',
            'slug' => 'programming',
            'icon' => 'code',
            'parent_id' => null,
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

        $this->getJson('/api/v1/courses/categories')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data');

        $this->postJson('/api/v1/students/reviews', [
            'course_id' => $course->id,
            'rating' => 5,
            'comment' => 'Great course!',
        ])->assertCreated()->assertJsonPath('data.rating', 5);

        $this->getJson("/api/v1/courses/{$course->id}/reviews")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.comment', 'Great course!');

        $this->postJson('/api/v1/students/wishlist', [
            'course_id' => $course->id,
        ])->assertCreated()->assertJsonPath('data.wishlisted', true);

        $this->postJson('/api/v1/students/wishlist', [
            'course_id' => $course->id,
        ])->assertOk()->assertJsonPath('data.wishlisted', false);
    }

    public function test_student_cannot_review_without_enrollment(): void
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
            'email' => 'instructor2@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);

        $student = User::query()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Stu',
            'last_name' => 'Dent',
            'email' => 'student2@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);

        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'instructor_id' => $instructor->id,
            'title' => 'Node Mastery',
            'slug' => 'node-mastery',
            'description' => 'Node fundamentals',
            'status' => 'published',
            'price_minor' => 9900,
            'currency' => 'USD',
            'published_at' => now(),
        ]);

        Sanctum::actingAs($student);

        $this->postJson('/api/v1/students/reviews', [
            'course_id' => $course->id,
            'rating' => 4,
            'comment' => 'Good one',
        ])->assertForbidden();
    }
}
