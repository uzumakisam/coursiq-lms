<?php

declare(strict_types=1);

namespace App\Modules\Payments\Http\Controllers\Api\V1;

use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentWebhookController
{
    public function receive(Request $request, string $provider): JsonResponse
    {
        $rawBody = (string) $request->getContent();
        $signature = (string) $request->header('x-webhook-signature', '');

        $secret = $this->resolveWebhookSecret($provider);
        if ($secret === '') {
            return response()->json(['success' => false, 'message' => 'Webhook secret is not configured.'], 503);
        }

        if (! $this->hasValidSignature($signature, $rawBody, $secret)) {
            return response()->json(['success' => false, 'message' => 'Invalid webhook signature.'], 401);
        }

        /** @var array<string, mixed> $payload */
        $payload = $request->json()->all();
        $event = (string) ($payload['event'] ?? '');
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

        if (! in_array($event, ['payment.succeeded', 'order.paid'], true)) {
            return response()->json(['success' => true, 'message' => 'Webhook ignored.']);
        }

        $orderNo = (string) ($data['order_no'] ?? '');
        $providerPaymentId = (string) ($data['provider_payment_id'] ?? '');
        $amountMinor = (int) ($data['amount_minor'] ?? 0);
        $currency = strtoupper((string) ($data['currency'] ?? ''));

        if ($orderNo === '' || $providerPaymentId === '' || $amountMinor <= 0 || $currency === '') {
            return response()->json(['success' => false, 'message' => 'Webhook payload is invalid.'], 422);
        }

        $order = Order::query()->where('order_no', $orderNo)->first();
        if (! $order) {
            return response()->json(['success' => false, 'message' => 'Order not found.'], 404);
        }

        if ((int) $order->total_minor !== $amountMinor || strtoupper((string) $order->currency) !== $currency) {
            return response()->json(['success' => false, 'message' => 'Payment amount or currency mismatch.'], 422);
        }

        DB::transaction(function () use ($order, $provider, $providerPaymentId, $amountMinor, $currency, $data): void {
            Payment::query()->updateOrCreate(
                [
                    'provider' => $provider,
                    'provider_payment_id' => $providerPaymentId,
                ],
                [
                    'tenant_id' => $order->tenant_id,
                    'order_id' => $order->id,
                    'status' => 'succeeded',
                    'amount_minor' => $amountMinor,
                    'currency' => $currency,
                    'paid_at' => now(),
                    'meta_json' => $data,
                ]
            );

            if ($order->status !== 'paid') {
                $order->forceFill(['status' => 'paid'])->save();
            }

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
        });

        return response()->json(['success' => true, 'message' => 'Webhook processed successfully.']);
    }

    private function resolveWebhookSecret(string $provider): string
    {
        $providerKey = 'PAYMENT_WEBHOOK_SECRET_' . strtoupper($provider);

        return (string) (env($providerKey) ?: env('PAYMENT_WEBHOOK_SECRET') ?: '');
    }

    private function hasValidSignature(string $signature, string $rawBody, string $secret): bool
    {
        if ($signature === '' || $rawBody === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $signature);
    }
}
