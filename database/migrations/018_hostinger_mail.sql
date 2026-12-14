-- =====================================================================
--  018_hostinger_mail (MySQL / MariaDB)
--  Replaces old Gmail SMTP defaults with Hostinger mail addresses
--  (`noreply@corecreationtech.com` sender, `info@corecreationtech.com`
--  enquiry receiver) while keeping SMTP passwords private in `.env`.
-- =====================================================================
INSERT IGNORE INTO `settings` (`group_key`, `setting_key`, `value`, `type`, `is_public`, `updated_at`) VALUES
  ('mail', 'notify_to', 'info@corecreationtech.com', 'email', 0, CURRENT_TIMESTAMP),
  ('mail', 'from_email', 'noreply@corecreationtech.com', 'email', 0, CURRENT_TIMESTAMP),
  ('mail', 'from_name', 'CoreCreationTech', 'string', 0, CURRENT_TIMESTAMP),
  ('mail', 'smtp_host', 'smtp.hostinger.com', 'string', 0, CURRENT_TIMESTAMP),
  ('mail', 'smtp_port', '465', 'int', 0, CURRENT_TIMESTAMP),
  ('mail', 'smtp_secure', 'ssl', 'string', 0, CURRENT_TIMESTAMP),
  ('mail', 'smtp_user', 'noreply@corecreationtech.com', 'string', 0, CURRENT_TIMESTAMP),
  ('mail', 'smtp_pass_enc', '', 'secret', 0, CURRENT_TIMESTAMP);

SET @old_smtp_user := (SELECT `value` FROM `settings` WHERE `group_key` = 'mail' AND `setting_key` = 'smtp_user' LIMIT 1);

UPDATE `settings`
SET `value` = '',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'mail'
  AND `setting_key` = 'smtp_pass_enc'
  AND @old_smtp_user = 'sakshiptl0610@gmail.com';

UPDATE `settings`
SET `value` = 'info@corecreationtech.com',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'mail'
  AND `setting_key` = 'notify_to'
  AND (`value` IS NULL OR TRIM(`value`) = '' OR TRIM(`value`) = 'corecreationtech@gmail.com');

UPDATE `settings`
SET `value` = 'noreply@corecreationtech.com',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'mail'
  AND `setting_key` = 'from_email'
  AND (`value` IS NULL OR TRIM(`value`) = '' OR TRIM(`value`) = 'no-reply@corecreationtech.com');

UPDATE `settings`
SET `value` = 'CoreCreationTech',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'mail'
  AND `setting_key` = 'from_name'
  AND (`value` IS NULL OR TRIM(`value`) = '' OR TRIM(`value`) = 'CoreCreationTech Website');

UPDATE `settings`
SET `value` = 'smtp.hostinger.com',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'mail'
  AND `setting_key` = 'smtp_host'
  AND (`value` IS NULL OR TRIM(`value`) = '' OR TRIM(`value`) = 'smtp.gmail.com');

UPDATE `settings`
SET `value` = '465',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'mail'
  AND `setting_key` = 'smtp_port'
  AND (`value` IS NULL OR TRIM(`value`) = '');

UPDATE `settings`
SET `value` = 'ssl',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'mail'
  AND `setting_key` = 'smtp_secure'
  AND (`value` IS NULL OR TRIM(`value`) = '');

UPDATE `settings`
SET `value` = 'noreply@corecreationtech.com',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'mail'
  AND `setting_key` = 'smtp_user'
  AND (`value` IS NULL OR TRIM(`value`) = '' OR TRIM(`value`) = 'sakshiptl0610@gmail.com');

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('018_hostinger_mail');
