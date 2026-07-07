# Coursiq LMS — Course, Lesson, Curriculum, Quiz, Assignment PRD

## 1) Business Goal

Provide a complete instructional content lifecycle that supports rich learning experiences and measurable outcomes.

## 2) Scope

- Course Management
- Lesson Management
- Curriculum Builder
- Quiz System
- Assignment System
- Reviews, Wishlist, Notes, Discussion

## 3) Functional Requirements

## Course Management

- Create/edit/publish/unpublish/archive course
- Category/tag mapping
- Pricing and discount settings
- SEO metadata per course

## Lesson Management

- Lesson types: video, text, file, live, embed
- Preview lesson flags
- Attachments and resource links

## Curriculum Builder

- Drag/drop sections/lessons
- Bulk reorder and duplicate lesson
- Prerequisite course mapping

## Quiz System

- Question types: MCQ, multi-select, true/false, short answer
- Attempt limits, timer, pass mark, randomization
- Auto-grading for objective questions

## Assignment System

- File/text submissions
- Due date and late policy
- Rubric-based grading (future enhancement)

## Engagement Features

- Reviews and ratings
- Wishlist
- Personal notes per lesson
- Course discussion boards

## 4) Data Tables

- `courses`, `course_sections`, `lessons`
- `course_tags`, `course_tag_map`
- `course_reviews`
- `wishlist_items`
- `student_notes`
- `discussions`, `discussion_replies`
- `quizzes`, `quiz_questions`, `quiz_options`, `quiz_attempts`, `quiz_answers`
- `assignments`, `assignment_submissions`, `assignment_grades`

## 5) API Endpoints

- `POST /api/v1/instructor/courses`
- `PUT /api/v1/instructor/courses/{id}`
- `POST /api/v1/instructor/courses/{id}/sections`
- `POST /api/v1/instructor/lessons`
- `PATCH /api/v1/instructor/curriculum/reorder`
- `POST /api/v1/instructor/quizzes`
- `POST /api/v1/instructor/quizzes/{id}/questions`
- `POST /api/v1/instructor/assignments`
- `POST /api/v1/students/reviews`
- `POST /api/v1/students/notes`
- `POST /api/v1/students/discussions`

Validation examples:

- Course title min 5 chars, unique slug per tenant
- Quiz pass mark 0-100
- Assignment max score > 0

## 6) Permissions

- `course.create`, `course.update`, `course.publish`
- `lesson.manage`
- `quiz.manage`
- `assignment.manage`
- `review.moderate`

## 7) UI Requirements

## Course Wizard

- Stepper UI with autosave and validation summary.

## Curriculum Canvas

- Drag handles, section collapse, lesson type badges, inline actions.

## Quiz Builder

- Left: question list
- Right: editor panel with answer setup and scoring

## Assignment Grader

- Submission viewer, score input, feedback area, status actions.

States:

- Empty: prompt to add first section/question.
- Loading: skeleton rows.
- Error: preserving unsaved local draft.

## 8) Success Flow (Quiz)

1. Instructor creates quiz.
2. Student starts attempt.
3. Timer and rules enforced.
4. Submission graded.
5. Result shown and logged.

## 9) Failure Flow

- Network interruption during attempt → autosave answer snapshots and restore.

## 10) Edge Cases

- Deleted lesson referenced by progress records.
- Quiz question edited while active attempt exists.

## 11) Acceptance Criteria

- End-to-end course creation and learner completion flow is stable.
- Assessment scoring remains accurate after question randomization.
