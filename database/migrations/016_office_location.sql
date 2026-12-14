-- =====================================================================
--  016_office_location (MySQL / MariaDB)
--  Sets the studio street address & postal code in `settings` so it
--  renders consistently in the footer, Contact Us page, llms.txt,
--  and JSON-LD PostalAddress schema.
-- =====================================================================
INSERT IGNORE INTO `settings` (`group_key`, `setting_key`, `value`, `type`, `is_public`, `updated_at`) VALUES
  ('contact', 'address', '105, P. No. 32-33, Awantika Homes - Phase 1, Danish Kunj, Kolar Road, Bhopal, Madhya Pradesh 462047', 'text', 1, CURRENT_TIMESTAMP),
  ('schema', 'street', '105, P. No. 32-33, Awantika Homes - Phase 1, Danish Kunj, Kolar Road', 'string', 1, CURRENT_TIMESTAMP),
  ('schema', 'postal_code', '462047', 'string', 1, CURRENT_TIMESTAMP);

UPDATE `settings`
SET `value` = '105, P. No. 32-33, Awantika Homes - Phase 1, Danish Kunj, Kolar Road, Bhopal, Madhya Pradesh 462047',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'contact'
  AND `setting_key` = 'address'
  AND (`value` IS NULL OR TRIM(`value`) = '' OR TRIM(`value`) = 'Bhopal, Madhya Pradesh, India');

UPDATE `settings`
SET `value` = '105, P. No. 32-33, Awantika Homes - Phase 1, Danish Kunj, Kolar Road',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'schema'
  AND `setting_key` = 'street'
  AND (`value` IS NULL OR TRIM(`value`) = '');

UPDATE `settings`
SET `value` = '462047',
    `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'schema'
  AND `setting_key` = 'postal_code'
  AND (`value` IS NULL OR TRIM(`value`) = '');

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('016_office_location');
