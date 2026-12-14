# CHANGELOG — CoreCreationTech website

All changes below were made and tested in a copy of the project (PHP 8.3 built-in server + the SQLite
stand-in database used by `tests/`). MySQL/MariaDB was **not** available in the build environment —
see "Testing results" for the exact WAMP verification steps.

---

## Latest round — Project Detail Layout, 16:9 Framed Work Cards & Sunbeam Project (migration 014)

Verified against live WAMP PHP 8.2.26 + MySQL (`cct-db`).

| File | Change |
|---|---|
| `app/Views/pages.php` | Redesigned `view_project()` into a balanced two-column `.case-layout` (`case-cover` + full-width `case-overview` beside a sticky `.side-box` containing facts, technologies, clickable service chips, and live/enquiry CTAs) and removed the standalone single-card `"Services used"` grid; removed the redundant Address info band below the Contact Us form (keeping full office address in Footer, schema, and `llms.txt`) |
| `database/migrations/020_facebook_page.sql`, `database/seed.sql` | Added the official Facebook page (`https://www.facebook.com/share/1A4QjyRctv/?mibextid=wwXIfr`) to `social.facebook` |
| `database/migrations/019_public_email_info.sql`, `database/seed.sql` | Updated public display `contact.email`, `footer_sections`, and `schema_settings` from `corecreationtech@gmail.com` to `info@corecreationtech.com` |
| `app/Views/ui.php`, `style.css` | Added Facebook contact card support (`.c-fb`) in `contact_section()` matching WhatsApp/Email/Instagram cards; fixed `.field input[type="email"]` rounded ivory styling |
| `app/includes/schema.php`, `app/includes/seo.php`, `app/Views/feeds.php` | Added spaced/joined brand name variants (`Core Creation Tech`, `CoreCreation Tech`, `Core CreationTech`) to `Organization`/`WebSite` JSON-LD `alternateName`, `<meta name="keywords">`, and `/llms.txt` without adding hidden DOM text |
| `.env`, `.env.example`, `.gitignore`, `app/Core/Config.php`, `app/config/config.php` | Moved mail/SMTP credentials into private `.env` (`.htaccess` & `.gitignore` protected), switched to `noreply@corecreationtech.com` & `info@corecreationtech.com` on Hostinger (`smtp.hostinger.com:465`), and removed old Gmail credentials |
| `app/Services/Mailer.php`, `app/Services/EnquiryService.php` | Added `multipart/related` CID logo embedding (`assets/logo-sm.png`), styled admin lead email & visitor requirement confirmation email matching the black-and-white/cyan website theme, and auto-emailed user confirmations upon submission |
| `script.js`, `admin/lib/system.php`, `database/migrations/018_hostinger_mail.sql` | Added required `Email Address` field to enquiry form Step 1 for visitor confirmations, updated Admin Email hints for `.env`, and migrated `mail.*` settings to `info@` / `noreply@corecreationtech.com` |
| `assets/favicon.png`, `admin/lib/ui.php`, `database/migrations/017_favicon.sql` | Installed the custom CCT badge (`256×256` PNG) as `site.favicon` across public pages (cache-busted via `Site::asset()`) and `/admin` |
| `app/Views/ui.php` | Updated `proj_card()` so uploaded `16:9` project screenshots render inside a framed browser window (`.proj-win` / `.proj-frame`) beneath the card heading instead of full-bleed square cropping; added explicit newline support in `mask_title()`; updated `site_foot()` so street address (`contact.address`) displays in the footer contact list; cache-busted `site.favicon` fallback to `assets/favicon.png` |
| `app/Views/feeds.php` | Updated `llms.txt` key facts `Location` to show `contact.address` when configured |
| `database/migrations/016_office_location.sql` | New idempotent migration — sets studio office street address (`105, P. No. 32-33, Awantika Homes - Phase 1, Danish Kunj, Kolar Road, Bhopal, Madhya Pradesh 462047`) and postal code (`462047`) in `settings` |
| `script.js` | Disabled automatic scroll restoration on reloads without a hash (`history.scrollRestoration = 'manual'`) and locked initial `scrollY = 0` (`behavior: 'instant'`) across preloader removal until user input so the hero stays at top |
| `style.css` | Added `.proj-shot`, `.proj-win`, and `.proj-frame` (`16:9`) card showcase styling with light top-scrim readability while preserving hover flood and zoom transitions; formatted `#work .sec-head` / `#work .h-lg` so `"Built by our team, running / in the real world."` sits cleanly in two lines; kept `.hero-eyebrow` on one line on mobile (`<= 600px`); added `scrollbar-gutter: stable` and `overflow-anchor: none` and tuned `.hero` / `.hero-foot` / `--rbw` spacing (`min(46vw, 68vh, 660px)`, `scale(1.16)`) so the robot and copy frame cleanly without scrollbar shift or clipped CTAs; scaled `.brand-foot .brand-img` (`clamp(46px, 4.4vw, 60px)`) for laptop/desktop footers |
| `database/migrations/015_work_heading_two_lines.sql` | New idempotent migration — sets explicit two-line break (`Built by our team, running\nin the real world.`) on homepage `work` section heading |
| `src/pages.css` | Added `.case-layout`, `.case-main`, `.case-cover`, `.case-overview`, `.case-side`, and `.case-side-facts` responsive styles, and `.mm-sub[hidden] { display: none; }` so the mobile Services dropdown closes properly |
| `uploads/work/*.webp` | Added 8 bespoke `1200×675` (`16:9`) WebP project cover images matched to each portfolio item |
| `database/migrations/014_project_images_and_sunbeam.sql` | New idempotent migration — adds `Sunbeam International School` (`sunbeam-international-school`) as the 8th published project with SEO metadata, registers all 8 `uploads/work/*.webp` images in `media`, and attaches `cover_media_id` where unset or placeholder |
| `database/seed.sql` | Appended `014_project_images_and_sunbeam` project, media, and cover assignments for fresh installs |

---

## Previous round — Pricing USP Restoration, About Us UI/UX & Subpage Layout Alignment (migration 012)

Verified against live WAMP PHP 8.2.26 + MySQL (`cct-db`).

