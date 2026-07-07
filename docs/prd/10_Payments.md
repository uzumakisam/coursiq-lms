# Coursiq LMS — Payments, Coupons, Payouts PRD

## 1) Business Goal

Enable global monetization with multi-gateway checkout, promotions, refunds, settlements, and instructor payouts.

## 2) Supported Gateways

- Stripe
- PayPal
- Razorpay
- Mollie
- Paystack
- SSLCommerz
- Offline payments

## 3) Functional Requirements

1. Gateway-agnostic checkout service.
2. One-time purchases, bundle purchases, plan purchases.
3. Coupon and discount engine.
4. Tax/VAT configuration and invoice generation.
5. Refund workflows (full/partial).
6. Instructor revenue share and payout requests.
7. Offline payment proof and admin approval.

## 4) Data Tables

- `orders`, `order_items`
- `payments`, `payment_transactions`
- `refunds`
- `coupons`, `coupon_usages`
- `tax_rules`
- `invoices`
- `instructor_earnings`, `payout_requests`, `payout_transactions`

## 5) API Endpoints

- `POST /api/v1/checkout/preview`
- `POST /api/v1/checkout/create-order`
- `POST /api/v1/checkout/pay/{gateway}`
- `POST /api/v1/payments/webhook/{gateway}`
- `POST /api/v1/orders/{id}/refund`
- `POST /api/v1/coupons/validate`
- `POST /api/v1/instructor/payout-requests`
- `GET /api/v1/admin/payouts`

Validation:

- Gateway/method availability by currency/country.
- Coupon validity period, usage limits, product scope.

## 6) Security

- Signed webhooks with replay protection.
- Idempotency keys for payment confirmation.
- No trust on client payment success callbacks.

## 7) UI Screens

- Checkout page
- Payment status page
- Coupon manager
- Admin transaction console
- Instructor payout center

## 8) Success Flow

1. User places order.
2. Gateway payment confirmed via callback/webhook.
3. Enrollment/entitlement granted.
4. Earnings ledger updated.

## 9) Failure Flow

- Payment success at gateway but webhook delayed → pending verification status + reconciliation job.

## 10) Acceptance Criteria

- Multi-gateway checkout operational with uniform order state machine.
- Refund and payout records fully auditable.
