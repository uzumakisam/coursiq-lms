# Coursiq LMS — CMS, Blog, FAQ, Testimonials, SEO, Translation, RTL PRD

## 1) Business Goal

Provide marketing and content management capabilities to power growth, trust, and localization without external CMS dependency.

## 2) Functional Requirements

1. Static page management (About, Contact, Terms, Privacy, etc.).
2. Blog with categories, tags, scheduling, and comments (optional moderation).
3. FAQ and testimonial management.
4. Navigation/menu builder.
5. SEO controls (meta tags, sitemap, robots, schema blocks).
6. Translation manager and RTL language support.

## 3) Data Tables

- `pages`
- `posts`, `post_categories`, `post_tags`, `post_tag_map`
- `faqs`
- `testimonials`
- `menus`, `menu_items`
- `seo_meta`
- `translations`, `translation_keys`
- `locale_settings`

## 4) APIs

- `GET /api/v1/cms/pages/{slug}`
- `GET /api/v1/blog/posts`
- `GET /api/v1/blog/posts/{slug}`
- `GET /api/v1/faqs`
- `GET /api/v1/testimonials`
- `PUT /api/v1/admin/seo/{entityType}/{entityId}`
- `PUT /api/v1/admin/translations/{locale}`

## 5) UI Screens

## CMS Page Manager

- Components: page list, status filter, editor, publish controls.

## Blog Manager

- Components: post editor, category/tag assignment, cover image, schedule publish.

## SEO Manager

- Components: title/description fields, social preview, canonical URL, schema JSON input.

## Translation Manager

- Components: locale switcher, key-value grid, import/export CSV/JSON, fallback locale selector.

## 6) Validation Rules

- Slug uniqueness per content type and tenant.
- Meta title < 60 chars recommended; description < 160 chars recommended.

## 7) Accessibility

- Semantic headings, alt text prompts, keyboard-operable admin forms.

## 8) Acceptance Criteria

- Marketing pages and blog are fully manageable from admin UI.
- RTL layout flips correctly for supported locales.
