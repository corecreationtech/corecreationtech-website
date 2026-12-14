-- =====================================================================
--  012_pricing_usp_and_about_ui (MySQL / MariaDB) — run AFTER 011_blog_legal_ui.
--  * Restores the original 20–40% lower pricing USP naturally in the
--    relevant sections (homepage hero, homepage about & facts, homepage why,
--    about-us facts, why-choose-us features/why, pricing FAQ, site/SEO
--    descriptions, and AI Search summary / llms.txt) using comparable-scope
--    wording without guaranteed-discount claims.
--  * Guards every UPDATE by the prior value so admin customizations are
--    preserved.
--  Idempotent: safe to run more than once. No TRUNCATE / DROP / DELETE.
-- =====================================================================

-- 1. Homepage Hero subtitle
UPDATE `page_sections`
SET `subtitle` = 'We build custom websites, mobile apps, business software and lead-focused digital marketing — with 20–40% lower costs than comparable traditional agency quotes, depending on scope.',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'home')
  AND `section_key` = 'hero'
  AND `subtitle` = 'We build custom websites, mobile apps, business software and lead-focused digital marketing for growing brands — with transparent pricing and direct collaboration.';

-- 2. Homepage About intro & highlights (facts)
UPDATE `page_sections`
SET `subtitle` = 'We are a Bhopal team of experienced IT engineers. We work at established software companies and take on client projects directly.\n\nBy reducing unnecessary agency overheads, we can offer development costs that are 20–40% lower than comparable traditional agency pricing, depending on project scope and requirements.',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'home')
  AND `section_key` = 'about'
  AND `subtitle` = 'We are a Bhopal team of experienced IT engineers. We work at established software companies and take on client projects directly.';

UPDATE `page_sections`
SET `settings` = REPLACE(REPLACE(`settings`, '"Direct"', '"20–40%"'), 'contact with the engineers building it', 'lower cost vs. comparable agency quotes'),
    `updated_at` = CURRENT_TIMESTAMP
WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'home')
  AND `section_key` = 'about'
  AND `settings` LIKE '%"Direct"%'
  AND `settings` LIKE '%contact with the engineers building it%';

-- 3. Homepage Why Choose Us section subtitle
UPDATE `page_sections`
SET `subtitle` = 'By working directly with experienced IT engineers and reducing unnecessary agency overheads, we can deliver comparable project scopes at 20–40% lower costs than traditional agencies.',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'home')
  AND `section_key` = 'why'
  AND (`subtitle` IS NULL OR `subtitle` = '');

-- 4. About Us facts bar
UPDATE `page_sections`
SET `settings` = REPLACE(REPLACE(`settings`, '"Clear"', '"20–40%"'), 'written scope and quote upfront', 'below comparable agency quotes, by scope'),
    `updated_at` = CURRENT_TIMESTAMP
WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'about-us')
  AND `section_key` = 'about'
  AND `settings` LIKE '%"Clear"%'
  AND `settings` LIKE '%written scope and quote upfront%';

-- 5. Why Choose Us page (why subtitle + features card)
UPDATE `page_sections`
SET `subtitle` = 'Direct engineer-led execution reduces agency overheads — often 20–40% lower than comparable agency quotes, depending on scope — with complete ownership of your code, domain and hosting.',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'why-choose-us')
  AND `section_key` = 'why'
  AND `subtitle` = 'No middlemen, no rigid templates, and complete ownership of your code, domain and hosting.';

UPDATE `page_sections`
SET `settings` = REPLACE(REPLACE(`settings`, 'Transparent pricing', 'Smarter pricing'), 'A written scope and quote, explained by the engineers who build it.', 'Working directly with experienced IT engineers reduces agency overheads — often 20–40% lower than comparable agency quotes, depending on scope.'),
    `updated_at` = CURRENT_TIMESTAMP
WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'why-choose-us')
  AND `section_key` = 'features'
  AND `settings` LIKE '%Transparent pricing%'
  AND `settings` LIKE '%A written scope and quote, explained by the engineers who build it.%';

-- 6. Pricing FAQ (updated in-place to preserve home faq_ids references)
UPDATE `faqs`
SET `question` = 'How does CoreCreationTech offer competitive development pricing?',
    `answer` = 'CoreCreationTech works directly with experienced IT engineers, reducing unnecessary agency overheads. Depending on the project scope, complexity, and requirements, this approach can result in development costs that are 20–40% lower than comparable traditional agency quotations.',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `question` IN ('Why work directly with engineers?', 'Why is your pricing lower than big agencies?')
  AND `answer` LIKE '%without sales layers in between%';

-- 7. Site description, SEO default description, and AI Search overview (llms.txt)
UPDATE `settings`
SET `value` = 'Bhopal-based team of IT engineers building custom websites, mobile apps, business software and digital marketing — with 20–40% lower costs than comparable traditional agency quotes, depending on scope.',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'site'
  AND `setting_key` = 'description'
  AND `value` = 'Bhopal-based team of IT engineers building custom websites, mobile apps, business software and digital marketing, with transparent pricing and direct collaboration.';

UPDATE `settings`
SET `value` = 'CoreCreationTech is a Bhopal-based team of IT engineers building custom websites, e-commerce, Android & iOS apps, CRM/ERP software and SEO & ads — with 20–40% lower costs than comparable agency quotes, depending on scope.',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'seo'
  AND `setting_key` = 'default_description'
  AND `value` = 'CoreCreationTech is a Bhopal-based team of IT engineers building custom websites, e-commerce, Android & iOS apps, CRM/ERP software and SEO & ads. Free consultation.';

UPDATE `settings`
SET `value` = 'CoreCreationTech is a team of experienced IT engineers in Bhopal, India, who work at established software companies and take on projects directly. The team builds websites, online stores, mobile apps and business software, and runs SEO, AEO and digital marketing for businesses across India — reducing agency overheads to offer 20–40% lower development costs than comparable traditional agency quotes, depending on scope.',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'ai'
  AND `setting_key` = 'summary'
  AND `value` = 'CoreCreationTech is a team of experienced IT engineers in Bhopal, India, who work at established software companies and take on projects directly. The team builds websites, online stores, mobile apps and business software, and runs SEO, AEO and digital marketing for businesses across India.';

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('012_pricing_usp_and_about_ui');