| File | Change |
|---|---|
| `admin/index.php`, `app/Core/Auth.php` | Added `Auth::resetWithInstallKey()` and an Install Key password-reset option on `/admin/?p=forgot` alongside email reset links |
| `app/Core/Crypto.php` | Added OpenSSL AES-256-GCM (`v2:`) fallback when PHP `sodium` extension is not loaded |
| `app/Services/EnquiryService.php` | Added optional post-save response flush callback before email delivery so enquiry submissions respond immediately after database persistence when `fastcgi_finish_request()` is available |
| `app/Services/Mailer.php` | Prevented unauthenticated SMTP connection attempts when `smtp_user`/`smtp_pass` are empty (avoiding 20+ second timeouts on WAMP), reduced SMTP socket timeout from 20s to 8s, and added a fast local port-25 probe before Windows `mail()` fallback |
| `app/Services/Site.php` | Added `Site::richHtml()` so root-relative internal `href`/`src` links inside CMS rich HTML resolve with `Site::$base` on subfolder installs (e.g. `/cct-website-final/why-choose-us`, `/cct-website-final/our-process`) |
| `send.php` | Flushes `{"ok":true}` via `fastcgi_finish_request()` right after saving the enquiry when supported |
| `app/Views/pages.php` | Widened `view_post()` to use standard `.wrap` (`1320px`) with 2-column hero + balanced `16:9` cover image and `mask_title(..., 'outline-dark')`; integrated `about-us` intro paragraph + contextual links into `page_hero()` right-side intro (removing isolated `narrow-wrap` section); applied `Site::richHtml()` to rich-text fields |
| `app/Views/sections.php` | Applied `Site::richHtml()` to `sec_why`, `sec_rich_text`, and `sec_image_text` rich-text bodies |
| `app/Views/ui.php` | Updated `mask_title()` so 2-word headings with `outline-dark` apply the site's Solid + Outline style to the second word; removed `post-wrap` width cap from compact `faq_list()` |
| `src/pages.css` | Removed `840px` `.post-wrap` and `76ch` `.legal-prose` container caps; matched Blog Detail & Legal typography (`Plus Jakarta Sans` + `Inter`) to Service Detail pages; styled `.hero-intro-note` on About Us without blue underlines; tightened `.prose-light` and `.page-hero + .faq-sec` vertical spacing; fixed mobile `.post-prose table` horizontal scroll |
| `database/migrations/012_pricing_usp_and_about_ui.sql` | New idempotent migration — restores the 20–40% lower pricing USP (comparable-scope wording, non-guaranteed) across homepage hero, homepage about & facts, homepage why section, About Us facts, Why Choose Us features/why, pricing FAQ, `site.description`, `seo.default_description`, and `ai.summary` (`llms.txt`) |
| `database/migrations/013_portfolio_projects.sql` | New idempotent migration — adds `Mobile Apps` category, `React Native` technology, and 7 published portfolio projects with external links, service/tech links, and SEO metadata |
| `database/seed.sql` | Appended `012_pricing_usp_and_about_ui` and `013_portfolio_projects` updates and `schema_migrations` markers for fresh installs |

---

## Previous round — content & SEO update (migration 009)

Verified by comparing the originally uploaded ZIP with the version delivered after that round
(both copies were available). There is no Git history, so nothing older is described.

| File | Purpose of the change |
|---|---|
| `.gitignore` | New — keeps `config.php`, logs, cache, backups and uploads out of source control |
| `.htaccess` | Netlify / static-file references removed; old `/index.html`, `/work.html` routes kept as 301s |
| `BUSINESS-INFO-NEEDED.md` | New — real business facts the site still needs from the owner |
| `PROGRESS.md`, `README.md`, `database/README.md` | Netlify removed from docs; migrations 006–009 documented |
| `admin/lib/content.php` | Hero section got a (now removed) hidden-H1 field |
| `admin/lib/seo.php` | Schema / AI settings fields for optional business facts |
| `admin/netlify.html`, `api/content.php`, `src/content.js`, `netlify/`, `netlify.toml`, `package.json`, `index.html`, `work.html`, static `sitemap.xml` / `robots.txt` / `llms.txt` | Removed — Netlify-only static build |
| `assets/logo-original.png`, `data/admin.json`, `data/enquiries.json`, `cct-website/` (empty folder) | Removed — unused / private runtime data |
| `app/Services/Site.php` | `generalFaqs()`; reserved slug list cleaned |
| `app/Views/feeds.php` | robots.txt, llms.txt and sitemap rebuilt (empty blog excluded) |
| `app/Views/pages.php` | Natural "What is / What are" headings, acronym-safe service names, hidden H2s for heading order, empty-blog noindex |
| `app/Views/sections.php` | Hero H1 spacing; no Person schema from the team section |
| `app/Views/ui.php` | `defer` on robot-banner.js; hidden H2 on compact contact form |
| `app/config/config.php` | `production` env; SMTP credentials removed from the file |
| `app/includes/schema.php` | Organization facts only when filled; no Person nodes; full WebPage description; Service areaServed |
| `app/includes/seo.php` | Full description for JSON-LD; OG image fallback; forced robots |
| `database/migrations/009_content_seo.sql` | New — rewritten content, service FAQs, meta titles/descriptions |
| `database/schema.sql`, `database/seed.sql` | 006–009 folded into fresh installs |
| `index.php` | Page cache key (path + `page`/`q`), 500-file cap; Netlify comment removed |
| `script.js` | Faster preloader; background robot video; lazy process video; Netlify form fallback removed |
| `tests/site_part3.py` | Expected service-page heading updated |

---

## Latest round — Blog & Legal Pages UI/UX Redesign (migration 011)

Verified against live WAMP PHP 8.2.26 + MySQL 9.1.0 (`cct-db`) and PHP 8.2 built-in server.

| File | Change |
|---|---|
| `app/Views/ui.php` | Added `arrow_diag()`; redesigned `post_card()` with single clickable `.pc-link` wrapping the 16:9 image, uppercase category, title, excerpt, and bottom-aligned "Read More" + diagonal arrow (no dates, reading time, author, or share/bookmark buttons); added compact centered FAQ mode to `faq_list()` |
| `app/Views/pages.php` | Redesigned `view_post()` (compact header, centered 840px layout, featured image below title, extracted Quick Answer box, no TOC sidebar/dates/reading time/share buttons, compact FAQs, enquiry CTA, category/tag-aware Related Articles, Back to Blogs link); added shared `view_legal()` template using `page_hero()` and readable `.legal-prose` for Privacy Policy and Terms & Conditions |
| `src/pages.css` | Added minimal monochrome blog card, listing grid (3/2/1 columns), blog detail, Quick Answer, Back to Blogs, and shared legal-page styling with reduced spacing and subtle hover states |
| `uploads/blog/*.webp` | Generated and optimized 10 unique 1200×675 WebP monochrome technology visuals stored locally (18–86 KB each) |
| `database/migrations/011_blog_legal_ui.sql` | New idempotent migration — removes `Blogs` from header navigation (`menu_items`) while keeping it in footer `Explore`, registers the 10 blog images in `media`, and links `blog_posts.cover_media_id` by slug only when `NULL` |
| `database/seed.sql` | Updated fresh install seed to match `011_blog_legal_ui` (header `Blogs` removed, 10 blog `media` records + `cover_media_id` associations + `schema_migrations` marker) |
| `tests/site_part3.py` | Updated header nav and blog detail assertions to match the redesigned layout and header menu |

