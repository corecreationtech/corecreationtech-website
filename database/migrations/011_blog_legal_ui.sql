-- =====================================================================
--  011_blog_legal_ui (MySQL / MariaDB) — run AFTER 010_small_fixes.
--  * Header navigation: removes "Blogs" from header menu_items (desktop &
--    mobile), while keeping "Blogs" in the footer Explore section.
--  * Blog featured images: registers all 10 locally stored 1200x675 WebP
--    monochrome visuals in `media` and links them to the 10 blog posts by
--    stable slug (only when cover_media_id IS NULL, preserving any custom
--    image uploaded by an administrator).
--  Idempotent: safe to run more than once. No TRUNCATE / DROP / unrestricted DELETE.
-- =====================================================================

-- 1. Remove Blogs from header navigation (footer Explore link remains active)
DELETE FROM `menu_items`
WHERE `menu_id` = (SELECT `id` FROM `menus` WHERE `location` = 'header' ORDER BY `id` LIMIT 1)
  AND `link_type` = 'url'
  AND `url` = '/blogs'
  AND `label` = 'Blogs';

-- Ensure footer Explore keeps the Blogs link active
INSERT INTO `footer_links` (`section_id`,`label`,`link_type`,`ref_id`,`url`,`target`,`sort_order`,`is_active`)
SELECT f.`id`, 'Blogs', 'url', NULL, '/blogs', '_self', 5, 1
FROM `footer_sections` f
WHERE f.`title` = 'Explore' AND f.`type` = 'links'
  AND NOT EXISTS (SELECT 1 FROM `footer_links` x WHERE x.`section_id` = f.`id` AND x.`url` = '/blogs');

-- 2. Register 10 local optimized 1200x675 WebP blog visuals in `media`
INSERT IGNORE INTO `media` (`folder`,`kind`,`file_name`,`original_name`,`mime_type`,`size_bytes`,`width`,`height`,`alt_text`,`title`,`caption`,`created_at`,`updated_at`) VALUES
('blog','image','website-development-cost-india.webp','website-development-cost-india.webp','image/webp',53220,1200,675,'Minimalist matte black and silver laptop displaying an abstract modular website interface','Website Development Cost in India','Original monochrome 3D visual generated for CoreCreationTech (1200x675 WebP).',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP),
('blog','image','static-vs-dynamic-websites.webp','static-vs-dynamic-websites.webp','image/webp',30076,1200,675,'Monochrome 3D illustration comparing two contrasting static and dynamic website interface architectures','Static vs Dynamic Websites','Original monochrome 3D visual generated for CoreCreationTech (1200x675 WebP).',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP),
('blog','image','choosing-website-development-company.webp','choosing-website-development-company.webp','image/webp',18644,1200,675,'Clean monochrome architectural digital workspace with sleek monitor and modular UI grid planes','Choosing a Website Development Company','Original monochrome 3D visual generated for CoreCreationTech (1200x675 WebP).',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP),
('blog','image','seo-vs-aeo-vs-geo.webp','seo-vs-aeo-vs-geo.webp','image/webp',85944,1200,675,'Abstract monochrome 3D visualization of search discovery nodes and AI answer pathways converging on a crystal lens','SEO vs AEO vs GEO','Original monochrome 3D visual generated for CoreCreationTech (1200x675 WebP).',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP),
('blog','image','crm-vs-erp-software.webp','crm-vs-erp-software.webp','image/webp',85962,1200,675,'Sleek monochrome 3D interconnected CRM and ERP business management dashboard panels','CRM vs ERP Software','Original monochrome 3D visual generated for CoreCreationTech (1200x675 WebP).',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP),
('blog','image','custom-vs-ready-made-software.webp','custom-vs-ready-made-software.webp','image/webp',43084,1200,675,'Abstract monochrome 3D modular software blocks and customizable digital architecture components','Custom vs Ready-Made Software','Original monochrome 3D visual generated for CoreCreationTech (1200x675 WebP).',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP),
('blog','image','ecommerce-website-development.webp','ecommerce-website-development.webp','image/webp',43586,1200,675,'Minimal monochrome 3D digital e-commerce storefront and modern online shopping interface mockup','E-Commerce Website Development','Original monochrome 3D visual generated for CoreCreationTech (1200x675 WebP).',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP),
('blog','image','whatsapp-business-automation.webp','whatsapp-business-automation.webp','image/webp',36066,1200,675,'Matte black and silver smartphone surrounded by monochrome automated chat bubbles and workflow nodes','WhatsApp Business Automation','Original monochrome 3D visual generated for CoreCreationTech (1200x675 WebP).',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP),
('blog','image','website-speed-security-responsiveness.webp','website-speed-security-responsiveness.webp','image/webp',27108,1200,675,'Monochrome 3D laptop and smartphone paired with a geometric security shield and performance visual','Website Speed, Security and Responsiveness','Original monochrome 3D visual generated for CoreCreationTech (1200x675 WebP).',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP),
('blog','image','ai-business-automation.webp','ai-business-automation.webp','image/webp',44932,1200,675,'Premium monochrome 3D AI neural core connected to automated business workflow cards','AI and Business Automation','Original monochrome 3D visual generated for CoreCreationTech (1200x675 WebP).',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP);

