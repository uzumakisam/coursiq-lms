<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AcademyTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role): User
    {
        $this->assertSame(0, Artisan::call('coursiq:demo', ['--json' => true, '--role' => $role]));
        return User::where('email', json_decode(Artisan::output(), true)['email'])->firstOrFail();
    }

    public function test_course_publication_assessment_and_award(): void
    {
        $this->seed();
        $student = $this->account('student');
        $teacher = $this->account('instructor');
        Sanctum::actingAs($student);
        $this->getJson('/api/v1/academy/studio')->assertForbidden();
        $this->getJson('/api/v1/tenant/users')->assertForbidden();
        Sanctum::actingAs($teacher);
        $id = $this->postJson('/api/v1/academy/studio', [
            'title' => 'Arithmetic', 'description' => 'A short course',
            'lessons' => [['title' => 'Addition', 'minutes' => 5, 'body' => 'Two plus two is four.']],
            'questions' => [['prompt' => 'Two plus two?', 'options' => ['Three', 'Four'], 'correct' => 1]],
        ])->assertOk()->assertJsonPath('data.status', 'draft')->json('data.id');
        $this->putJson("/api/v1/courses/$id", ['status' => 'published'])->assertOk();
        Sanctum::actingAs($student);
        $url = "/api/v1/academy/$id/final";
        $this->postJson($url, ['answers' => [1]])->assertForbidden();
        $this->postJson('/api/v1/enrollments', ['course_id' => $id])->assertCreated();
        $this->getJson($url)->assertForbidden();
        $lesson = $this->getJson("/api/v1/courses/$id/lessons")->json('data.0.id');
        $this->postJson("/api/v1/courses/lessons/$lesson/complete")->assertOk();
        $this->getJson($url)->assertOk()->assertJsonMissingPath('data.questions.0.correct');
        $this->postJson($url, ['answers' => [0]])->assertJsonPath('data.certificate', null)->assertJsonPath('data.score', 0);
        $award = $this->postJson($url, ['answers' => [1]])->assertOk()->assertJsonPath('data.score', 100)->json('data.certificate.id');
        $this->assertNotEmpty($award);
        $this->postJson($url, ['answers' => [1]])->assertJsonPath('data.certificate.id', $award);
        $this->assertDatabaseCount('course_awards', 1);
        Sanctum::actingAs($this->account('admin'));
        $this->getJson('/api/v1/tenant/users')->assertOk();
        $this->patchJson("/api/v1/tenant/users/$student->id/status", ['status' => 'suspended'])->assertOk();
        $this->assertSame('suspended', $student->fresh()->status);
    }
}