### Blog & Legal UI/UX & Media highlights
- **Blog cards**: White surface, `1px` subtle border, `10px` radius, `16:9` monochrome WebP image (`width="1200" height="675"`), uppercase category label, readable title, excerpt, bottom-aligned `Read More ↗`, single semantic `<a>` making the entire card clickable with keyboard focus and no nested links.
- **Blog detail**: Compact breadcrumbs, category, `30–42px` H1, featured image below heading, Quick Answer box, centered `840px` prose without TOC sidebar, compact FAQs (`FAQPage` schema), black-and-white enquiry CTA, up to 3 related cards (curated `blog_related` or auto-matched by category/tags), and `Back to Blogs` link. Visible dates and reading time removed across all public blog views while preserved in JSON-LD `BlogPosting` and Open Graph metadata.
- **Navigation**: `Blogs` removed from desktop and mobile header navigation via `menu_items`; remains active in footer `Explore`.
- **Legal pages**: `Privacy Policy` and `Terms & Conditions` share `view_legal()` with `page_hero()` breadcrumbs/alignment, `30–42px` H1, compact vertical spacing, and `76ch` readable prose width while preserving all CMS-editable content.

---

## Previous round — footer, portfolio, blog, SEO/AEO/GEO, security (migration 010)

| File | Change |
|---|---|
| `CHANGELOG.md` | New — this file |
| `README.md` | 48-char install key + SMTP re-encryption note; `app.env` development/production; migration 010; deployment & backup steps |
| `PROGRESS.md` | Part 6 summary and remaining actions |
| `BUSINESS-INFO-NEEDED.md` | Portfolio and "reply within 24 hours" items updated |
| `admin/lib/content.php` | Hidden-H1 field removed from the hero section (the H1 is now visible) |
| `admin/lib/seo.php` | Nine independent AI-crawler switches (search / user-triggered / training); unset switch shown as allowed |
| `admin/lib/system.php` | FAQ intro settings (home + service template); SMTP password re-encrypted after a key change |
| `app/Core/Crypto.php` | Decrypts with `install_key_previous` as fallback; `rekey()` re-encrypts with the new key |
| `app/Core/helpers.php` | `is_dev()` — anything but `production` is a development copy |
| `app/Services/Mailer.php` | One-time silent SMTP re-encryption after an install-key change |
| `app/Services/Site.php` | Development copies use their own address for canonical/OG/schema/sitemap URLs |
| `app/Views/feeds.php` | One llms.txt summary; sitemap/llms filtered for noindex, non-canonical, redirected, empty /work and /blogs, home & services SEO settings; per-bot AI rules; dev copies blocked |
| `app/Views/pages.php` | Empty-portfolio state + noindex; service FAQ subtitle; blog listing hidden H2; category meta descriptions |
| `app/Views/sections.php` | Visible service line is the H1; tagline becomes a paragraph; hidden keyword text removed |
| `app/Views/ui.php` | Footer rebuilt (4 columns, contact icons, CTA button, location moved); FAQ intro parameter; image-free blog cards; word-safe excerpts |
| `app/config/config.example.php` | Recommended key length 48+ |
| `app/config/config.php` | New 48-char key (old key kept as `install_key_previous`), WAMP `development` settings, `cct-db` / `root` / empty password |
| `app/includes/seo.php` | Development copies forced to `noindex, nofollow` |
| `index.php` | `X-Robots-Tag` on development copies; no canonical-domain redirect there |
| `src/pages.css` | Footer layout/contact/CTA/responsive rules; image-free blog cards; blog-card meta fix; mobile table scrolling; empty-state links |
| `database/migrations/010_small_fixes.sql` | New — all content changes below (idempotent) |
| `database/seed.sql` | Demo projects removed; 010 block appended; ends with the 010 marker |
| `tests/helpers.py` | Loads the portfolio test fixture into the test DB |
| `tests/fixtures/portfolio_fixture.sql` | New — the six illustrative projects, for tests only |
| `tests/README.md` | Fixture explained |

### Footer improvements
- "Follow us" column switched off (footer_sections, not deleted); Instagram / WhatsApp / email icons stay under the logo.
- Columns: company · Explore · Services · Contact (balanced 4-column desktop, 2-column tablet, stacked mobile).
- Explore order: About Us, Why Choose Us, Our Process, Services, Our Work, Blogs, FAQs, Contact Us (footer_links, `link_type = page` for the two new links — editable in Footer Management).
- Contact: WhatsApp icon + number (no "WhatsApp ·" prefix, never splits), envelope + email (wraps safely), map pin + "Bhopal, Madhya Pradesh, India" (from Settings → Contact; moved out of the brand column), white "Start a Project" button with arrow, accessible labels, visible focus.
- Tagline removed from the footer text (the logo already shows it); less top padding; legal links kept; extra bottom space on phones so the floating WhatsApp button never covers them.
- Checked at 320, 390, 768, 1024, 1440, 1920 px — no horizontal scroll.

### Removed demo projects
The six seeded projects used built-in mock illustrations with no cover image, description, summary or
client details: `ekara-biotech`, `shadivyaha`, `engagementmedia`, `dr-parth-suryavanshi`, `sr-longitude`,
`school-coaching-erp-lms-suite`. They are removed from `seed.sql`; migration 010 sets them to **draft**
(never deletes) and only if they are still untouched (no cover, no description, no summary, mock illustration).
Any project you created or edited stays published (tested). With no published projects the homepage hides
the featured-work section, `/work` shows a short empty state and is `noindex, follow` and out of the sitemap
and llms.txt; publishing a real project reverses this automatically. The ERP service link to a demo project
and the FAQ "Can I see projects you have built?" (now draft) were updated.

