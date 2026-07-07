<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExamAttemptFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_start_and_submit_exam_attempt(): void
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
            'description' => null,
            'status' => 'published',
            'price_minor' => 0,
            'currency' => 'USD',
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

        $exam = Exam::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'Final Exam',
            'description' => null,
            'duration_minutes' => 30,
            'max_attempts' => 1,
            'pass_mark' => 50,
            'is_published' => true,
        ]);

        $question = ExamQuestion::query()->create([
            'exam_id' => $exam->id,
            'question_text' => 'Laravel creator?',
            'question_type' => 'single_choice',
            'options_json' => ['Taylor', 'Linus', 'Guido'],
            'correct_answer_json' => ['Taylor'],
            'points' => 10,
            'sort_order' => 1,
        ]);

        Sanctum::actingAs($student);

        $start = $this->postJson("/api/v1/exams/{$exam->id}/attempts/start");
        $start->assertCreated()->assertJsonPath('success', true);

        $attemptId = (int) $start->json('data.id');

        $submit = $this->postJson("/api/v1/exam-attempts/{$attemptId}/submit", [
            'answers' => [
                (string) $question->id => ['Taylor'],
            ],
        ]);

        $submit->assertOk()->assertJsonPath('data.passed', true);
    }
}
