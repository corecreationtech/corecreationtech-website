-- =====================================================================
--  CoreCreationTech — database schema (MySQL 5.7+ / MariaDB 10.3+)
--  Import into an EXISTING, EMPTY database (phpMyAdmin → select DB → Import).
--  No CREATE DATABASE / USE statements on purpose.
--  Then import seed.sql. See database/README.md.
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Users, roles, permissions
-- ---------------------------------------------------------------------
CREATE TABLE `roles` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(60)  NOT NULL,
  `slug`        VARCHAR(60)  NOT NULL,
  `description` VARCHAR(255) NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
  `id`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug`   VARCHAR(80)  NOT NULL COMMENT 'module.action, e.g. services.edit',
  `name`   VARCHAR(120) NOT NULL,
  `module` VARCHAR(40)  NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permissions_slug` (`slug`),
  KEY `idx_permissions_module` (`module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_permissions` (
  `role_id`       INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  KEY `idx_rp_permission` (`permission_id`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id`             INT UNSIGNED NOT NULL,
  `name`                VARCHAR(100) NOT NULL,
  `username`            VARCHAR(40)  NOT NULL,
  `email`               VARCHAR(190) NULL,
  `password_hash`       VARCHAR(255) NOT NULL,
  `status`              ENUM('active','disabled') NOT NULL DEFAULT 'active',
  `last_login_at`       DATETIME     NULL,
  `password_changed_at` DATETIME     NULL,
  `created_at`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`          DATETIME     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_resets` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64)     NOT NULL COMMENT 'sha256 of the emailed token; the token itself is never stored',
  `expires_at` DATETIME     NOT NULL,
  `used_at`    DATETIME     NULL,
  `ip_hash`    CHAR(64)     NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pr_token` (`token_hash`),
  KEY `idx_pr_user` (`user_id`),
  CONSTRAINT `fk_pr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `login_attempts` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_hash`      CHAR(64)    NOT NULL,
  `username`     VARCHAR(60) NULL,
  `success`      TINYINT(1)  NOT NULL DEFAULT 0,
  `attempted_at` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_la_ip_time` (`ip_hash`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Media library (single place for every uploaded file)
-- ---------------------------------------------------------------------
CREATE TABLE `media` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uploaded_by`   INT UNSIGNED NULL,
  `folder`        VARCHAR(60)  NOT NULL DEFAULT 'general',
  `kind`          ENUM('image','video','audio','document') NOT NULL DEFAULT 'image',
  `file_name`     VARCHAR(190) NOT NULL COMMENT 'stored name inside uploads/<folder>/',
  `original_name` VARCHAR(190) NULL,
  `mime_type`     VARCHAR(60)  NOT NULL,
  `size_bytes`    INT UNSIGNED NOT NULL DEFAULT 0,
  `width`         SMALLINT UNSIGNED NULL,
  `height`        SMALLINT UNSIGNED NULL,
  `alt_text`      VARCHAR(255) NULL,
  `title`         VARCHAR(190) NULL,
  `caption`       VARCHAR(255) NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`    DATETIME     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_media_file` (`folder`, `file_name`),
  KEY `idx_media_kind` (`kind`),
  KEY `idx_media_uploader` (`uploaded_by`),
  CONSTRAINT `fk_media_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Pages and their sections (home page = page with slug 'home')
-- ---------------------------------------------------------------------
CREATE TABLE `pages` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id`    INT UNSIGNED NULL,
  `title`        VARCHAR(160) NOT NULL,
  `slug`         VARCHAR(160) NOT NULL,
  `template`     VARCHAR(60)  NOT NULL DEFAULT 'default',
  `banner_heading`     VARCHAR(255) NULL,
  `banner_description` TEXT         NULL,
  `banner_media_id`    INT UNSIGNED NULL,
  `featured_media_id`  INT UNSIGNED NULL,
  `excerpt`      TEXT         NULL,
  `content`      LONGTEXT     NULL,
  `cta`          LONGTEXT     NULL COMMENT 'JSON {title,text,label,url}',
  `is_featured`  TINYINT(1)   NOT NULL DEFAULT 0,
  `status`       ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  `sort_order`   INT          NOT NULL DEFAULT 0,
  `published_at` DATETIME     NULL,
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`   DATETIME     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pages_slug` (`slug`),
  KEY `idx_pages_status` (`status`, `sort_order`),
  KEY `idx_pages_parent` (`parent_id`),
  KEY `idx_pages_banner` (`banner_media_id`),
  KEY `idx_pages_featured` (`featured_media_id`),
  CONSTRAINT `fk_pages_parent` FOREIGN KEY (`parent_id`) REFERENCES `pages` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pages_banner` FOREIGN KEY (`banner_media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pages_featured` FOREIGN KEY (`featured_media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `page_sections` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `page_id`     INT UNSIGNED NOT NULL,
  `section_key` VARCHAR(60)  NOT NULL COMMENT 'hero, about, why, process, contact …',
  `type`        VARCHAR(40)  NOT NULL DEFAULT 'content',
  `eyebrow`     VARCHAR(120) NULL,
  `title`       VARCHAR(255) NULL,
  `subtitle`    TEXT         NULL,
  `body`        MEDIUMTEXT   NULL,
  `settings`    LONGTEXT     NULL COMMENT 'JSON: buttons, items, layout options',
  `media_id`    INT UNSIGNED NULL,
  `sort_order`  INT          NOT NULL DEFAULT 0,
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ps_page_key` (`page_id`, `section_key`),
  KEY `idx_ps_order` (`page_id`, `sort_order`),
  KEY `idx_ps_media` (`media_id`),
  CONSTRAINT `fk_ps_page` FOREIGN KEY (`page_id`) REFERENCES `pages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ps_media` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Technologies & industries (shared lookups)
-- ---------------------------------------------------------------------
CREATE TABLE `technologies` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(80)  NOT NULL,
  `slug`       VARCHAR(80)  NOT NULL,
  `icon`       VARCHAR(40)  NULL,
  `sort_order` INT          NOT NULL DEFAULT 0,
  `status`     ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tech_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `industries` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(80)  NOT NULL,
  `slug`        VARCHAR(80)  NOT NULL,
  `description` TEXT         NULL,
  `sort_order`  INT          NOT NULL DEFAULT 0,
  `status`      ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_industry_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Services
-- ---------------------------------------------------------------------
CREATE TABLE `service_categories` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(120) NOT NULL,
  `slug`        VARCHAR(120) NOT NULL,
  `description` TEXT         NULL,
  `icon`        VARCHAR(40)  NULL,
  `sort_order`  INT          NOT NULL DEFAULT 0,
  `status`      ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`  DATETIME     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_scat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `services` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id`       INT UNSIGNED NULL,
  `title`             VARCHAR(160) NOT NULL,
  `slug`              VARCHAR(160) NOT NULL,
  `short_description` VARCHAR(500) NULL,
  `description`       MEDIUMTEXT   NULL,
  `icon`              VARCHAR(40)  NOT NULL DEFAULT 'web' COMMENT 'key from app/config/icons.php',
  `image_id`          INT UNSIGNED NULL,
  `banner_media_id`   INT UNSIGNED NULL,
  `cta`               LONGTEXT     NULL COMMENT 'JSON {title,text,label,url}',
  `is_featured`       TINYINT(1)   NOT NULL DEFAULT 0,
  `status`            ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
  `sort_order`        INT          NOT NULL DEFAULT 0,
  `created_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`        DATETIME     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_services_slug` (`slug`),
  KEY `idx_services_list` (`status`, `sort_order`),
  KEY `idx_services_cat` (`category_id`),
  KEY `idx_services_image` (`image_id`),
  CONSTRAINT `fk_services_cat` FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_services_image` FOREIGN KEY (`image_id`) REFERENCES `media` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_services_banner` FOREIGN KEY (`banner_media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- features / benefits / process steps / short tags of a service
CREATE TABLE `service_items` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `service_id`  INT UNSIGNED NOT NULL,
  `type`        ENUM('feature','benefit','process_step','tag') NOT NULL,
  `title`       VARCHAR(190) NOT NULL,
  `description` TEXT         NULL,
  `sort_order`  INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_si_service_type` (`service_id`, `type`, `sort_order`),
  CONSTRAINT `fk_si_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `service_technologies` (
  `service_id`    INT UNSIGNED NOT NULL,
  `technology_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`service_id`, `technology_id`),
  KEY `idx_st_tech` (`technology_id`),
  CONSTRAINT `fk_st_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_st_tech` FOREIGN KEY (`technology_id`) REFERENCES `technologies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE `service_industries` (
  `service_id`  INT UNSIGNED NOT NULL,
  `industry_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`service_id`, `industry_id`),
  KEY `idx_sind_industry` (`industry_id`),
  CONSTRAINT `fk_sind_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sind_industry` FOREIGN KEY (`industry_id`) REFERENCES `industries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `service_related` (
  `service_id` INT UNSIGNED NOT NULL,
  `related_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`service_id`, `related_id`),
  KEY `idx_srel_related` (`related_id`),
  CONSTRAINT `fk_srel_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_srel_related` FOREIGN KEY (`related_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Portfolio
-- ---------------------------------------------------------------------
CREATE TABLE `project_categories` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(120) NOT NULL,
  `slug`       VARCHAR(120) NOT NULL,
  `sort_order` INT          NOT NULL DEFAULT 0,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pcat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `projects` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id`    INT UNSIGNED NULL,
  `industry_id`    INT UNSIGNED NULL,
  `title`          VARCHAR(160) NOT NULL,
  `slug`           VARCHAR(160) NOT NULL,
  `subtitle`       VARCHAR(190) NULL,
  `client_name`    VARCHAR(160) NULL,
  `summary`        VARCHAR(500) NULL,
  `description`    MEDIUMTEXT   NULL,
  `objectives`     TEXT         NULL,
  `challenges`     TEXT         NULL,
  `solutions`      TEXT         NULL,
  `outcomes`       TEXT         NULL COMMENT 'verified outcomes only',
  `cover_media_id` INT UNSIGNED NULL,
  `external_url`   VARCHAR(300) NULL,
  `mock_html`      MEDIUMTEXT   NULL COMMENT 'built-in illustration of the starter projects (trusted, not editable from admin)',
  `completed_on`   DATE         NULL,
  `is_featured`    TINYINT(1)   NOT NULL DEFAULT 0,
  `status`         ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
  `sort_order`     INT          NOT NULL DEFAULT 0,
  `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`     DATETIME     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_projects_slug` (`slug`),
  KEY `idx_projects_list` (`status`, `sort_order`),
  KEY `idx_projects_cat` (`category_id`),
  KEY `idx_projects_industry` (`industry_id`),
  KEY `idx_projects_cover` (`cover_media_id`),
  CONSTRAINT `fk_projects_cat` FOREIGN KEY (`category_id`) REFERENCES `project_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_projects_industry` FOREIGN KEY (`industry_id`) REFERENCES `industries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_projects_cover` FOREIGN KEY (`cover_media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `project_items` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id`  INT UNSIGNED NOT NULL,
  `type`        ENUM('feature','outcome') NOT NULL DEFAULT 'feature',
  `title`       VARCHAR(190) NOT NULL,
  `description` TEXT         NULL,
  `sort_order`  INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_pi_project` (`project_id`, `type`, `sort_order`),
  CONSTRAINT `fk_pi_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `project_media` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` INT UNSIGNED NOT NULL,
  `media_id`   INT UNSIGNED NOT NULL,
  `caption`    VARCHAR(255) NULL,
  `sort_order` INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pm_pair` (`project_id`, `media_id`),
  KEY `idx_pm_media` (`media_id`),
  CONSTRAINT `fk_pm_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pm_media` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `project_services` (
  `project_id` INT UNSIGNED NOT NULL,
  `service_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`project_id`, `service_id`),
  KEY `idx_ps2_service` (`service_id`),
  CONSTRAINT `fk_ps2_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ps2_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `project_technologies` (
  `project_id`    INT UNSIGNED NOT NULL,
  `technology_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`project_id`, `technology_id`),
  KEY `idx_pt_tech` (`technology_id`),
  CONSTRAINT `fk_pt_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pt_tech` FOREIGN KEY (`technology_id`) REFERENCES `technologies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Blog
-- ---------------------------------------------------------------------
CREATE TABLE `blog_categories` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(120) NOT NULL,
  `slug`        VARCHAR(120) NOT NULL,
  `description` TEXT         NULL,
  `sort_order`  INT          NOT NULL DEFAULT 0,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`  DATETIME     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bcat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blog_posts` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id`     INT UNSIGNED NULL,
  `author_id`       INT UNSIGNED NULL,
  `title`           VARCHAR(200) NOT NULL,
  `slug`            VARCHAR(200) NOT NULL,
  `excerpt`         VARCHAR(500) NULL,
  `content`         LONGTEXT     NULL,
  `toc`             LONGTEXT     NULL COMMENT 'JSON table of contents built from headings',
  `cover_media_id`  INT UNSIGNED NULL,
  `reading_minutes` SMALLINT UNSIGNED NULL,
  `is_featured`     TINYINT(1)   NOT NULL DEFAULT 0,
  `status`          ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  `published_at`    DATETIME     NULL,
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`      DATETIME     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_posts_slug` (`slug`),
  KEY `idx_posts_list` (`status`, `published_at`),
  KEY `idx_posts_cat` (`category_id`),
  KEY `idx_posts_author` (`author_id`),
  KEY `idx_posts_cover` (`cover_media_id`),
  CONSTRAINT `fk_posts_cat` FOREIGN KEY (`category_id`) REFERENCES `blog_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_posts_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_posts_cover` FOREIGN KEY (`cover_media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tags` (
  `id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80)  NOT NULL,
  `slug` VARCHAR(80)  NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tags_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blog_post_tags` (
  `post_id` INT UNSIGNED NOT NULL,
  `tag_id`  INT UNSIGNED NOT NULL,
  PRIMARY KEY (`post_id`, `tag_id`),
  KEY `idx_bpt_tag` (`tag_id`),
  CONSTRAINT `fk_bpt_post` FOREIGN KEY (`post_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bpt_tag` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blog_related` (
  `post_id`    INT UNSIGNED NOT NULL,
  `related_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`post_id`, `related_id`),
  KEY `idx_brel_related` (`related_id`),
  CONSTRAINT `fk_brel_post` FOREIGN KEY (`post_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_brel_related` FOREIGN KEY (`related_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blog_post_services` (
  `post_id`    INT UNSIGNED NOT NULL,
  `service_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`post_id`, `service_id`),
  KEY `idx_bps_service` (`service_id`),
  CONSTRAINT `fk_bps_post` FOREIGN KEY (`post_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bps_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- FAQs (reusable, assigned to pages / services / projects / posts)
-- ---------------------------------------------------------------------
CREATE TABLE `faqs` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question`   VARCHAR(300) NOT NULL,
  `answer`     TEXT         NOT NULL,
  `status`     ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
  `sort_order` INT          NOT NULL DEFAULT 0,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME     NULL,
  PRIMARY KEY (`id`),
  KEY `idx_faqs_status` (`status`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `faq_assignments` (
  `faq_id`      INT UNSIGNED NOT NULL,
  `entity_type` ENUM('page','service','project','post') NOT NULL,
  `entity_id`   INT UNSIGNED NOT NULL,
  `sort_order`  INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (`faq_id`, `entity_type`, `entity_id`),
  KEY `idx_fa_entity` (`entity_type`, `entity_id`, `sort_order`),
  CONSTRAINT `fk_fa_faq` FOREIGN KEY (`faq_id`) REFERENCES `faqs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- People & social proof (start empty — add only real data)
-- ---------------------------------------------------------------------
CREATE TABLE `team_members` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`         VARCHAR(120) NOT NULL,
  `slug`         VARCHAR(120) NOT NULL,
  `role_title`   VARCHAR(120) NULL,
  `bio`          TEXT         NULL,
  `photo_id`     INT UNSIGNED NULL,
  `linkedin_url` VARCHAR(300) NULL,
  `email`        VARCHAR(190) NULL,
  `status`       ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
  `sort_order`   INT          NOT NULL DEFAULT 0,
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`   DATETIME     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_team_slug` (`slug`),
  KEY `idx_team_photo` (`photo_id`),
  CONSTRAINT `fk_team_photo` FOREIGN KEY (`photo_id`) REFERENCES `media` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `testimonials` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `author_name` VARCHAR(120) NOT NULL,
  `author_role` VARCHAR(120) NULL,
  `company`     VARCHAR(160) NULL,
  `content`     TEXT         NOT NULL,
  `rating`      TINYINT UNSIGNED NULL,
  `photo_id`    INT UNSIGNED NULL,
  `project_id`  INT UNSIGNED NULL,
  `status`      ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  `sort_order`  INT          NOT NULL DEFAULT 0,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`  DATETIME     NULL,
  PRIMARY KEY (`id`),
  KEY `idx_testi_status` (`status`, `sort_order`),
  KEY `idx_testi_photo` (`photo_id`),
  KEY `idx_testi_project` (`project_id`),
  CONSTRAINT `fk_testi_photo` FOREIGN KEY (`photo_id`) REFERENCES `media` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_testi_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `clients` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(160) NOT NULL,
  `slug`        VARCHAR(160) NOT NULL,
  `type`        ENUM('client','partner') NOT NULL DEFAULT 'client',
  `logo_id`     INT UNSIGNED NULL,
  `website_url` VARCHAR(300) NULL,
  `industry_id` INT UNSIGNED NULL,
  `status`      ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  `sort_order`  INT          NOT NULL DEFAULT 0,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`  DATETIME     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_clients_slug` (`slug`),
  KEY `idx_clients_logo` (`logo_id`),
  KEY `idx_clients_industry` (`industry_id`),
  CONSTRAINT `fk_clients_logo` FOREIGN KEY (`logo_id`) REFERENCES `media` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_clients_industry` FOREIGN KEY (`industry_id`) REFERENCES `industries` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Enquiries (contact form)
-- ---------------------------------------------------------------------
CREATE TABLE `enquiries` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id`   VARCHAR(24)  NOT NULL COMMENT 'random id used in admin URLs',
  `name`        VARCHAR(80)  NOT NULL,
  `business`    VARCHAR(100) NULL,
  `phone`       VARCHAR(15)  NOT NULL,
  `email`       VARCHAR(190) NULL,
  `budget`      VARCHAR(60)  NULL,
  `brief`       TEXT         NULL,
  `status`      ENUM('new','contacted','in_progress','follow_up','converted','closed','rejected','spam') NOT NULL DEFAULT 'new',
  `is_read`     TINYINT(1)   NOT NULL DEFAULT 0,
  `mailed`      TINYINT(1)   NOT NULL DEFAULT 0,
  `source`      VARCHAR(30)  NOT NULL DEFAULT 'website',
  `source_page` VARCHAR(300) NULL,
  `referrer`    VARCHAR(300) NULL,
  `utm_source`  VARCHAR(120) NULL,
  `utm_medium`  VARCHAR(120) NULL,
  `utm_campaign` VARCHAR(120) NULL,
  `utm_term`    VARCHAR(120) NULL,
  `utm_content` VARCHAR(120) NULL,
  `assigned_to` INT UNSIGNED NULL,
  `follow_up_at` DATETIME    NULL,
  `ip_hash`     CHAR(64)     NULL,
  `user_agent`  VARCHAR(255) NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`  DATETIME     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_enq_public` (`public_id`),
  KEY `idx_enq_list` (`status`, `created_at`),
  KEY `idx_enq_read` (`is_read`),
  KEY `idx_enq_phone` (`phone`),
  KEY `idx_enq_assigned` (`assigned_to`),
  KEY `idx_enq_follow` (`follow_up_at`),
  KEY `idx_enq_ip` (`ip_hash`, `created_at`),
  CONSTRAINT `fk_enq_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- services picked in the form (service_id when it matches a service, label always kept as typed/shown)
CREATE TABLE `enquiry_services` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `enquiry_id` INT UNSIGNED NOT NULL,
  `service_id` INT UNSIGNED NULL,
  `label`      VARCHAR(160) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_es_enquiry` (`enquiry_id`),
  KEY `idx_es_service` (`service_id`),
  CONSTRAINT `fk_es_enquiry` FOREIGN KEY (`enquiry_id`) REFERENCES `enquiries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_es_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `enquiry_notes` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `enquiry_id` INT UNSIGNED NOT NULL,
  `user_id`    INT UNSIGNED NULL,
  `note`       TEXT         NOT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_en_enquiry` (`enquiry_id`, `created_at`),
  KEY `idx_en_user` (`user_id`),
  CONSTRAINT `fk_en_enquiry` FOREIGN KEY (`enquiry_id`) REFERENCES `enquiries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_en_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Navigation & footer
-- ---------------------------------------------------------------------
CREATE TABLE `menus` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(80)  NOT NULL,
  `location`   VARCHAR(40)  NOT NULL COMMENT 'header, footer …',
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_menus_location` (`location`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `menu_items` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `menu_id`    INT UNSIGNED NOT NULL,
  `parent_id`  INT UNSIGNED NULL,
  `page_id`    INT UNSIGNED NULL,
  `label`      VARCHAR(80)  NOT NULL,
  `link_type`  ENUM('url','page','service','project','post','service_category') NOT NULL DEFAULT 'url',
  `ref_id`     INT UNSIGNED NULL COMMENT 'id of the linked page/service/… — URL follows slug changes',
  `url`        VARCHAR(300) NULL,
  `target`     ENUM('_self','_blank') NOT NULL DEFAULT '_self',
  `sort_order` INT          NOT NULL DEFAULT 0,
  `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mi_menu` (`menu_id`, `parent_id`, `sort_order`),
  KEY `idx_mi_parent` (`parent_id`),
  KEY `idx_mi_page` (`page_id`),
  CONSTRAINT `fk_mi_menu` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mi_parent` FOREIGN KEY (`parent_id`) REFERENCES `menu_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mi_page` FOREIGN KEY (`page_id`) REFERENCES `pages` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `footer_sections` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`      VARCHAR(80)  NOT NULL,
  `type`       ENUM('links','text','contact','social') NOT NULL DEFAULT 'links',
  `content`    TEXT         NULL,
  `sort_order` INT          NOT NULL DEFAULT 0,
  `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `footer_links` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `section_id` INT UNSIGNED NOT NULL,
  `label`      VARCHAR(80)  NOT NULL,
  `link_type`  ENUM('url','page','service','project','post','service_category') NOT NULL DEFAULT 'url',
  `ref_id`     INT UNSIGNED NULL,
  `url`        VARCHAR(300) NULL,
  `target`     ENUM('_self','_blank') NOT NULL DEFAULT '_self',
  `sort_order` INT          NOT NULL DEFAULT 0,
  `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_fl_section` (`section_id`, `sort_order`),
  CONSTRAINT `fk_fl_section` FOREIGN KEY (`section_id`) REFERENCES `footer_sections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- SEO, structured data, redirects
-- ---------------------------------------------------------------------
CREATE TABLE `seo_meta` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `entity_type`      ENUM('page','service','project','post','service_category','project_category','blog_category') NOT NULL,
  `entity_id`        INT UNSIGNED NOT NULL,
  `meta_title`       VARCHAR(190) NULL,
  `meta_description` VARCHAR(320) NULL,
  `focus_keyword`    VARCHAR(120) NULL,
  `canonical_url`    VARCHAR(300) NULL,
  `robots`           VARCHAR(80)  NULL,
  `og_title`         VARCHAR(190) NULL,
  `og_description`   VARCHAR(320) NULL,
  `og_image_id`      INT UNSIGNED NULL,
  `twitter_title`       VARCHAR(190) NULL,
  `twitter_description` VARCHAR(320) NULL,
  `breadcrumb_title`    VARCHAR(120) NULL,
  `schema_type`         VARCHAR(60)  NULL,
  `schema_json`      LONGTEXT     NULL COMMENT 'extra JSON-LD for this item',
  `created_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_seo_entity` (`entity_type`, `entity_id`),
  KEY `idx_seo_og` (`og_image_id`),
  CONSTRAINT `fk_seo_og` FOREIGN KEY (`og_image_id`) REFERENCES `media` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `schema_settings` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `schema_type` VARCHAR(60)  NOT NULL COMMENT 'Organization, WebSite, LocalBusiness …',
  `data`        LONGTEXT     NOT NULL COMMENT 'JSON-LD object',
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_schema_type` (`schema_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `redirects` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `source_path` VARCHAR(300) NOT NULL,
  `target_url`  VARCHAR(300) NOT NULL,
  `status_code` SMALLINT UNSIGNED NOT NULL DEFAULT 301,
  `hits`        INT UNSIGNED NOT NULL DEFAULT 0,
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_redirect_source` (`source_path`(191))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Settings (site, contact, social, mail — secrets stay in app/config/config.php)
-- ---------------------------------------------------------------------
CREATE TABLE `settings` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_key`   VARCHAR(40)  NOT NULL COMMENT 'site, contact, social, mail, seo',
  `setting_key` VARCHAR(80)  NOT NULL,
  `value`       TEXT         NULL,
  `type`        ENUM('string','text','int','bool','json','email','url') NOT NULL DEFAULT 'string',
  `is_public`   TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1 = may be sent to the website',
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_settings_key` (`group_key`, `setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Activity log & backup history
-- ---------------------------------------------------------------------
CREATE TABLE `activity_logs` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NULL,
  `action`      VARCHAR(60)  NOT NULL COMMENT 'login, create, update, delete …',
  `entity_type` VARCHAR(60)  NULL,
  `entity_id`   VARCHAR(40)  NULL,
  `description` VARCHAR(500) NULL,
  `ip_hash`     CHAR(64)     NULL,
  `user_agent`  VARCHAR(255) NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_al_user` (`user_id`, `created_at`),
  KEY `idx_al_entity` (`entity_type`, `entity_id`),
  KEY `idx_al_time` (`created_at`),
  CONSTRAINT `fk_al_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `backups` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `file_name`  VARCHAR(190) NOT NULL,
  `type`       ENUM('database','files','full') NOT NULL DEFAULT 'database',
  `size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `status`     ENUM('running','done','failed') NOT NULL DEFAULT 'done',
  `notes`      VARCHAR(255) NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_backups_user` (`created_by`),
  CONSTRAINT `fk_backups_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Applied migrations (used by database/migrations/)
-- ---------------------------------------------------------------------
CREATE TABLE `schema_migrations` (
  `version`    VARCHAR(60) NOT NULL,
  `applied_at` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `schema_migrations` (`version`) VALUES ('001_initial_schema'), ('003_admin_cms'), ('004_multipage_site'), ('005_performance_indexes'), ('006_refine_page_sections'), ('007_about_dedup'), ('008_about_hero_heading');

SET FOREIGN_KEY_CHECKS = 1;