### Added blog articles (all published, company as author, no images)
1. How Much Does Website Development Cost in India? Key Pricing Factors
2. Static vs Dynamic Websites: Which Is Better for Your Business?
3. How to Choose the Right Website Development Company
4. SEO vs AEO vs GEO: Understanding Modern Search Visibility
5. CRM vs ERP: Which Software Does Your Business Need?
6. Custom Software vs Ready-Made Software: A Business Guide
7. E-Commerce Website Development: A Complete Business Guide
8. How WhatsApp Automation Helps Businesses Manage Customer Enquiries
9. Why Website Speed, Security and Mobile Responsiveness Matter
10. How AI and Business Automation Can Improve Everyday Operations

Each: quick answer first, H2/H3 hierarchy with table of contents, tables where useful, internal service
links, related articles and related services, 3–4 FAQs (FAQPage schema from the visible FAQs), category and
tags, reading time, unique meta title/description, BlogPosting schema (author/publisher = organization, no
image property because there are no images). Article body 700–911 words plus visible FAQs; no prices, no
statistics, no guarantees. Two factual claims link to primary sources (Google web.dev Core Web Vitals
thresholds; WhatsApp Business Messaging Policy). None were held back as drafts.

### Database migration details
`010_small_fixes.sql` — MySQL/MariaDB, run after 009, idempotent (tested by running it twice), no
TRUNCATE/DROP/unrestricted DELETE. Every text change is guarded by the old value, so text you edited in the
admin is not overwritten (tested with edited FAQ, footer text and project). Ends with
`INSERT IGNORE INTO schema_migrations ... ('010_small_fixes')`; the same line ends `seed.sql`.
An upgraded database (old seed + 010) matches a fresh install on pages, sections, services, FAQs, settings,
footer, blog posts and SEO fields (tested on SQLite).

### SEO improvements
- Home H1 is now visible: "Website, App & Software Development in Bhopal" (the tagline stays as the large visual line). Hidden sr-only keyword text removed.
- Sitemap: only published, indexable, canonical, non-redirected URLs; respects home/services SEO tabs, global noindex, custom canonicals; empty /work and /blogs excluded; 10 articles + 4 blog categories added.
- `app.env = development` → every page `noindex, nofollow`, `X-Robots-Tag`, robots.txt `Disallow: /`, local URLs. `production` → canonical domain everywhere.
- Unique meta on all 45 checked URLs (see table); blog category pages now use their own descriptions.

### AEO improvements
- Service FAQ blocks use "Quick answers about {service} — what's included, ownership and support after launch. Still unsure? Ask us." (setting `faq.service_intro`); home keeps its text (`faq.home_intro`).
- One service-specific ownership or support FAQ added to CRM, ERP, LMS, Digital Marketing, SEO & AEO, AI & Creative and WhatsApp Automation so the subtitle matches what is shown (Digital Marketing and AI & Creative cover support, not ownership — no ownership claim exists for them).
- 37 article FAQs; FAQPage schema only from FAQs visible on the page.

### GEO improvements
- llms.txt prints exactly one summary (AI overview, else site description) and applies the sitemap filters to services, projects, articles, FAQs and the important-URL list.
- AI crawlers: separate switches for OAI-SearchBot, Claude-SearchBot, PerplexityBot (search), ChatGPT-User, Claude-User, Perplexity-User (user requests) and GPTBot, ClaudeBot, Google-Extended (training). Existing values copied, so nothing changed for the live robots.txt. Admin notes that ChatGPT-User and Perplexity-User may not follow robots.txt (per OpenAI and Perplexity docs).
- Unsupported claims removed: "20–40% lower cost" (hero, about facts, FAQ, site/SEO descriptions), "first hundred leads", "bloated agency overheads".

### Security changes
- New 48-character install key (`bin2hex(random_bytes(24))`, generated once, not printed). The old key is kept as `install_key_previous`; the saved SMTP password is re-encrypted with the new key automatically the next time mail settings are read (tested). Remove `install_key_previous` after one successful email.
- Reviewed: bcrypt/argon passwords, CSRF on all admin posts, prepared statements, `e()` escaping, image re-encoding + upload script blocking, HttpOnly + SameSite=Strict sessions with ID regeneration, login rate limit, role checks, blocked private folders. No other genuine issues found; no other changes made.

### Performance improvements
- Kept: preloader no longer waits for the robot video, lazy process video, deferred scripts, WebP, width/height on images, page cache (cleared on every admin save).
- Local lab measurement (Chrome via Playwright, local PHP server — **not** Lighthouse, not field data): LCP 0.15–1.32 s, CLS ≤ 0.008 on home, service, blog list, article, contact and work pages at 390 and 1440 px; no horizontal scroll; no JS errors apart from external CDNs blocked in the sandbox. INP was not measured.

### Testing results
- Fresh DB (`tests/sqlite_import.py`), PHP built-in server, separate test config, SMTP sink:
  `admin_checkpoint_a` 66/66 · `admin_checkpoint_b` 59/59 · `site_part3` 57/57 (after the 30 s wait) · `final_part4` 49/49.
- Upgrade test: previous-round DB + admin edits + 010 ×2 → demo projects drafted, admin records kept, result equals fresh install.
- Heading audit on 26 page types: one H1 each, no skipped levels. Footer at 6 widths. Before/after screenshots in `screenshots.zip`.
- **Not run here:** MySQL/MariaDB (unavailable). Run on WAMP:
  1. phpMyAdmin → Export `cct-db` (backup).
  2. Create an empty test database `cct-test`, import the backup into it.
  3. Point a copy of `config.php` at `cct-test`, run `php database/migrate.php` twice — the second run must apply nothing.
  4. Open the site: check the footer, /blogs, a service page FAQ subtitle, /work, /robots.txt, /llms.txt, /sitemap.xml.
  5. In the admin: edit/publish/unpublish a blog post and add a project with an image; check the page updates.
  6. Then repeat steps 3–4 on `cct-db`.

### Remaining business information required
See `BUSINESS-INFO-NEEDED.md` — real projects, prices/timelines for FAQs, opening hours, street address,
founding year, team size/experience, social profiles, Search Console codes, and confirmation of the
"We reply within 24 hours" line.

