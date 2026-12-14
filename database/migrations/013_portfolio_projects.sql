-- =====================================================================
--  013_portfolio_projects (MySQL / MariaDB) — run AFTER 012_pricing_usp_and_about_ui.
--  * Adds Mobile Apps project category and React Native technology if absent.
--  * Inserts the 7 real portfolio projects (published, with external URLs,
--    built-in visual previews until custom screenshots are uploaded, linked
--    services, technologies, and SEO metadata).
--  Idempotent: safe to run more than once. Preserves existing records.
-- =====================================================================

INSERT IGNORE INTO `project_categories` (`name`, `slug`, `sort_order`) VALUES ('Mobile Apps', 'mobile-apps', 5);
INSERT IGNORE INTO `technologies` (`name`, `slug`, `status`, `sort_order`) VALUES ('React Native', 'react-native', 'published', 9);

-- 1. Real Estate App (Expo / React Native)
INSERT INTO `projects` (`category_id`, `title`, `slug`, `subtitle`, `summary`, `description`, `external_url`, `mock_html`, `is_featured`, `status`, `sort_order`, `created_at`, `updated_at`)
SELECT (SELECT `id` FROM `project_categories` WHERE `slug` = 'mobile-apps' LIMIT 1),
       'Real Estate App',
       'real-estate-app',
       'Mobile App · Android & iOS',
       'Cross-platform real estate mobile application built with React Native and Expo for browsing property listings and connecting buyers with agents.',
       '<p>A cross-platform mobile application for real estate discovery, built using React Native and Expo for both Android and iOS devices.</p><p>Designed for smooth property browsing, structured listing details, and direct buyer enquiry workflows on mobile.</p>',
       'https://expo.dev/accounts/harshpanchal372/projects/real-estate-app/builds/f00010d3-8904-49d3-8aed-50f21164d774',
       '<div class="mock m-engage parallax"><div class="m-bar"><i></i><i></i><i></i></div><div class="m-body m-dash"><div class="m-side"><b></b><b></b><b></b><b></b></div><div class="m-main"><div class="m-kpis"><b></b><b></b><b></b></div><div class="m-chart"><i style="--h:42%"></i><i style="--h:68%"></i><i style="--h:55%"></i><i style="--h:82%"></i><i style="--h:64%"></i><i style="--h:90%"></i></div></div></div></div>',
       1, 'published', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM `project_categories`
WHERE `slug` = 'mobile-apps'
  AND NOT EXISTS (SELECT 1 FROM `projects` WHERE `slug` = 'real-estate-app');

-- 2. Shree Sobha Education Group (Manguru)
INSERT INTO `projects` (`category_id`, `title`, `slug`, `subtitle`, `summary`, `description`, `external_url`, `mock_html`, `is_featured`, `status`, `sort_order`, `created_at`, `updated_at`)
SELECT (SELECT `id` FROM `project_categories` WHERE `slug` = 'websites' LIMIT 1),
       'Shree Sobha Education Group',
       'shree-sobha-education-group',
       'Education · Web Platform',
       'Multi-branch education group website with admissions showcase, branch information, facilities, campus gallery, and online admission enquiry.',
       '<p>Official web platform for Shree Sobha Education Group, presenting multiple branches, academic facilities, campus events, photo galleries, and admissions information.</p><p>Built for clear navigation by parents and students alongside direct admission enquiries across desktop and mobile devices.</p>',
       'https://manguru.vscubetech.com/',
       '<div class="mock m-ekara parallax"><div class="m-bar"><i></i><i></i><i></i></div><div class="m-body"><div class="m-nav"></div><div class="m-hero-l"><b></b><b></b><b class="s"></b><b class="btnish"></b></div><div class="m-mol"><svg viewBox="0 0 120 120"><g fill="none" stroke="currentColor" stroke-width="2.5"><path d="M60 20 95 40v40L60 100 25 80V40z"/><path d="M60 45 78 55v20L60 85 42 75V55z"/></g><g fill="currentColor"><circle cx="60" cy="20" r="6"/><circle cx="95" cy="40" r="6"/><circle cx="95" cy="80" r="6"/><circle cx="60" cy="100" r="6"/><circle cx="25" cy="80" r="6"/><circle cx="25" cy="40" r="6"/></g></svg></div></div></div>',
       1, 'published', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM `project_categories`
WHERE `slug` = 'websites'
  AND NOT EXISTS (SELECT 1 FROM `projects` WHERE `slug` = 'shree-sobha-education-group');

