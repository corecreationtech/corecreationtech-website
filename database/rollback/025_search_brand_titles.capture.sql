-- =====================================================================
--  Rollback capture for 025_search_brand_titles (MySQL / MariaDB)
--  READ-ONLY. Run this BEFORE applying migration 025. It changes nothing:
--  it prints the SQL that restores every value 025 is about to change.
--  Save that output as rollback_025.sql. To roll back, run rollback_025.sql
--  (and restore the previous app/includes/schema.php and seo.php).
--
--    mysql -N -r --default-character-set=utf8mb4 -u USER -p DBNAME < 025_search_brand_titles.capture.sql > rollback_025.sql
--    rollback:  mysql --default-character-set=utf8mb4 -u USER -p DBNAME < rollback_025.sql
--
--  (-N = no column header, -r = raw output; both are required.)
--  This folder is not scanned by database/migrate.php.
-- =====================================================================
SET NAMES utf8mb4;

SELECT stmt FROM (
  -- the restored titles contain non-ASCII text (e.g. "—"): the rollback file must be read as UTF-8
  SELECT 0 AS ord, 'SET NAMES utf8mb4;' AS stmt
  UNION ALL
  -- seo_meta rows 025 updates: restore their current title + description
  SELECT 1, CONCAT('UPDATE `seo_meta` SET `meta_title` = ', QUOTE(sm.`meta_title`), ', `meta_description` = ', QUOTE(sm.`meta_description`),
         ' WHERE `entity_type` = ', QUOTE(sm.`entity_type`), ' AND `entity_id` = ', sm.`entity_id`, ';') AS stmt
  FROM `seo_meta` sm
  WHERE sm.`meta_title` LIKE '% | CoreCreationTech'
     OR (sm.`entity_type` = 'page' AND sm.`entity_id` IN (SELECT `id` FROM `pages` WHERE `slug` IN ('home', 'about-us', 'services', 'work', 'our-process', 'contact-us') AND `deleted_at` IS NULL))
     OR (sm.`entity_type` = 'service' AND sm.`entity_id` IN (SELECT `id` FROM `services` WHERE `slug` = 'digital-marketing'))

  -- seo_meta rows 025 would create (page/service has no SEO row yet): delete them on rollback
  UNION ALL
  SELECT 2, CONCAT('DELETE FROM `seo_meta` WHERE `entity_type` = ''page'' AND `entity_id` = ', p.`id`, ';')
  FROM `pages` p LEFT JOIN `seo_meta` sm ON sm.`entity_type` = 'page' AND sm.`entity_id` = p.`id`
  WHERE p.`slug` IN ('home', 'about-us', 'services', 'work', 'our-process', 'contact-us') AND p.`deleted_at` IS NULL AND sm.`id` IS NULL
  UNION ALL
  SELECT 2, CONCAT('DELETE FROM `seo_meta` WHERE `entity_type` = ''service'' AND `entity_id` = ', s.`id`, ';')
  FROM `services` s LEFT JOIN `seo_meta` sm ON sm.`entity_type` = 'service' AND sm.`entity_id` = s.`id`
  WHERE s.`slug` = 'digital-marketing' AND sm.`id` IS NULL

  -- settings: schema.brand_name and schema.address_locality (restore, or delete if they do not exist yet) and seo.default_title
  UNION ALL
  SELECT 3, COALESCE(
    (SELECT CONCAT('UPDATE `settings` SET `value` = ', QUOTE(`value`), ' WHERE `group_key` = ''schema'' AND `setting_key` = ''brand_name'';') FROM `settings` WHERE `group_key` = 'schema' AND `setting_key` = 'brand_name'),
    'DELETE FROM `settings` WHERE `group_key` = ''schema'' AND `setting_key` = ''brand_name'';')
  UNION ALL
  SELECT 3, COALESCE(
    (SELECT CONCAT('UPDATE `settings` SET `value` = ', QUOTE(`value`), ' WHERE `group_key` = ''schema'' AND `setting_key` = ''address_locality'';') FROM `settings` WHERE `group_key` = 'schema' AND `setting_key` = 'address_locality'),
    'DELETE FROM `settings` WHERE `group_key` = ''schema'' AND `setting_key` = ''address_locality'';')
  UNION ALL
  SELECT 3, CONCAT('UPDATE `settings` SET `value` = ', QUOTE(`value`), ' WHERE `group_key` = ''seo'' AND `setting_key` = ''default_title'';')
  FROM `settings` WHERE `group_key` = 'seo' AND `setting_key` = 'default_title'

  -- forget the migration so it can be applied again later
  UNION ALL
  SELECT 4, 'DELETE FROM `schema_migrations` WHERE `version` = ''025_search_brand_titles'';'
) x
ORDER BY ord;
