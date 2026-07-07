# Coursiq LMS — Instructor Experience PRD

## 1) Business Goal

Enable instructors to create, publish, monetize, and optimize learning products with minimal operational friction.

## 2) User Story

As an instructor, I can build structured courses, engage students, run assessments/live classes, and track earnings and outcomes.

## 3) Functional Requirements

1. Instructor onboarding and profile/KYC (optional by policy).
2. Course creation workflow (draft → review → publish).
3. Curriculum builder with drag/drop sections and lessons.
4. Quiz, assignment, exam creation and grading.
5. Live class scheduling + attendance tracking.
6. Revenue dashboard and payout requests.
7. Student engagement tools (Q&A, messaging, announcements).

## 4) Non-Functional Requirements

- Builder interactions remain responsive for 200+ lessons/course.
- Autosave drafts with conflict-safe timestamping.

## 5) Data Tables

- `instructor_profiles`
- `courses`, `course_sections`, `lessons`
- `quizzes`, `assignments`, `exams`
- `discussions`, `announcements`
- `instructor_earnings`, `payout_requests`

## 6) APIs

- `GET /api/v1/instructor/dashboard`
- `POST /api/v1/instructor/courses`
- `PUT /api/v1/instructor/courses/{id}`
- `POST /api/v1/instructor/courses/{id}/submit-review`
- `POST /api/v1/instructor/courses/{id}/curriculum/reorder`
- `POST /api/v1/instructor/quizzes`
- `POST /api/v1/instructor/assignments`
- `POST /api/v1/instructor/exams`
- `GET /api/v1/instructor/earnings`
- `POST /api/v1/instructor/payout-requests`

## 7) UI Screens

## Instructor Dashboard

- KPI cards: revenue, enrollments, completion, ratings.
- Trend charts and top-performing courses.

## Course Builder

- Tabs: Basics, Media, Curriculum, Pricing, SEO, Publish.
- Buttons: save draft, preview, submit for review.
- Validation: title required, at least one publishable lesson.

## Assessment Manager

- Question bank panel, marks settings, attempt policy.

## Earnings & Payouts

- Wallet summary, pending vs settled earnings, payout history table.

States:

- Empty: “Create your first course”.
- Loading: skeleton cards and table placeholders.
- Error: inline retry banner.

## 8) Permissions

- `instructor.dashboard.view`
- `instructor.courses.manage_own`
- `instructor.assessments.manage_own`
- `instructor.payout.request`

## 9) Success Flow (Publish Course)

1. Instructor completes draft.
2. Submits for moderation (if enabled).
3. Admin approval.
4. Course goes live and indexed in catalog.

## 10) Failure Flow

- Missing mandatory lesson metadata blocks publish; field-level errors displayed.

## 11) Edge Cases

- Concurrent edits by co-instructors.
- Live class schedule conflicts.

## 12) Acceptance Criteria

- Instructor can fully operate without admin intervention for approved accounts.
- Earnings and payout numbers reconcile with order ledger.
