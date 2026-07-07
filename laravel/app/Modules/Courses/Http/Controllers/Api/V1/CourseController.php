<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Controllers\Api\V1;

use App\Models\Category;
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
            ->with(['instructor:id,first_name,last_name,email', 'category:id,name,slug', 'tags:id,name,slug'])
            ->latest('id')
            ->get();

        return response()->json(['success' => true, 'data' => $courses]);
    }

    public function store(CreateCourseRequest $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $categoryId = $request->validated('category_id');
        if ($categoryId !== null) {
            $category = Category::query()->findOrFail((int) $categoryId);
            if ((int) $category->tenant_id !== $tenantId) {
                abort(403, 'Cross-tenant access is forbidden.');
            }
        }

        $course = Course::query()->create([
            'tenant_id' => $tenantId,
            'instructor_id' => $request->user()->id,
            'category_id' => $categoryId,
            'title' => $request->validated('title'),
            'slug' => $request->validated('slug'),
            'description' => $request->validated('description'),
            'seo_title' => $request->validated('seo_title'),
            'seo_description' => $request->validated('seo_description'),
            'seo_keywords_json' => $request->validated('seo_keywords', []),
            'status' => 'draft',
            'price_minor' => (int) $request->validated('price_minor', 0),
            'currency' => strtoupper((string) $request->validated('currency', 'USD')),
        ]);

        return response()->json(['success' => true, 'data' => $course->load('category:id,name,slug')], 201);
    }

    public function show(Request $request, Course $course): JsonResponse
    {
        $this->assertSameTenant($request, $course->tenant_id);

        return response()->json([
            'success' => true,
            'data' => $course->load([
                'instructor:id,first_name,last_name,email',
                'category:id,name,slug',
                'tags:id,name,slug',
                'exams',
            ]),
        ]);
    }

    public function update(UpdateCourseRequest $request, Course $course): JsonResponse
    {
        $this->assertSameTenant($request, $course->tenant_id);

        $payload = $request->validated();

        if (array_key_exists('category_id', $payload) && $payload['category_id'] !== null) {
            $category = Category::query()->findOrFail((int) $payload['category_id']);
            if ((int) $category->tenant_id !== (int) $course->tenant_id) {
                abort(403, 'Cross-tenant access is forbidden.');
            }
        }

        if (array_key_exists('seo_keywords', $payload)) {
            $payload['seo_keywords_json'] = $payload['seo_keywords'];
            unset($payload['seo_keywords']);
        }

        if (($payload['status'] ?? null) === 'published' && ! $course->published_at) {
            $payload['published_at'] = now();
        }

        $course->fill($payload)->save();

        return response()->json(['success' => true, 'data' => $course->fresh()->load(['category:id,name,slug', 'tags:id,name,slug'])]);
    }

    private function assertSameTenant(Request $request, int $resourceTenantId): void
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        if ($tenantId !== $resourceTenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }
    }
}