-- 3. ZaykaHub RMS Portal
INSERT INTO `projects` (`category_id`, `title`, `slug`, `subtitle`, `summary`, `description`, `external_url`, `mock_html`, `is_featured`, `status`, `sort_order`, `created_at`, `updated_at`)
SELECT (SELECT `id` FROM `project_categories` WHERE `slug` = 'business-software' LIMIT 1),
       'ZaykaHub RMS Portal',
       'zaykahub-rms-portal',
       'Restaurant Management · Software',
       'Role-based Restaurant Management System (RMS) portal with dedicated access panels for Super Admin, Manager inventory and analytics, and Kitchen staff.',
       '<p>A role-based Restaurant Management System (RMS) portal engineered to manage restaurant operations across leadership, management, and kitchen teams.</p><p>Features dedicated panels for system configuration, inventory control, staff scheduling, business analytics, and kitchen coordination.</p>',
       'https://zaykahub.vscubetech.com/',
       '<div class="mock m-erp parallax"><div class="m-bar"><i></i><i></i><i></i></div><div class="m-body m-dash"><div class="m-side"><b></b><b></b><b></b><b></b><b></b></div><div class="m-main"><div class="m-table"><i></i><i></i><i></i><i></i><i></i><i></i></div></div></div></div>',
       1, 'published', 2, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM `project_categories`
WHERE `slug` = 'business-software'
  AND NOT EXISTS (SELECT 1 FROM `projects` WHERE `slug` = 'zaykahub-rms-portal');

-- 4. Sringus Biotech Pvt. Ltd.
INSERT INTO `projects` (`category_id`, `title`, `slug`, `subtitle`, `summary`, `description`, `external_url`, `mock_html`, `is_featured`, `status`, `sort_order`, `created_at`, `updated_at`)
SELECT (SELECT `id` FROM `project_categories` WHERE `slug` = 'websites' LIMIT 1),
       'Sringus Biotech Pvt. Ltd.',
       'sringus-biotech',
       'Pharmaceutical · Corporate Web',
       'Corporate pharmaceutical website for Sringus Biotech Pvt. Ltd. showcasing product categories, quality standards, and healthcare partner enquiries.',
       '<p>Corporate website for Sringus Biotech Pvt. Ltd., presenting pharmaceutical product categories including tablets, capsules, injectables, and syrups alongside quality assurance details.</p><p>Structured for clean product discovery and direct enquiries from healthcare partners.</p>',
       'https://sringusbiotech.com/',
       '<div class="mock m-health parallax"><div class="m-bar"><i></i><i></i><i></i></div><div class="m-body"><div class="m-nav"></div><div class="m-split"><div class="m-hero-l"><b></b><b></b><b class="s"></b><b class="btnish"></b></div><div class="m-portrait"></div></div></div></div>',
       0, 'published', 3, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM `project_categories`
WHERE `slug` = 'websites'
  AND NOT EXISTS (SELECT 1 FROM `projects` WHERE `slug` = 'sringus-biotech');

-- 5. iMessage Web Chat
INSERT INTO `projects` (`category_id`, `title`, `slug`, `subtitle`, `summary`, `description`, `external_url`, `mock_html`, `is_featured`, `status`, `sort_order`, `created_at`, `updated_at`)
SELECT (SELECT `id` FROM `project_categories` WHERE `slug` = 'business-software' LIMIT 1),
       'iMessage Web Chat',
       'imessage-web-chat',
       'Real-Time Messaging · Web App',
       'Real-time web messaging application built for instant conversations and responsive chat workflows in the browser.',
       '<p>A real-time web messaging application designed for fast, clean chat conversations directly inside modern browsers.</p><p>Built with a responsive interface and real-time message delivery architecture.</p>',
       'https://imessage-awy6.onrender.com/',
       '<div class="mock m-engage parallax"><div class="m-bar"><i></i><i></i><i></i></div><div class="m-body m-dash"><div class="m-side"><b></b><b></b><b></b><b></b></div><div class="m-main"><div class="m-table"><i></i><i></i><i></i><i></i></div></div></div></div>',
       0, 'published', 4, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM `project_categories`
WHERE `slug` = 'business-software'
  AND NOT EXISTS (SELECT 1 FROM `projects` WHERE `slug` = 'imessage-web-chat');

