<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\WishlistItem;
use App\Modules\Courses\Http\Requests\ToggleWishlistRequest;
use Illuminate\Http\JsonResponse;

class WishlistController
{
    public function toggle(ToggleWishlistRequest $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $course = Course::query()->findOrFail((int) $request->validated('course_id'));

        if ((int) $course->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        $existing = WishlistItem::query()
            ->where('tenant_id', $tenantId)
            ->where('course_id', $course->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return response()->json([
                'success' => true,
                'message' => 'Course removed from wishlist.',
                'data' => ['wishlisted' => false],
            ]);
        }

        WishlistItem::query()->create([
            'tenant_id' => $tenantId,
            'course_id' => $course->id,
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Course added to wishlist.',
            'data' => ['wishlisted' => true],
        ], 201);
    }
}
