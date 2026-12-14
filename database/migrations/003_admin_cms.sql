-- =====================================================================
--  003_admin_cms — columns/tables for the Part 2 admin CMS.
--  Only for databases created BEFORE this change (fresh installs: schema.sql already has all of this).
-- =====================================================================
SET NAMES utf8mb4;

ALTER TABLE `pages`
  ADD COLUMN `parent_id` INT UNSIGNED NULL AFTER `id`,
  ADD COLUMN `banner_heading` VARCHAR(255) NULL AFTER `template`,
  ADD COLUMN `banner_description` TEXT NULL AFTER `banner_heading`,
  ADD COLUMN `banner_media_id` INT UNSIGNED NULL AFTER `banner_description`,
  ADD COLUMN `featured_media_id` INT UNSIGNED NULL AFTER `banner_media_id`,
  ADD COLUMN `content` LONGTEXT NULL AFTER `excerpt`,
  ADD COLUMN `cta` LONGTEXT NULL COMMENT 'JSON {title,text,label,url}' AFTER `content`,
  ADD COLUMN `is_featured` TINYINT(1) NOT NULL DEFAULT 0 AFTER `cta`,
  ADD KEY `idx_pages_parent` (`parent_id`),
  ADD CONSTRAINT `fk_pages_parent` FOREIGN KEY (`parent_id`) REFERENCES `pages` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pages_banner` FOREIGN KEY (`banner_media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pages_featured` FOREIGN KEY (`featured_media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL;

