<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QuizAssignmentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_quiz_flow_instructor_create_and_student_attempt_submit(): void
    {
        [$tenant, $instructor, $student, $course] = $this->seedCourseContext();

        Sanctum::actingAs($instructor);

        $quiz = $this->postJson('/api/v1/quizzes', [
            'course_id' => $course->id,
            'title' => 'Module 1 Quiz',
            'instructions' => 'Answer carefully',
            'pass_mark' => 60,
            'max_attempts' => 1,
            'timer_minutes' => 20,
        ])->assertCreated()->assertJsonPath('success', true);

        $quizId = (int) $quiz->json('data.id');

        $question = $this->postJson("/api/v1/quizzes/{$quizId}/questions", [
            'question_text' => 'What is 2 + 2?',
            'question_type' => 'mcq',
            'options' => ['3', '4', '5'],
            'correct_answer' => ['4'],
            'points' => 10,
            'sort_order' => 1,
        ])->assertCreated();

        $this->postJson("/api/v1/quizzes/{$quizId}/publish")
            ->assertOk()
            ->assertJsonPath('data.is_published', true);

        Enrollment::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'active',
            'enrolled_at' => now(),
            'progress_percent' => 0,
        ]);

        Sanctum::actingAs($student);

        $start = $this->postJson("/api/v1/quizzes/{$quizId}/attempts/start")
            ->assertCreated()
            ->assertJsonPath('success', true);

        $attemptId = (int) $start->json('data.id');
        $questionId = (string) $question->json('data.id');

        $this->postJson("/api/v1/quiz-attempts/{$attemptId}/submit", [
            'answers' => [
                $questionId => ['4'],
            ],
        ])->assertOk()->assertJsonPath('data.passed', true);
    }

    public function test_assignment_flow_instructor_publish_and_student_submit(): void
    {
        [$tenant, $instructor, $student, $course] = $this->seedCourseContext();

        Sanctum::actingAs($instructor);

        $assignment = $this->postJson('/api/v1/assignments', [
            'course_id' => $course->id,
            'title' => 'Build CRUD',
            'description' => 'Submit your repository link.',
            'due_at' => now()->addDays(2)->toIso8601String(),
            'max_score' => 100,
            'allow_late_submission' => false,
        ])->assertCreated()->assertJsonPath('success', true);

        $assignmentId = (int) $assignment->json('data.id');

        $this->postJson("/api/v1/assignments/{$assignmentId}/publish")
            ->assertOk()
            ->assertJsonPath('data.is_published', true);

        Enrollment::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'active',
            'enrolled_at' => now(),
            'progress_percent' => 0,
        ]);

        Sanctum::actingAs($student);

        $this->postJson("/api/v1/assignments/{$assignmentId}/submissions", [
            'submission_text' => 'https://github.com/acme/crud-project',
            'submission_files' => ['https://cdn.acme.test/submissions/crud.zip'],
        ])->assertCreated()->assertJsonPath('success', true);

        $this->assertDatabaseHas('assignment_submissions', [
            'assignment_id' => $assignmentId,
            'student_id' => $student->id,
            'tenant_id' => $tenant->id,
            'status' => 'submitted',
        ]);
    }

    /**
     * @return array{Tenant, User, User, Course}
     */
    private function seedCourseContext(): array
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

        $quizPermission = Permission::query()->create([
            'module' => 'quiz',
            'action' => 'manage',
            'code' => 'quiz.manage',
            'description' => null,
        ]);
        $assignmentPermission = Permission::query()->create([
            'module' => 'assignment',
            'action' => 'manage',
            'code' => 'assignment.manage',
            'description' => null,
        ]);

        $instructorRole = Role::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Instructor',
            'slug' => 'instructor',
            'description' => null,
            'is_system' => true,
        ]);
        $instructorRole->permissions()->sync([$quizPermission->id, $assignmentPermission->id]);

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
            'price_minor' => 9900,
            'currency' => 'USD',
            'published_at' => now(),
        ]);

        return [$tenant, $instructor, $student, $course];
    }
}
