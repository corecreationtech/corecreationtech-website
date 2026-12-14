# CoreCreationTech — progress

## Part 1 — architecture, database, backend, security ✅ (approved)

### Done
- Normalized MySQL schema (43 tables, InnoDB, utf8mb4_unicode_ci, FKs, unique slugs, soft delete, timestamps) — `database/schema.sql`
- Seed with verified content only (4 services + tags, 6 projects, Home/Work pages + sections + SEO, menus, footer, settings, JSON-LD, 4 roles / 62 permissions) — `database/seed.sql`
- Migrations folder + runner (`database/migrate.php`) + JSON→MySQL import (`002_import_legacy_json.php`, idempotent)
- Backend core in `app/`: Config, Database (PDO, prepared statements, transactions), generic Repository (CRUD, validation, unique slugs, search, filters, sorting, pagination, ordering, status, soft delete/restore), Validator, Auth (hashing, sessions, timeout, rate limit, roles/permissions, password change, email reset with hashed one-time tokens, first-admin setup with install key), CSRF, Upload (real type check, re-encode, random names, media table), Activity log, Settings, JSON Response
- Services: ContentService (public content), EnquiryService (validate → DB → email), Mailer (SMTP/mail())
- JSON API v1 (`api/v1/`): public content/pages/enquiries; admin CRUD for 20 content types with per-permission checks
- Existing site wired to MySQL: `send.php`, `api/content.php`, existing admin screens (now with roles, notes, reset)
- Apache: `.htaccess` routing (`/api/v1/*`, `/work`), private folders blocked (`app/`, `storage/`, `data/`, `database/*.sql`)
- Hosting: direct PHP hosting only (Hostinger / cPanel); the old static build and its serverless functions were removed

### Architecture decisions
- Kept plain PHP + MySQL (no framework) for cPanel; one generic Repository driven by `app/config/resources.php` instead of 20 near-identical classes
- MySQL = single source of truth; JSON files are read only by the one-time migration
- Secrets only in `app/config/config.php` (never in DB / JS); `settings.is_public` decides what reaches the website
- Seed projects keep their built-in illustration in `projects.mock_html` (not editable from admin → safe to output)
- Removed: `api/lib.php`, `api/icons.php` (→ `app/config/icons.php`), `mail-config.php` + `db-config.php` (→ `app/config/config.php`), old `database.sql`

### Tests actually run (PHP 8 built-in server; SQLite stand-in — no MySQL server in the build environment)
- schema.sql + seed.sql imported into SQLite after a mechanical MySQL→SQLite translation: 43 tables, seed counts correct, 0 FK violations
- 60/60 backend checks: setup (install key, CSRF, password rule), login/email login, rate limit, protected pages/API/export, session cookie flags, CSRF on API, validation, mass-assignment guard, unique slugs, partial update, search/filter/sort/pagination, SQL-injection-style input, soft delete/restore, reorder, FK + cascade, unsafe URL rejection, image upload + fake image rejection, Enquiry Manager permissions, form → DB + email, rate limit, honeypot, XSS-escaped notes, CSV, password change, reset (hashed one-time token), logout, activity log
- JSON migration: imported admin (old password works), enquiry + services/notes, extra project; second run imports nothing
- Browser: home/work load services & projects from the DB; contact form → thank-you video, saved + emailed (to a local test mail server)

### Known issues / not verified
- **Not run on real MySQL/MariaDB** — import `schema.sql` + `seed.sql` once in phpMyAdmin and report any error
- `.htaccess` rules not tested (no Apache here) — after upload, check that `/app/config/config.php` and `/database/schema.sql` return 403
- Real Gmail sending not tested from here (no internet)
- `app/config/config.php` contains the real SMTP password → keep the zip/repo private
- Facebook URL still unknown (empty setting)

## Part 2 — Admin CMS ✅ (approved)