ALTER TABLE `services`
  ADD COLUMN `banner_media_id` INT UNSIGNED NULL AFTER `image_id`,
  ADD COLUMN `cta` LONGTEXT NULL COMMENT 'JSON {title,text,label,url}' AFTER `description`,
  ADD CONSTRAINT `fk_services_banner` FOREIGN KEY (`banner_media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS `service_industries` (
  `service_id` INT UNSIGNED NOT NULL, `industry_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`service_id`, `industry_id`), KEY `idx_sind_industry` (`industry_id`),
  CONSTRAINT `fk_sind_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sind_industry` FOREIGN KEY (`industry_id`) REFERENCES `industries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_related` (
  `service_id` INT UNSIGNED NOT NULL, `related_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`service_id`, `related_id`), KEY `idx_srel_related` (`related_id`),
  CONSTRAINT `fk_srel_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_srel_related` FOREIGN KEY (`related_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `projects`
  ADD COLUMN `objectives` TEXT NULL AFTER `description`,
  ADD COLUMN `challenges` TEXT NULL AFTER `objectives`,
  ADD COLUMN `solutions` TEXT NULL AFTER `challenges`,
  ADD COLUMN `outcomes` TEXT NULL COMMENT 'verified outcomes only' AFTER `solutions`;

CREATE TABLE IF NOT EXISTS `project_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `project_id` INT UNSIGNED NOT NULL,
  `type` ENUM('feature','outcome') NOT NULL DEFAULT 'feature', `title` VARCHAR(190) NOT NULL, `description` TEXT NULL, `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`), KEY `idx_pi_project` (`project_id`, `type`, `sort_order`),
  CONSTRAINT `fk_pi_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `blog_posts`
  ADD COLUMN `is_featured` TINYINT(1) NOT NULL DEFAULT 0 AFTER `reading_minutes`,
  ADD COLUMN `toc` LONGTEXT NULL COMMENT 'JSON table of contents built from headings' AFTER `content`;

CREATE TABLE IF NOT EXISTS `blog_related` (
  `post_id` INT UNSIGNED NOT NULL, `related_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`post_id`, `related_id`), KEY `idx_brel_related` (`related_id`),
  CONSTRAINT `fk_brel_post` FOREIGN KEY (`post_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_brel_related` FOREIGN KEY (`related_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `blog_post_services` (
  `post_id` INT UNSIGNED NOT NULL, `service_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`post_id`, `service_id`), KEY `idx_bps_service` (`service_id`),
  CONSTRAINT `fk_bps_post` FOREIGN KEY (`post_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bps_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `media`
  ADD COLUMN `kind` ENUM('image','video','audio','document') NOT NULL DEFAULT 'image' AFTER `folder`,
  ADD COLUMN `caption` VARCHAR(255) NULL AFTER `title`,
  ADD KEY `idx_media_kind` (`kind`);

ALTER TABLE `seo_meta`
  ADD COLUMN `twitter_title` VARCHAR(190) NULL AFTER `og_image_id`,
  ADD COLUMN `twitter_description` VARCHAR(320) NULL AFTER `twitter_title`,
  ADD COLUMN `breadcrumb_title` VARCHAR(120) NULL AFTER `twitter_description`,
  ADD COLUMN `schema_type` VARCHAR(60) NULL AFTER `breadcrumb_title`;

ALTER TABLE `menu_items`
  ADD COLUMN `link_type` ENUM('url','page','service','project','post','service_category') NOT NULL DEFAULT 'url' AFTER `label`,
  ADD COLUMN `ref_id` INT UNSIGNED NULL AFTER `link_type`;
ALTER TABLE `footer_links`
  ADD COLUMN `link_type` ENUM('url','page','service','project','post','service_category') NOT NULL DEFAULT 'url' AFTER `label`,
  ADD COLUMN `ref_id` INT UNSIGNED NULL AFTER `link_type`,
  MODIFY `url` VARCHAR(300) NULL;

ALTER TABLE `enquiries`
  MODIFY `status` ENUM('new','contacted','won','in_progress','follow_up','converted','closed','rejected','spam') NOT NULL DEFAULT 'new';
UPDATE `enquiries` SET `status` = 'converted' WHERE `status` = 'won';
ALTER TABLE `enquiries`
  MODIFY `status` ENUM('new','contacted','in_progress','follow_up','converted','closed','rejected','spam') NOT NULL DEFAULT 'new',
  ADD COLUMN `source_page` VARCHAR(300) NULL AFTER `source`,
  ADD COLUMN `referrer` VARCHAR(300) NULL AFTER `source_page`,
  ADD COLUMN `utm_source` VARCHAR(120) NULL AFTER `referrer`,
  ADD COLUMN `utm_medium` VARCHAR(120) NULL AFTER `utm_source`,
  ADD COLUMN `utm_campaign` VARCHAR(120) NULL AFTER `utm_medium`,
  ADD COLUMN `utm_term` VARCHAR(120) NULL AFTER `utm_campaign`,
  ADD COLUMN `utm_content` VARCHAR(120) NULL AFTER `utm_term`,
  ADD COLUMN `follow_up_at` DATETIME NULL AFTER `assigned_to`,
  ADD KEY `idx_enq_follow` (`follow_up_at`);

-- data that the new admin expects (same rows as seed.sql adds on fresh installs)
-- Part 2 settings & homepage sections (INSERT IGNORE = keeps anything already there)
INSERT IGNORE INTO `settings` (`group_key`,`setting_key`,`value`,`type`,`is_public`) VALUES
  ('site','logo','assets/logo-dark.png','string',1),
  ('site','logo_footer','assets/logo.png','string',1),
  ('site','favicon','assets/logo-dark.png','string',1),
  ('site','language','en-IN','string',1),
  ('site','timezone','Asia/Kolkata','string',0),
  ('contact','address','Bhopal, Madhya Pradesh, India','text',1),
  ('contact','hours','','string',1),
  ('contact','map_url','','url',1),
  ('header','cta_label','Get a Quote','string',1),
  ('header','cta_url','#contact','string',1),
  ('footer','description','Smart Tech. Bold Growth. Websites, apps, business software and growth marketing by a Bhopal team of IT engineers.','text',1),
  ('footer','copyright','© {year} CoreCreationTech. All rights reserved.','string',1),
  ('social','youtube','','url',1),
  ('social','linkedin','','url',1),
  ('social','x','','url',1),
  ('seo','canonical_domain','https://corecreationtech.com','url',1),
  ('seo','google_verification','','string',1),
  ('seo','bing_verification','','string',1),
  ('seo','twitter_handle','','string',1),
  ('ai','llms_enabled','1','bool',1),
  ('ai','allow_gptbot','1','bool',1),
  ('ai','allow_google_extended','1','bool',1),
  ('ai','allow_claudebot','1','bool',1),
  ('ai','allow_perplexity','1','bool',1),
  ('ai','summary','CoreCreationTech is a Bhopal-based team of IT engineers who build websites, apps, business software and run digital marketing for businesses across India.','text',1),
  ('advanced','maintenance','0','bool',0),
  ('advanced','cache_minutes','0','int',0),
  ('advanced','backup_keep','10','int',0),
  ('mail','from_email','','email',0),
  ('mail','smtp_host','','string',0),
  ('mail','smtp_port','465','int',0),
  ('mail','smtp_secure','ssl','string',0),
  ('mail','smtp_user','','string',0),
  ('mail','smtp_pass_enc','','string',0),
  ('schema','enabled','1','bool',1),
  ('schema','org_type','ProfessionalService','string',1),
  ('schema','legal_name','','string',1),
  ('schema','founding_date','','string',1),
  ('schema','area_served','India','string',1),
  ('schema','price_range','','string',1),
  ('schema','street','','string',1),
  ('schema','postal_code','','string',1),
  ('sitemap','include_pages','1','bool',1),
  ('sitemap','include_services','1','bool',1),
  ('sitemap','include_projects','1','bool',1),
  ('sitemap','include_posts','1','bool',1),
  ('sitemap','include_categories','1','bool',1),
  ('robots','extra','','text',1);
UPDATE `page_sections` SET `settings` = '{"buttons": [{"label": "Start Your Project", "url": "#contact"}, {"label": "Explore Our Work", "url": "work.html"}], "robot_video": "assets/robot-banner.mp4", "robot_poster": "assets/robot-poster.jpg", "greeting_audio": "assets/robot-greeting.mp3"}' WHERE `page_id` = 1 AND `section_key` = 'hero' AND (`settings` IS NULL OR `settings` NOT LIKE '%"items"%');
UPDATE `page_sections` SET `settings` = '{"items": [{"title": "Who we are", "text": "Working engineers and designers with real industry experience — websites, apps, software and growth."}, {"title": "How we work", "text": "Clear scope, honest pricing and regular updates. One small team owns your project end to end."}, {"title": "What drives us", "text": "Products that bring real leads, sales and time saved — not just pretty pages."}, {"title": "Where we are", "text": "Based in Bhopal, working with businesses across India — online, on WhatsApp, or over chai."}], "facts": [{"value": "20–40%", "label": "lower cost than big agencies"}, {"value": "1 team", "label": "from first call to launch day"}, {"value": "4 areas", "label": "web, apps, marketing & AI creative"}, {"value": "Free", "label": "first consultation, no obligation"}]}' WHERE `page_id` = 1 AND `section_key` = 'about' AND (`settings` IS NULL OR `settings` NOT LIKE '%"items"%');
UPDATE `page_sections` SET `settings` = '{"source": "all"}' WHERE `page_id` = 1 AND `section_key` = 'services' AND (`settings` IS NULL OR `settings` NOT LIKE '%"items"%');
UPDATE `page_sections` SET `settings` = '{"source": "featured", "limit": 3}' WHERE `page_id` = 1 AND `section_key` = 'work' AND (`settings` IS NULL OR `settings` NOT LIKE '%"items"%');
UPDATE `page_sections` SET `settings` = '{"items": [{"title": "Mobile-first & fast", "text": "Responsive on every screen, optimised for speed.", "icon": "bolt"}, {"title": "SEO-ready build", "text": "Clean code, meta tags and Google-friendly structure.", "icon": "search"}, {"title": "You own everything", "text": "Full source code, domain and hosting in your name.", "icon": "lock"}, {"title": "Support after launch", "text": "Fixes, updates and guidance when you need them.", "icon": "support"}]}' WHERE `page_id` = 1 AND `section_key` = 'why' AND (`settings` IS NULL OR `settings` NOT LIKE '%"items"%');
UPDATE `page_sections` SET `settings` = '{"steps": [{"title": "Discover", "text": "A quick call to understand your business, goals and budget — then a clear scope and quote, so you know exactly what you are paying for.", "tags": "Requirement call, Scope & quote"}, {"title": "Design", "text": "Wireframes and visual design for your approval before a single line of production code is written.", "tags": "Wireframes, UI design, Your approval"}, {"title": "Build", "text": "Our engineers develop and test, sharing progress links so you watch your project come together.", "tags": "Development, Testing, Progress links"}, {"title": "Launch & Grow", "text": "Hosting, SEO and campaigns set up so the launch turns into real enquiries — and we stay on for support.", "tags": "Hosting, SEO setup, Ads & leads"}]}' WHERE `page_id` = 1 AND `section_key` = 'process' AND (`settings` IS NULL OR `settings` NOT LIKE '%"items"%');
UPDATE `page_sections` SET `settings` = '{"buttons": [{"label": "Chat on WhatsApp", "url": "https://wa.me/919301601414"}]}' WHERE `page_id` = 1 AND `section_key` = 'contact' AND (`settings` IS NULL OR `settings` NOT LIKE '%"items"%');
INSERT IGNORE INTO `page_sections` (`page_id`,`section_key`,`type`,`eyebrow`,`title`,`subtitle`,`settings`,`sort_order`,`is_active`) VALUES
  (1,'technologies','technologies','Technologies','Tools we build with.',NULL,'{"source": "all"}',7,0),
  (1,'industries','industries','Industries','Who we work with.',NULL,'{"source": "all"}',8,0),
  (1,'testimonials','testimonials','Testimonials','What clients say.',NULL,'{"source": "published"}',9,0),
  (1,'blogs','blogs','Insights','Latest from our blog.',NULL,'{"limit": 3}',10,0),
  (1,'faqs','faqs','FAQ','Questions, answered.',NULL,'{"faq_ids": []}',11,0);
UPDATE `page_sections` SET `sort_order` = 12 WHERE `page_id` = 1 AND `section_key` = 'contact';


INSERT INTO `schema_migrations` (`version`) VALUES ('003_admin_cms');
