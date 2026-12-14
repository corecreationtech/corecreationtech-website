# Database — setup (cPanel / Hostinger / WAMP)

MySQL 5.7+ or MariaDB 10.3+, InnoDB, utf8mb4 / utf8mb4_unicode_ci. MySQL is the single source of
truth for content, enquiries and admin users. (The old `data/*.json` files are only read once by the
migration below.)

## Fresh install

1. **Create an empty database + user** — Hostinger: hPanel → Databases → MySQL Databases ·
   cPanel: MySQL® Databases · WAMP: phpMyAdmin → Databases. Give the user ALL PRIVILEGES on it.
2. **phpMyAdmin → select that database → Import `schema.sql`**, then **Import `seed.sql`**.
   (No `CREATE DATABASE`/`USE` inside — they import into whatever DB you selected.)
3. **Edit `app/config/config.php`** → `db.name`, `db.user`, `db.pass` (host is usually `localhost`).
4. **Admin login** — pick one:
   - **Keep the existing login + old data** (SSH): `php database/migrations/002_import_legacy_json.php`
     — imports user `admin` with its current password, old enquiries, and any services/projects added in
     the old admin. `data/admin.json` and `data/enquiries.json` are not shipped in this release: copy them
     from your old site's `data/` folder first if you still need them (missing files are skipped). No SSH? Do the first-admin setup below, sign in, then open
     `/database/migrations/002_import_legacy_json.php?run=1` (same import).
   - Or **first-admin setup**: open `/admin` → "Create the first admin" → enter the `install_key` from
     `app/config/config.php` + your username, email, password. Works only while the `users` table is empty.

## What's inside (43 tables)

| Area | Tables |
|---|---|
| Users & security | `users`, `roles`, `permissions`, `role_permissions`, `password_resets`, `login_attempts`, `activity_logs` |
| Pages | `pages`, `page_sections` (home page = slug `home`) |
| Services | `service_categories`, `services`, `service_items` (feature / benefit / process_step / tag), `service_technologies` |
| Portfolio | `project_categories`, `projects`, `project_media` (gallery), `project_services`, `project_technologies` |
| Blog | `blog_categories`, `blog_posts`, `tags`, `blog_post_tags` |
| Shared | `technologies`, `industries`, `media`, `faqs`, `faq_assignments` |
| People | `team_members`, `testimonials`, `clients` (client / partner) — start **empty**: add only real ones |
| Enquiries | `enquiries`, `enquiry_services`, `enquiry_notes` |
| Navigation | `menus`, `menu_items`, `footer_sections`, `footer_links` |
| SEO | `seo_meta` (per page/service/project/post), `schema_settings` (JSON-LD), `redirects` |
| Config | `settings` (site / contact / social / mail / seo — **no passwords**), `backups`, `schema_migrations` |

Soft delete (`deleted_at`) on content tables; foreign keys with `CASCADE` / `SET NULL`; unique slugs.

## Roles (seeded)

Super Admin (everything) · Content Manager (pages, services, projects, blog, FAQs, team, testimonials,
clients, taxonomy, media, menus) · SEO Manager (SEO, redirects, copy edits) · Enquiry Manager (enquiries).
Permissions are `module.action` rows — change them in `role_permissions`.

## Seed data

Only verified site content: 11 services in 3 categories (+ tags, features, benefits, FAQs), 6 projects (built-in illustrations), Home + Our Work
pages with section texts and SEO, header/footer menus, contact & social settings, Organization/WebSite
JSON-LD. No fake clients, reviews, numbers or team members.

## Later changes

Add numbered `.sql` files in `migrations/` and import them in order (or `php database/migrate.php`).


## Migrations (existing databases)
`003_admin_cms.sql` (admin CMS) → `004_multipage_site.sql` (multi-page content: services, pages, menus, footer, FAQs) → `005_performance_indexes.sql` (anti-spam index) → `006_refine_page_sections.sql`, `007_about_dedup.sql`, `008_about_hero_heading.sql` (unique About / Why / Process headings) → `009_content_seo.sql` (rewritten content, service FAQs, meta titles/descriptions, legacy link clean-up). Run `php database/migrate.php` or import them in order in phpMyAdmin. Fresh installs only need `schema.sql` + `seed.sql`.
