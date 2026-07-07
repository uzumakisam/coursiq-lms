# Coursiq LMS — REST API, Mobile API, Webhooks PRD

## 1) Business Goal

Offer stable, secure, and extensible APIs for frontend clients, mobile apps, and third-party integrations.

## 2) API Principles

- Versioning: `/api/v1`
- Resource-oriented routes
- Consistent pagination/filtering/sorting
- Uniform error schema
- Backward compatibility policy with deprecation headers

## 3) Authentication

- Laravel Sanctum tokens for API clients
- Scoped tokens for integrations
- Tenant-aware auth context in SaaS mode

## 4) Response Envelope

```json
{
  "success": true,
  "message": "Request successful",
  "data": {},
  "meta": {
    "request_id": "req_xxx",
    "pagination": {
      "page": 1,
      "per_page": 20,
      "total": 120
    }
  }
}
```

Errors:

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": ["The email field is required."]
  }
}
```

## 5) Core API Domains

- Auth & Users
- Courses & Content
- Assessments
- Commerce
- Communications
- Reports & Analytics
- CMS
- Settings

## 6) Mobile API Requirements

- Token refresh strategy
- Optimized payload variants (lite/detail)
- Offline-friendly progress sync endpoint
- Push token registration endpoint

## 7) Webhooks

Configurable outbound events:

- user.registered
- order.paid
- enrollment.created
- course.completed
- payout.processed

Webhook delivery requirements:

- HMAC signature header
- Retry with exponential backoff
- Delivery logs and replay action

## 8) API Security

- Rate limiting by route group and token
- IP allowlist option for enterprise webhooks
- Input validation via Form Requests
- Output transformation to avoid sensitive leaks

## 9) API Documentation

- OpenAPI 3.1 specification
- Postman collection export
- Example requests/responses per endpoint
- Changelog per version

## 10) Acceptance Criteria

- API supports all frontend and mobile workflows.
- Webhooks are signed, retried, and auditable.
