-- =====================================================================
--  015_work_heading_two_lines (MySQL / MariaDB)
--  Formats the homepage Selected Work heading cleanly onto two lines:
--  "Built by our team, running" / "in the real world."
-- =====================================================================
UPDATE `page_sections` s
JOIN `pages` p ON p.`id` = s.`page_id` AND p.`slug` = 'home'
SET s.`title` = 'Built by our team, running\nin the real world.',
    s.`updated_at` = CURRENT_TIMESTAMP
WHERE s.`section_key` = 'work'
  AND TRIM(s.`title`) = 'Built by our team, running in the real world.';

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('015_work_heading_two_lines');
