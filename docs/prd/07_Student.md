# Coursiq LMS — Student Experience PRD

## 1) Business Goal

Deliver an intuitive learner journey from discovery to certification with high engagement and completion outcomes.

## 2) User Story

As a student, I can discover courses, enroll, learn at my own pace, complete assessments, and receive certificates.

## 3) Functional Requirements

1. Course discovery with advanced filters/search.
2. Wishlist and cart (where applicable).
3. Enrollment via purchase, coupon, admin assignment, or subscription.
4. Learning player with progress tracking.
5. Notes, bookmarks, and discussion participation.
6. Assignment submission and quiz/exam attempts.
7. Certificate/marksheet access and download.

## 4) Non-Functional Requirements

- Lesson page p95 render < 2s with media placeholders.
- Progress updates eventually consistent within 5s.

## 5) Data Tables

- `wishlist_items`
- `enrollments`
- `lesson_progress`
- `student_notes`
- `quiz_attempts`, `exam_attempts`, `assignment_submissions`
- `certificates`, `marksheets`

## 6) APIs

- `GET /api/v1/catalog/courses`
- `GET /api/v1/courses/{slug}`
- `POST /api/v1/wishlist`
- `DELETE /api/v1/wishlist/{id}`
- `GET /api/v1/me/enrollments`
- `POST /api/v1/me/progress/lessons/{lessonId}`
- `POST /api/v1/me/assignments/{id}/submit`
- `POST /api/v1/me/quizzes/{id}/attempts`
- `POST /api/v1/me/exams/{id}/attempts`
- `GET /api/v1/me/certificates`

## 7) UI Screens

## Course Catalog

- Components: search bar, category/level/language/price filters, sort menu.
- Cards: image, rating, instructor, price, CTA.

## Course Detail

- Components: syllabus accordion, instructor bio, reviews, FAQs, related courses.
- CTA: enroll/buy/start learning.

## Learning Player

- Layout: lesson content + curriculum sidebar + progress bar.
- Actions: mark complete, next lesson, note add, report issue.

## My Learning Dashboard

- Active/completed tabs, completion percentages, certificate quick links.

## 8) Validation Rules

- Enrollment required for protected lessons.
- Attempt limits enforced by quiz/exam policy.
- Assignment deadline checks with late submission policy.

## 9) Success Flow

1. Student purchases course.
2. Enrollment created.
3. Learns and completes assessments.
4. Completion criteria met.
5. Certificate generated and available.

## 10) Failure Flow

- Payment succeeded but enrollment creation fails → reconciliation job retries + support alert.

## 11) Edge Cases

- Course unpublished after enrollment.
- Learner switches devices during timed exam.

## 12) Notifications

- Enrollment confirmation
- Assignment graded
- New discussion reply
- Live class reminder
- Certificate issued

## 13) Acceptance Criteria

- Student can complete full lifecycle from discovery to certificate.
- Progress is accurate across web and mobile API.
