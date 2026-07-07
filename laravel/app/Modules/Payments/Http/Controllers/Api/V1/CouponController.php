<?php

declare(strict_types=1);

namespace App\Modules\Payments\Http\Controllers\Api\V1;

use App\Models\Coupon;
use App\Modules\Payments\Http\Requests\CreateCouponRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CouponController
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $items = Coupon::query()->where('tenant_id', $tenantId)->latest('id')->get();

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function store(CreateCouponRequest $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);

        $coupon = Coupon::query()->create([
            'tenant_id' => $tenantId,
            'code' => Str::upper((string) $request->validated('code')),
            'discount_type' => $request->validated('discount_type'),
            'discount_value' => (int) $request->validated('discount_value'),
            'max_uses' => $request->validated('max_uses'),
            'used_count' => 0,
            'starts_at' => $request->validated('starts_at'),
            'expires_at' => $request->validated('expires_at'),
            'is_active' => (bool) $request->validated('is_active', true),
        ]);

        return response()->json(['success' => true, 'data' => $coupon], 201);
    }
}
