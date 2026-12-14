-- =====================================================================
--  023_about_page_intro (MySQL / MariaDB)
--  Replaces the About Us page intro (banner text + short description).
--  Safe to run more than once.
-- =====================================================================
SET NAMES utf8mb4;

UPDATE `pages`
SET `banner_description` = REPLACE(`banner_description`,
      'CoreCreationTech is a Bhopal-based team of experienced IT engineers who work at established software companies — and take on projects directly.',
      'Core Creation Tech is a team of skilled IT professionals working with multinational companies (MNCs), bringing together industry expertise and practical experience to deliver innovative, reliable and high-quality digital solutions.'),
    `excerpt` = REPLACE(`excerpt`,
      'CoreCreationTech is a Bhopal-based team of experienced IT engineers who work at established software companies — and take on projects directly.',
      'Core Creation Tech is a team of skilled IT professionals working with multinational companies (MNCs), bringing together industry expertise and practical experience to deliver innovative, reliable and high-quality digital solutions.'),
    `updated_at` = CURRENT_TIMESTAMP
WHERE `slug` = 'about-us';

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('023_about_page_intro');
