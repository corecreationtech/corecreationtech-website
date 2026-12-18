-- =====================================================================
--  025_search_brand_titles (MySQL / MariaDB)
--  Google Search appearance only — nothing visible on the website changes.
--  1. Brand name for search: settings schema.brand_name = "Core Creation Tech"
--     (used for WebSite/Organization schema name, og:site_name and the
--     automatic title suffix; "CoreCreationTech" becomes the first alternateName).
--     The visible website name (site.name) is NOT changed.
--     schema.address_locality = "Bhopal": the PostalAddress city (schema only).
--  2. Homepage + sitelink pages: clean meta titles / descriptions in seo_meta.
--  3. Other seo_meta titles: brand suffix "| CoreCreationTech" → "| Core Creation Tech".
--  Rows are found by slug (not id). Only seo_meta and three settings rows
--  (schema.brand_name, schema.address_locality, seo.default_title) are touched.
--  Apply this file on its own (phpMyAdmin import or the mysql client); do not
--  run database/migrate.php unless every earlier migration is already recorded.
--  Safe to run more than once.
-- =====================================================================
SET NAMES utf8mb4;

-- 1. brand name used by search metadata (site.name stays as it is)
INSERT INTO `settings` (`group_key`, `setting_key`, `value`, `type`, `is_public`)
VALUES ('schema', 'brand_name', 'Core Creation Tech', 'string', 1)
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `updated_at` = CURRENT_TIMESTAMP;

-- physical office city for the PostalAddress schema (schema only; the visible address line contact.city is unchanged).
-- Verified office: Danish Kunj, Kolar Road, Bhopal 462047 (016_office_location). Indore is a service area, listed in areaServed.
INSERT INTO `settings` (`group_key`, `setting_key`, `value`, `type`, `is_public`)
VALUES ('schema', 'address_locality', 'Bhopal', 'string', 1)
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `updated_at` = CURRENT_TIMESTAMP;

-- homepage fallback title (used only if the homepage SEO tab title is ever cleared)
UPDATE `settings` SET `value` = 'Core Creation Tech | Web, App & Software Development', `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'seo' AND `setting_key` = 'default_title';

-- 2. page SEO titles / descriptions (the admin SEO tab of each page shows these)
INSERT INTO `seo_meta` (`entity_type`, `entity_id`, `meta_title`, `meta_description`)
SELECT 'page', p.`id`, v.`t`, v.`d`
FROM `pages` p
JOIN (
  SELECT 'home' AS `slug`, 'Core Creation Tech | Web, App & Software Development' AS `t`,
         'Professional IT company offering website development, mobile applications, custom software and digital marketing solutions to help businesses grow.' AS `d`
  UNION ALL SELECT 'about-us', 'About Us | Core Creation Tech',
         'Discover Core Creation Tech, an IT company in Bhopal: our expertise in websites, apps and software, our experienced engineers and our vision for your business.'
  UNION ALL SELECT 'services', 'Our Services | Core Creation Tech',
         'Explore our complete range of IT solutions in Bhopal: websites, e-commerce, mobile apps, CRM, ERP & LMS software, digital marketing, SEO and automation.'
  UNION ALL SELECT 'work', 'Our Portfolio | Core Creation Tech',
         'Discover our projects and digital solutions: websites, mobile apps and business software designed, built and launched by Core Creation Tech in Bhopal.'
  UNION ALL SELECT 'our-process', 'Our Process | Core Creation Tech',
         'Learn how we turn your ideas into reality: a free discovery call, design you approve, build and testing with progress links, then launch and support.'
  UNION ALL SELECT 'contact-us', 'Contact Us | Core Creation Tech',
         'Connect with Core Creation Tech in Bhopal to discuss your next website, app, software or marketing project. Free first consultation by form or WhatsApp.'
) v ON v.`slug` COLLATE utf8mb4_unicode_ci = p.`slug`
WHERE p.`deleted_at` IS NULL
ON DUPLICATE KEY UPDATE `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`), `updated_at` = CURRENT_TIMESTAMP;

-- Digital Marketing service page (the local keywords stay in the description and the Service areaServed schema)
INSERT INTO `seo_meta` (`entity_type`, `entity_id`, `meta_title`, `meta_description`)
SELECT 'service', s.`id`, 'Digital Marketing | Core Creation Tech',
       'Grow your business with digital strategies: Meta and Google Ads, landing pages, tracking and social media creatives for businesses in Bhopal, Indore and India.'
FROM `services` s
WHERE s.`slug` = 'digital-marketing'
ON DUPLICATE KEY UPDATE `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`), `updated_at` = CURRENT_TIMESTAMP;

-- 3. consistent brand suffix on every other SEO title (text before the suffix is kept)
UPDATE `seo_meta`
SET `meta_title` = CONCAT(LEFT(`meta_title`, CHAR_LENGTH(`meta_title`) - CHAR_LENGTH(' | CoreCreationTech')), ' | Core Creation Tech'),
    `updated_at` = CURRENT_TIMESTAMP
WHERE `meta_title` LIKE '% | CoreCreationTech';

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('025_search_brand_titles');
