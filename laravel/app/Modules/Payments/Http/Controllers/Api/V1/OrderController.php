<?php

declare(strict_types=1);

namespace App\Modules\Payments\Http\Controllers\Api\V1;

use App\Models\Coupon;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Payment;
use App\Modules\Payments\Http\Requests\CapturePaymentRequest;
use App\Modules\Payments\Http\Requests\CreateOrderRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrderController
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $items = Order::query()->where('tenant_id', $tenantId)->where('student_id', $request->user()->id)->latest('id')->get();

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function store(CreateOrderRequest $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $course = Course::query()->findOrFail((int) $request->validated('course_id'));

        if ((int) $course->tenant_id !== $tenantId || $course->status !== 'published') {
            return response()->json(['success' => false, 'message' => 'Course is unavailable.'], 422);
        }

        $subtotal = (int) $course->price_minor;
        $discount = 0;
        $couponId = null;

        $couponCode = $request->validated('coupon_code');
        if ($couponCode) {
            $coupon = Coupon::query()
                ->where('tenant_id', $tenantId)
                ->where('code', Str::upper((string) $couponCode))
                ->where('is_active', true)
                ->first();

            if ($coupon && (! $coupon->expires_at || $coupon->expires_at->isFuture())) {
                $discount = $coupon->discount_type === 'percent'
                    ? (int) round($subtotal * min($coupon->discount_value, 100) / 100)
                    : min($subtotal, $coupon->discount_value);
                $couponId = $coupon->id;
            }
        }

        $total = max(0, $subtotal - $discount);

        $order = Order::query()->create([
            'tenant_id' => $tenantId,
            'student_id' => $request->user()->id,
            'course_id' => $course->id,
            'coupon_id' => $couponId,
            'order_no' => 'ORD-' . Str::upper(Str::random(12)),
            'status' => $total === 0 ? 'paid' : 'pending',
            'subtotal_minor' => $subtotal,
            'discount_minor' => $discount,
            'total_minor' => $total,
            'currency' => $course->currency,
            'placed_at' => now(),
        ]);

        if ($total === 0) {
            $this->finalizeEnrollmentFromOrder($order);
        }

        return response()->json(['success' => true, 'data' => $order], 201);
    }

    public function capture(CapturePaymentRequest $request, Order $order): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        if ((int) $order->tenant_id !== $tenantId || (int) $order->student_id !== (int) $request->user()->id) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        if ($order->status === 'paid') {
            return response()->json(['success' => true, 'data' => $order]);
        }

        Payment::query()->create([
            'tenant_id' => $tenantId,
            'order_id' => $order->id,
            'provider' => $request->validated('provider'),
            'provider_payment_id' => $request->validated('provider_payment_id'),
            'status' => 'succeeded',
            'amount_minor' => $order->total_minor,
            'currency' => $order->currency,
            'paid_at' => now(),
            'meta_json' => $request->validated('meta', []),
        ]);

        $order->forceFill(['status' => 'paid'])->save();
        $this->finalizeEnrollmentFromOrder($order);

        return response()->json(['success' => true, 'data' => $order->fresh()]);
    }

    private function finalizeEnrollmentFromOrder(Order $order): void
    {
        Enrollment::query()->updateOrCreate(
            [
                'course_id' => $order->course_id,
                'student_id' => $order->student_id,
            ],
            [
                'tenant_id' => $order->tenant_id,
                'status' => 'active',
                'enrolled_at' => now(),
                'progress_percent' => 0,
            ]
        );
    }
}
