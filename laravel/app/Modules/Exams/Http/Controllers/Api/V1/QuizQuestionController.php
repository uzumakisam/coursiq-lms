<?php

declare(strict_types=1);

namespace App\Modules\Exams\Http\Controllers\Api\V1;

use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Modules\Exams\Http\Requests\CreateQuizQuestionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizQuestionController
{
    public function store(CreateQuizQuestionRequest $request, Quiz $quiz): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        if ((int) $quiz->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        $question = QuizQuestion::query()->create([
            'quiz_id' => $quiz->id,
            'question_text' => $request->validated('question_text'),
            'question_type' => $request->validated('question_type'),
            'options_json' => $request->validated('options', []),
            'correct_answer_json' => $request->validated('correct_answer', []),
            'points' => (int) $request->validated('points', 1),
            'sort_order' => (int) $request->validated('sort_order', 1),
        ]);

        return response()->json(['success' => true, 'data' => $question], 201);
    }
}
