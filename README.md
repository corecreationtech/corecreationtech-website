# CoreCreationTech — website + admin CMS

You manage this PHP + MySQL website from one admin panel at `/admin`. Every public page is rendered on the server from the database, with clean URLs, so content changes need no code edits.

| Folder | What it is |
|---|---|
| `index.php` | public website router (all clean URLs) |
| `app/Views/` | page templates, header, footer, sections |
| `app/includes/` | **SEO** (`seo.php`), **structured data** (`schema.php`), breadcrumbs |
| `app/Core`, `app/Services` | database, auth, CSRF, validation, uploads, mail, enquiries |
| `admin/` | admin panel (`admin/lib/` = screens) |
| `api/v1/` | JSON API (public content + signed-in admin) |
| `database/` | `schema.sql`, `seed.sql`, `migrations/` |
| `uploads/` | files uploaded in the Media Library (scripts are blocked) |
| `storage/` | logs, backups, page cache (blocked from the web) |
| `tests/` | automated tests (blocked from the web) |

Requirements: PHP 8.1+ with `pdo_mysql`, `gd`, `sodium`, `fileinfo`, `zlib`, `curl`, plus `mbstring` (recommended). MySQL 5.7+ or MariaDB 10.3+. Apache or LiteSpeed with `mod_rewrite` (Hostinger and cPanel both work).

---

## 1. Install (fresh)

1. Upload everything to `public_html/` (or a sub-folder — sub-folders work too).
2. **Database:** in hPanel/cPanel create a database and a user. Then in phpMyAdmin, select the database and **Import** `database/schema.sql`, then `database/seed.sql`. The files contain no `CREATE DATABASE` or `USE` statements, so they work on shared hosting.
3. **Config:** copy `app/config/config.example.php` to `app/config/config.php` and fill in:
   - `db.*` — database name, user and password
   - `app.url` — e.g. `https://corecreationtech.com/`
   - `app.install_key` — 48+ random characters, e.g. `php -r "echo bin2hex(random_bytes(24));"`; keep it secret.
     The install key also encrypts the SMTP password saved in Admin → Email Settings. If you change it on a site where SMTP was already saved, re-enter the SMTP password there.
     (Or put the old key in `app.install_key_previous`: the saved SMTP password is then re-encrypted with the new key automatically the next time mail settings are read. Empty it afterwards.)
   - `app.env` — `development` on WAMP/local copies (every page is `noindex`, robots.txt blocks everything, URLs use the local address); `production` on the live site (URLs use Settings → SEO → canonical domain).
   - `mail.*` — a fallback for when SMTP is not set in the admin

   On the live server `app.env` must be `production`. SMTP details are entered in **Admin → Email Settings** (the password is stored encrypted), so leave `mail.smtp_user` and `mail.smtp_pass` empty in the file.
4. **Permissions:** folders `755`, files `644`. `uploads/` and `storage/` must be writable by PHP (`755`, or `775` if your host needs it). `app/config/config.php` can be `640`.
5. **First admin:** open `/admin`. Enter the install key, then create the Super Admin account.
6. In the admin, open **Settings**:
   - General
   - Contact (city/address — used for local SEO and schema)
   - Social
   - SEO, including the canonical domain, e.g. `https://corecreationtech.com`

   Then open **Email Settings**. Gmail needs an App Password. Click **Send test email** to check it works.

## 2. Upgrade an existing installation

Back up first (Admin → Backup & Restore, or phpMyAdmin → Export). Then apply the new migrations:

- **Over SSH:** run `php database/migrate.php`.
- **In phpMyAdmin:** import the `.sql` files in `database/migrations/` that are newer than your install, in number order.

| Migration | What it adds |
|---|---|
| `003_admin_cms.sql` | admin CMS |
| `004_multipage_site.sql` | multi-page content |
| `005_performance_indexes.sql` | indexes |
| `006_refine_page_sections.sql` | unique section headings on About / Why / Process |
| `007_about_dedup.sql` | removes the repeated intro on About Us |
| `008_about_hero_heading.sql` | About Us banner heading |
| `009_content_seo.sql` | rewritten page and service text, service FAQs, meta titles and descriptions |
| `010_small_fixes.sql` | footer columns, demo projects unpublished, 10 blog articles, claims removed, FAQ intros, separate AI-crawler switches |

