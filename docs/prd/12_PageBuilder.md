# Coursiq LMS — Drag & Drop Page Builder PRD

## 1) Business Goal

Allow non-technical admins to create high-converting pages (home, landing, sales, about) without touching code.

## 2) Functional Requirements

1. Visual section-based page builder.
2. Reusable block library (hero, pricing, testimonials, FAQs, CTA, forms).
3. Theme token integration (colors, typography, spacing).
4. Device previews (desktop/tablet/mobile).
5. Versioning and rollback per page.
6. Draft/publish workflow.

## 3) Data Model

- `page_layouts` (page_id, version, layout_json, status)
- `page_components` (layout_id, component_type, props_json, sort_order)
- `page_revisions` (page_id, edited_by, snapshot_json, created_at)

## 4) APIs

- `GET /api/v1/admin/page-builder/pages`
- `POST /api/v1/admin/page-builder/pages/{id}/save-draft`
- `POST /api/v1/admin/page-builder/pages/{id}/publish`
- `GET /api/v1/admin/page-builder/pages/{id}/revisions`
- `POST /api/v1/admin/page-builder/pages/{id}/restore/{revisionId}`

## 5) UI/UX Requirements

- Left panel: section/component library.
- Center canvas: drag/drop layout with inline edit controls.
- Right panel: properties inspector.
- Top bar: undo/redo, device preview, save, publish.

States:

- Empty canvas starter templates.
- Autosave indicator.
- Conflict warning when concurrent editors detected.

## 6) Accessibility

- Keyboard alternatives for drag/drop operations.
- Contrast checks for text/background combinations.

## 7) Acceptance Criteria

- Pages can be built, previewed, published, and rolled back by admins.
- Output HTML is SEO-friendly and responsive.