-- 6. ShoppyGlobe
INSERT INTO `projects` (`category_id`, `title`, `slug`, `subtitle`, `summary`, `description`, `external_url`, `mock_html`, `is_featured`, `status`, `sort_order`, `created_at`, `updated_at`)
SELECT (SELECT `id` FROM `project_categories` WHERE `slug` = 'e-commerce' LIMIT 1),
       'ShoppyGlobe',
       'shoppyglobe',
       'E-Commerce · Storefront',
       'Online e-commerce storefront with product browsing, cart management, and responsive checkout flows.',
       '<p>An online e-commerce storefront built for browsing product catalogues, managing shopping carts, and completing orders smoothly across mobile and desktop devices.</p>',
       'https://shoppy-globe-zqas.onrender.com/',
       '<div class="mock m-store parallax"><div class="m-bar"><i></i><i></i><i></i></div><div class="m-body"><div class="m-nav"></div><div class="m-products"><b></b><b></b><b></b><b></b><b></b><b></b></div></div></div>',
       0, 'published', 5, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM `project_categories`
WHERE `slug` = 'e-commerce'
  AND NOT EXISTS (SELECT 1 FROM `projects` WHERE `slug` = 'shoppyglobe');

-- 7. Fast React Pizza Co.
INSERT INTO `projects` (`category_id`, `title`, `slug`, `subtitle`, `summary`, `description`, `external_url`, `mock_html`, `is_featured`, `status`, `sort_order`, `created_at`, `updated_at`)
SELECT (SELECT `id` FROM `project_categories` WHERE `slug` = 'e-commerce' LIMIT 1),
       'Fast React Pizza Co.',
       'fast-react-pizza',
       'Food Ordering · React App',
       'Interactive React food-ordering web application featuring live menu browsing, cart updates, and order placement.',
       '<p>A responsive React food-ordering web application for Fast React Pizza Co. with interactive menu browsing, cart state management, and instant order placement.</p>',
       'https://fast-react-app-seven.vercel.app/',
       '<div class="mock m-store parallax"><div class="m-bar"><i></i><i></i><i></i></div><div class="m-body"><div class="m-nav"></div><div class="m-products"><b></b><b></b><b></b><b></b><b></b><b></b></div></div></div>',
       0, 'published', 6, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM `project_categories`
WHERE `slug` = 'e-commerce'
  AND NOT EXISTS (SELECT 1 FROM `projects` WHERE `slug` = 'fast-react-pizza');

-- Project → Services links
INSERT IGNORE INTO `project_services` (`project_id`, `service_id`) SELECT p.`id`, s.`id` FROM `projects` p, `services` s WHERE p.`slug` = 'real-estate-app' AND s.`slug` = 'mobile-app-development';
INSERT IGNORE INTO `project_services` (`project_id`, `service_id`) SELECT p.`id`, s.`id` FROM `projects` p, `services` s WHERE p.`slug` = 'shree-sobha-education-group' AND s.`slug` = 'website-development';
INSERT IGNORE INTO `project_services` (`project_id`, `service_id`) SELECT p.`id`, s.`id` FROM `projects` p, `services` s WHERE p.`slug` = 'zaykahub-rms-portal' AND s.`slug` IN ('custom-software-development', 'erp-development');
INSERT IGNORE INTO `project_services` (`project_id`, `service_id`) SELECT p.`id`, s.`id` FROM `projects` p, `services` s WHERE p.`slug` = 'sringus-biotech' AND s.`slug` = 'website-development';
INSERT IGNORE INTO `project_services` (`project_id`, `service_id`) SELECT p.`id`, s.`id` FROM `projects` p, `services` s WHERE p.`slug` = 'imessage-web-chat' AND s.`slug` IN ('custom-software-development', 'website-development');
INSERT IGNORE INTO `project_services` (`project_id`, `service_id`) SELECT p.`id`, s.`id` FROM `projects` p, `services` s WHERE p.`slug` IN ('shoppyglobe', 'fast-react-pizza') AND s.`slug` IN ('ecommerce-development', 'website-development');

-- Project → Technologies links
INSERT IGNORE INTO `project_technologies` (`project_id`, `technology_id`) SELECT p.`id`, t.`id` FROM `projects` p, `technologies` t WHERE p.`slug` = 'real-estate-app' AND t.`slug` IN ('react-native', 'react', 'android', 'ios');
INSERT IGNORE INTO `project_technologies` (`project_id`, `technology_id`) SELECT p.`id`, t.`id` FROM `projects` p, `technologies` t WHERE p.`slug` IN ('shree-sobha-education-group', 'imessage-web-chat', 'shoppyglobe') AND t.`slug` IN ('react', 'nodejs');
INSERT IGNORE INTO `project_technologies` (`project_id`, `technology_id`) SELECT p.`id`, t.`id` FROM `projects` p, `technologies` t WHERE p.`slug` = 'zaykahub-rms-portal' AND t.`slug` IN ('react', 'nodejs', 'mysql');
INSERT IGNORE INTO `project_technologies` (`project_id`, `technology_id`) SELECT p.`id`, t.`id` FROM `projects` p, `technologies` t WHERE p.`slug` = 'sringus-biotech' AND t.`slug` IN ('react', 'nextjs');
INSERT IGNORE INTO `project_technologies` (`project_id`, `technology_id`) SELECT p.`id`, t.`id` FROM `projects` p, `technologies` t WHERE p.`slug` = 'fast-react-pizza' AND t.`slug` = 'react';

