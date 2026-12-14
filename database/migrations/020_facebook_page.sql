-- =====================================================================
--  020_facebook_page (MySQL / MariaDB)
--  Sets the official Facebook page URL (`social.facebook`) so it renders
--  in the header, footer, Contact Facebook card, and JSON-LD `sameAs`.
-- =====================================================================
INSERT IGNORE INTO `settings` (`group_key`, `setting_key`, `value`, `type`, `is_public`, `updated_at`) VALUES
  ('social', 'facebook', 'https://www.facebook.com/share/1A4QjyRctv/?mibextid=wwXIfr', 'url', 1, CURRENT_TIMESTAMP);

UPDATE `settings`
SET `value` = 'https://www.facebook.com/share/1A4QjyRctv/?mibextid=wwXIfr',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'social'
  AND `setting_key` = 'facebook'
  AND (`value` IS NULL OR TRIM(`value`) = '');

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('020_facebook_page');
