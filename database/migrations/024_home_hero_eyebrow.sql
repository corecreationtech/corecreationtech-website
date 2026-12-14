-- =====================================================================
--  024_home_hero_eyebrow (MySQL / MariaDB)
--  Changes the homepage hero eyebrow line to
--  "Website, App & Software Development Solutions".
--  Safe to run more than once.
-- =====================================================================
SET NAMES utf8mb4;

UPDATE `page_sections`
SET `eyebrow` = 'Website, App & Software Development Solutions',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'home')
  AND `section_key` = 'hero'
  AND `eyebrow` = 'Website, App & Software Development in Bhopal';

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('024_home_hero_eyebrow');
