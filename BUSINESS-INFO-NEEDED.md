# Business information needed

The website only shows facts that are already true and on the site. The items below would make
SEO, AEO (AI answers) and Google Maps results stronger, but they need **real** details from you.
Nothing here is shown until you fill it in. Every field is optional — leave it empty if it is not true yet.

## 1. Business facts (Admin → SEO & AEO → Schema Management)

| Field | Where it shows | Example (only if true) |
|---|---|---|
| Legal / registered name | Organization schema (`legalName`) | CoreCreationTech (or your registered firm name) |
| Founding year | Organization schema, `/llms.txt` | 2024 |
| Street address | Organization schema (also set the full address in Settings → Contact to show it on the Contact page) | Shop/office no., street, area |
| PIN code | Organization schema | 4620xx |
| Map latitude / longitude | Organization schema (`geo`) | from Google Maps → right-click your pin |
| Opening hours | Organization schema (`openingHoursSpecification`) | `Mo-Sa 10:00-19:00` (one rule per line) |
| Team size | Organization schema (`numberOfEmployees`), `/llms.txt` | `6` or `5-10` |
| Price range | Organization schema | `₹₹` |

Also in **Settings → Contact**: working hours (shown on the Contact page and footer) and a Google Maps link.

## 2. Team facts (Admin → SEO & AEO → AI Search Settings)

Team-level only — no personal names, photos, LinkedIn profiles or employer names.

- **Team experience** — e.g. "10+ years combined" (shown in `/llms.txt` only when filled).
- **Team skill areas** — e.g. "React, Next.js, PHP/MySQL, Android, Meta & Google Ads".

## 3. Social profiles (Settings → Social)

Company pages only (not personal profiles). Every filled link is added to `sameAs` in the schema:
Facebook, LinkedIn company page, YouTube channel, X. Instagram is already set.

## 4. Questions customers ask that need your real numbers

These were **not** added as FAQs because the site has no confirmed answer. Send the answers and
they can be added as FAQs on the right service page:

- How much does a business website cost? (starting price or price range)
- How long does a website take? (typical timeline)
- How much does an online store / mobile app / CRM / ERP / LMS cost and how long does it take?
- What is the monthly fee for digital marketing management? Is the ad budget separate?
- How long does SEO take to show results? What is the monthly SEO fee?
- What does WhatsApp automation cost (setup + monthly)? Which WhatsApp API provider do you use?
- How long is support after launch included, and what does it cost after that?
- Do you offer annual maintenance (AMC) plans?
- Payment terms (advance %, milestones).

## 5. Projects / case studies (Admin → Projects)

The six seeded demo projects were unpublished in 010 (they are drafts in the admin, nothing was deleted):
`ekara-biotech`, `shadivyaha`, `engagementmedia`, `dr-parth-suryavanshi`, `sr-longitude`,
`school-coaching-erp-lms-suite`. If any of them is real client work, add a cover image, description and the
details below, then publish it again. Until a project is published, `/work` stays out of Google.


Each project currently has only a name, category, tags and the services used. For real case
studies, please provide (only what the client agrees to share):

- Client name and permission to show it (**Dr. Parth Suryavanshi** is a person's name used as a
  project title — please confirm the client is happy to be named, or rename the project, e.g.
  "Healthcare Web Platform").
- Short summary (1–2 sentences) — the "summary" field. It is empty today on purpose: filling it
  adds an intro paragraph to the project page hero.
- Objectives, challenges, solution, outcomes (only real, measurable results).
- Completion month/year, industry, technologies used.
- Live website / app link (if public).
- Cover image and 3–6 screenshots (with alt text).
- A real client quote (as a testimonial) only with written permission.

## 6. Claims to confirm

- "We reply within 24 hours" (contact form and Contact page) — keep only if it is a promise you can meet.

## 7. Other

- Google Search Console and Bing Webmaster verification codes (Settings → SEO).
- Google Business Profile link once it is live (add as "Google Maps link" in Settings → Contact).
- Blog: `/blogs` is set to `noindex` and left out of the sitemap and `/llms.txt` until the first
  article is published. Publishing one article switches this back automatically.