### Checkpoint A ✅
- **Database 003** (`migrations/003_admin_cms.sql`, `schema.sql` synced, 48 tables): page banner/content/CTA/parent, service banner/CTA, project objectives/challenges/solutions/outcomes + `project_items`, blog TOC/featured + related posts/services, media kind/caption, SEO twitter/breadcrumb/schema type, menu & footer internal links (`link_type` + `ref_id`), enquiry statuses New → Contacted → In progress → Follow-up → Converted → Closed / Rejected / Spam, UTM + referrer + source page, follow-up date. Old `won` → `converted`.
- **New admin shell** (`admin/index.php` + `admin/lib/`): collapsible sidebar with the 10 groups from the spec (remembers state), mobile drawer, global search (pages, services, projects, blogs, FAQs, team, testimonials, enquiries, media — permission-aware, press `/`), breadcrumbs, profile dropdown, View Website, toasts, confirm dialog, loading + empty states, light theme.
- **Generic CRUD engine** (config in `app/config/admin.php`): list with search, filters, sortable columns, pagination + rows per page, bulk publish / draft / delete / restore / delete permanently, one-click publish and featured toggles, drag-to-reorder (saved by AJAX with CSRF), duplicate (copies relations, saved as draft), Trash with restore, preview (admin-only, drafts too). Delete is blocked when an item is in use (e.g. category with services, page with children, system pages home/work).
- **Form engine**: tabs, text/slug (auto from name)/textarea with counters/select/relations/switch/date/icon picker, **rich-text editor** with server-side allow-list sanitizer (`app/Core/Html.php` — strips script, iframe, event handlers, `javascript:`), repeaters (features, benefits, process steps, tags — drag to reorder), multi-relations (technologies, industries, related services/projects/blogs, tags), FAQ picker (one FAQ → many pages/services/projects/blogs), project gallery with captions, CTA box, **media picker** (library modal with search, type filter, drag-drop multi-upload), **SEO tab** (meta title/description with counters, keyword, canonical, robots, OG + X fields, OG image, breadcrumb title, schema type + custom JSON validated) with live Google + social preview. Validation errors keep the typed input and jump to the tab with the error.
- **Modules working now**: Pages, Services, Service Categories, Projects, Project Categories, Blogs (auto reading time, auto table of contents + heading anchors, auto publish date), Blog Categories, Tags, Team, Testimonials, Clients & Partners, FAQs, Technologies, Industries, Redirects, Enquiries (new statuses, assignee, follow-up date, notes, UTM/referrer shown, CSV export with formula-injection guard), My account.
- **Dashboard** — real database numbers only: new / this month / converted / follow-ups due, published + draft counts per content type, media count, 30-day enquiry chart, status breakdown, recent enquiries, SEO completeness (published items with meta title + description), recently updated content, recent activity, quick actions.
- **Uploads** extended: images (JPG/PNG/WEBP/GIF), video (MP4/WEBM), audio (MP3/OGG/WAV/M4A), documents (PDF/DOCX/XLSX/PPTX/TXT/CSV); real-type check, blocked script extensions, size limits per type, replace, usage check before delete.
- Tests: `tools/t_p2a.py` — **67/67 passed** (all module screens render without PHP warnings, create/edit/validate/sanitize/toggle/duplicate/reorder/bulk/trash/restore/purge, blog TOC + reading time, FAQ multi-assign, search API, media upload + rejects `.php`, enquiry workflow, Content Manager permission limits, CSRF on AJAX, 401 when signed out). Playwright screenshots desktop + mobile, no console errors.

