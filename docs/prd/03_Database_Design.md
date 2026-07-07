# Coursiq LMS — Database Design PRD

## 1) Database Standards

- Engine: InnoDB
- Charset: utf8mb4
- Collation: utf8mb4_unicode_ci
- IDs: bigint unsigned auto-increment for core, UUID optional for public references
- Timestamps: `created_at`, `updated_at`, soft deletes where required
- Tenant-ready: nullable `tenant_id` in core schema, enforced in SaaS mode

## 2) Core Entity Domains

1. Identity & Access
2. Academic Content
3. Assessment
4. Commerce
5. Communication
6. CMS & SEO
7. Platform Operations
8. SaaS Tenancy

## 3) Identity & Access Tables

## `users`

- id (PK)
- tenant_id (FK nullable)
- first_name, last_name
- email (unique per tenant/global mode)
- phone (nullable)
- password
- avatar_path (nullable)
- email_verified_at
- status (active|suspended|pending)
- last_login_at
- preferred_locale
- timezone
- two_factor_enabled (bool)
- remember_token
- timestamps, soft deletes

Indexes:

- unique (tenant_id, email)
- index (tenant_id, status)

## `roles`

- id (PK)
- tenant_id (nullable)
- name (admin, instructor, student, manager, etc.)
- slug
- is_system (bool)
- timestamps

Unique:

- (tenant_id, slug)

## `permissions`

- id, module, action, code (unique), description, timestamps

## `role_permission`

- role_id, permission_id
- unique (role_id, permission_id)

## `user_role`

- user_id, role_id
- unique (user_id, role_id)

## `sessions` (DB fallback)

- id, user_id, ip_address, user_agent, payload, last_activity

## 4) Academic Content Tables

## `categories`

- id, tenant_id, parent_id, name, slug, description, sort_order, is_active

## `courses`

- id, tenant_id
- instructor_id (FK users)
- category_id
- title, slug, subtitle
- short_description, full_description
- level (beginner|intermediate|advanced)
- language_code
- duration_minutes
- thumbnail_path
- trailer_url
- status (draft|review|published|archived)
- visibility (public|private|unlisted)
- published_at
- is_free (bool)
- price, sale_price, currency
- seo_title, seo_description
- requirements_json, outcomes_json
- timestamps, soft deletes

Indexes:

- (tenant_id, status)
- (tenant_id, category_id)
- fulltext(title, short_description)

## `course_sections`

- id, course_id, title, sort_order, timestamps

## `lessons`

- id, course_id, section_id
- title, slug
- lesson_type (video|text|file|live|embed)
- content_html (nullable)
- video_provider
- video_url
- video_duration_seconds
- attachment_path
- is_preview (bool)
- sort_order
- timestamps

## `course_prerequisites`

- id, course_id, prerequisite_course_id
- unique (course_id, prerequisite_course_id)

## `enrollments`

- id, tenant_id
- course_id, student_id
- enrolled_at
- source (purchase|admin|coupon|subscription)
- progress_percent
- completed_at (nullable)
- status (active|completed|cancelled)
- timestamps

Unique:

- (course_id, student_id)

## `lesson_progress`

- id, enrollment_id, lesson_id
- watched_seconds
- is_completed
- completed_at
- timestamps

Unique:

- (enrollment_id, lesson_id)

## 5) Assessment Tables

## Quizzes

- `quizzes`: id, course_id, lesson_id nullable, title, pass_mark, time_limit_minutes, attempts_allowed, shuffle_questions
- `quiz_questions`: id, quiz_id, type, question_text, points, sort_order
- `quiz_options`: id, question_id, option_text, is_correct
- `quiz_attempts`: id, quiz_id, student_id, enrollment_id nullable, started_at, submitted_at, score, passed, status
- `quiz_answers`: id, attempt_id, question_id, selected_option_id nullable, text_answer nullable, is_correct, score_awarded

## Assignments

- `assignments`: id, course_id, title, instructions, max_score, due_at, allow_late_submission
- `assignment_submissions`: id, assignment_id, student_id, file_path, text_submission, submitted_at, status
- `assignment_grades`: id, submission_id, grader_id, score, feedback, graded_at

## Standalone Exams

- `exams`: id, tenant_id, title, description, total_marks, pass_marks, duration_minutes, starts_at, ends_at, status
- `exam_sections`: id, exam_id, title, sort_order
- `exam_questions`: id, exam_id, section_id, type, question_text, marks, negative_marks
- `exam_attempts`: id, exam_id, student_id, started_at, submitted_at, obtained_marks, result_status

