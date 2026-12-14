-- Remove duplicate intro heading/subtitle inside /about-us about section (hero already provides the page intro)
UPDATE `page_sections` s
JOIN `pages` p ON p.`id` = s.`page_id`
SET s.`eyebrow` = NULL,
    s.`title` = NULL,
    s.`subtitle` = NULL,
    s.`updated_at` = CURRENT_TIMESTAMP
WHERE p.`slug` = 'about-us' AND s.`section_key` = 'about';

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('007_about_dedup');
