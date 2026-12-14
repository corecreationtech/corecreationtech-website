-- =====================================================================
--  019_public_email_info (MySQL / MariaDB)
--  Switches public display email across Settings (header, footer,
--  contact card, JSON-LD) and legacy footer/schema rows from
--  corecreationtech@gmail.com to info@corecreationtech.com.
-- =====================================================================
UPDATE `settings`
SET `value` = 'info@corecreationtech.com',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'contact'
  AND `setting_key` = 'email'
  AND (`value` IS NULL OR TRIM(`value`) = '' OR TRIM(`value`) = 'corecreationtech@gmail.com');

UPDATE `footer_sections`
SET `content` = REPLACE(`content`, 'corecreationtech@gmail.com', 'info@corecreationtech.com')
WHERE `content` LIKE '%corecreationtech@gmail.com%';

UPDATE `schema_settings`
SET `data` = REPLACE(`data`, 'corecreationtech@gmail.com', 'info@corecreationtech.com')
WHERE `data` LIKE '%corecreationtech@gmail.com%';

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('019_public_email_info');
