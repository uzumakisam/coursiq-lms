<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\CourseSection;
use App\Modules\Courses\Http\Requests\CreateSectionRequest;
use App\Modules\Courses\Http\Requests\UpdateSectionRequest;
use App\Modules\Courses\Support\CourseAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseSectionController
{
    public function index(Request $request, Course $course): JsonResponse
    {
        CourseAccess::assertReadable($request, $course);

        $sections = CourseSection::query()
            ->where('tenant_id', $course->tenant_id)
            ->where('course_id', $course->id)
            ->with(['lessons' => function ($query) use ($request, $course): void {
                $query->where('tenant_id', $course->tenant_id)->orderBy('sort_order')->orderBy('id');
                if (! CourseAccess::manages($request, $course)) {
                    $query->where('is_published', true)
                        ->select(['id', 'tenant_id', 'course_id', 'section_id', 'title', 'slug', 'type', 'duration_minutes', 'sort_order', 'is_free_preview', 'is_published']);
                }
            }])
            ->orderBy('sort_order')
            ->get();

        return response()->json(['success' => true, 'data' => $sections]);
    }

    public function store(CreateSectionRequest $request, Course $course): JsonResponse
    {
        CourseAccess::assertManaged($request, $course);

        $section = CourseSection::query()->create([
            'tenant_id' => $course->tenant_id,
            'course_id' => $course->id,
            'title' => $request->validated('title'),
            'sort_order' => (int) $request->validated('sort_order', 0),
        ]);

        return response()->json(['success' => true, 'data' => $section], 201);
    }

    public function update(UpdateSectionRequest $request, Course $course, CourseSection $section): JsonResponse
    {
        CourseAccess::assertManaged($request, $course);
        $this->assertSectionScope($course, $section);

        $section->fill($request->validated())->save();

        return response()->json(['success' => true, 'data' => $section->fresh()]);
    }

    public function destroy(Request $request, Course $course, CourseSection $section): JsonResponse
    {
        CourseAccess::assertManaged($request, $course);
        $this->assertSectionScope($course, $section);

        $section->delete();

        return response()->json(['success' => true, 'message' => 'Section deleted successfully']);
    }

    private function assertSectionScope(Course $course, CourseSection $section): void
    {
        if ((int) $section->course_id !== (int) $course->id || (int) $section->tenant_id !== (int) $course->tenant_id) {
            abort(403, 'Cross-tenant access is forbidden.');
        }
    }
}