-- SEO Metadata for each project
INSERT IGNORE INTO `seo_meta` (`entity_type`, `entity_id`) SELECT 'project', `id` FROM `projects` WHERE `slug` IN ('real-estate-app', 'shree-sobha-education-group', 'zaykahub-rms-portal', 'sringus-biotech', 'imessage-web-chat', 'shoppyglobe', 'fast-react-pizza');
UPDATE `seo_meta` SET `meta_title` = 'Real Estate Mobile App (Android & iOS) | CoreCreationTech', `meta_description` = 'Cross-platform real estate mobile app built with React Native and Expo for property discovery and buyer enquiries. Designed and built by CoreCreationTech.' WHERE `entity_type` = 'project' AND `entity_id` = (SELECT `id` FROM `projects` WHERE `slug` = 'real-estate-app') AND (`meta_title` IS NULL OR `meta_title` = '');
UPDATE `seo_meta` SET `meta_title` = 'Shree Sobha Education Group — Web Platform | CoreCreationTech', `meta_description` = 'Multi-branch education group website for Shree Sobha Education Group with admissions showcase, branches, gallery, and online enquiries by CoreCreationTech.' WHERE `entity_type` = 'project' AND `entity_id` = (SELECT `id` FROM `projects` WHERE `slug` = 'shree-sobha-education-group') AND (`meta_title` IS NULL OR `meta_title` = '');
UPDATE `seo_meta` SET `meta_title` = 'ZaykaHub RMS — Restaurant Management Portal | CoreCreationTech', `meta_description` = 'Role-based Restaurant Management System (RMS) portal for admin, manager inventory and analytics, and kitchen workflows built by CoreCreationTech.' WHERE `entity_type` = 'project' AND `entity_id` = (SELECT `id` FROM `projects` WHERE `slug` = 'zaykahub-rms-portal') AND (`meta_title` IS NULL OR `meta_title` = '');
UPDATE `seo_meta` SET `meta_title` = 'Sringus Biotech Pvt. Ltd. — Pharma Website | CoreCreationTech', `meta_description` = 'Corporate pharmaceutical website for Sringus Biotech Pvt. Ltd. showcasing product categories, quality standards, and partner enquiries by CoreCreationTech.' WHERE `entity_type` = 'project' AND `entity_id` = (SELECT `id` FROM `projects` WHERE `slug` = 'sringus-biotech') AND (`meta_title` IS NULL OR `meta_title` = '');
UPDATE `seo_meta` SET `meta_title` = 'iMessage Web Chat — Real-Time Messaging App | CoreCreationTech', `meta_description` = 'Real-time web messaging application built for fast browser conversations and responsive chat workflows by CoreCreationTech.' WHERE `entity_type` = 'project' AND `entity_id` = (SELECT `id` FROM `projects` WHERE `slug` = 'imessage-web-chat') AND (`meta_title` IS NULL OR `meta_title` = '');
UPDATE `seo_meta` SET `meta_title` = 'ShoppyGlobe — E-Commerce Storefront | CoreCreationTech', `meta_description` = 'Online e-commerce storefront with product catalogue browsing, cart management, and responsive checkout flows built by CoreCreationTech.' WHERE `entity_type` = 'project' AND `entity_id` = (SELECT `id` FROM `projects` WHERE `slug` = 'shoppyglobe') AND (`meta_title` IS NULL OR `meta_title` = '');
UPDATE `seo_meta` SET `meta_title` = 'Fast React Pizza Co. — Ordering Web App | CoreCreationTech', `meta_description` = 'Interactive React food-ordering web app for Fast React Pizza Co. with menu browsing, cart management, and order placement by CoreCreationTech.' WHERE `entity_type` = 'project' AND `entity_id` = (SELECT `id` FROM `projects` WHERE `slug` = 'fast-react-pizza') AND (`meta_title` IS NULL OR `meta_title` = '');

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('013_portfolio_projects');
