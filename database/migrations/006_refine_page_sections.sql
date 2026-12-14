-- Refine inner-page sections to eliminate duplicate headings/copy across About Us, Why Choose Us, and Our Process
UPDATE `page_sections` s
JOIN `pages` p ON p.`id` = s.`page_id`
SET s.`eyebrow` = NULL,
    s.`subtitle` = 'We partner directly with founders and growing teams — combining real engineering experience with honest, transparent pricing.',
    s.`updated_at` = CURRENT_TIMESTAMP
WHERE p.`slug` = 'about-us' AND s.`section_key` = 'about';

UPDATE `page_sections` s
JOIN `pages` p ON p.`id` = s.`page_id`
SET s.`is_active` = 0, s.`updated_at` = CURRENT_TIMESTAMP
WHERE p.`slug` = 'about-us' AND s.`section_key` IN ('why', 'process');

UPDATE `page_sections` s
JOIN `pages` p ON p.`id` = s.`page_id`
SET s.`eyebrow` = NULL,
    s.`subtitle` = 'No middlemen, no rigid templates, and complete ownership of your code, domain and hosting.',
    s.`updated_at` = CURRENT_TIMESTAMP
WHERE p.`slug` = 'why-choose-us' AND s.`section_key` = 'why';

UPDATE `page_sections` s
JOIN `pages` p ON p.`id` = s.`page_id`
SET s.`is_active` = 0, s.`updated_at` = CURRENT_TIMESTAMP
WHERE p.`slug` = 'why-choose-us' AND s.`section_key` = 'process';

UPDATE `page_sections` s
JOIN `pages` p ON p.`id` = s.`page_id`
SET s.`eyebrow` = NULL,
    s.`title` = 'Step by step, from first call to launch.',
    s.`subtitle` = NULL,
    s.`updated_at` = CURRENT_TIMESTAMP
WHERE p.`slug` = 'our-process' AND s.`section_key` = 'process';

UPDATE `page_sections` s
JOIN `pages` p ON p.`id` = s.`page_id`
SET s.`is_active` = 0, s.`updated_at` = CURRENT_TIMESTAMP
WHERE p.`slug` = 'our-process' AND s.`section_key` = 'why';

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('006_refine_page_sections');