`002_import_legacy_json.php` imports the old JSON data once. Run it as a signed-in Super Admin, or from the CLI.

**Backup and migration steps (existing site, e.g. WAMP `cct-db`):**
1. phpMyAdmin → select `cct-db` → Export (keep the `.sql` file) and copy the `uploads/` folder.
2. Optional but recommended: import that backup into an empty test database and run the migration there first.
3. Run `php database/migrate.php` (or import `009_content_seo.sql`, then `010_small_fixes.sql`). Running it again is safe — finished migrations are skipped.
4. Check the footer, `/blogs`, `/work`, a service page, `/robots.txt`, `/llms.txt` and `/sitemap.xml`, then send a test email.

**Going live:** in the server's `app/config/config.php` set `app.env` to `production` and `app.url` to the real HTTPS address; set Settings → SEO → canonical domain to the same address. Development copies (`app.env` = `development`) are never indexed.

## 3. Everyday use (admin)

- **Pages / Homepage:** edit text, then add, reorder or hide sections. A new page goes live at `/its-slug` when published.
- **Services, Projects, Blogs:**
  - The SEO tab on each item sets the title, description, robots, social image and schema.
  - If you change a published URL, a 301 redirect is created automatically.
- **Navigation Menus / Footer:** link to pages and services by reference, so links never break.
- **Media Library:** fill in alt text for every image. Uploads also get a smaller WebP copy automatically.
- **SEO Overview:** **Run site check now** loads every public page and lists real issues: broken links, missing H1 or alt text, duplicate titles, and more.
- **AI Search Settings:** company overview, service areas and important URLs for `/llms.txt`, plus AI crawler permissions.
- **Settings → Advanced:**
  - Page cache (minutes; it is cleared automatically on every admin change).
  - Maintenance mode (visitors see a "back soon" page; signed-in admins still see the site).
- **Backup & Restore:** database backups go to `storage/backups`. Download them regularly. Copy `uploads/` separately with File Manager or FTP.

## 4. URLs

The site serves these URLs:

- `/`, `/about-us`, `/services`, `/services/{slug}`, `/services/category/{slug}`
- `/work`, `/work/{slug}`, `/why-choose-us`, `/our-process`
- `/blogs`, `/blogs/{slug}`, `/blogs/category/{slug}`, `/blogs/tag/{slug}`
- `/faqs`, `/contact-us`, `/privacy-policy`, `/terms-and-conditions`, `/{any-published-page}`

It also generates `/sitemap.xml`, `/robots.txt` and `/llms.txt` automatically. The old single-page addresses (`/index.html`, `/work.html`) redirect (301) to `/` and `/work`.

## 5. Deployment notes

- `.htaccess` (root) handles clean URLs and blocks the private folders (`app`, `storage`, `data`, `tests`, `admin/lib`, `database/*.sql`). It also enables gzip and browser caching. `uploads/.htaccess` stops any script from running.
- **HTTPS / preferred domain:** once SSL is active, set Settings → SEO → canonical domain to your `https://` domain. The site then redirects `http://` and other host names to it with a 301.
- **Local (WAMP/XAMPP):** works from a sub-folder, e.g. `http://localhost/cct-website/`. Point `db.*` at your local MySQL.
- **PHP built-in server (testing only):** `php -S 127.0.0.1:8899 index.php`. To use the SEO site check here, set `PHP_CLI_SERVER_WORKERS=4`.
- **Hosting:** the site runs on direct PHP hosting (Hostinger / cPanel). There is no separate static build; every page, `/sitemap.xml`, `/robots.txt` and `/llms.txt` comes from `index.php`.
- **Security:**
  - Keep `app/config/config.php` private.
  - Never commit it to a public repository.
  - Use a strong admin password.
  - Give staff the smallest role they need (Content Manager, SEO Manager, Enquiry Manager).

## 6. Tests

See `tests/README.md`. The suites are `admin_checkpoint_a.py`, `admin_checkpoint_b.py`, `site_part3.py` and `final_part4.py`. They run against a local copy with a test database and a local SMTP sink. Never run them against production.
