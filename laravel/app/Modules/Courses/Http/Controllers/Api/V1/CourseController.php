<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Modules\Courses\Http\Requests\CreateCourseRequest;
use App\Modules\Courses\Http\Requests\UpdateCourseRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseController
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $courses = Course::query()
            ->where('tenant_id', $tenantId)
            ->with('instructor:id,first_name,last_name,email')
            ->latest('id')
            ->get();

        return response()->json(['success' => true, 'data' => $courses]);
    }

    public function store(CreateCourseRequest $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $course = Course::query()->create([
            'tenant_id' => $tenantId,
            'instructor_id' => $request->user()->id,
            'title' => $request->validated('title'),
            'slug' => $request->validated('slug'),
            'description' => $request->validated('description'),
            'status' => 'draft',
            'price_minor' => (int) $request->validated('price_minor', 0),
            'currency' => strtoupper((string) $request->validated('currency', 'USD')),
        ]);

        return response()->json(['success' => true, 'data' => $course], 201);
    }

    public function show(Request $request, Course $course): JsonResponse
    {
        $this->assertSameTenant($request, $course->tenant_id);

        return response()->json([
            'success' => true,
            'data' => $course->load(['instructor:id,first_name,last_name,email', 'exams']),
        ]);
    }

    public function update(UpdateCourseRequest $request, Course $course): JsonResponse
    {
        $this->assertSameTenant($request, $course->tenant_id);

        $payload = $request->validated();
        if (($payload['status'] ?? null) === 'published' && ! $course->published_at) {
            $payload['published_at'] = now();
        }

        $course->fill($payload)->save();

        return response()->json(['success' => true, 'data' => $course->fresh()]);
    }

    private function assertSameTenant(Request $request, int $resourceTenantId): void
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        if ($tenantId !== $resourceTenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }
    }
}
