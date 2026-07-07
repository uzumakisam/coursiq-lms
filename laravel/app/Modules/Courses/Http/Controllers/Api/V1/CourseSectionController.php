<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\CourseSection;
use App\Modules\Courses\Http\Requests\CreateSectionRequest;
use App\Modules\Courses\Http\Requests\UpdateSectionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseSectionController
{
    public function index(Request $request, Course $course): JsonResponse
    {
        $this->assertCourseScope($request, $course);

        $sections = CourseSection::query()
            ->where('tenant_id', $course->tenant_id)
            ->where('course_id', $course->id)
            ->with(['lessons' => fn ($query) => $query->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        return response()->json(['success' => true, 'data' => $sections]);
    }

    public function store(CreateSectionRequest $request, Course $course): JsonResponse
    {
        $this->assertCourseScope($request, $course);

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
        $this->assertCourseScope($request, $course);
        $this->assertSectionScope($course, $section);

        $section->fill($request->validated())->save();

        return response()->json(['success' => true, 'data' => $section->fresh()]);
    }

    public function destroy(Request $request, Course $course, CourseSection $section): JsonResponse
    {
        $this->assertCourseScope($request, $course);
        $this->assertSectionScope($course, $section);

        $section->delete();

        return response()->json(['success' => true, 'message' => 'Section deleted successfully']);
    }

    private function assertCourseScope(Request $request, Course $course): void
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        if ($tenantId !== (int) $course->tenant_id) {
            abort(403, 'Cross-tenant access is forbidden.');
        }
    }

    private function assertSectionScope(Course $course, CourseSection $section): void
    {
        if ((int) $section->course_id !== (int) $course->id || (int) $section->tenant_id !== (int) $course->tenant_id) {
            abort(403, 'Cross-tenant access is forbidden.');
        }
    }
}