### Checkpoint B ✅
- **Homepage editor** (`?p=homepage`) + **page section builder** (`?p=page_sections&page=ID`, button on each page's Sections tab): drag to reorder, show/hide, edit, duplicate, delete (core homepage sections can only be hidden). Homepage types: hero (buttons, robot video, poster, greeting audio from the media library), about (cards + fact band), services, featured projects, why, process, technologies, industries, testimonials, blogs, FAQs, contact. Reusable page types (13): rich text, image + text, features, benefits, statistics, process steps, FAQs, testimonials, gallery, video (file or YouTube), CTA, related services, related projects. Links/files validated (no `javascript:`, only site files).
- **Media library** (`?p=media`): grid, search, type filter, drag-drop multi-upload, alt/title/caption, replace file (same item everywhere), copy link, "used on" list, delete blocked while in use, "Delete unused files".
- **Navigation menus** + **Footer**: links point to a Page / Service / Service category / Project / Blog by reference (URL stays correct when a slug changes) or a custom link; dropdown children, new-tab, show/hide, drag order. Footer columns: links / text / contact / social (contact + social come from Settings).
- **Settings** tabs: General (name, logo, favicon, header button, footer text), Contact, Social, SEO defaults, Advanced (maintenance flag, cache, backups to keep). **Email settings**: notification address, sender, SMTP — password encrypted with libsodium (key derived from `install_key` in config.php, never stored in the DB), never shown again; "Send test email". `Mailer` uses DB SMTP when set, otherwise config.php.
- **Users** (create/edit/disable/delete, can't delete/demote yourself, always ≥1 active Super Admin, only Super Admin can make Super Admins) + **Roles & permissions** matrix + add role.
- **Activity logs** screen with user / action / area / date filters.
- **Backup & restore**: JSON backup (`.json.gz`, all tables except login attempts / reset tokens) in `storage/backups` (blocked from the web), list, download, delete, auto-rotation. Restore = Super Admin only + password + type RESTORE; file is validated (format, SHA-256 checksum, known tables/columns, has active admins); a safety backup is made first; runs in one transaction. Uploaded files are not included (documented on the screen). If the folder isn't writable the screen says so instead of showing broken buttons.
- **SEO & AEO**: overview (complete-SEO %, images without alt, duplicate titles, issues), Page SEO table with issue filters, organization **schema** (only owner-entered facts, live JSON-LD preview), **sitemap & robots** settings with previews, **AI search** settings (llms.txt summary, allow/block GPTBot, Google-Extended, ClaudeBot, PerplexityBot) with preview. Live `/sitemap.xml`, `/robots.txt`, `/llms.txt` generation comes with the new public URLs (Part 3).
- **Source tracking**: the public form now sends source page, external referrer and first-touch UTM values; stored on the enquiry and shown in the admin.
- Database: new settings rows for schema / sitemap / robots in `seed.sql` + `003_admin_cms.sql`.
- Tests: `tests/admin_checkpoint_a.py` **66/66** + `tests/admin_checkpoint_b.py` **59/59** passed (fresh SQLite DB, local SMTP sink). Playwright screenshots, no console errors.

### Modified / new files (Part 2)
`admin/index.php`, `admin/lib/{ui,crud,dashboard,screens,system,content,seo}.php`, `admin/admin.css`, `admin/admin.js`, `app/config/admin.php`, `app/config/resources.php`, `app/Core/{Html,Crypto,Upload,Validator}.php`, `app/Services/{Mailer,EnquiryService}.php`, `script.js`, `database/{schema,seed}.sql`, `database/migrations/003_admin_cms.sql`, `.htaccess`, `tests/*`.

### Known issues / not verified
- Still not run on real MySQL / Apache / real Gmail (no servers or internet in the build environment).
- Public website still shows the old single-page layout; menus/footer/homepage changes made in the admin appear on the site once Part 3 (dynamic multi-page frontend) is built.

## Part 3 — Fully dynamic multi-page website ✅ (approved)

### Done
- **Front controller** `index.php` renders every public URL server-side from the database (content is in the initial HTML, no JS needed for SEO content). Works in a sub-folder (WAMP) and on Hostinger; `.htaccess` sends non-file URLs to it. Routes: `/`, `/about-us`, `/services`, `/services/{slug}`, `/services/category/{slug}`, `/work`, `/work/{slug}`, `/why-choose-us`, `/our-process`, `/blogs` (+ `/blogs/category/{slug}`, `/blogs/tag/{slug}`, `?q=`, `?page=`), `/blogs/{slug}`, `/faqs`, `/contact-us`, `/privacy-policy`, `/terms-and-conditions`, `/{slug}` (any published CMS page). Real **404** status + custom page; admin **redirects** (301/302); `/index.html` and `/work.html` → 301 to the new URLs; `/sitemap.xml`, `/robots.txt`, `/llms.txt` generated from published content + SEO/AI settings; maintenance mode (503 for visitors, admins still see the site).
- **Reserved slugs** (`services`, `work`, `blogs`, `admin`, `api`, `uploads`, …) can't be used for new pages; system pages (home, work, services, blogs) can't be deleted.
- **Views** (`app/Views/`): `ui.php` (layout, header with admin-controlled menu + automatic **services mega menu** + dropdowns, mobile menu with sub-menus, footer from Footer Management + Settings, cards, breadcrumbs, FAQ accordion, CTA band, enquiry form), `sections.php` (renders every homepage + page-builder section type, hides empty ones), `pages.php` (one reusable template per page type), `feeds.php`.
- **Design kept**: same logo, colours, type, preloader, robot hero video + greeting audio, process robot, marquee, cards, animations (`style.css`, `script.js`, `robot-banner.*` unchanged). New components in `src/pages.css`; behaviour in `src/site.js` (hover/click/keyboard dropdowns, Escape, arrow keys, portfolio filter, TOC highlight, copy link). Reduced-motion respected.
- **Service pages** (one template): hero, breadcrumbs, H1, intro, features, benefits, technologies, industries, process (service steps or the global process), related projects, why choose us, service FAQs, related services, consultation form with that service pre-selected. New services published in the admin are live immediately.
- **Portfolio**: listing with category filters (works with and without JS), case-study pages (client, category, industry, date, technologies, overview, objectives / challenges / solutions / outcomes, features, gallery, services used, related projects) — empty parts are hidden.
- **Blog**: listing, category + tag filters, search, pagination (9/page), post page with author, published/updated dates, reading time, table of contents, tags, share buttons, related posts + services, FAQs. Drafts and future-dated posts are never public.
- **Forms**: home, contact page and every service page use the same 3-step form → existing `send.php` / EnquiryService (client + server validation, honeypot, 30 s duplicate guard, source page + UTM + referrer, email notification unchanged). Services in the form come from the database.
- **SEO-ready**: one H1 per page, semantic sections, breadcrumbs (+ BreadcrumbList), meta title/description/canonical/robots/OG/Twitter from each item's SEO tab with sensible fallbacks, Organization schema from Settings, Service / CreativeWork / BlogPosting / FAQPage JSON-LD, alt text on every image.
- **Content (migration `004_multipage_site.sql`, also in `seed.sql`)**: the 4 combined services were split into the 11 offerings already listed on the site (Website, E-Commerce, Mobile App, Custom Software, CRM, ERP, LMS, Digital Marketing, SEO & AEO, AI & Creative, WhatsApp Automation) — existing ids kept; new “AI & Automation” category; technologies named on the site; project categories; 6 FAQs taken only from statements already on the website; pages About / Why Choose Us / Our Process / FAQs / Contact / Privacy / Terms; header menu (Home · About Us · Services · Our Work · Blogs · Contact Us + Get a Quote); footer Explore + Services columns.

### Tests (fresh SQLite DB, PHP built-in server with `index.php` as router)
`tests/admin_checkpoint_a.py` 66/66 · `tests/admin_checkpoint_b.py` 59/59 · `tests/site_part3.py` **57/57** — every route (200, one H1, title, description, canonical), 404s, 301s, admin → site updates (publish/unpublish/delete, new service/page live without files, section hide/reorder, menu + settings changes), blog pagination/search/TOC, drafts protected, redirects, feeds, forms → admin, honeypot, maintenance, internal-link crawl with no broken links or missing assets, every image has alt. Migration 004 verified on a Part 2 database. Playwright screenshots desktop + mobile, no JS errors (external CDN fonts/GSAP are blocked in the test sandbox only).

### Please review / pending
- **Privacy Policy and Terms** are plain-language drafts describing what the site actually does — please have them checked before launch.
- **Project case studies** only have title + subtitle so far; add summary, objectives, challenges, solutions, verified outcomes, client name (with permission) and images in Admin → Projects.
- Team, testimonials, clients, industries and blog posts are empty until you add real ones (their sections stay hidden meanwhile).
- After upload run `php database/migrate.php` (or import `004_multipage_site.sql` in phpMyAdmin) on the existing database.
- Still not verified on real Apache/MySQL/Gmail (no servers in the build environment).

## Part 4 — SEO, AEO, GEO, performance, security & final testing ✅ (complete — awaiting approval)

### Checkpoint A ✅ (SEO / schema / sitemap / redirects / AEO / AI / local / SEO dashboard)
- **Dedicated files**: `app/includes/seo.php` (titles, descriptions, canonical, robots, OG, X cards), `app/includes/schema.php` (all JSON-LD), `app/includes/breadcrumbs.php` (visible trail + BreadcrumbList). Templates no longer build schema themselves.
- **Schema** (one `@graph`, de-duplicated by `@id`, only real data): ProfessionalService/LocalBusiness/Organization (from Settings + Schema Management; address/phone/socials only when entered, no ratings/hours/reviews invented), WebSite, WebPage / AboutPage / ContactPage / CollectionPage / SearchResultsPage, Service (+ included features), BreadcrumbList, BlogPosting (Article) with author Person, FAQPage (only FAQs visible on that page), Person (team section), ImageObject (real dimensions), VideoObject (only uploaded video + poster + real upload date), CreativeWork (projects), ItemList (services). Per-page schema type and custom JSON-LD from the SEO tab; custom JSON is validated (must have `@type`, no AggregateRating/Review/Rating, no script tags).
- **Technical SEO**: unique default titles/descriptions generated from real content when the SEO tab is empty; local titles where the city is set (“Website Development Company in Bhopal”, “SEO & AEO Services in Bhopal”, home “Website, App & Software Development Company in Bhopal”); self-referencing canonicals (tracking parameters dropped, pagination/category kept); robots index/noindex × follow/nofollow; error pages forced noindex; one URL per page — preferred domain + HTTPS 301 (from Settings → SEO → canonical domain, skipped on localhost), trailing slash and uppercase → 301; old `work.html` canonical removed from seed/004.
- **Sitemap** adds blog categories, accurate lastmod (homepage uses its section edits), excludes drafts, deleted, noindex, redirected and duplicate URLs. robots.txt notes it is not a security control (admin is protected by login).
- **Redirects**: changing a published slug (pages, services, projects, blogs, categories, tags) creates a 301 automatically; chains are collapsed (A→B→C becomes A→C), loops and self-redirects are refused, a live URL is never redirected away; homepage/admin/API can't be redirected.
- **AEO/GEO**: service pages answer “What is …?”, “What’s included in …?”, “How does … help your business?”, “How does the … process work?” with direct answers from the CMS; services comparison table (`/services#compare`); FAQs; author + published/updated dates on posts; consistent NAP from Settings.
- **AI Search Settings**: company overview, service areas, important public URLs, extra notes, crawler allow/deny; `/llms.txt` built from published services, pages, portfolio, latest posts, FAQs and contact (admin/API paths ignored, drafts excluded); admin shows the live file.
- **SEO dashboard**: “Run site check now” loads every public page over HTTP and reports status codes, missing title/description/H1, multiple H1, images without alt, canonical problems, invalid JSON-LD, H3-without-H2, sitemap inclusion, index/noindex, duplicate titles/descriptions and broken internal links, with snippet previews. No scores.
- Tests: admin A 66/66, admin B 59/59, site 57/57 (one test string fixed for HTML entities), site check run end-to-end (43 URLs, 0 broken links).

### Checkpoint B ✅ (performance, security, database, testing, deployment)
- **Performance**: visitor page cache in `storage/cache` (Settings → Advanced, default 10 min for new installs; key includes a version that every admin/API change bumps, so edits show instantly; admins and searches are never cached; `X-Cache` header); gzip + browser caching in `.htaccess` (versioned CSS/JS 1 year, media 30 days); uploads get a WebP copy and pages use `<picture>` with real width/height (no layout shift); header/footer logos now use 600 px WebP/PNG versions (≈25 KB instead of 117 KB) with explicit size; robot poster WebP added; LCP images `fetchpriority="high"`, others lazy. Robot video, animations and audio unchanged (verified in Chromium: video loads via blob under the new CSP, preloader completes, no console errors).
- **Database**: index for the contact-form anti-spam query (`005_performance_indexes.sql` + schema). Existing indexes reviewed (slugs unique; status/sort, FK and lookup indexes present). Fresh import tested; 001→004 upgrade tested earlier; `migrate.php` tolerates migrations that record themselves; no CREATE DATABASE/USE.
- **Security** (verified by tests): CSP on public pages (only the one inline script allowed by hash, CDN + fonts + YouTube-nocookie whitelisted), nosniff, frame, Referrer- and Permissions-Policy, HSTS on HTTPS; admin pages/actions/export/backups require login + role; admin API 401 without login; CSRF on every admin action and AJAX; prepared statements (SQL-injection probe harmless); output escaping (reflected XSS probe escaped); login lock after repeated failures; bcrypt hashes; SMTP password encrypted; private folders, config, logs, SQL, tests, admin/lib not served; uploads cannot run scripts (handler removal + deny + sandbox CSP); backups outside the web root, download via admin only, path traversal blocked; activity log is append-only from the UI.
- **Docs**: `README.md` (install, admin setup, DB import, upgrade/migrations, everyday use, URLs, deployment on Hostinger/cPanel/WAMP, HTTPS/domain, permissions, security), `database/README.md`, `tests/README.md`, `config.example.php` (no credentials).

## Part 5 — release clean-up, faster preloader, H1, content & SEO/AEO/GEO ✅ (complete — awaiting approval)
- **Release:** static/Netlify build removed (functions, `netlify.toml`, `package.json`, `admin/netlify.html`, `index.html`, `work.html`, `src/content.js`, `api/content.php`, static sitemap/robots/llms); Netlify Forms fallback removed from `script.js` (send.php only); logs, cache, old JSON logins/enquiries and an unused logo removed; `.gitignore` added; `config.php` set to production with SMTP left to Admin → Email Settings. 301s for `/index.html` and `/work.html` kept.
- **Preloader:** page shows when fonts are ready or after 500 ms (cap 1200 ms) instead of waiting for the 2.5 MB robot video; the video loads in the background (poster until ready), streams on data-saver / screens under 768 px; `robot-process.mp4` loads only within 600 px of its section; `robot-banner.js` deferred. Same look, counter and exit animation.
- **Headings:** hero H1 text is now "Smart Tech. Bold Growth." plus a hidden keyword line (editable: Homepage → Hero → Hidden H1 text); pixel-identical by screenshot at 1440/1024/390 px. Natural "What is / What are …?" questions, acronyms kept in sentences, one H1 and no skipped levels on every page (hidden H2s where cards followed the H1).
- **Content (009_content_seo):** unique headings/intros on Home, About, Why, Process and service pages; answer-first service descriptions with internal links; new features/benefits (none repeat the "why" cards); category intros; 5 general FAQs + 3–4 FAQs per service (service FAQs show on their service page; /faqs lists general FAQs; home keeps its six); meta titles/descriptions for every indexable page in `seo_meta`. Team-level wording only; no invented facts — see `BUSINESS-INFO-NEEDED.md`.
- **Technical:** Organization schema adds address/geo/opening hours/founding date/legal name/team size/knowsAbout/sameAs only when filled; no Person nodes anywhere (custom schema refuses them); Service areaServed = city + country; WebPage uses the full description; OG image fallback item → cover/banner → default; `/blogs` noindex and out of sitemap/llms while empty; new robots.txt and llms.txt; page cache keyed on path + `page`/`q` only, max 500 files.
- **Tests:** all four suites pass (66 + 59 + 57 + 49); migration path (old DB + 006–009) matches a fresh install and 009 is idempotent (checked on the SQLite stand-in — MySQL not available here).

## Part 6 — footer, portfolio clean-up, blog, final SEO/AEO/GEO and security ✅ (complete — awaiting approval)
- Footer rebuilt (4 columns, contact icons, Start a Project button); Why Choose Us + Our Process in Explore; Follow us column off.
- Demo projects removed from the seed and unpublished by 010 (only if untouched); empty /work is noindex and out of the sitemap/llms.
- 10 published blog articles with FAQs, categories, tags, related articles/services and SEO fields.
- Visible home H1; service FAQ subtitle; one llms summary; sitemap/llms filters; separate AI-crawler switches; development copies never indexed.
- 20–40% and other unsupported claims removed. New 48-char install key with automatic SMTP re-encryption.
- Tests: 66 + 59 + 57 + 49 pass; 009→010 upgrade and repeat run verified on SQLite. MySQL still to verify on WAMP (steps in CHANGELOG.md).
- Remaining: real projects, business facts (BUSINESS-INFO-NEEDED.md), MySQL check, set `app.env` = production on the live server.

## Final testing report (actually run — fresh SQLite DB, PHP 8 built-in server, Chromium via Playwright)
| Suite | Result |
|---|---|
| `tests/admin_checkpoint_a.py` — admin shell, CRUD, sanitizer, permissions | 66/66 |
| `tests/admin_checkpoint_b.py` — homepage/sections, media, menus, settings, email, users/roles, logs, backup/restore, SEO screens | 59/59 |
| `tests/site_part3.py` — all routes, admin→site, drafts, blog, forms, redirects, feeds, link crawl | 57/57 |
| `tests/final_part4.py` — metadata uniqueness, canonicals, JSON-LD graph & types, custom schema validation, noindex, auto-redirects (chains/loops), llms.txt, page cache, WebP, security probes | 49/49 |
| Admin “Run site check” (real crawl) | 43 URLs, 0 broken links; flags real duplicate descriptions in test data |
| Browser check (home, service, contact, blogs, work) | no JS/CSP errors; robot video plays |

## Limitations / before launch
- Not tested on real **MySQL/MariaDB, Apache/LiteSpeed or Gmail** (none available in the build environment): import the SQL once, check `/app/config/config.php` returns 403, send the test email.
- External CDNs (Google Fonts, GSAP) could not load in the sandbox; they load normally online.
- **Review** Privacy Policy and Terms drafts; add real case-study details, team, testimonials, industries, blog posts; set Settings → SEO → canonical domain once SSL is live; Google Search Console verification code when available.
- The site needs PHP hosting (Hostinger / cPanel).
- Schema helps search engines understand the site; it does not guarantee rich results, rankings or AI citations.
