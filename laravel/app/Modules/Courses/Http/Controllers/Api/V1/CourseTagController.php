<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\CourseTag;
use App\Modules\Courses\Http\Requests\StoreCourseTagRequest;
use App\Modules\Courses\Http\Requests\SyncCourseTagsRequest;
use App\Modules\Courses\Support\CourseAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseTagController
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = CourseAccess::tenantId($request);

        $tags = CourseTag::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get();

        return response()->json(['success' => true, 'data' => $tags]);
    }

    public function store(StoreCourseTagRequest $request): JsonResponse
    {
        $tenantId = CourseAccess::tenantId($request);

        $tag = CourseTag::query()->create([
            'tenant_id' => $tenantId,
            'name' => $request->validated('name'),
            'slug' => $request->validated('slug'),
        ]);

        return response()->json(['success' => true, 'data' => $tag], 201);
    }

    public function sync(SyncCourseTagsRequest $request, Course $course): JsonResponse
    {
        $tenantId = CourseAccess::tenantId($request);
        CourseAccess::assertManaged($request, $course);

        $tagIds = $request->validated('tag_ids', []);
        $count = CourseTag::query()->where('tenant_id', $tenantId)->whereIn('id', $tagIds)->count();
        if ($count !== count($tagIds)) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        $course->tags()->sync($tagIds);

        return response()->json([
            'success' => true,
            'data' => $course->fresh()->load('tags:id,name,slug'),
        ]);
    }
}
