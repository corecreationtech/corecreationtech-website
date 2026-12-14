-- =====================================================================
--  017_favicon (MySQL / MariaDB)
--  Sets the custom CCT badge (`assets/favicon.png`) as `site.favicon`
--  where default/empty so public pages, Apple touch icons, and admin
--  pick up the custom icon.
-- =====================================================================
INSERT IGNORE INTO `settings` (`group_key`, `setting_key`, `value`, `type`, `is_public`, `updated_at`) VALUES
  ('site', 'favicon', 'assets/favicon.png', 'string', 1, CURRENT_TIMESTAMP);

UPDATE `settings`
SET `value` = 'assets/favicon.png',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'site'
  AND `setting_key` = 'favicon'
  AND (`value` IS NULL OR TRIM(`value`) = '' OR TRIM(`value`) = 'assets/logo-dark.png');

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('017_favicon');
