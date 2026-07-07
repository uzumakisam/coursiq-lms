<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseSection;
use App\Modules\Courses\Http\Requests\ReorderCurriculumRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CurriculumController
{
    public function reorder(ReorderCurriculumRequest $request, Course $course): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        if ((int) $course->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        $sections = $request->validated('sections', []);
        $lessons = $request->validated('lessons', []);

        DB::transaction(function () use ($sections, $lessons, $course, $tenantId): void {
            foreach ($sections as $item) {
                $section = CourseSection::query()->findOrFail((int) $item['id']);

                if ((int) $section->tenant_id !== $tenantId || (int) $section->course_id !== (int) $course->id) {
                    abort(403, 'Cross-tenant access is forbidden.');
                }

                $section->forceFill([
                    'sort_order' => (int) $item['sort_order'],
                ])->save();
            }

            foreach ($lessons as $item) {
                $lesson = CourseLesson::query()->findOrFail((int) $item['id']);

                if ((int) $lesson->tenant_id !== $tenantId || (int) $lesson->course_id !== (int) $course->id) {
                    abort(403, 'Cross-tenant access is forbidden.');
                }

                $payload = [
                    'sort_order' => (int) $item['sort_order'],
                ];

                if (array_key_exists('section_id', $item) && $item['section_id'] !== null) {
                    $section = CourseSection::query()->findOrFail((int) $item['section_id']);
                    if ((int) $section->tenant_id !== $tenantId || (int) $section->course_id !== (int) $course->id) {
                        abort(403, 'Cross-tenant access is forbidden.');
                    }
                    $payload['section_id'] = $section->id;
                }

                $lesson->forceFill($payload)->save();
            }
        });

        $orderedSections = CourseSection::query()
            ->where('tenant_id', $tenantId)
            ->where('course_id', $course->id)
            ->with(['lessons' => fn ($query) => $query->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Curriculum reordered successfully.',
            'data' => $orderedSections,
        ]);
    }
}