## Certificates/Marksheets

- `certificate_templates`: id, tenant_id, name, background_path, layout_json, is_default
- `certificates`: id, tenant_id, student_id, course_id nullable, exam_id nullable, code unique, issue_date, file_path
- `marksheets`: id, tenant_id, student_id, exam_id, total_marks, obtained_marks, grade, file_path

## 6) Commerce Tables

## `products` (course bundles/plans)

- id, tenant_id, type (course|bundle|subscription), reference_id, title, sku nullable, price, currency, status

## `orders`

- id, tenant_id, user_id
- order_number unique
- subtotal, discount_total, tax_total, total
- currency
- status (pending|paid|failed|refunded|cancelled)
- payment_status
- gateway
- transaction_reference
- billing_details_json
- created_at

## `order_items`

- id, order_id, item_type, item_id, qty, unit_price, discount, total

## `payments`

- id, order_id, user_id
- gateway
- amount, currency
- status
- provider_payment_id
- provider_payload_json
- paid_at

## `coupons`

- id, tenant_id, code unique per tenant, type (fixed|percent), value, starts_at, ends_at, max_uses, per_user_limit, min_order_amount, is_active

## `coupon_usages`

- id, coupon_id, user_id, order_id, used_at

## `instructor_earnings`

- id, tenant_id, instructor_id, order_item_id, gross_amount, platform_fee, net_amount, status, settled_at

## `payout_requests`

- id, tenant_id, instructor_id, amount, method, account_details_json, status, processed_at

## 7) Communication Tables

- `notifications` (database channel)
- `messages_threads`: id, tenant_id, subject, created_by
- `message_participants`: thread_id, user_id, last_read_at
- `messages`: id, thread_id, sender_id, body, attachment_path, created_at
- `discussions`: id, course_id, lesson_id nullable, user_id, title, body
- `discussion_replies`: id, discussion_id, user_id, body
- `calendar_events`: id, tenant_id, owner_id, event_type, title, starts_at, ends_at, metadata_json

## 8) CMS & SEO Tables

- `pages`: id, tenant_id, title, slug, status, content_json, published_at
- `menus`, `menu_items`
- `posts`, `post_categories`, `post_tags`, `post_tag_map`
- `faqs`, `testimonials`
- `seo_meta`: id, entity_type, entity_id, title, description, keywords, og_image, canonical_url, schema_json

## 9) Operations Tables

- `media_files`: id, tenant_id, disk, path, mime_type, size, width, height, uploaded_by
- `settings`: id, tenant_id nullable, group, key, value, type
- `email_templates`
- `activity_logs`: id, tenant_id, user_id, action, entity_type, entity_id, changes_json, ip, user_agent
- `audit_logs`: privileged system events
- `webhooks`: endpoint configs
- `webhook_deliveries`
- `backups`
- `health_checks`
- `licenses`
- `module_registry`
- `update_history`

## 10) SaaS Tables

- `tenants`: id, name, slug, status, owner_user_id, plan_id, trial_ends_at
- `tenant_domains`: id, tenant_id, domain, is_primary, ssl_status
- `tenant_plans`: id, name, billing_cycle, price, currency, limits_json
- `tenant_subscriptions`: id, tenant_id, plan_id, status, current_period_start, current_period_end, gateway, external_id
- `tenant_usage`: id, tenant_id, metric, value, period_start, period_end
- `tenant_themes`, `tenant_mail_settings`, `tenant_storage_settings`

## 11) Relationships Summary

- User many-to-many Role; Role many-to-many Permission
- Course belongs to Instructor and Category
- Course has many Sections and Lessons
- Enrollment belongs to Course and Student
- Quiz/Assignment/Exam attempts belong to Student
- Orders have many items and payments
- Tenant owns users, courses, orders, settings, media

## 12) Data Integrity Rules

- Foreign keys with `restrict` or `cascade` based on domain safety
- Unique constraints for business invariants (email, coupon code per tenant, enrollment uniqueness)
- Check constraints where feasible (non-negative price/marks)

## 13) Migration Strategy

- Core migrations independent from premium modules
- Module migrations versioned and reversible
- Updater executes pending migrations with transactional safety where possible

## 14) Acceptance Criteria

- Schema supports all required modules with proper indexing.
- Query plans for key dashboards show index usage.
- Tenant-bound tables enforce isolation by query scope and constraints.
