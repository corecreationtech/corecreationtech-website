-- Use the non-repetitive 2-line signature heading on /about-us banner to match the site's solid + outline hero style
UPDATE `pages`
SET `banner_heading` = 'Engineers who build like it''s our own.',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `slug` = 'about-us';

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('008_about_hero_heading');
