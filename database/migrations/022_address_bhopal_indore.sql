-- =====================================================================
--  022_address_bhopal_indore (MySQL / MariaDB)
--  Business address used in the LocalBusiness / Organization schema:
--    streetAddress   -> empty (schema.street)
--    addressLocality -> Bhopal, Indore (contact.city)
--    addressRegion   -> Madhya Pradesh (contact.region)
--    addressCountry  -> IN (contact.country)
--  Safe to run more than once.
-- =====================================================================
SET NAMES utf8mb4;

UPDATE `settings` SET `value` = '', `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'schema' AND `setting_key` = 'street';

UPDATE `settings` SET `value` = 'Bhopal, Indore', `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'contact' AND `setting_key` = 'city';

UPDATE `settings` SET `value` = 'Madhya Pradesh', `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'contact' AND `setting_key` = 'region';

UPDATE `settings` SET `value` = 'IN', `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'contact' AND `setting_key` = 'country';

-- Footer / contact address line
UPDATE `settings` SET `value` = 'Bhopal, Indore, Madhya Pradesh, India', `updated_at` = CURRENT_TIMESTAMP
WHERE `group_key` = 'contact' AND `setting_key` = 'address';

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('022_address_bhopal_indore');
