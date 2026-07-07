<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\Enrollment;
use App\Models\StudentNote;
use App\Modules\Courses\Http\Requests\StoreStudentNoteRequest;
use Illuminate\Http\JsonResponse;

class StudentNoteController
{
    public function store(StoreStudentNoteRequest $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $course = Course::query()->findOrFail((int) $request->validated('course_id'));
        $lesson = CourseLesson::query()->findOrFail((int) $request->validated('lesson_id'));

        if ((int) $course->tenant_id !== $tenantId || (int) $lesson->tenant_id !== $tenantId || (int) $lesson->course_id !== (int) $course->id) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        $enrolled = Enrollment::query()
            ->where('tenant_id', $tenantId)
            ->where('course_id', $course->id)
            ->where('student_id', $request->user()->id)
            ->where('status', 'active')
            ->exists();

        if (! $enrolled) {
            return response()->json(['success' => false, 'message' => 'Enrollment required to add notes.'], 403);
        }

        $note = StudentNote::query()->updateOrCreate(
            [
                'lesson_id' => $lesson->id,
                'student_id' => $request->user()->id,
            ],
            [
                'tenant_id' => $tenantId,
                'course_id' => $course->id,
                'note' => $request->validated('note'),
            ]
        );

        return response()->json(['success' => true, 'data' => $note], 201);
    }
}