-- 3. Associate featured images with the 10 blog posts by stable slug (only if unset)
UPDATE `blog_posts` SET `cover_media_id` = (SELECT `id` FROM `media` WHERE `folder` = 'blog' AND `file_name` = 'website-development-cost-india.webp' AND `deleted_at` IS NULL LIMIT 1), `updated_at` = CURRENT_TIMESTAMP WHERE `slug` = 'website-development-cost-india-pricing-factors' AND `cover_media_id` IS NULL;
UPDATE `blog_posts` SET `cover_media_id` = (SELECT `id` FROM `media` WHERE `folder` = 'blog' AND `file_name` = 'static-vs-dynamic-websites.webp' AND `deleted_at` IS NULL LIMIT 1), `updated_at` = CURRENT_TIMESTAMP WHERE `slug` = 'static-vs-dynamic-websites' AND `cover_media_id` IS NULL;
UPDATE `blog_posts` SET `cover_media_id` = (SELECT `id` FROM `media` WHERE `folder` = 'blog' AND `file_name` = 'choosing-website-development-company.webp' AND `deleted_at` IS NULL LIMIT 1), `updated_at` = CURRENT_TIMESTAMP WHERE `slug` = 'how-to-choose-website-development-company' AND `cover_media_id` IS NULL;
UPDATE `blog_posts` SET `cover_media_id` = (SELECT `id` FROM `media` WHERE `folder` = 'blog' AND `file_name` = 'seo-vs-aeo-vs-geo.webp' AND `deleted_at` IS NULL LIMIT 1), `updated_at` = CURRENT_TIMESTAMP WHERE `slug` = 'seo-vs-aeo-vs-geo' AND `cover_media_id` IS NULL;
UPDATE `blog_posts` SET `cover_media_id` = (SELECT `id` FROM `media` WHERE `folder` = 'blog' AND `file_name` = 'crm-vs-erp-software.webp' AND `deleted_at` IS NULL LIMIT 1), `updated_at` = CURRENT_TIMESTAMP WHERE `slug` = 'crm-vs-erp-which-software-does-your-business-need' AND `cover_media_id` IS NULL;
UPDATE `blog_posts` SET `cover_media_id` = (SELECT `id` FROM `media` WHERE `folder` = 'blog' AND `file_name` = 'custom-vs-ready-made-software.webp' AND `deleted_at` IS NULL LIMIT 1), `updated_at` = CURRENT_TIMESTAMP WHERE `slug` = 'custom-software-vs-ready-made-software' AND `cover_media_id` IS NULL;
UPDATE `blog_posts` SET `cover_media_id` = (SELECT `id` FROM `media` WHERE `folder` = 'blog' AND `file_name` = 'ecommerce-website-development.webp' AND `deleted_at` IS NULL LIMIT 1), `updated_at` = CURRENT_TIMESTAMP WHERE `slug` = 'ecommerce-website-development-guide' AND `cover_media_id` IS NULL;
UPDATE `blog_posts` SET `cover_media_id` = (SELECT `id` FROM `media` WHERE `folder` = 'blog' AND `file_name` = 'whatsapp-business-automation.webp' AND `deleted_at` IS NULL LIMIT 1), `updated_at` = CURRENT_TIMESTAMP WHERE `slug` = 'whatsapp-automation-customer-enquiries' AND `cover_media_id` IS NULL;
UPDATE `blog_posts` SET `cover_media_id` = (SELECT `id` FROM `media` WHERE `folder` = 'blog' AND `file_name` = 'website-speed-security-responsiveness.webp' AND `deleted_at` IS NULL LIMIT 1), `updated_at` = CURRENT_TIMESTAMP WHERE `slug` = 'website-speed-security-mobile-responsiveness' AND `cover_media_id` IS NULL;
UPDATE `blog_posts` SET `cover_media_id` = (SELECT `id` FROM `media` WHERE `folder` = 'blog' AND `file_name` = 'ai-business-automation.webp' AND `deleted_at` IS NULL LIMIT 1), `updated_at` = CURRENT_TIMESTAMP WHERE `slug` = 'ai-business-automation-everyday-operations' AND `cover_media_id` IS NULL;

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('011_blog_legal_ui');
