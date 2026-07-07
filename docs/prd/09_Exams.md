# Coursiq LMS — Standalone Exam, Live Classes, Certificates, Marksheet PRD

## 1) Business Goal

Support institution-grade assessment workflows beyond course quizzes, including scheduled exams, grading, marksheets, and verifiable certifications.

## 2) Functional Requirements

## Standalone Exam System

- Exam creation independent of specific course.
- Multi-section exam structure.
- Timed attempts, pass marks, negative marking option.
- Publish result windows.

## Live Classes

- Integrations: Zoom/Google Meet/Jitsi (configurable adapters).
- Class scheduling, reminders, attendance capture.
- Recording links and post-class resources.

## Certificates

- Template builder (background + placeholders).
- Unique verification code and public verify endpoint.

## Marksheet Builder

- Template-driven marksheet with grade formula configuration.
- PDF generation and student download.

## 3) Non-Functional Requirements

- Timed exams must not depend on client clock only.
- Certificate generation queue-safe and retryable.

## 4) Data Tables

- `exams`, `exam_sections`, `exam_questions`, `exam_options`
- `exam_attempts`, `exam_answers`
- `live_classes`, `live_class_attendance`
- `certificate_templates`, `certificates`
- `marksheet_templates`, `marksheets`

## 5) APIs

- `POST /api/v1/instructor/exams`
- `POST /api/v1/instructor/exams/{id}/publish`
- `POST /api/v1/students/exams/{id}/start`
- `POST /api/v1/students/exams/{id}/submit`
- `GET /api/v1/students/exams/{id}/result`
- `POST /api/v1/instructor/live-classes`
- `POST /api/v1/instructor/live-classes/{id}/attendance/sync`
- `GET /api/v1/students/certificates/{code}/verify`

## 6) Validation & Rules

- Exam start/end datetime required and valid timezone aware.
- Attempt not allowed outside window unless grace enabled.
- Certificate only issued after passing criteria and completion policy.

## 7) UI Screens

## Exam Builder

- Components: exam metadata form, sections list, question bank, scoring rules.

## Exam Attempt Screen

- Components: timer, section navigator, flagged questions panel, submit confirmation modal.

## Live Class Manager

- Components: calendar scheduler, join links, attendance table, reminder controls.

## Certificate Template Editor

- Components: canvas, placeholder tags, font controls, alignment grid.

## Marksheet Viewer

- Components: subject rows, marks, grade legends, print/download controls.

## 8) Success Flow (Certificate)

1. Student completes required conditions.
2. Certificate generation job queued.
3. PDF created and stored.
4. Code generated and verification endpoint active.

## 9) Failure Flow

- PDF generation fails due to storage issue → retries + admin alert + pending badge on student portal.

## 10) Edge Cases

- Re-evaluation changes exam score after certificate issued.
- Live class provider downtime during session.

## 11) Acceptance Criteria

- Standalone exams can run independently from course context.
- Certificates and marksheets are tamper-evident via verification code/log.
