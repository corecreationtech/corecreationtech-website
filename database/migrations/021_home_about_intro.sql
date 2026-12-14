-- =====================================================================
--  021_home_about_intro (MySQL / MariaDB)
--  Replaces the first paragraph of the homepage About section text.
--  The second paragraph (20–40% pricing) is kept as it is.
--  Safe to run more than once.
-- =====================================================================
SET NAMES utf8mb4;

UPDATE `page_sections`
SET `subtitle` = REPLACE(`subtitle`,
      'We are a Bhopal team of experienced IT engineers. We work at established software companies and take on client projects directly.',
      'Core Creation Tech is a team of skilled IT professionals working with multinational companies (MNCs), bringing together industry expertise and practical experience to deliver innovative, reliable and high-quality digital solutions.'),
    `updated_at` = CURRENT_TIMESTAMP
WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'home')
  AND `section_key` = 'about'
  AND `subtitle` LIKE 'We are a Bhopal team of experienced IT engineers.%';

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('021_home_about_intro');