### Deployment
1. Back up the database (phpMyAdmin → Export) and the `uploads/` folder.
2. Upload the files except `app/config/config.php` (keep the server's own file) — or edit the server's
   file: set `app.env` to `production`, `app.url` to your real HTTPS address, keep its DB values, add the new
   `install_key` and put the server's current key into `install_key_previous`.
3. Run `php database/migrate.php` (or import `009_content_seo.sql` then `010_small_fixes.sql` in phpMyAdmin).
4. Admin → Settings → Advanced: the cache clears on save; check Settings → SEO → canonical domain.
5. Send a test email (Admin → Email Settings). If it fails, re-enter the SMTP password.

---

## Latest round — blog & legal pages UI/UX redesign (migration 011)

| File | Change |
|---|---|
| `app/Views/ui.php` | Added `arrow_diag()`, redesigned `post_card()` as a single clickable `.pc-link` card (16:9 image, uppercase category, title, description, bottom-aligned `Read More ↗`), removed visible dates/reading time/author labels, added compact centered mode to `faq_list()` |
| `app/Views/pages.php` | Added shared `view_legal()` template using `page_hero()` + `.legal-prose` for Privacy Policy & Terms & Conditions; redesigned `view_post()` (removed left TOC sidebar, dates, reading time, and share buttons; added centered 840px layout, featured image below H1, extracted `.quick-answer` box, compact FAQs, enquiry CTA, 3-card Related Blogs with category/tag auto-fallback, and `Back to Blogs` link); added `.blog-list-sec` class on `view_blogs()` |
| `src/pages.css` | Styled 3/2/1-column blog card grid, 10px rounded white cards with thin border and subtle hover lift, centered 840px blog detail typography, Quick Answer box, compact FAQs, Back to Blogs link, and shared `.legal-page` / `.legal-prose` styles |
| `uploads/blog/*.webp` | Added 10 locally stored, optimized 1200×675 WebP monochrome 3D technology visuals (`18–84 KB` each) with descriptive `alt_text` |
| `database/migrations/011_blog_legal_ui.sql` | New idempotent MySQL migration — removes `Blogs` from header navigation while keeping it active in footer Explore, registers the 10 WebP visuals in `media`, and links `cover_media_id` on all 10 blog posts by slug (only when `NULL`) |
| `database/seed.sql` | Removed `Blogs` from seeded header menu items; folded `011_blog_legal_ui` into fresh installs |
| `tests/site_part3.py` | Updated header navigation and blog detail assertions to match removed header `Blogs` link, TOC, reading time, and share buttons |

### Blog & legal UI/UX improvements
- **Blog cards (listing, category, tag, related):** Entire card wrapped in a single semantic `<a class="pc-link">` (no nested anchors, full keyboard focus and pointer hover). Consistent 16:9 image aspect ratio, uniform card heights, bottom-aligned `Read More` with diagonal arrow, zero visible dates/reading times/share/bookmark icons.
- **Blog detail pages:** Compact breadcrumb & header with appropriately sized H1 (`28–42px`), 16:9 featured image aligned to the 840px column, dedicated Quick Answer callout, clean typography (`16–17.5px`, `1.72` line-height), compact FAQ accordion with `FAQPage` schema, black-and-white enquiry CTA, up to 3 Related Articles (curated or auto-matched by category/tags), and `Back to Blogs` link.
- **Navigation:** `Blogs` removed from desktop and mobile header navigation via `menu_items`, retained in footer Explore (`footer_links`).
- **Legal pages:** Privacy Policy and Terms & Conditions share `view_legal()`, using `page_hero()` so breadcrumbs and header match the rest of the website with `30–42px` H1 and readable `76ch` `.legal-prose`.
- **SEO / AEO / GEO preserved:** `BlogPosting` schema now includes `ImageObject` (`1200×675`), `og:image` / `twitter:image` reference each post's local WebP image, `datePublished` / `dateModified` remain in JSON-LD and OG meta while hidden from public UI.

### Verification results (PHP 8.2.26 + MySQL `cct-db` + WAMP Apache)
- Migration `011_blog_legal_ui.sql` applied cleanly via `php database/migrate.php` and re-executed for idempotency verification (10 published posts, 10 linked `media` rows, 0 header `Blogs` items, 1 active footer Explore `Blogs` link).
- `verify_mysql_site.php`: 17/17 checks passed across `/`, `/blogs`, `/blogs?page=2`, `/blogs/category/websites`, `/blogs/tag/seo`, all 10 `/blogs/<slug>` detail pages, `/privacy-policy`, `/terms-and-conditions`, `/sitemap.xml`, `/robots.txt`, `/llms.txt`, with zero PHP warnings/errors.
- WAMP Apache `http://localhost/cct-website-final/` returned `HTTP/1.1 200 OK` on `/blogs`, `/blogs/website-development-cost-india-pricing-factors`, `/privacy-policy`, and `/terms-and-conditions`.
- `Upload::image()` + WebP companion creation + `Repository::for('blog_posts')` CRUD verified on PHP 8.2 + MySQL `cct-db` (test artifacts cleaned up).
- **Not run here:** Automated Chrome DevTools browser screenshots (`chrome_devtools` could not connect because Chrome remote debugging was not active in the environment) and Python `tests/*.py` suite (`python.exe` blocked in sandbox).

### Localhost MySQL update instructions
1. Back up `cct-db` in phpMyAdmin (Export).
2. Run `C:\wamp64\bin\php\php8.2.26\php.exe database/migrate.php` from the project root (or import `database/migrations/011_blog_legal_ui.sql` in phpMyAdmin targeting `cct-db`).
3. Clear `storage/cache/*.html` if page caching is enabled (or save any setting in Admin to bump `.version`).
4. Hard-refresh the browser (`Ctrl+F5`) on `/blogs`, `/blogs/<slug>`, `/privacy-policy`, and `/terms-and-conditions`.

---

## SEO before / after (captured from the previous and current versions on fresh test databases)

"Robots now" shows the robots meta of the updated page. Values are the rendered `<title>`,
`<meta name="description">` and first `<h1>` text.

| Page URL | Previous meta title | Updated meta title | Previous meta description | Updated meta description | Previous H1 | Updated H1 | Robots now | Reason |
|---|---|---|---|---|---|---|---|---|
| `/` | Website, App & Software Company in Bhopal \| CoreCreationTech | Website, App & Software Company in Bhopal \| CoreCreationTech | Bhopal team of IT engineers building websites, online stores, mobile apps, CRM/ERP software and SEO & ads for businesses across India. Free consultation. | Bhopal team of IT engineers building websites, online stores, mobile apps, CRM/ERP software and SEO & ads for businesses across India. Free consultation. | Smart Tech. Bold Growth. Website, App & Software Development Company in Bhopal | Website, App & Software Development in Bhopal | index, follow | H1 is now the visible service line (hidden sr-only keyword text removed) |
| `/about-us` | About Us — IT Engineers in Bhopal \| CoreCreationTech | About Us — IT Engineers in Bhopal \| CoreCreationTech | Meet CoreCreationTech: experienced IT engineers in Bhopal who work at established software companies and take on website, app and software projects directly. | Meet CoreCreationTech: experienced IT engineers in Bhopal who work at established software companies and take on website, app and software projects directly. | Engineers who build like it's our own. | Engineers who build like it's our own. | index, follow | Unchanged — already unique and accurate |
| `/why-choose-us` | Why Choose Us — Engineer-Direct IT Team \| CoreCreationTech | Why Choose Us — Engineer-Direct IT Team \| CoreCreationTech | Why businesses choose CoreCreationTech: you work directly with engineers, pay engineer-direct prices, own your code, domain and hosting, and get support. | Why businesses choose CoreCreationTech: you work directly with engineers, pay engineer-direct prices, own your code, domain and hosting, and get support. | Why businesses choose us. | Why businesses choose us. | index, follow | Unchanged — already unique and accurate |
| `/our-process` | Our Process — From First Call to Launch \| CoreCreationTech | Our Process — From First Call to Launch \| CoreCreationTech | How CoreCreationTech works: a free discovery call, design you approve, build and testing with progress links, then launch and support. Clear price upfront. | How CoreCreationTech works: a free discovery call, design you approve, build and testing with progress links, then launch and support. Clear price upfront. | How we work with you. | How we work with you. | index, follow | Unchanged — already unique and accurate |
| `/faqs` | FAQs — Pricing, Ownership & Support \| CoreCreationTech | FAQs — Pricing, Ownership & Support \| CoreCreationTech | Answers to common questions about working with CoreCreationTech: free first consultation, engineer-direct pricing, code ownership and support after launch. | Answers to common questions about working with CoreCreationTech: free first consultation, engineer-direct pricing, code ownership and support after launch. | Questions, answered. | Questions, answered. | index, follow | Unchanged — already unique and accurate |
| `/contact-us` | Contact Us — Free Consultation in Bhopal \| CoreCreationTech | Contact Us — Free Consultation in Bhopal \| CoreCreationTech | Contact CoreCreationTech in Bhopal for a free first consultation on your website, app, software or marketing project. Send an enquiry or message on WhatsApp. | Contact CoreCreationTech in Bhopal for a free first consultation on your website, app, software or marketing project. Send an enquiry or message on WhatsApp. | Let's build something bold. | Let's build something bold. | index, follow | Unchanged — already unique and accurate |
| `/services` | IT Services in Bhopal: Web, Apps, SEO \| CoreCreationTech | IT Services in Bhopal: Web, Apps, SEO \| CoreCreationTech | All CoreCreationTech services: websites, e-commerce, mobile apps, CRM, ERP and LMS software, digital marketing, SEO & AEO, AI creatives and WhatsApp automation. | All CoreCreationTech services: websites, e-commerce, mobile apps, CRM, ERP and LMS software, digital marketing, SEO & AEO, AI creatives and WhatsApp automation. | What we build & scale. | What we build & scale. | index, follow | Unchanged — already unique and accurate |
| `/blogs` | Blog — Websites, Apps & Growth Guides \| CoreCreationTech | Blog — Websites, Apps & Growth Guides \| CoreCreationTech | Practical guides from CoreCreationTech on websites, mobile apps, business software, SEO and digital marketing, written for business owners in India. | Practical guides from CoreCreationTech on websites, mobile apps, business software, SEO and digital marketing, written for business owners in India. | Ideas, guides & updates. | Ideas, guides & updates. | index, follow | 10 articles published → indexable again, back in the sitemap |
| `/privacy-policy` | Privacy Policy \| CoreCreationTech | Privacy Policy \| CoreCreationTech | How CoreCreationTech collects, uses and protects the details you send through this website, including enquiry form data, cookies and your choices. | How CoreCreationTech collects, uses and protects the details you send through this website, including enquiry form data, cookies and your choices. | Privacy Policy | Privacy Policy | index, follow | Unchanged — already unique and accurate |
| `/terms-and-conditions` | Terms & Conditions \| CoreCreationTech | Terms & Conditions \| CoreCreationTech | The terms for using the CoreCreationTech website: use of the site, quotes and projects agreed in writing, intellectual property, external links and changes. | The terms for using the CoreCreationTech website: use of the site, quotes and projects agreed in writing, intellectual property, external links and changes. | Terms & Conditions | Terms & Conditions | index, follow | Unchanged — already unique and accurate |
| `/services/website-development` | Website Development Company in Bhopal \| CoreCreationTech | Website Development Company in Bhopal \| CoreCreationTech | Custom, mobile-first business websites in Bhopal, built in React/Next.js or PHP/MySQL with an easy admin panel. You own the code, domain and hosting. | Custom, mobile-first business websites in Bhopal, built in React/Next.js or PHP/MySQL with an easy admin panel. You own the code, domain and hosting. | Website Development | Website Development | index, follow | Unchanged — already unique and accurate |
| `/services/ecommerce-development` | E-Commerce Website Development in Bhopal \| CoreCreationTech | E-Commerce Website Development in Bhopal \| CoreCreationTech | Online store development in Bhopal: product catalogue, online payments, order and stock management in one admin panel. No per-sale fees to us. Free first call. | Online store development in Bhopal: product catalogue, online payments, order and stock management in one admin panel. No per-sale fees to us. Free first call. | E-Commerce Development | E-Commerce Development | index, follow | Unchanged — already unique and accurate |
| `/services/mobile-app-development` | Mobile App Development in Bhopal \| CoreCreationTech | Mobile App Development in Bhopal \| CoreCreationTech | Android and iOS app development in Bhopal: app design, admin panel, backend and help publishing on Google Play and the App Store — by one team of engineers. | Android and iOS app development in Bhopal: app design, admin panel, backend and help publishing on Google Play and the App Store — by one team of engineers. | Mobile App Development | Mobile App Development | index, follow | Unchanged — already unique and accurate |
| `/services/custom-software-development` | Custom Software Development in Bhopal \| CoreCreationTech | Custom Software Development in Bhopal \| CoreCreationTech | Custom dashboards, portals and business software built around your process. Delivered in clear stages by our engineers in Bhopal. Free first consultation. | Custom dashboards, portals and business software built around your process. Delivered in clear stages by our engineers in Bhopal. Free first consultation. | Custom Software Development | Custom Software Development | index, follow | Unchanged — already unique and accurate |
| `/services/crm-development` | Custom CRM Software Development in Bhopal \| CoreCreationTech | Custom CRM Software Development in Bhopal \| CoreCreationTech | Custom CRM software in Bhopal to capture leads, set follow-up reminders and keep each customer history in one place, built around your own sales steps. | Custom CRM software in Bhopal to capture leads, set follow-up reminders and keep each customer history in one place, built around your own sales steps. | CRM Development | CRM Development | index, follow | Unchanged — already unique and accurate |
| `/services/erp-development` | ERP Software Development in Bhopal \| CoreCreationTech | ERP Software Development in Bhopal \| CoreCreationTech | Custom ERP software for inventory, billing, staff roles and business reports, built in modules around how your business works. Engineers in Bhopal, India. | Custom ERP software for inventory, billing, staff roles and business reports, built in modules around how your business works. Engineers in Bhopal, India. | ERP Development | ERP Development | index, follow | Unchanged — already unique and accurate |
| `/services/lms-development` | LMS Development for Schools & Coaching \| CoreCreationTech | LMS Development for Schools & Coaching \| CoreCreationTech | Learning management systems for schools, coaching institutes and training teams: courses, online tests, results, attendance and fees, on web and mobile. | Learning management systems for schools, coaching institutes and training teams: courses, online tests, results, attendance and fees, on web and mobile. | LMS Development | LMS Development | index, follow | Unchanged — already unique and accurate |
| `/services/digital-marketing` | Digital Marketing Agency in Bhopal \| CoreCreationTech | Digital Marketing Agency in Bhopal \| CoreCreationTech | Meta and Google Ads, landing pages, tracking and social media creatives from Bhopal, focused on real enquiries and a clear cost per lead — not vanity numbers. | Meta and Google Ads, landing pages, tracking and social media creatives from Bhopal, focused on real enquiries and a clear cost per lead — not vanity numbers. | Digital Marketing | Digital Marketing | index, follow | Unchanged — already unique and accurate |
| `/services/seo-aeo-services` | SEO & AEO Services in Bhopal \| CoreCreationTech | SEO & AEO Services in Bhopal \| CoreCreationTech | SEO, Google Maps ranking and answer-engine optimisation in Bhopal: technical fixes, content, Google Business Profile and schema so customers and AI find you. | SEO, Google Maps ranking and answer-engine optimisation in Bhopal: technical fixes, content, Google Business Profile and schema so customers and AI find you. | SEO & AEO Services | SEO & AEO Services | index, follow | Unchanged — already unique and accurate |
| `/services/ai-creative-solutions` | AI Brand Reels, 3D Mascots & Creatives \| CoreCreationTech | AI Brand Reels, 3D Mascots & Creatives \| CoreCreationTech | AI-assisted brand reels, 3D mascots, posters and social media creatives made for your brand by CoreCreationTech in Bhopal, ready for ads, social and web. | AI-assisted brand reels, 3D mascots, posters and social media creatives made for your brand by CoreCreationTech in Bhopal, ready for ads, social and web. | AI & Creative Solutions | AI & Creative Solutions | index, follow | Unchanged — already unique and accurate |
| `/services/whatsapp-automation` | WhatsApp Automation Services in Bhopal \| CoreCreationTech | WhatsApp Automation Services in Bhopal \| CoreCreationTech | WhatsApp automation for instant replies, follow-ups, reminders and order updates, linked to your website forms or CRM. Built by our engineers in Bhopal. | WhatsApp automation for instant replies, follow-ups, reminders and order updates, linked to your website forms or CRM. Built by our engineers in Bhopal. | WhatsApp Automation | WhatsApp Automation | index, follow | Unchanged — already unique and accurate |
| `/services/category/development` | Development Services in Bhopal: Web, Apps & Software | Development Services in Bhopal: Web, Apps & Software | Website, e-commerce, mobile app and custom software development in Bhopal: CRM, ERP and LMS systems designed, coded and launched by our team of IT engineers. | Website, e-commerce, mobile app and custom software development in Bhopal: CRM, ERP and LMS systems designed, coded and launched by our team of IT engineers. | Development | Development | index, follow | Unchanged — already unique and accurate |
| `/services/category/growth-marketing` | Growth Marketing & SEO in Bhopal \| CoreCreationTech | Growth Marketing & SEO in Bhopal \| CoreCreationTech | Growth marketing from Bhopal: SEO, Google Maps ranking, answer-engine optimisation and Meta & Google Ads that bring real, tracked enquiries to your business. | Growth marketing from Bhopal: SEO, Google Maps ranking, answer-engine optimisation and Meta & Google Ads that bring real, tracked enquiries to your business. | Growth & Marketing | Growth & Marketing | index, follow | Unchanged — already unique and accurate |
| `/services/category/ai-automation` | AI Creatives & WhatsApp Automation \| CoreCreationTech | AI Creatives & WhatsApp Automation \| CoreCreationTech | AI-assisted brand reels, 3D mascots and creatives, plus WhatsApp automation for replies, follow-ups and reminders — built by CoreCreationTech in Bhopal. | AI-assisted brand reels, 3D mascots and creatives, plus WhatsApp automation for replies, follow-ups and reminders — built by CoreCreationTech in Bhopal. | AI & Automation | AI & Automation | index, follow | Unchanged — already unique and accurate |
| `/blogs/category/websites` | New page | Websites & E-Commerce — Blogs \| CoreCreationTech | New page | Guides on planning, building and running business websites and online stores. Practical articles from CoreCreationTech, Bhopal. | New page | Websites & E-Commerce | index, follow | New page (blog article / category added in 010) |
| `/blogs/category/business-software` | New page | Business Software — Blogs \| CoreCreationTech | New page | CRM, ERP and custom software explained for business owners. Practical articles from CoreCreationTech, Bhopal. | New page | Business Software | index, follow | New page (blog article / category added in 010) |
| `/blogs/category/search-marketing` | New page | Search & Marketing — Blogs \| CoreCreationTech | New page | SEO, AEO, GEO and digital marketing in plain language. Practical articles from CoreCreationTech, Bhopal. | New page | Search & Marketing | index, follow | New page (blog article / category added in 010) |
| `/blogs/category/automation-ai` | New page | Automation & AI — Blogs \| CoreCreationTech | New page | Practical ways to use automation and AI in everyday work. Practical articles from CoreCreationTech, Bhopal. | New page | Automation & AI | index, follow | New page (blog article / category added in 010) |
| `/blogs/ai-business-automation-everyday-operations` | New page | AI and Business Automation for Everyday Operations: A Guide | New page | Where AI and automation help small and growing businesses: enquiries, data entry, reports, content and reminders — with practical steps and risks to manage. | New page | How AI and Business Automation Can Improve Everyday Operations | index, follow | New page (blog article / category added in 010) |
| `/blogs/website-speed-security-mobile-responsiveness` | New page | Website Speed, Security and Mobile Design: Why They Matter | New page | Why speed, security and mobile-friendly design matter for business websites, what Core Web Vitals measure, and a practical checklist you can use today. | New page | Why Website Speed, Security and Mobile Responsiveness Matter | index, follow | New page (blog article / category added in 010) |
| `/blogs/whatsapp-automation-customer-enquiries` | New page | WhatsApp Automation for Business Enquiries: Practical Guide | New page | How WhatsApp automation helps businesses handle enquiries: instant replies, follow-ups, reminders, order updates, CRM links and WhatsApp’s messaging rules. | New page | How WhatsApp Automation Helps Businesses Manage Customer Enquiries | index, follow | New page (blog article / category added in 010) |
| `/blogs/ecommerce-website-development-guide` | New page | E-Commerce Website Development Guide for Indian Businesses | New page | A step-by-step guide to building an online store in India: must-have features, payments and policies, product content, speed, SEO and getting the first orders. | New page | E-Commerce Website Development: A Complete Business Guide | index, follow | New page (blog article / category added in 010) |
| `/blogs/custom-software-vs-ready-made-software` | New page | Custom vs Ready-Made Software: How to Choose the Right One | New page | Custom software vs ready-made (off-the-shelf) software compared on setup time, cost over time, flexibility, ownership and data, with a simple way to decide. | New page | Custom Software vs Ready-Made Software: A Business Guide | index, follow | New page (blog article / category added in 010) |
| `/blogs/crm-vs-erp-which-software-does-your-business-need` | New page | CRM vs ERP: Differences and Which Your Business Needs First | New page | CRM vs ERP explained simply: what each system does, a side-by-side comparison, signs you need one or both, and how to decide which software to start with. | New page | CRM vs ERP: Which Software Does Your Business Need? | index, follow | New page (blog article / category added in 010) |
| `/blogs/seo-vs-aeo-vs-geo` | New page | SEO vs AEO vs GEO: What They Mean and How They Work Together | New page | Plain-language guide to SEO, AEO and GEO: what each one means, how they differ, how they overlap and practical steps a business can take for all three. | New page | SEO vs AEO vs GEO: Understanding Modern Search Visibility | index, follow | New page (blog article / category added in 010) |
| `/blogs/how-to-choose-website-development-company` | New page | How to Choose a Website Development Company: A Checklist | New page | A practical checklist for choosing a website developer: past work, questions to ask, warning signs, ownership of code and domain, and what to put in writing. | New page | How to Choose the Right Website Development Company | index, follow | New page (blog article / category added in 010) |
| `/blogs/static-vs-dynamic-websites` | New page | Static vs Dynamic Website: Which Does Your Business Need? | New page | The difference between static and dynamic websites in plain language, with a comparison table, examples and a simple way to decide which suits your business. | New page | Static vs Dynamic Websites: Which Is Better for Your Business? | index, follow | New page (blog article / category added in 010) |
| `/blogs/website-development-cost-india-pricing-factors` | New page | Website Development Cost in India: What Decides the Price | New page | What decides the cost of a business website in India: pages, design, features, content, integrations, hosting and support — and how to compare quotes fairly. | New page | How Much Does Website Development Cost in India? Key Pricing Factors | index, follow | New page (blog article / category added in 010) |
| `/work` | Our Work — Websites, Apps & Software \| CoreCreationTech | Our Work — Websites, Apps & Software \| CoreCreationTech | Projects built by our Bhopal engineers: corporate websites, a wedding platform, a CRM, a school ERP/LMS, a healthcare web platform and an e-commerce store. | Portfolio of CoreCreationTech, Bhopal: websites, apps and business software built and launched by our engineers. New case studies are added as projects go live. | Projects we've built & shipped. | Projects we've built & shipped. | noindex, follow | demo projects unpublished → empty portfolio is noindex, follow and out of the sitemap |
| `/work/ekara-biotech` | Ekara Biotech — Corporate Website Project \| CoreCreationTech | 404 (not public) | Ekara Biotech: a corporate website with cloud deployment, designed and built by CoreCreationTech, a team of IT engineers in Bhopal. View the project details. | — | Ekara Biotech | — | — | demo project unpublished (404) |
| `/work/shadivyaha` | ShadiVyaha — 3D Wedding Web Project \| CoreCreationTech | 404 (not public) | ShadiVyaha: a wedding website project with 3D animation, built by CoreCreationTech using our website development and AI & creative services in Bhopal. | — | ShadiVyaha | — | — | demo project unpublished (404) |
| `/work/engagementmedia` | EngagementMedia — CRM & Analytics Project \| CoreCreationTech | 404 (not public) | EngagementMedia: business software with CRM, analytics and automation, built by CoreCreationTech using our custom software and CRM development services. | — | EngagementMedia | — | — | demo project unpublished (404) |
| `/work/dr-parth-suryavanshi` | Healthcare Web Platform Project \| CoreCreationTech | 404 (not public) | A healthcare web platform for Dr. Parth Suryavanshi, designed and built by CoreCreationTech, a Bhopal team of IT engineers, as a website development project. | — | Dr. Parth Suryavanshi | — | — | demo project unpublished (404) |
| `/work/sr-longitude` | SR LONGITUDE — E-Commerce Store Project \| CoreCreationTech | 404 (not public) | SR LONGITUDE: an e-commerce storefront built by CoreCreationTech in Bhopal using our website and e-commerce development services. View the project details. | — | SR LONGITUDE | — | — | demo project unpublished (404) |
| `/work/school-coaching-erp-lms-suite` | School & Coaching ERP/LMS Software \| CoreCreationTech | 404 (not public) | An ERP and LMS suite for schools and coaching institutes, built by CoreCreationTech in Bhopal using our ERP development and LMS development services. | — | School & Coaching ERP/LMS Suite | — | — | demo project unpublished (404) |
