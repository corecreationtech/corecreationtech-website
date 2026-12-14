-- =====================================================================
--  014_project_images_and_sunbeam (MySQL / MariaDB) — run AFTER 013_portfolio_projects.
--  * Adds 8th portfolio project: Sunbeam International School (Bhopal).
--  * Registers project-specific 1200x675 WebP cover images in `media` for
--    all 8 portfolio projects and links `projects.cover_media_id` where unset.
--  Idempotent: safe to run more than once. Preserves existing CMS overrides.
-- =====================================================================

-- 1. 8th Portfolio Project: Sunbeam International School
INSERT INTO `projects` (`category_id`, `title`, `slug`, `subtitle`, `summary`, `description`, `external_url`, `mock_html`, `is_featured`, `status`, `sort_order`, `created_at`, `updated_at`)
SELECT (SELECT `id` FROM `project_categories` WHERE `slug` = 'websites' LIMIT 1),
       'Sunbeam International School',
       'sunbeam-international-school',
       'Education · School Web',
       'Official school website for Sunbeam International School, Bhopal — showcasing CBSE curriculum with Cambridge enrichment, Pre-Primary to Senior School programs, and 2027–28 admissions.',
       '<p>Official school website for Sunbeam International School, Bhopal, presenting a CBSE curriculum enriched with Cambridge learning from Pre-Primary through Senior School.</p><p>Structured to help parents explore academic stages, campus life, and admissions details for the 2027–28 session with direct online enquiries.</p>',
       'https://sunbeam-school-teal.vercel.app/',
       '<div class="mock m-ekara parallax"><div class="m-bar"><i></i><i></i><i></i></div><div class="m-body"><div class="m-nav"></div><div class="m-hero-l"><b></b><b></b><b class="s"></b><b class="btnish"></b></div></div></div>',
       0, 'published', 7, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM `project_categories`
WHERE `slug` = 'websites'
  AND NOT EXISTS (SELECT 1 FROM `projects` WHERE `slug` = 'sunbeam-international-school');

INSERT IGNORE INTO `project_services` (`project_id`, `service_id`)
SELECT p.`id`, s.`id`
FROM `projects` p, `services` s
WHERE p.`slug` = 'sunbeam-international-school' AND s.`slug` = 'website-development';

INSERT IGNORE INTO `project_technologies` (`project_id`, `technology_id`)
SELECT p.`id`, t.`id`
FROM `projects` p, `technologies` t
WHERE p.`slug` = 'sunbeam-international-school' AND t.`slug` IN ('react', 'nextjs');

INSERT IGNORE INTO `seo_meta` (`entity_type`, `entity_id`)
SELECT 'project', `id` FROM `projects` WHERE `slug` = 'sunbeam-international-school';

UPDATE `seo_meta`
SET `meta_title` = 'Sunbeam International School Bhopal — Website | CoreCreationTech',
    `meta_description` = 'Official website for Sunbeam International School, Bhopal offering CBSE and Cambridge-enriched Pre-Primary to Senior School education and 2027–28 admissions, built by CoreCreationTech.'
WHERE `entity_type` = 'project'
  AND `entity_id` = (SELECT `id` FROM `projects` WHERE `slug` = 'sunbeam-international-school')
  AND (`meta_title` IS NULL OR `meta_title` = '');

-- 2. Register bespoke project-matched 1200x675 WebP cover images in media
INSERT IGNORE INTO `media` (`folder`, `kind`, `file_name`, `original_name`, `mime_type`, `size_bytes`, `width`, `height`, `alt_text`, `title`, `caption`, `created_at`, `updated_at`) VALUES
('work', 'image', 'real-estate-app.webp', 'real-estate-app.webp', 'image/webp', 52982, 1200, 675, 'Real Estate App cross-platform mobile interface showcase', 'Real Estate App Cover', 'Cross-platform React Native and Expo real estate mobile application UI', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
('work', 'image', 'shree-sobha-education-group.webp', 'shree-sobha-education-group.webp', 'image/webp', 92314, 1200, 675, 'Shree Sobha Education Group web platform homepage preview', 'Shree Sobha Education Group Cover', 'Official multi-branch education website preview', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
('work', 'image', 'zaykahub-rms-portal.webp', 'zaykahub-rms-portal.webp', 'image/webp', 104460, 1200, 675, 'ZaykaHub RMS Portal role-based restaurant management login screen', 'ZaykaHub RMS Portal Cover', 'Role-based Restaurant Management System portal interface', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
('work', 'image', 'sringus-biotech.webp', 'sringus-biotech.webp', 'image/webp', 68732, 1200, 675, 'Sringus Biotech Pvt. Ltd. corporate pharmaceutical website homepage', 'Sringus Biotech Pvt. Ltd. Cover', 'Corporate pharmaceutical website showcase', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
('work', 'image', 'imessage-web-chat.webp', 'imessage-web-chat.webp', 'image/webp', 23510, 1200, 675, 'iMessage Web Chat browser messaging application screen', 'iMessage Web Chat Cover', 'Real-time browser messaging web application interface', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
('work', 'image', 'shoppyglobe.webp', 'shoppyglobe.webp', 'image/webp', 32164, 1200, 675, 'ShoppyGlobe e-commerce storefront interface preview', 'ShoppyGlobe Cover', 'Responsive e-commerce storefront and catalogue UI', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
('work', 'image', 'fast-react-pizza.webp', 'fast-react-pizza.webp', 'image/webp', 54636, 1200, 675, 'Fast React Pizza Co. online food ordering React web application', 'Fast React Pizza Co. Cover', 'Interactive React food-ordering web application interface', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
('work', 'image', 'sunbeam-international-school.webp', 'sunbeam-international-school.webp', 'image/webp', 57362, 1200, 675, 'Sunbeam International School Bhopal website preview', 'Sunbeam International School Cover', 'CBSE school with Cambridge enrichment website preview', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

-- 3. Attach cover images to all 8 projects where unset or still pointing to a non-work placeholder
UPDATE `projects` p
JOIN `media` m ON m.`folder` = 'work' AND m.`file_name` = CONCAT(p.`slug`, '.webp') AND m.`deleted_at` IS NULL
LEFT JOIN `media` om ON om.`id` = p.`cover_media_id`
SET p.`cover_media_id` = m.`id`,
    p.`updated_at` = CURRENT_TIMESTAMP
WHERE p.`slug` IN (
  'real-estate-app',
  'shree-sobha-education-group',
  'zaykahub-rms-portal',
  'sringus-biotech',
  'imessage-web-chat',
  'shoppyglobe',
  'fast-react-pizza',
  'sunbeam-international-school'
)
  AND (p.`cover_media_id` IS NULL OR om.`id` IS NULL OR om.`folder` <> 'work');

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('014_project_images_and_sunbeam');
