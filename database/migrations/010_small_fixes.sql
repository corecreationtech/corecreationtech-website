-- =====================================================================
--  010_small_fixes (MySQL / MariaDB) — run AFTER 009_content_seo.
--  * Footer: four columns; "Follow us" column switched off; Why Choose Us and
--    Our Process added to Explore (footer_links, link_type = page).
--  * Home hero: visible service line becomes the H1; hidden keyword text removed.
--  * Unsupported claims (20–40% lower cost, "first hundred leads") reworded —
--    only where the old text is still unchanged.
--  * Portfolio: the six seeded demo projects (built-in mock illustration, no cover
--    image, no description, no summary) are UNPUBLISHED (status = draft), never
--    deleted. Projects you created or edited are not touched.
--  * Contextual links About Us → Why Choose Us → Our Process (existing fields).
--  * FAQ intro settings; one ownership/support FAQ for 7 services.
--  * AI crawlers: separate switches for search, user-triggered and training bots
--    (new switches copy the old grouped value, so robots.txt does not change).
--  * Blog: 4 categories, tags, 10 published articles with FAQs and SEO fields.
--  Idempotent: safe to run more than once. No TRUNCATE / DROP / unrestricted DELETE.
--  Needs MySQL 5.7.8+ / MariaDB 10.2.3+ (JSON_REMOVE). Back up first.
-- =====================================================================
-- ===== 010_small_fixes: footer, portfolio clean-up, blog articles, claims, FAQ intros, AI crawler switches =====
-- footer: four columns (brand, Explore, Services, Contact); the separate Follow us column is switched off (icons stay under the logo)
UPDATE `settings` SET `value` = 'Websites, mobile apps, business software and growth marketing, built by a Bhopal team of experienced IT engineers.', `updated_at` = CURRENT_TIMESTAMP WHERE `group_key` = 'footer' AND `setting_key` = 'description' AND `value` = 'Smart Tech. Bold Growth. Websites, apps, business software and growth marketing by a Bhopal team of IT engineers.';
UPDATE `footer_sections` SET `is_active` = 0, `updated_at` = CURRENT_TIMESTAMP WHERE `type` = 'social' AND `title` = 'Follow us';
UPDATE `footer_sections` SET `sort_order` = 1, `updated_at` = CURRENT_TIMESTAMP WHERE `title` = 'Explore' AND `type` = 'links';
UPDATE `footer_sections` SET `sort_order` = 2, `updated_at` = CURRENT_TIMESTAMP WHERE `title` = 'Services' AND `type` = 'links';
UPDATE `footer_sections` SET `sort_order` = 3, `updated_at` = CURRENT_TIMESTAMP WHERE `title` = 'Contact' AND `type` = 'contact';
INSERT INTO `footer_links` (`section_id`,`label`,`link_type`,`ref_id`,`url`,`target`,`sort_order`,`is_active`) SELECT f.`id`, 'Why Choose Us', 'page', p.`id`, NULL, '_self', 0, 1 FROM `footer_sections` f, `pages` p WHERE f.`title` = 'Explore' AND f.`type` = 'links' AND p.`slug` = 'why-choose-us' AND NOT EXISTS (SELECT 1 FROM `footer_links` x WHERE x.`section_id` = f.`id` AND x.`link_type` = 'page' AND x.`ref_id` = p.`id`);
INSERT INTO `footer_links` (`section_id`,`label`,`link_type`,`ref_id`,`url`,`target`,`sort_order`,`is_active`) SELECT f.`id`, 'Our Process', 'page', p.`id`, NULL, '_self', 0, 1 FROM `footer_sections` f, `pages` p WHERE f.`title` = 'Explore' AND f.`type` = 'links' AND p.`slug` = 'our-process' AND NOT EXISTS (SELECT 1 FROM `footer_links` x WHERE x.`section_id` = f.`id` AND x.`link_type` = 'page' AND x.`ref_id` = p.`id`);
UPDATE `footer_links` SET `sort_order` = 0 WHERE `section_id` = (SELECT `id` FROM `footer_sections` WHERE `title` = 'Explore' AND `type` = 'links' ORDER BY `id` LIMIT 1) AND `label` = 'About Us';
UPDATE `footer_links` SET `sort_order` = 1 WHERE `section_id` = (SELECT `id` FROM `footer_sections` WHERE `title` = 'Explore' AND `type` = 'links' ORDER BY `id` LIMIT 1) AND `label` = 'Why Choose Us';
UPDATE `footer_links` SET `sort_order` = 2 WHERE `section_id` = (SELECT `id` FROM `footer_sections` WHERE `title` = 'Explore' AND `type` = 'links' ORDER BY `id` LIMIT 1) AND `label` = 'Our Process';
UPDATE `footer_links` SET `sort_order` = 3 WHERE `section_id` = (SELECT `id` FROM `footer_sections` WHERE `title` = 'Explore' AND `type` = 'links' ORDER BY `id` LIMIT 1) AND `label` = 'Services';
UPDATE `footer_links` SET `sort_order` = 4 WHERE `section_id` = (SELECT `id` FROM `footer_sections` WHERE `title` = 'Explore' AND `type` = 'links' ORDER BY `id` LIMIT 1) AND `label` = 'Our Work';
UPDATE `footer_links` SET `sort_order` = 5 WHERE `section_id` = (SELECT `id` FROM `footer_sections` WHERE `title` = 'Explore' AND `type` = 'links' ORDER BY `id` LIMIT 1) AND `label` = 'Blogs';
UPDATE `footer_links` SET `sort_order` = 6 WHERE `section_id` = (SELECT `id` FROM `footer_sections` WHERE `title` = 'Explore' AND `type` = 'links' ORDER BY `id` LIMIT 1) AND `label` = 'FAQs';
UPDATE `footer_links` SET `sort_order` = 7 WHERE `section_id` = (SELECT `id` FROM `footer_sections` WHERE `title` = 'Explore' AND `type` = 'links' ORDER BY `id` LIMIT 1) AND `label` = 'Contact Us';
-- home hero: the visible service line becomes the H1; hidden keyword text removed
UPDATE `page_sections` SET `eyebrow` = 'Website, App & Software Development in Bhopal', `updated_at` = CURRENT_TIMESTAMP WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'home') AND `section_key` = 'hero' AND `eyebrow` = 'Full-Stack Tech & Growth Studio';
UPDATE `page_sections` SET `settings` = JSON_REMOVE(`settings`, '$.h1_hidden'), `updated_at` = CURRENT_TIMESTAMP WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'home') AND `section_key` = 'hero' AND `settings` LIKE '%h1_hidden%';
-- unsupported claims (20–40% lower cost, first hundred leads) → factual wording
UPDATE `page_sections` SET `subtitle` = 'We build custom websites, mobile apps, business software and lead-focused digital marketing for growing brands — with transparent pricing and direct collaboration.', `updated_at` = CURRENT_TIMESTAMP WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'home') AND `section_key` = 'hero' AND `subtitle` = 'We build custom websites, mobile apps, business software and lead-focused digital marketing for growing brands — at 20–40% lower cost.';
UPDATE `page_sections` SET `subtitle` = 'We build custom websites, mobile apps, business software and lead-focused digital marketing for growing brands — with transparent pricing and direct collaboration.', `updated_at` = CURRENT_TIMESTAMP WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'home') AND `section_key` = 'hero' AND `subtitle` = 'We engineer custom websites, mobile apps, business software, and high-ROI digital marketing for ambitious brands — at 20–40% smarter budgets.';
UPDATE `page_sections` SET `subtitle` = 'One engineer-led team for the whole journey — from the first wireframe to launch day and beyond.', `updated_at` = CURRENT_TIMESTAMP WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'home') AND `section_key` = 'services' AND `subtitle` = 'One engineer-led team for the whole journey — from the first wireframe to the first hundred leads.';
UPDATE `page_sections` SET `settings` = REPLACE(`settings`, '"20–40%"', '"Direct"'), `updated_at` = CURRENT_TIMESTAMP WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'home') AND `section_key` = 'about' AND `settings` LIKE '%"20–40%"%';
UPDATE `page_sections` SET `settings` = REPLACE(`settings`, 'lower cost than big agencies', 'contact with the engineers building it'), `updated_at` = CURRENT_TIMESTAMP WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'home') AND `section_key` = 'about' AND `settings` LIKE '%lower cost than big agencies%';
UPDATE `page_sections` SET `settings` = REPLACE(`settings`, '"20–40%"', '"Clear"'), `updated_at` = CURRENT_TIMESTAMP WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'about-us') AND `section_key` = 'about' AND `settings` LIKE '%"20–40%"%';
UPDATE `page_sections` SET `settings` = REPLACE(`settings`, 'below typical big-agency rates', 'written scope and quote upfront'), `updated_at` = CURRENT_TIMESTAMP WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'about-us') AND `section_key` = 'about' AND `settings` LIKE '%below typical big-agency rates%';
UPDATE `page_sections` SET `settings` = REPLACE(`settings`, 'Cost advantage', 'Transparent pricing'), `updated_at` = CURRENT_TIMESTAMP WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'why-choose-us') AND `section_key` = 'features' AND `settings` LIKE '%Cost advantage%';
UPDATE `page_sections` SET `settings` = REPLACE(`settings`, 'Direct engineer-led execution without bloated agency overheads.', 'A written scope and quote, explained by the engineers who build it.'), `updated_at` = CURRENT_TIMESTAMP WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'why-choose-us') AND `section_key` = 'features' AND `settings` LIKE '%Direct engineer-led execution without bloated agency overheads.%';
UPDATE `settings` SET `value` = 'Bhopal-based team of IT engineers building custom websites, mobile apps, business software and digital marketing, with transparent pricing and direct collaboration.', `updated_at` = CURRENT_TIMESTAMP WHERE `group_key` = 'site' AND `setting_key` = 'description' AND `value` LIKE '%20–40%%';
UPDATE `settings` SET `value` = 'CoreCreationTech is a Bhopal-based team of IT engineers building custom websites, e-commerce, Android & iOS apps, CRM/ERP software and SEO & ads. Free consultation.', `updated_at` = CURRENT_TIMESTAMP WHERE `group_key` = 'seo' AND `setting_key` = 'default_description' AND `value` LIKE '%20–40%%';
UPDATE `faqs` SET `question` = 'Why work directly with engineers?', `answer` = 'You talk to the engineers who design and build your project, without sales layers in between. Questions get technical answers, and the scope and quote are explained clearly before work starts.', `updated_at` = CURRENT_TIMESTAMP WHERE `question` = 'Why is your pricing lower than big agencies?' AND `answer` LIKE '%20–40%%';
-- portfolio: the six seeded demo projects (built-in mock illustration, no cover image, no description) are unpublished, not deleted
UPDATE `projects` SET `status` = 'draft', `is_featured` = 0, `updated_at` = CURRENT_TIMESTAMP WHERE `slug` IN ('ekara-biotech', 'shadivyaha', 'engagementmedia', 'dr-parth-suryavanshi', 'sr-longitude', 'school-coaching-erp-lms-suite') AND `status` = 'published' AND `cover_media_id` IS NULL AND (`description` IS NULL OR `description` = '') AND (`summary` IS NULL OR `summary` = '') AND `mock_html` LIKE '%class="mock %';
UPDATE `page_sections` SET `subtitle` = 'A few of the websites, apps and business software our team has designed and launched.', `updated_at` = CURRENT_TIMESTAMP WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'home') AND `section_key` = 'work' AND `subtitle` = 'Corporate platforms, wedding experiences, CRMs and school ERPs — a few projects we''ve shipped.';
UPDATE `pages` SET `banner_description` = 'Websites, apps and business software designed, coded and launched by our engineers in Bhopal. New case studies are added as projects go live.', `updated_at` = CURRENT_TIMESTAMP WHERE `slug` = 'work' AND `banner_description` = 'Corporate platforms, wedding experiences, CRMs, school ERPs, healthcare portals and online stores — designed, coded and launched by our engineers in Bhopal.';
UPDATE `pages` SET `excerpt` = 'Websites, apps and business software designed, coded and launched by our engineers in Bhopal. New case studies are added as projects go live.', `updated_at` = CURRENT_TIMESTAMP WHERE `slug` = 'work' AND `excerpt` = 'Corporate platforms, wedding experiences, CRMs, school ERPs, healthcare portals and online stores — designed, coded and launched by our engineers in Bhopal.';
UPDATE `seo_meta` SET `meta_description` = 'Portfolio of CoreCreationTech, Bhopal: websites, apps and business software built and launched by our engineers. New case studies are added as projects go live.', `updated_at` = CURRENT_TIMESTAMP WHERE `entity_type` = 'page' AND `entity_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'work') AND `meta_description` LIKE '%wedding platform%';
UPDATE `faqs` SET `status` = 'draft', `updated_at` = CURRENT_TIMESTAMP WHERE `question` = 'Can I see projects you have built?' AND `answer` LIKE '%corporate websites, an online store, a CRM%';
UPDATE `services` SET `description` = REPLACE(`description`, 'See our <a href="/work/school-coaching-erp-lms-suite">school ERP/LMS project</a>.', 'Schools often pair it with an <a href="/services/lms-development">LMS</a>.'), `updated_at` = CURRENT_TIMESTAMP WHERE `slug` = 'erp-development' AND `description` LIKE '%/work/school-coaching-erp-lms-suite%';
-- contextual links: About Us → Why Choose Us, Why Choose Us → Our Process (existing rich-text fields only)
UPDATE `pages` SET `content` = '<p>Every project starts with a conversation about your business, not a sales pitch. See <a href="/why-choose-us">why businesses choose to work with us</a>, or read <a href="/our-process">how we work, step by step</a>.</p>', `updated_at` = CURRENT_TIMESTAMP WHERE `slug` = 'about-us' AND (`content` IS NULL OR `content` = '');
UPDATE `page_sections` SET `body` = '<p>Want to see how this works in practice? Read <a href="/our-process">our step-by-step process</a>, from the first call to launch.</p>', `updated_at` = CURRENT_TIMESTAMP WHERE `page_id` = (SELECT `id` FROM `pages` WHERE `slug` = 'why-choose-us') AND `section_key` = 'why' AND (`body` IS NULL OR `body` = '');
-- FAQ block intros: home keeps its text; service pages get their own ({service} = service name)
INSERT IGNORE INTO `settings` (`group_key`,`setting_key`,`value`,`type`,`is_public`) VALUES ('faq','home_intro','Straight answers about pricing, timelines, ownership and post-launch support. Still unsure about something?','text',1);
INSERT IGNORE INTO `settings` (`group_key`,`setting_key`,`value`,`type`,`is_public`) VALUES ('faq','service_intro','Quick answers about {service} — what''s included, ownership and support after launch. Still unsure? Ask us.','text',1);
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Who owns the CRM and the customer data in it?','You do. You get the full source code, and the hosting is kept in your name, so your customer data stays under your control.','published',150,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Who owns the CRM and the customer data in it?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'service', s.`id`, 10 FROM `faqs` f, `services` s WHERE f.`question` = 'Who owns the CRM and the customer data in it?' AND s.`slug` = 'crm-development';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Who owns the ERP software after it is built?','You do. The full source code and the hosting are kept in your name, and new modules can be added later.','published',151,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Who owns the ERP software after it is built?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'service', s.`id`, 10 FROM `faqs` f, `services` s WHERE f.`question` = 'Who owns the ERP software after it is built?' AND s.`slug` = 'erp-development';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Who owns the LMS, its content and student data?','You do. The platform carries your brand, the source code and hosting are in your name, and your course content and student data stay with you.','published',152,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Who owns the LMS, its content and student data?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'service', s.`id`, 10 FROM `faqs` f, `services` s WHERE f.`question` = 'Who owns the LMS, its content and student data?' AND s.`slug` = 'lms-development';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Do you keep improving campaigns after they go live?','Yes. Campaigns are optimised on an ongoing basis, and tracking shows your leads and cost per lead so changes are based on results.','published',153,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Do you keep improving campaigns after they go live?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'service', s.`id`, 10 FROM `faqs` f, `services` s WHERE f.`question` = 'Do you keep improving campaigns after they go live?' AND s.`slug` = 'digital-marketing';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Who owns the website and content after the SEO work?','You do. The website code, domain and hosting stay in your name, along with the content created for it.','published',154,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Who owns the website and content after the SEO work?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'service', s.`id`, 10 FROM `faqs` f, `services` s WHERE f.`question` = 'Who owns the website and content after the SEO work?' AND s.`slug` = 'seo-aeo-services';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Do you help after the creatives are delivered?','Yes. Support after launch covers fixes, updates and guidance, so the creatives keep matching your brand as campaigns change.','published',155,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Do you help after the creatives are delivered?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'service', s.`id`, 10 FROM `faqs` f, `services` s WHERE f.`question` = 'Do you help after the creatives are delivered?' AND s.`slug` = 'ai-creative-solutions';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Do you support the automation after it goes live?','Yes. Support after launch covers fixes, updates and guidance, for example when you want to change replies or add a new reminder.','published',156,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Do you support the automation after it goes live?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'service', s.`id`, 10 FROM `faqs` f, `services` s WHERE f.`question` = 'Do you support the automation after it goes live?' AND s.`slug` = 'whatsapp-automation';
-- AI crawlers: one switch per bot; new switches start with the value of the old grouped switch, so nothing changes until you edit them
INSERT IGNORE INTO `settings` (`group_key`,`setting_key`,`value`,`type`,`is_public`) SELECT 'ai', 'allow_oai_searchbot', `value`, 'bool', 1 FROM `settings` WHERE `group_key` = 'ai' AND `setting_key` = 'allow_gptbot';
INSERT IGNORE INTO `settings` (`group_key`,`setting_key`,`value`,`type`,`is_public`) VALUES ('ai', 'allow_oai_searchbot', '1', 'bool', 1);
INSERT IGNORE INTO `settings` (`group_key`,`setting_key`,`value`,`type`,`is_public`) SELECT 'ai', 'allow_chatgpt_user', `value`, 'bool', 1 FROM `settings` WHERE `group_key` = 'ai' AND `setting_key` = 'allow_gptbot';
INSERT IGNORE INTO `settings` (`group_key`,`setting_key`,`value`,`type`,`is_public`) VALUES ('ai', 'allow_chatgpt_user', '1', 'bool', 1);
INSERT IGNORE INTO `settings` (`group_key`,`setting_key`,`value`,`type`,`is_public`) SELECT 'ai', 'allow_claude_searchbot', `value`, 'bool', 1 FROM `settings` WHERE `group_key` = 'ai' AND `setting_key` = 'allow_claudebot';
INSERT IGNORE INTO `settings` (`group_key`,`setting_key`,`value`,`type`,`is_public`) VALUES ('ai', 'allow_claude_searchbot', '1', 'bool', 1);
INSERT IGNORE INTO `settings` (`group_key`,`setting_key`,`value`,`type`,`is_public`) SELECT 'ai', 'allow_claude_user', `value`, 'bool', 1 FROM `settings` WHERE `group_key` = 'ai' AND `setting_key` = 'allow_claudebot';
INSERT IGNORE INTO `settings` (`group_key`,`setting_key`,`value`,`type`,`is_public`) VALUES ('ai', 'allow_claude_user', '1', 'bool', 1);
INSERT IGNORE INTO `settings` (`group_key`,`setting_key`,`value`,`type`,`is_public`) SELECT 'ai', 'allow_perplexity_user', `value`, 'bool', 1 FROM `settings` WHERE `group_key` = 'ai' AND `setting_key` = 'allow_perplexity';
INSERT IGNORE INTO `settings` (`group_key`,`setting_key`,`value`,`type`,`is_public`) VALUES ('ai', 'allow_perplexity_user', '1', 'bool', 1);
-- blog: 4 categories, tags, 10 original articles with FAQs, related articles, related services and SEO fields
INSERT IGNORE INTO `blog_categories` (`name`,`slug`,`description`,`sort_order`) VALUES ('Websites & E-Commerce','websites','Guides on planning, building and running business websites and online stores.',1);
INSERT IGNORE INTO `blog_categories` (`name`,`slug`,`description`,`sort_order`) VALUES ('Business Software','business-software','CRM, ERP and custom software explained for business owners.',2);
INSERT IGNORE INTO `blog_categories` (`name`,`slug`,`description`,`sort_order`) VALUES ('Search & Marketing','search-marketing','SEO, AEO, GEO and digital marketing in plain language.',3);
INSERT IGNORE INTO `blog_categories` (`name`,`slug`,`description`,`sort_order`) VALUES ('Automation & AI','automation-ai','Practical ways to use automation and AI in everyday work.',4);
INSERT IGNORE INTO `tags` (`name`,`slug`) VALUES ('AEO','aeo');
INSERT IGNORE INTO `tags` (`name`,`slug`) VALUES ('AI','ai');
INSERT IGNORE INTO `tags` (`name`,`slug`) VALUES ('Automation','automation');
INSERT IGNORE INTO `tags` (`name`,`slug`) VALUES ('Buying guide','buying-guide');
INSERT IGNORE INTO `tags` (`name`,`slug`) VALUES ('CRM','crm');
INSERT IGNORE INTO `tags` (`name`,`slug`) VALUES ('Custom software','custom-software');
INSERT IGNORE INTO `tags` (`name`,`slug`) VALUES ('E-commerce','e-commerce');
INSERT IGNORE INTO `tags` (`name`,`slug`) VALUES ('ERP','erp');
INSERT IGNORE INTO `tags` (`name`,`slug`) VALUES ('GEO','geo');
INSERT IGNORE INTO `tags` (`name`,`slug`) VALUES ('Performance','performance');
INSERT IGNORE INTO `tags` (`name`,`slug`) VALUES ('SEO','seo');
INSERT IGNORE INTO `tags` (`name`,`slug`) VALUES ('Security','security');
INSERT IGNORE INTO `tags` (`name`,`slug`) VALUES ('Website cost','website-cost');
INSERT IGNORE INTO `tags` (`name`,`slug`) VALUES ('Website development','website-development');
INSERT IGNORE INTO `tags` (`name`,`slug`) VALUES ('WhatsApp','whatsapp');
INSERT INTO `blog_posts` (`category_id`,`author_id`,`title`,`slug`,`excerpt`,`content`,`toc`,`cover_media_id`,`reading_minutes`,`is_featured`,`status`,`published_at`,`created_at`,`updated_at`) SELECT (SELECT `id` FROM `blog_categories` WHERE `slug` = 'websites'), NULL, 'How Much Does Website Development Cost in India? Key Pricing Factors', 'website-development-cost-india-pricing-factors', 'Website prices in India vary widely because no two websites are the same. Here are the factors that decide the cost, and how to get a quote you can compare.', '<p><strong>Quick answer:</strong> there is no single price for a website in India. The cost depends on how many pages you need, whether the design is custom or template-based, which features the site must have (forms, payments, logins, bookings), who writes the content, and what support you need after launch. A clear list of requirements is the best way to get an accurate quote.</p>
<p>Business owners often ask for "the price of a website" the way they would ask for the price of a printer. But a website is closer to an office fit-out: the final cost depends on what you put inside it. This guide explains each factor in plain language, so you can plan a sensible budget and compare quotes properly.</p>
<h2 id="what-decides-the-cost-of-a-website">What decides the cost of a website?</h2>
<h3 id="1-number-and-type-of-pages">1. Number and type of pages</h3>
<p>A five-page website for a consultant (Home, About, Services, Contact, Privacy) needs far less work than a site with separate pages for twenty services, several locations and a blog. Each unique page layout has to be designed, built and tested on phones and computers. Pages that share one layout, such as blog articles, cost less to add than pages with their own design.</p>
<h3 id="2-custom-design-or-a-ready-made-template">2. Custom design or a ready-made template</h3>
<p>A template is a pre-designed layout that is adjusted with your logo, colours and text. It is faster and usually cheaper, but your site may look similar to others and be harder to change later. A custom design is planned around your business, your customers and your brand. It takes more time for wireframes and approvals, so it costs more, but it usually fits your goals better.</p>
<h3 id="3-features-and-functionality">3. Features and functionality</h3>
<p>Features are where prices change the most. Compare these two lists:</p>
<table><thead><tr><th>Simpler features</th><th>Features that add more work</th></tr></thead><tbody>
<tr><td>Enquiry form and WhatsApp button</td><td>Online payments and order management</td></tr>
<tr><td>Image gallery</td><td>Customer or student logins</td></tr>
<tr><td>Google Maps location</td><td>Appointment booking with reminders</td></tr>
<tr><td>Basic blog</td><td>Multi-language content</td></tr>
<tr><td>Social media links</td><td>Connections to a CRM, ERP or billing software</td></tr>
</tbody></table>
<p>Each feature on the right needs extra planning, programming, testing and sometimes third-party accounts (for example a payment gateway).</p>
<h3 id="4-content-text-photos-and-videos">4. Content: text, photos and videos</h3>
<p>A website needs words and images. If you already have clear service descriptions and good photos, the work is mainly placing them. If the content must be written, edited or photographed, that is extra work. Good content also matters for Google, so it is worth planning rather than rushing.</p>
<h3 id="5-admin-panel-and-future-updates">5. Admin panel and future updates</h3>
<p>If you want to change prices, add services or publish articles yourself, the site needs a content management system (an admin panel). This is extra development, but it saves you from paying a developer for every small change later.</p>
<h3 id="6-seo-setup-and-speed">6. SEO setup and speed</h3>
<p>A site that loads quickly, works well on mobile and has proper page titles, descriptions, headings and a sitemap is easier for Google to understand. Building this in from the start is cheaper than fixing it later. Read more in our guide on <a href="/blogs/website-speed-security-mobile-responsiveness">why speed, security and mobile design matter</a>.</p>
<h3 id="7-domain-hosting-and-other-running-costs">7. Domain, hosting and other running costs</h3>
<p>Apart from the one-time build, a website has running costs: the domain name renewal, hosting, an SSL certificate (often included with hosting), business email and any paid tools or plugins. Ask every vendor which of these are included and who owns the accounts.</p>
<h3 id="8-support-after-launch">8. Support after launch</h3>
<p>Websites need occasional fixes, updates and security checks. Some businesses prefer to pay as needed; others prefer a regular maintenance arrangement. Either way, agree on it in writing before the project starts.</p>
<h2 id="why-do-two-quotes-for-the-same-website-differ-so-much">Why do two quotes for the “same” website differ so much?</h2>
<p>Usually because they are not quotes for the same website. One vendor may include custom design, content writing and an admin panel, while another quotes for a template with your text pasted in. Before comparing prices, compare what is included:</p>
<ul>
<li>Number of pages and unique page designs</li>
<li>Custom design or template</li>
<li>Features (forms, payments, logins, integrations)</li>
<li>Who provides the content</li>
<li>SEO basics: titles, descriptions, sitemap, speed</li>
<li>Admin panel to update content yourself</li>
<li>Hosting, domain and email — and in whose name they are registered</li>
<li>Support after launch</li>
</ul>
<h2 id="how-to-get-an-accurate-quote">How to get an accurate quote</h2>
<ol>
<li><strong>Write down your goal.</strong> More enquiries, online sales, bookings or a professional presence each lead to different features.</li>
<li><strong>List the pages and features you need now</strong>, and separately the ones that can wait.</li>
<li><strong>Collect two or three websites you like</strong> and note what you like about each.</li>
<li><strong>Decide who will provide content</strong> — you or the developer.</li>
<li><strong>Share a budget range.</strong> A good developer will tell you what is realistic within it instead of guessing.</li>
</ol>
<h2 id="can-you-start-small-and-grow-later">Can you start small and grow later?</h2>
<p>Yes, and it is often the smart choice. Launch with the pages and features that bring enquiries today, then add a blog, online payments or customer logins when the business needs them. Ask for a structure that can grow, so you do not have to rebuild later. If you are unsure which type of site you need, see <a href="/blogs/static-vs-dynamic-websites">static vs dynamic websites</a>.</p>
<h2 id="conclusion">Conclusion</h2>
<p>The cost of a website in India is decided by scope, not by a fixed rate card. Clear requirements, a written scope and a quote that lists every item make it easy to compare vendors and avoid surprises. Learn more about our <a href="/services/website-development">website development service</a> or, if you plan to sell online, our <a href="/services/ecommerce-development">e-commerce development</a>.</p>
<p><strong>Planning a project?</strong> Our team offers a free first consultation. <a href="/contact-us">Tell us what you need</a> and we will suggest the right approach for your business.</p>', '[{"id": "what-decides-the-cost-of-a-website", "text": "What decides the cost of a website?", "level": 2}, {"id": "1-number-and-type-of-pages", "text": "1. Number and type of pages", "level": 3}, {"id": "2-custom-design-or-a-ready-made-template", "text": "2. Custom design or a ready-made template", "level": 3}, {"id": "3-features-and-functionality", "text": "3. Features and functionality", "level": 3}, {"id": "4-content-text-photos-and-videos", "text": "4. Content: text, photos and videos", "level": 3}, {"id": "5-admin-panel-and-future-updates", "text": "5. Admin panel and future updates", "level": 3}, {"id": "6-seo-setup-and-speed", "text": "6. SEO setup and speed", "level": 3}, {"id": "7-domain-hosting-and-other-running-costs", "text": "7. Domain, hosting and other running costs", "level": 3}, {"id": "8-support-after-launch", "text": "8. Support after launch", "level": 3}, {"id": "why-do-two-quotes-for-the-same-website-differ-so-much", "text": "Why do two quotes for the “same” website differ so much?", "level": 2}, {"id": "how-to-get-an-accurate-quote", "text": "How to get an accurate quote", "level": 2}, {"id": "can-you-start-small-and-grow-later", "text": "Can you start small and grow later?", "level": 2}, {"id": "conclusion", "text": "Conclusion", "level": 2}]', NULL, 5, 0, 'published', '2026-12-07 09:00:00', '2026-12-07 09:00:00', '2026-12-07 09:00:00' FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `blog_posts` WHERE `slug` = 'website-development-cost-india-pricing-factors');
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'website-development-cost-india-pricing-factors' AND t.`slug` = 'website-development';
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'website-development-cost-india-pricing-factors' AND t.`slug` = 'website-cost';
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'website-development-cost-india-pricing-factors' AND t.`slug` = 'buying-guide';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'website-development-cost-india-pricing-factors' AND s.`slug` = 'website-development';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'website-development-cost-india-pricing-factors' AND s.`slug` = 'ecommerce-development';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Why do website quotes in India vary so much?','Because vendors often quote for different things. One may include custom design, content and an admin panel; another may quote for a template. Compare the pages, features, content, ownership of accounts and support included before comparing prices.','published',300,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Why do website quotes in India vary so much?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 0 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Why do website quotes in India vary so much?' AND b.`slug` = 'website-development-cost-india-pricing-factors';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'What running costs does a website have after launch?','Typical running costs are domain renewal, hosting, business email and any paid tools or plugins. Some businesses also budget for regular maintenance or updates.','published',301,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'What running costs does a website have after launch?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 1 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'What running costs does a website have after launch?' AND b.`slug` = 'website-development-cost-india-pricing-factors';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Is a template website cheaper than a custom design?','Usually yes, because the layout already exists. A custom design takes more time for planning and approvals, but it fits your brand and goals more closely and is easier to grow.','published',302,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Is a template website cheaper than a custom design?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 2 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Is a template website cheaper than a custom design?' AND b.`slug` = 'website-development-cost-india-pricing-factors';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'What should I prepare before asking for a website quote?','Your main goal, a list of pages and features, two or three websites you like, a decision on who provides the content, and a budget range.','published',303,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'What should I prepare before asking for a website quote?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 3 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'What should I prepare before asking for a website quote?' AND b.`slug` = 'website-development-cost-india-pricing-factors';
INSERT IGNORE INTO `seo_meta` (`entity_type`,`entity_id`) SELECT 'post', `id` FROM `blog_posts` WHERE `slug` = 'website-development-cost-india-pricing-factors';
UPDATE `seo_meta` SET `meta_title` = 'Website Development Cost in India: What Decides the Price', `meta_description` = 'What decides the cost of a business website in India: pages, design, features, content, integrations, hosting and support — and how to compare quotes fairly.', `updated_at` = CURRENT_TIMESTAMP WHERE `entity_type` = 'post' AND `entity_id` = (SELECT `id` FROM `blog_posts` WHERE `slug` = 'website-development-cost-india-pricing-factors') AND (`meta_title` IS NULL OR `meta_title` = '');
INSERT INTO `blog_posts` (`category_id`,`author_id`,`title`,`slug`,`excerpt`,`content`,`toc`,`cover_media_id`,`reading_minutes`,`is_featured`,`status`,`published_at`,`created_at`,`updated_at`) SELECT (SELECT `id` FROM `blog_categories` WHERE `slug` = 'websites'), NULL, 'Static vs Dynamic Websites: Which Is Better for Your Business?', 'static-vs-dynamic-websites', 'A static website shows the same pre-built pages to everyone; a dynamic website builds pages from a database. Here is how to choose the right one for your business.', '<p><strong>Quick answer:</strong> a <em>static website</em> serves fixed, pre-built pages, which makes it simple, fast and low-maintenance. A <em>dynamic website</em> builds pages from a database, so you can update content from an admin panel and add features such as blogs, logins, search or online orders. Choose static for a small site that rarely changes; choose dynamic if you will update content often or need interactive features.</p>
<p>Both types can look modern and professional. The difference is in how pages are created and how easily you can change them later.</p>
<h2 id="what-is-a-static-website">What is a static website?</h2>
<p>A static website is a set of ready-made files. When a visitor opens a page, the server sends the same file to everyone. To change the text, someone edits the file and uploads it again.</p>
<p><strong>Good examples:</strong> a one-page site for a new brand, a simple portfolio, an event page or a small business site with a few pages that change once or twice a year.</p>
<h2 id="what-is-a-dynamic-website">What is a dynamic website?</h2>
<p>A dynamic website stores content in a database and builds each page when it is requested. An admin panel lets you add services, publish articles, upload images or change prices without touching code.</p>
<p><strong>Good examples:</strong> a business site with a blog, a site with many services or locations, an online store, a school portal or any site with user accounts.</p>
<h2 id="static-vs-dynamic-side-by-side-comparison">Static vs dynamic: side-by-side comparison</h2>
<table><thead><tr><th>Point</th><th>Static website</th><th>Dynamic website</th></tr></thead><tbody>
<tr><td>Updating content</td><td>Needs a developer or file edits</td><td>Through an admin panel</td></tr>
<tr><td>Speed</td><td>Very fast by default</td><td>Fast when built and cached properly</td></tr>
<tr><td>Features</td><td>Basic: pages, forms via a service</td><td>Blogs, logins, search, payments, bookings</td></tr>
<tr><td>Build effort</td><td>Lower</td><td>Higher (database and admin panel)</td></tr>
<tr><td>Maintenance</td><td>Very little</td><td>Regular updates and backups</td></tr>
<tr><td>Security surface</td><td>Small</td><td>Larger; needs secure logins and updates</td></tr>
<tr><td>Growth</td><td>Harder to add features later</td><td>Easier to extend</td></tr>
</tbody></table>
<h2 id="which-one-should-you-choose">Which one should you choose?</h2>
<h3 id="choose-a-static-website-if">Choose a static website if…</h3>
<ul>
<li>You need a small site (one to five pages) quickly.</li>
<li>The content will rarely change.</li>
<li>You do not need logins, payments or a blog.</li>
<li>You want the lowest possible maintenance.</li>
</ul>
<h3 id="choose-a-dynamic-website-if">Choose a dynamic website if…</h3>
<ul>
<li>You want to publish articles, offers or new services yourself.</li>
<li>Your site has many pages that share the same layout.</li>
<li>You need forms that save enquiries, customer accounts, search or online orders.</li>
<li>You expect the website to grow with your business.</li>
</ul>
<h2 id="what-about-speed-and-seo">What about speed and SEO?</h2>
<p>Search engines care about useful content, a clear structure and a good experience on mobile — not whether a page is static or dynamic. A static site is fast without much effort. A dynamic site can be just as fast with good hosting, page caching and optimised images. What matters is how well the site is built. Our guide on <a href="/blogs/website-speed-security-mobile-responsiveness">website speed, security and mobile responsiveness</a> explains what to check.</p>
<h2 id="is-there-a-middle-path">Is there a middle path?</h2>
<p>Yes. Some websites keep most pages simple and fast while using a database only where it is needed, such as the blog or the enquiry form. Others generate static pages from an admin panel. The right setup depends on your budget, your team and how often your content changes.</p>
<h2 id="questions-to-ask-your-developer">Questions to ask your developer</h2>
<ul>
<li>How will I update text, images and pages after launch?</li>
<li>Who will handle security updates and backups?</li>
<li>How fast will the site load on a mobile network?</li>
<li>Can new features be added later without rebuilding?</li>
<li>Will the code, domain and hosting be in my name?</li>
</ul>
<h2 id="real-life-examples">Real-life examples</h2>
<h3 id="a-chartered-accountant-s-office">A chartered accountant''s office</h3>
<p>The firm needs five pages: services, team experience, office location, contact form and a privacy page. The content changes once a year. A static site, or a very light dynamic one, is enough and keeps maintenance low.</p>
<h3 id="a-coaching-institute">A coaching institute</h3>
<p>Batches, fees, results and admission notices change every few weeks, and staff want to post updates without calling a developer. A dynamic site with an admin panel saves time from the first month.</p>
<h3 id="a-local-retailer-planning-to-sell-online">A local retailer planning to sell online</h3>
<p>Even if the first version only shows products, the plan is to add online orders. Starting with a dynamic structure avoids rebuilding the whole site when the store goes live.</p>
<p>In each case the decision came from two questions: how often will the content change, and which features will be needed in the next year or two?</p>
<h2 id="conclusion">Conclusion</h2>
<p>A static site is a good fit for small, stable websites. A dynamic site is the better choice when you want to update content yourself or add features as you grow. If you are still unsure, describe what you want the website to do and a developer can recommend the simpler option that still meets your needs. See our <a href="/services/website-development">website development</a> and <a href="/services/custom-software-development">custom software</a> services.</p>
<p><strong>Planning a project?</strong> Our team offers a free first consultation. <a href="/contact-us">Tell us what you need</a> and we will suggest the right approach for your business.</p>', '[{"id": "what-is-a-static-website", "text": "What is a static website?", "level": 2}, {"id": "what-is-a-dynamic-website", "text": "What is a dynamic website?", "level": 2}, {"id": "static-vs-dynamic-side-by-side-comparison", "text": "Static vs dynamic: side-by-side comparison", "level": 2}, {"id": "which-one-should-you-choose", "text": "Which one should you choose?", "level": 2}, {"id": "choose-a-static-website-if", "text": "Choose a static website if…", "level": 3}, {"id": "choose-a-dynamic-website-if", "text": "Choose a dynamic website if…", "level": 3}, {"id": "what-about-speed-and-seo", "text": "What about speed and SEO?", "level": 2}, {"id": "is-there-a-middle-path", "text": "Is there a middle path?", "level": 2}, {"id": "questions-to-ask-your-developer", "text": "Questions to ask your developer", "level": 2}, {"id": "real-life-examples", "text": "Real-life examples", "level": 2}, {"id": "a-chartered-accountant-s-office", "text": "A chartered accountant''s office", "level": 3}, {"id": "a-coaching-institute", "text": "A coaching institute", "level": 3}, {"id": "a-local-retailer-planning-to-sell-online", "text": "A local retailer planning to sell online", "level": 3}, {"id": "conclusion", "text": "Conclusion", "level": 2}]', NULL, 4, 0, 'published', '2026-12-07 09:01:00', '2026-12-07 09:01:00', '2026-12-07 09:01:00' FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `blog_posts` WHERE `slug` = 'static-vs-dynamic-websites');
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'static-vs-dynamic-websites' AND t.`slug` = 'website-development';
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'static-vs-dynamic-websites' AND t.`slug` = 'buying-guide';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'static-vs-dynamic-websites' AND s.`slug` = 'website-development';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'static-vs-dynamic-websites' AND s.`slug` = 'custom-software-development';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Is a static website better for SEO than a dynamic website?','Not by itself. Search engines look at content quality, structure, mobile experience and speed. Both types can perform well when they are built properly.','published',310,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Is a static website better for SEO than a dynamic website?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 0 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Is a static website better for SEO than a dynamic website?' AND b.`slug` = 'static-vs-dynamic-websites';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Can I update a static website myself?','Usually not without technical knowledge, because the content lives in code files. If you want to update content often, a dynamic website with an admin panel is more practical.','published',311,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Can I update a static website myself?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 1 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Can I update a static website myself?' AND b.`slug` = 'static-vs-dynamic-websites';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Can a static website be converted to a dynamic one later?','Yes, but it usually means rebuilding the pages on a database and adding an admin panel. If you expect to grow, it can be cheaper to plan for it from the start.','published',312,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Can a static website be converted to a dynamic one later?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 2 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Can a static website be converted to a dynamic one later?' AND b.`slug` = 'static-vs-dynamic-websites';
INSERT IGNORE INTO `seo_meta` (`entity_type`,`entity_id`) SELECT 'post', `id` FROM `blog_posts` WHERE `slug` = 'static-vs-dynamic-websites';
UPDATE `seo_meta` SET `meta_title` = 'Static vs Dynamic Website: Which Does Your Business Need?', `meta_description` = 'The difference between static and dynamic websites in plain language, with a comparison table, examples and a simple way to decide which suits your business.', `updated_at` = CURRENT_TIMESTAMP WHERE `entity_type` = 'post' AND `entity_id` = (SELECT `id` FROM `blog_posts` WHERE `slug` = 'static-vs-dynamic-websites') AND (`meta_title` IS NULL OR `meta_title` = '');
INSERT INTO `blog_posts` (`category_id`,`author_id`,`title`,`slug`,`excerpt`,`content`,`toc`,`cover_media_id`,`reading_minutes`,`is_featured`,`status`,`published_at`,`created_at`,`updated_at`) SELECT (SELECT `id` FROM `blog_categories` WHERE `slug` = 'websites'), NULL, 'How to Choose the Right Website Development Company', 'how-to-choose-website-development-company', 'A checklist for choosing a website development company: what to check in their past work, the questions to ask, warning signs and what the contract should include.', '<p><strong>Quick answer:</strong> choose a website development company that understands your business goal, shows relevant work you can check, explains its process clearly, gives a written scope and quote, keeps the code, domain and hosting in your name, and tells you how support works after launch. The cheapest quote is rarely the best value if any of these are missing.</p>
<p>Your website is often the first thing a customer sees. Picking the right team saves money, time and stress. Use this guide as a checklist when you speak to developers.</p>
<h2 id="step-1-be-clear-about-what-you-need">Step 1: Be clear about what you need</h2>
<p>Before you contact anyone, write down your main goal (enquiries, online sales, bookings, credibility), the pages you need, must-have features, and two or three websites you like. This lets every company quote for the same thing and helps you judge who understood you. If you are unsure of the type of site, read <a href="/blogs/static-vs-dynamic-websites">static vs dynamic websites</a>.</p>
<h2 id="step-2-check-their-past-work-properly">Step 2: Check their past work properly</h2>
<ul>
<li><strong>Open the live websites</strong>, not just screenshots. Check them on your phone.</li>
<li><strong>Look for similar work.</strong> An online store, a school portal and a doctor''s website need different skills.</li>
<li><strong>Test the basics:</strong> do pages load quickly, are forms working, is the text easy to read?</li>
<li><strong>Ask what exactly they did</strong> on each project: design, development, content, SEO or everything.</li>
</ul>
<h2 id="step-3-ask-the-right-questions">Step 3: Ask the right questions</h2>
<h3 id="about-the-process">About the process</h3>
<ul>
<li>What are the steps from first call to launch?</li>
<li>Will I see and approve the design before development starts?</li>
<li>How will I see progress during the build?</li>
<li>Who will I speak to during the project — the people building it, or only a salesperson?</li>
</ul>
<h3 id="about-ownership">About ownership</h3>
<ul>
<li>Will the domain and hosting be registered in my name?</li>
<li>Will I receive the full source code and admin access?</li>
<li>Can I move the website to another developer later?</li>
</ul>
<h3 id="about-quality">About quality</h3>
<ul>
<li>How do you make the site fast and mobile-friendly?</li>
<li>What SEO basics are included (titles, descriptions, sitemap, structured data)?</li>
<li>How do you protect the admin panel and forms from spam and attacks?</li>
</ul>
<h3 id="about-after-launch">About after launch</h3>
<ul>
<li>What happens if something breaks after launch?</li>
<li>How are updates and backups handled, and what do they cost?</li>
</ul>
<h2 id="warning-signs-to-watch-for">Warning signs to watch for</h2>
<table><thead><tr><th>Warning sign</th><th>Why it matters</th></tr></thead><tbody>
<tr><td>No written scope, only a total price</td><td>Disagreements later about what was included</td></tr>
<tr><td>Domain or hosting registered in the developer''s name</td><td>You may lose control of your own website</td></tr>
<tr><td>"Guaranteed first page on Google"</td><td>No one can honestly guarantee search rankings</td></tr>
<tr><td>No design approval step</td><td>You may get a site that does not fit your brand</td></tr>
<tr><td>Vague answers about support</td><td>Unexpected costs or delays when you need help</td></tr>
</tbody></table>
<h2 id="step-4-compare-quotes-on-value-not-just-price">Step 4: Compare quotes on value, not just price</h2>
<p>Put the quotes side by side and check pages, features, content, SEO basics, admin panel, ownership and support. Our article on <a href="/blogs/website-development-cost-india-pricing-factors">what decides website cost in India</a> lists the items to compare.</p>
<h2 id="step-5-put-it-in-writing">Step 5: Put it in writing</h2>
<p>A good agreement or proposal should cover:</p>
<ul>
<li>The pages and features included</li>
<li>Design approval steps</li>
<li>Timeline and payment milestones</li>
<li>Who provides content and images</li>
<li>Ownership of code, domain and hosting</li>
<li>Support after launch and how extra work is charged</li>
</ul>
<h2 id="agency-freelancer-or-engineer-led-team">Agency, freelancer or engineer-led team?</h2>
<p>Large agencies offer many services under one roof but may include sales and management layers. Freelancers can be flexible but may be stretched when you need help quickly. An engineer-led team sits in between: you talk directly to the people building your website while still having several skills available. Choose the model that fits your project size and how closely you want to work with the builders.</p>
<h2 id="what-a-good-first-meeting-looks-like">What a good first meeting looks like</h2>
<p>A good developer asks more questions than they answer in the first meeting. Expect questions about your customers, how enquiries reach you today, what your competitors'' websites do well, and what success would look like six months after launch.</p>
<p>By the end of the conversation you should understand:</p>
<ul>
<li>The type of website they recommend and why.</li>
<li>What they need from you: content, photos, logins, approvals.</li>
<li>The main steps and when you will see the first design.</li>
<li>What is included in the quote and what would be extra.</li>
</ul>
<p>If you leave the meeting with only a price and no clear plan, ask for a written scope before deciding. If a company pushes you to pay before explaining these points, take that as a reason to slow down.</p>
<h2 id="conclusion">Conclusion</h2>
<p>The right website development company listens first, explains clearly, puts everything in writing and leaves you in control of your website. Use the questions above in every conversation. Learn about our <a href="/services/website-development">website development</a> service and our <a href="/our-process">four-step process</a>.</p>
<p><strong>Planning a project?</strong> Our team offers a free first consultation. <a href="/contact-us">Tell us what you need</a> and we will suggest the right approach for your business.</p>', '[{"id": "step-1-be-clear-about-what-you-need", "text": "Step 1: Be clear about what you need", "level": 2}, {"id": "step-2-check-their-past-work-properly", "text": "Step 2: Check their past work properly", "level": 2}, {"id": "step-3-ask-the-right-questions", "text": "Step 3: Ask the right questions", "level": 2}, {"id": "about-the-process", "text": "About the process", "level": 3}, {"id": "about-ownership", "text": "About ownership", "level": 3}, {"id": "about-quality", "text": "About quality", "level": 3}, {"id": "about-after-launch", "text": "About after launch", "level": 3}, {"id": "warning-signs-to-watch-for", "text": "Warning signs to watch for", "level": 2}, {"id": "step-4-compare-quotes-on-value-not-just-price", "text": "Step 4: Compare quotes on value, not just price", "level": 2}, {"id": "step-5-put-it-in-writing", "text": "Step 5: Put it in writing", "level": 2}, {"id": "agency-freelancer-or-engineer-led-team", "text": "Agency, freelancer or engineer-led team?", "level": 2}, {"id": "what-a-good-first-meeting-looks-like", "text": "What a good first meeting looks like", "level": 2}, {"id": "conclusion", "text": "Conclusion", "level": 2}]', NULL, 4, 0, 'published', '2026-12-07 09:02:00', '2026-12-07 09:02:00', '2026-12-07 09:02:00' FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `blog_posts` WHERE `slug` = 'how-to-choose-website-development-company');
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'how-to-choose-website-development-company' AND t.`slug` = 'website-development';
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'how-to-choose-website-development-company' AND t.`slug` = 'buying-guide';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'how-to-choose-website-development-company' AND s.`slug` = 'website-development';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'how-to-choose-website-development-company' AND s.`slug` = 'seo-aeo-services';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'What should a website development proposal include?','The pages and features included, design approval steps, timeline and payment milestones, who provides content, ownership of code, domain and hosting, and how support after launch works.','published',320,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'What should a website development proposal include?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 0 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'What should a website development proposal include?' AND b.`slug` = 'how-to-choose-website-development-company';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Should my domain be registered in my own name?','Yes. The domain and hosting should be in your name so that you stay in control of your website and can change developers if you ever need to.','published',321,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Should my domain be registered in my own name?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 1 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Should my domain be registered in my own name?' AND b.`slug` = 'how-to-choose-website-development-company';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Can a developer guarantee a first-page ranking on Google?','No. Search rankings depend on many factors outside any developer’s control. A good developer builds a fast, well-structured site that gives your content the best chance.','published',322,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Can a developer guarantee a first-page ranking on Google?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 2 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Can a developer guarantee a first-page ranking on Google?' AND b.`slug` = 'how-to-choose-website-development-company';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'How can I check a developer’s past work?','Open their live websites on your phone and computer, check speed and forms, look for projects similar to yours and ask what exactly they did on each one.','published',323,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'How can I check a developer’s past work?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 3 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'How can I check a developer’s past work?' AND b.`slug` = 'how-to-choose-website-development-company';
INSERT IGNORE INTO `seo_meta` (`entity_type`,`entity_id`) SELECT 'post', `id` FROM `blog_posts` WHERE `slug` = 'how-to-choose-website-development-company';
UPDATE `seo_meta` SET `meta_title` = 'How to Choose a Website Development Company: A Checklist', `meta_description` = 'A practical checklist for choosing a website developer: past work, questions to ask, warning signs, ownership of code and domain, and what to put in writing.', `updated_at` = CURRENT_TIMESTAMP WHERE `entity_type` = 'post' AND `entity_id` = (SELECT `id` FROM `blog_posts` WHERE `slug` = 'how-to-choose-website-development-company') AND (`meta_title` IS NULL OR `meta_title` = '');
INSERT INTO `blog_posts` (`category_id`,`author_id`,`title`,`slug`,`excerpt`,`content`,`toc`,`cover_media_id`,`reading_minutes`,`is_featured`,`status`,`published_at`,`created_at`,`updated_at`) SELECT (SELECT `id` FROM `blog_categories` WHERE `slug` = 'search-marketing'), NULL, 'SEO vs AEO vs GEO: Understanding Modern Search Visibility', 'seo-vs-aeo-vs-geo', 'SEO helps you rank in search results, AEO helps answer engines quote your content and GEO helps AI assistants understand your business. Here is how they fit together.', '<p><strong>Quick answer:</strong> <em>SEO</em> (search engine optimisation) helps your pages rank in search results such as Google. <em>AEO</em> (answer engine optimisation) shapes content so that search features and assistants can lift a clear, direct answer from it. <em>GEO</em> (generative engine optimisation) helps AI tools that write answers understand your business accurately and mention it as a source. All three rely on the same foundation: useful, accurate content on a fast, well-structured website.</p>
<p>People now search in many ways: typing into Google, asking a voice assistant, or asking an AI chat tool to compare options. The goal is the same — be the clear, trustworthy answer — but each channel reads your website a little differently.</p>
<h2 id="what-is-seo">What is SEO?</h2>
<p>SEO is the work of helping search engines find, understand and rank your pages. It has three main parts:</p>
<ul>
<li><strong>Technical SEO:</strong> fast pages, mobile-friendly design, a sitemap, clean URLs and no broken links.</li>
<li><strong>On-page SEO:</strong> clear page titles, descriptions and headings, and content that matches what people search for.</li>
<li><strong>Local SEO:</strong> an accurate Google Business Profile and consistent business details, so you appear in local and map results.</li>
</ul>
<h2 id="what-is-aeo">What is AEO?</h2>
<p>Answer engine optimisation focuses on questions. Many searches are questions such as "what is a CRM?" or "how long does a website take?". Answer engines try to show a short, direct answer. To help them:</p>
<ul>
<li>Put a direct answer in the first one or two sentences of a section.</li>
<li>Use question-based headings that match how people ask.</li>
<li>Add FAQs that answer real customer questions.</li>
<li>Use structured data (schema) that matches the visible content.</li>
</ul>
<h2 id="what-is-geo">What is GEO?</h2>
<p>Generative engine optimisation is about AI tools that write their own answers from many sources. They need to understand who you are, what you do and where you work. Helpful steps include:</p>
<ul>
<li>Describing your business, services and location consistently on every page and profile.</li>
<li>Publishing original, specific content rather than generic text.</li>
<li>Explaining terms clearly and comparing options honestly.</li>
<li>Allowing the AI search crawlers you are comfortable with in your robots.txt file.</li>
<li>Offering a plain summary of your site, for example in an <code>llms.txt</code> file.</li>
</ul>
<p>No one can guarantee that an AI tool will mention a business. GEO simply makes it easier for these tools to understand you correctly.</p>
<h2 id="seo-vs-aeo-vs-geo-at-a-glance">SEO vs AEO vs GEO at a glance</h2>
<table><thead><tr><th></th><th>SEO</th><th>AEO</th><th>GEO</th></tr></thead><tbody>
<tr><td>Main goal</td><td>Rank in search results</td><td>Be the direct answer</td><td>Be understood and cited by AI tools</td></tr>
<tr><td>Where it shows</td><td>Search result listings, maps</td><td>Answer boxes, voice answers, FAQs</td><td>AI chat and AI search answers</td></tr>
<tr><td>Key content style</td><td>Relevant pages for each topic</td><td>Question headings, short answers</td><td>Clear facts, consistent entity details</td></tr>
<tr><td>Key technical work</td><td>Speed, sitemap, mobile, links</td><td>FAQ and structured data</td><td>Structured data, crawler access, clear summaries</td></tr>
</tbody></table>
<h2 id="where-they-overlap">Where they overlap</h2>
<p>The three are not separate projects. A fast website, clear headings, accurate business details, structured data and genuinely helpful content support all of them at once. That is why it makes sense to plan them together rather than buying three different services.</p>
<h2 id="a-practical-checklist-for-your-business">A practical checklist for your business</h2>
<ol>
<li>Make sure every page has a clear title, description and one main heading.</li>
<li>Start important sections with a direct answer, then explain.</li>
<li>Add FAQs for questions customers really ask.</li>
<li>Keep your business name, phone, email and location identical everywhere.</li>
<li>Set up and maintain your Google Business Profile.</li>
<li>Use structured data that matches what visitors can see.</li>
<li>Check your robots.txt so it allows the search and AI crawlers you want.</li>
<li>Publish original articles that explain your field in plain language.</li>
<li>Keep the site fast and mobile-friendly — see <a href="/blogs/website-speed-security-mobile-responsiveness">why speed and mobile design matter</a>.</li>
</ol>
<h2 id="what-to-avoid">What to avoid</h2>
<ul>
<li>Stuffing keywords into text — it makes pages harder to read.</li>
<li>Hiding text for search engines only.</li>
<li>Copying content from other sites.</li>
<li>Schema that describes things not visible on the page, such as fake reviews.</li>
<li>Anyone who promises guaranteed rankings or guaranteed AI mentions.</li>
</ul>
<h2 id="example-one-service-page-done-well">Example: one service page done well</h2>
<p>Imagine a clinic''s page about physiotherapy. For <strong>SEO</strong>, it has a clear title such as "Physiotherapy in Bhopal", a short description, one main heading, fast-loading images and a link from the home page. For <strong>AEO</strong>, the first paragraph directly answers "What does physiotherapy treat?", and a short FAQ answers questions about session length and what to bring. For <strong>GEO</strong>, the page states the clinic''s name, area and services the same way as its Google Business Profile, and the structured data matches the visible content.</p>
<p>None of these steps is complicated on its own. Together they make the page easy to find, easy to quote and easy to understand — for people first, and for search and AI tools as a result.</p>
<h2 id="conclusion">Conclusion</h2>
<p>SEO, AEO and GEO are three views of the same goal: making your business easy to find, understand and trust. Build on a strong website, write clear answers and keep your details consistent. Learn more about our <a href="/services/seo-aeo-services">SEO &amp; AEO services</a> or how they work alongside <a href="/services/digital-marketing">digital marketing</a>.</p>
<p><strong>Planning a project?</strong> Our team offers a free first consultation. <a href="/contact-us">Tell us what you need</a> and we will suggest the right approach for your business.</p>', '[{"id": "what-is-seo", "text": "What is SEO?", "level": 2}, {"id": "what-is-aeo", "text": "What is AEO?", "level": 2}, {"id": "what-is-geo", "text": "What is GEO?", "level": 2}, {"id": "seo-vs-aeo-vs-geo-at-a-glance", "text": "SEO vs AEO vs GEO at a glance", "level": 2}, {"id": "where-they-overlap", "text": "Where they overlap", "level": 2}, {"id": "a-practical-checklist-for-your-business", "text": "A practical checklist for your business", "level": 2}, {"id": "what-to-avoid", "text": "What to avoid", "level": 2}, {"id": "example-one-service-page-done-well", "text": "Example: one service page done well", "level": 2}, {"id": "conclusion", "text": "Conclusion", "level": 2}]', NULL, 5, 0, 'published', '2026-12-07 09:03:00', '2026-12-07 09:03:00', '2026-12-07 09:03:00' FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `blog_posts` WHERE `slug` = 'seo-vs-aeo-vs-geo');
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'seo-vs-aeo-vs-geo' AND t.`slug` = 'seo';
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'seo-vs-aeo-vs-geo' AND t.`slug` = 'aeo';
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'seo-vs-aeo-vs-geo' AND t.`slug` = 'geo';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'seo-vs-aeo-vs-geo' AND s.`slug` = 'seo-aeo-services';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'seo-vs-aeo-vs-geo' AND s.`slug` = 'digital-marketing';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Do I need separate services for SEO, AEO and GEO?','Not usually. They share the same foundation — a fast, well-structured website with clear, accurate content — so it makes sense to plan them together.','published',330,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Do I need separate services for SEO, AEO and GEO?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 0 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Do I need separate services for SEO, AEO and GEO?' AND b.`slug` = 'seo-vs-aeo-vs-geo';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Does structured data guarantee rich results or AI mentions?','No. Structured data helps search engines and AI tools understand your page, but they decide what to show. It should always match the visible content.','published',331,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Does structured data guarantee rich results or AI mentions?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 1 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Does structured data guarantee rich results or AI mentions?' AND b.`slug` = 'seo-vs-aeo-vs-geo';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'What is an llms.txt file?','It is a plain-text summary of a website written for AI tools, listing what the business does and its important pages. It can help understanding, but it is not a ranking factor or an access control.','published',332,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'What is an llms.txt file?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 2 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'What is an llms.txt file?' AND b.`slug` = 'seo-vs-aeo-vs-geo';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Is keyword stuffing still useful?','No. Repeating keywords makes content harder to read and can harm how search engines see your page. Write naturally for people.','published',333,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Is keyword stuffing still useful?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 3 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Is keyword stuffing still useful?' AND b.`slug` = 'seo-vs-aeo-vs-geo';
INSERT IGNORE INTO `seo_meta` (`entity_type`,`entity_id`) SELECT 'post', `id` FROM `blog_posts` WHERE `slug` = 'seo-vs-aeo-vs-geo';
UPDATE `seo_meta` SET `meta_title` = 'SEO vs AEO vs GEO: What They Mean and How They Work Together', `meta_description` = 'Plain-language guide to SEO, AEO and GEO: what each one means, how they differ, how they overlap and practical steps a business can take for all three.', `updated_at` = CURRENT_TIMESTAMP WHERE `entity_type` = 'post' AND `entity_id` = (SELECT `id` FROM `blog_posts` WHERE `slug` = 'seo-vs-aeo-vs-geo') AND (`meta_title` IS NULL OR `meta_title` = '');
INSERT INTO `blog_posts` (`category_id`,`author_id`,`title`,`slug`,`excerpt`,`content`,`toc`,`cover_media_id`,`reading_minutes`,`is_featured`,`status`,`published_at`,`created_at`,`updated_at`) SELECT (SELECT `id` FROM `blog_categories` WHERE `slug` = 'business-software'), NULL, 'CRM vs ERP: Which Software Does Your Business Need?', 'crm-vs-erp-which-software-does-your-business-need', 'A CRM manages leads and customers; an ERP runs internal operations such as stock, billing and staff. Learn the difference and how to decide which you need first.', '<p><strong>Quick answer:</strong> a <em>CRM</em> (customer relationship management) system manages your sales side: leads, follow-ups and customer history. An <em>ERP</em> (enterprise resource planning) system manages your operations: inventory, purchases, billing, staff and reports. If your main problem is missed leads and follow-ups, start with a CRM. If it is stock, billing or double entry between departments, start with an ERP. Many growing businesses eventually use both, connected.</p>
<p>The two names sound similar and some products offer parts of both, which causes confusion. The simplest way to think about it: CRM faces the customer, ERP faces the business.</p>
<h2 id="what-does-a-crm-do">What does a CRM do?</h2>
<ul>
<li>Collects leads from your website, WhatsApp, calls and other channels.</li>
<li>Tracks each lead through stages, such as new, contacted, quoted and won.</li>
<li>Sets reminders and assigns an owner, so follow-ups are not missed.</li>
<li>Keeps notes, calls and messages for every customer in one place.</li>
<li>Shows reports on lead sources and conversions.</li>
</ul>
<p><strong>Example:</strong> a coaching institute receives enquiries from its website and social media. A CRM records each enquiry, reminds the counsellor to call back and shows which source brings the most admissions.</p>
<h2 id="what-does-an-erp-do">What does an ERP do?</h2>
<ul>
<li>Tracks inventory and purchases.</li>
<li>Creates invoices and manages billing.</li>
<li>Handles staff roles, permissions and sometimes attendance.</li>
<li>Connects departments so data is entered once.</li>
<li>Produces business reports from one source of truth.</li>
</ul>
<p><strong>Example:</strong> a distributor manages stock in a warehouse, raises purchase orders and bills retailers. An ERP keeps stock, purchases and invoices connected, so the numbers match across departments.</p>
<h2 id="crm-vs-erp-comparison-table">CRM vs ERP: comparison table</h2>
<table><thead><tr><th>Point</th><th>CRM</th><th>ERP</th></tr></thead><tbody>
<tr><td>Main focus</td><td>Sales and customers</td><td>Operations and resources</td></tr>
<tr><td>Typical users</td><td>Sales, counselling, support teams</td><td>Accounts, stores, operations, management</td></tr>
<tr><td>Key data</td><td>Leads, contacts, deals, follow-ups</td><td>Stock, purchases, invoices, staff</td></tr>
<tr><td>Main benefit</td><td>Fewer missed leads, better follow-up</td><td>Less double entry, accurate numbers</td></tr>
<tr><td>Typical first module</td><td>Lead capture and pipeline</td><td>Inventory and billing</td></tr>
</tbody></table>
<h2 id="signs-you-need-a-crm">Signs you need a CRM</h2>
<ul>
<li>Leads are spread across WhatsApp chats, notebooks and spreadsheets.</li>
<li>Follow-ups depend on someone remembering.</li>
<li>You cannot tell which marketing channel brings real customers.</li>
<li>When a team member leaves, their customer history leaves too.</li>
</ul>
<h2 id="signs-you-need-an-erp">Signs you need an ERP</h2>
<ul>
<li>Stock numbers in your system and in the warehouse do not match.</li>
<li>The same data is typed into several sheets by different departments.</li>
<li>Month-end reports take days to prepare.</li>
<li>You cannot see current numbers without asking several people.</li>
</ul>
<h2 id="do-you-need-both">Do you need both?</h2>
<p>Often, yes, as the business grows. A CRM wins the customer; an ERP delivers and bills the order. When the two are connected, a won deal can create an order or invoice automatically, without retyping. It is common to start with the system that solves today''s biggest problem and add the other later.</p>
<h2 id="ready-made-or-custom">Ready-made or custom?</h2>
<p>Ready-made CRM and ERP products are quick to start but may force you to change how you work. A custom system follows your own steps and fields, and can be built in modules. We compare both approaches in <a href="/blogs/custom-software-vs-ready-made-software">custom software vs ready-made software</a>.</p>
<h2 id="how-to-decide-where-to-start">How to decide where to start</h2>
<ol>
<li>List the three problems that cost you the most time or money.</li>
<li>Mark each one as a sales problem (CRM) or an operations problem (ERP).</li>
<li>Start with the side that has the bigger problems.</li>
<li>Plan how the second system will connect later.</li>
</ol>
<h2 id="common-mistakes-when-introducing-a-crm-or-erp">Common mistakes when introducing a CRM or ERP</h2>
<ul>
<li><strong>Buying for features instead of problems.</strong> A long feature list does not help if it does not fix the delays your team faces every day.</li>
<li><strong>Skipping the process discussion.</strong> Software only speeds up a process that is already clear. Agree on your stages and responsibilities first.</li>
<li><strong>Moving all data at once without cleaning it.</strong> Old duplicate contacts and wrong stock figures simply move into the new system. Clean the most important data first.</li>
<li><strong>No training or owner.</strong> Someone in the team should own the system, answer questions and make sure it is used.</li>
<li><strong>Trying to do everything in phase one.</strong> Start with the core module, use it for a few weeks, then add more.</li>
</ul>
<p>Avoiding these mistakes matters more than which product you choose. A simple system that the whole team uses beats a powerful one that nobody opens.</p>
<h2 id="conclusion">Conclusion</h2>
<p>A CRM helps you win and keep customers; an ERP helps you run the business behind them. Start where the pain is greatest and plan for both to work together. Explore our <a href="/services/crm-development">CRM development</a> and <a href="/services/erp-development">ERP development</a> services.</p>
<p><strong>Planning a project?</strong> Our team offers a free first consultation. <a href="/contact-us">Tell us what you need</a> and we will suggest the right approach for your business.</p>', '[{"id": "what-does-a-crm-do", "text": "What does a CRM do?", "level": 2}, {"id": "what-does-an-erp-do", "text": "What does an ERP do?", "level": 2}, {"id": "crm-vs-erp-comparison-table", "text": "CRM vs ERP: comparison table", "level": 2}, {"id": "signs-you-need-a-crm", "text": "Signs you need a CRM", "level": 2}, {"id": "signs-you-need-an-erp", "text": "Signs you need an ERP", "level": 2}, {"id": "do-you-need-both", "text": "Do you need both?", "level": 2}, {"id": "ready-made-or-custom", "text": "Ready-made or custom?", "level": 2}, {"id": "how-to-decide-where-to-start", "text": "How to decide where to start", "level": 2}, {"id": "common-mistakes-when-introducing-a-crm-or-erp", "text": "Common mistakes when introducing a CRM or ERP", "level": 2}, {"id": "conclusion", "text": "Conclusion", "level": 2}]', NULL, 4, 0, 'published', '2026-12-07 09:04:00', '2026-12-07 09:04:00', '2026-12-07 09:04:00' FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `blog_posts` WHERE `slug` = 'crm-vs-erp-which-software-does-your-business-need');
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'crm-vs-erp-which-software-does-your-business-need' AND t.`slug` = 'crm';
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'crm-vs-erp-which-software-does-your-business-need' AND t.`slug` = 'erp';
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'crm-vs-erp-which-software-does-your-business-need' AND t.`slug` = 'custom-software';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'crm-vs-erp-which-software-does-your-business-need' AND s.`slug` = 'crm-development';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'crm-vs-erp-which-software-does-your-business-need' AND s.`slug` = 'erp-development';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'What is the main difference between a CRM and an ERP?','A CRM manages leads, follow-ups and customer history. An ERP manages internal operations such as inventory, purchases, billing, staff and reports.','published',340,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'What is the main difference between a CRM and an ERP?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 0 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'What is the main difference between a CRM and an ERP?' AND b.`slug` = 'crm-vs-erp-which-software-does-your-business-need';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Should a small business start with a CRM or an ERP?','Start with the system that solves your biggest problem today. Missed leads and follow-ups point to a CRM; stock, billing and double entry point to an ERP.','published',341,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Should a small business start with a CRM or an ERP?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 1 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Should a small business start with a CRM or an ERP?' AND b.`slug` = 'crm-vs-erp-which-software-does-your-business-need';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Can a CRM and an ERP work together?','Yes. When they are connected, information such as a won deal can move into the ERP as an order or invoice without retyping.','published',342,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Can a CRM and an ERP work together?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 2 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Can a CRM and an ERP work together?' AND b.`slug` = 'crm-vs-erp-which-software-does-your-business-need';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Can a CRM or ERP be built in stages?','Yes. Custom systems are often built in modules, starting with the most important area and adding more as the business grows.','published',343,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Can a CRM or ERP be built in stages?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 3 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Can a CRM or ERP be built in stages?' AND b.`slug` = 'crm-vs-erp-which-software-does-your-business-need';
INSERT IGNORE INTO `seo_meta` (`entity_type`,`entity_id`) SELECT 'post', `id` FROM `blog_posts` WHERE `slug` = 'crm-vs-erp-which-software-does-your-business-need';
UPDATE `seo_meta` SET `meta_title` = 'CRM vs ERP: Differences and Which Your Business Needs First', `meta_description` = 'CRM vs ERP explained simply: what each system does, a side-by-side comparison, signs you need one or both, and how to decide which software to start with.', `updated_at` = CURRENT_TIMESTAMP WHERE `entity_type` = 'post' AND `entity_id` = (SELECT `id` FROM `blog_posts` WHERE `slug` = 'crm-vs-erp-which-software-does-your-business-need') AND (`meta_title` IS NULL OR `meta_title` = '');
INSERT INTO `blog_posts` (`category_id`,`author_id`,`title`,`slug`,`excerpt`,`content`,`toc`,`cover_media_id`,`reading_minutes`,`is_featured`,`status`,`published_at`,`created_at`,`updated_at`) SELECT (SELECT `id` FROM `blog_categories` WHERE `slug` = 'business-software'), NULL, 'Custom Software vs Ready-Made Software: A Business Guide', 'custom-software-vs-ready-made-software', 'Ready-made software is quick to start; custom software fits your exact process. Compare cost, flexibility, ownership and risk to choose the right option.', '<p><strong>Quick answer:</strong> ready-made (off-the-shelf) software is best when your process is standard and you need to start quickly. Custom software is best when your process is specific, when ready-made tools force awkward workarounds, or when you need full control of features and data. Many businesses use ready-made tools for common jobs and custom software for the work that makes them different.</p>
<p>Choosing between the two is not about which is "better" in general. It is about which fits your process, budget and plans for the next few years.</p>
<h2 id="what-is-ready-made-software">What is ready-made software?</h2>
<p>Ready-made software is a product built for many businesses at once, usually sold as a monthly or yearly subscription or a licence. Examples include common accounting tools, email platforms and general-purpose CRMs.</p>
<h3 id="advantages">Advantages</h3>
<ul>
<li>Quick to start — often the same day.</li>
<li>Lower cost at the beginning.</li>
<li>Regular updates handled by the vendor.</li>
</ul>
<h3 id="limitations">Limitations</h3>
<ul>
<li>You adapt your process to the software, not the other way round.</li>
<li>Features you do not need may still cost money; features you do need may not exist.</li>
<li>Subscription costs grow with users or usage.</li>
<li>Your data sits on the vendor''s platform, under their terms.</li>
</ul>
<h2 id="what-is-custom-software">What is custom software?</h2>
<p>Custom software is designed and built for your own workflow — for example, a dashboard that combines your sales and stock data, a portal for your dealers, or a tool that replaces several spreadsheets.</p>
<h3 id="advantages-2">Advantages</h3>
<ul>
<li>Follows your exact steps, fields and reports.</li>
<li>Only the features you need, and new ones when you need them.</li>
<li>Can connect with the tools you already use.</li>
<li>You can own the code and control where the data is hosted.</li>
</ul>
<h3 id="limitations-2">Limitations</h3>
<ul>
<li>Takes time to plan, build and test.</li>
<li>Higher cost at the start.</li>
<li>Needs a reliable team for updates and support.</li>
</ul>
<h2 id="side-by-side-comparison">Side-by-side comparison</h2>
<table><thead><tr><th>Point</th><th>Ready-made</th><th>Custom</th></tr></thead><tbody>
<tr><td>Time to start</td><td>Immediate to a few days</td><td>Weeks to months, delivered in stages</td></tr>
<tr><td>Cost at the start</td><td>Low</td><td>Higher</td></tr>
<tr><td>Cost over time</td><td>Ongoing subscription, grows with users</td><td>Mainly hosting, support and new features</td></tr>
<tr><td>Fit to your process</td><td>Partial — you adjust</td><td>Close — built around you</td></tr>
<tr><td>Ownership</td><td>Licence to use</td><td>Code can be yours</td></tr>
<tr><td>Integrations</td><td>Limited to what the vendor supports</td><td>Built to your needs</td></tr>
</tbody></table>
<h2 id="when-ready-made-is-the-right-choice">When ready-made is the right choice</h2>
<ul>
<li>Your process is the same as most businesses in your field.</li>
<li>You need a solution this week.</li>
<li>You are still testing a new idea and the process may change.</li>
</ul>
<h2 id="when-custom-software-is-the-right-choice">When custom software is the right choice</h2>
<ul>
<li>Your team keeps exporting data to spreadsheets to finish its work.</li>
<li>You pay for several tools that do not talk to each other.</li>
<li>Your process is a real advantage you do not want to lose.</li>
<li>You need specific reports, permissions or integrations.</li>
</ul>
<h2 id="a-middle-path-start-small-and-build-in-stages">A middle path: start small and build in stages</h2>
<p>Custom software does not have to be one big project. A good approach is to start with the module that saves the most time, use it, learn, and then add the next. A CRM or ERP is often built this way — see <a href="/blogs/crm-vs-erp-which-software-does-your-business-need">CRM vs ERP</a>.</p>
<h2 id="questions-to-ask-before-you-decide">Questions to ask before you decide</h2>
<ol>
<li>Which tasks take the most manual time today?</li>
<li>What would happen if this process stayed the same for three more years?</li>
<li>How many people will use the software, and will that grow?</li>
<li>Where must the data be stored, and who should control it?</li>
<li>Which existing tools must it connect to?</li>
</ol>
<h2 id="hidden-costs-to-include-in-your-comparison">Hidden costs to include in your comparison</h2>
<p>A fair comparison looks beyond the first invoice. For <strong>ready-made software</strong>, include subscription increases as you add users, paid add-ons, the time your team spends on workarounds and spreadsheets, and the effort of moving data out if you switch later. For <strong>custom software</strong>, include hosting, backups, support after launch and the cost of new features you will want as the business grows.</p>
<p>Also consider the cost of <em>not</em> changing anything. If two people spend an hour a day copying data between tools, that time has a real cost every month, whichever option you choose.</p>
<p>Write these costs down for a three-year period. The cheaper option on day one is not always the cheaper option overall, and sometimes the honest answer is a mix: ready-made tools for standard work, connected by a small custom application.</p>
<h2 id="conclusion">Conclusion</h2>
<p>Use ready-made software for standard jobs and quick starts. Choose custom software when your process, data or integrations need a better fit. Building in stages keeps the risk and the first investment smaller. Learn about our <a href="/services/custom-software-development">custom software development</a> and <a href="/services/crm-development">CRM development</a> services.</p>
<p><strong>Planning a project?</strong> Our team offers a free first consultation. <a href="/contact-us">Tell us what you need</a> and we will suggest the right approach for your business.</p>', '[{"id": "what-is-ready-made-software", "text": "What is ready-made software?", "level": 2}, {"id": "advantages", "text": "Advantages", "level": 3}, {"id": "limitations", "text": "Limitations", "level": 3}, {"id": "what-is-custom-software", "text": "What is custom software?", "level": 2}, {"id": "advantages-2", "text": "Advantages", "level": 3}, {"id": "limitations-2", "text": "Limitations", "level": 3}, {"id": "side-by-side-comparison", "text": "Side-by-side comparison", "level": 2}, {"id": "when-ready-made-is-the-right-choice", "text": "When ready-made is the right choice", "level": 2}, {"id": "when-custom-software-is-the-right-choice", "text": "When custom software is the right choice", "level": 2}, {"id": "a-middle-path-start-small-and-build-in-stages", "text": "A middle path: start small and build in stages", "level": 2}, {"id": "questions-to-ask-before-you-decide", "text": "Questions to ask before you decide", "level": 2}, {"id": "hidden-costs-to-include-in-your-comparison", "text": "Hidden costs to include in your comparison", "level": 2}, {"id": "conclusion", "text": "Conclusion", "level": 2}]', NULL, 4, 0, 'published', '2026-12-07 09:05:00', '2026-12-07 09:05:00', '2026-12-07 09:05:00' FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `blog_posts` WHERE `slug` = 'custom-software-vs-ready-made-software');
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'custom-software-vs-ready-made-software' AND t.`slug` = 'custom-software';
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'custom-software-vs-ready-made-software' AND t.`slug` = 'buying-guide';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'custom-software-vs-ready-made-software' AND s.`slug` = 'custom-software-development';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'custom-software-vs-ready-made-software' AND s.`slug` = 'crm-development';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Is custom software always more expensive than ready-made software?','It usually costs more at the start. Over several years the comparison depends on subscription fees, number of users and how much manual work the custom software removes.','published',350,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Is custom software always more expensive than ready-made software?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 0 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Is custom software always more expensive than ready-made software?' AND b.`slug` = 'custom-software-vs-ready-made-software';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Can custom software be built in stages?','Yes. Starting with the module that saves the most time keeps the first investment smaller and lets you learn before adding more.','published',351,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Can custom software be built in stages?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 1 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Can custom software be built in stages?' AND b.`slug` = 'custom-software-vs-ready-made-software';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Who owns custom software?','That depends on the agreement. Ask for the source code and hosting to be in your name before the project starts.','published',352,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Who owns custom software?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 2 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Who owns custom software?' AND b.`slug` = 'custom-software-vs-ready-made-software';
INSERT IGNORE INTO `seo_meta` (`entity_type`,`entity_id`) SELECT 'post', `id` FROM `blog_posts` WHERE `slug` = 'custom-software-vs-ready-made-software';
UPDATE `seo_meta` SET `meta_title` = 'Custom vs Ready-Made Software: How to Choose the Right One', `meta_description` = 'Custom software vs ready-made (off-the-shelf) software compared on setup time, cost over time, flexibility, ownership and data, with a simple way to decide.', `updated_at` = CURRENT_TIMESTAMP WHERE `entity_type` = 'post' AND `entity_id` = (SELECT `id` FROM `blog_posts` WHERE `slug` = 'custom-software-vs-ready-made-software') AND (`meta_title` IS NULL OR `meta_title` = '');
INSERT INTO `blog_posts` (`category_id`,`author_id`,`title`,`slug`,`excerpt`,`content`,`toc`,`cover_media_id`,`reading_minutes`,`is_featured`,`status`,`published_at`,`created_at`,`updated_at`) SELECT (SELECT `id` FROM `blog_categories` WHERE `slug` = 'websites'), NULL, 'E-Commerce Website Development: A Complete Business Guide', 'ecommerce-website-development-guide', 'Everything to plan before you build an online store: features, payments, policies, product content, speed, SEO and how to bring the first buyers.', '<p><strong>Quick answer:</strong> a successful e-commerce website needs a clear product catalogue, a short mobile-friendly checkout with trusted payment options, simple order and stock management, clear policy pages, fast loading and a plan to bring visitors. Plan these before choosing a platform or developer.</p>
<p>An online store lets customers buy from you at any time, from anywhere. But a store that is hard to use on a phone, or that nobody visits, will not sell. This guide walks through what to plan.</p>
<h2 id="step-1-decide-what-and-how-you-will-sell">Step 1: Decide what and how you will sell</h2>
<ul>
<li>How many products, and do they have variants such as size or colour?</li>
<li>Will you sell to consumers, to businesses, or both?</li>
<li>Which areas will you deliver to, and how?</li>
<li>Will you offer cash on delivery, online payment or both?</li>
</ul>
<h2 id="step-2-must-have-features">Step 2: Must-have features</h2>
<table><thead><tr><th>Feature</th><th>Why it matters</th></tr></thead><tbody>
<tr><td>Product catalogue with categories and search</td><td>Customers find products quickly</td></tr>
<tr><td>Clear product pages</td><td>Photos, price, variants and delivery details answer questions before they are asked</td></tr>
<tr><td>Cart and short checkout</td><td>Every extra step is a chance to lose the sale</td></tr>
<tr><td>Payment gateway</td><td>Lets customers pay by the methods they trust</td></tr>
<tr><td>Order and stock management</td><td>You know what to pack and what to reorder</td></tr>
<tr><td>Order notifications</td><td>Customers know their order is confirmed and on its way</td></tr>
<tr><td>Admin panel</td><td>You add products and update prices without a developer</td></tr>
</tbody></table>
<h3 id="useful-additions-as-you-grow">Useful additions as you grow</h3>
<ul>
<li>Discount codes and offers</li>
<li>Customer accounts and order history</li>
<li>Shipping partner integration</li>
<li>Order updates on WhatsApp — see <a href="/blogs/whatsapp-automation-customer-enquiries">how WhatsApp automation helps</a></li>
<li>Reports on best-selling products</li>
</ul>
<h2 id="step-3-payments-policies-and-trust">Step 3: Payments, policies and trust</h2>
<p>Payment gateways usually review your website before activating your account. Have these ready:</p>
<ul>
<li>Privacy policy</li>
<li>Terms and conditions</li>
<li>Refund and cancellation policy</li>
<li>Shipping and delivery policy</li>
<li>Clear contact details</li>
</ul>
<p>Write these for your real business, and ask a professional if you are unsure about legal or tax requirements such as GST invoices.</p>
<h2 id="step-4-product-content-that-sells">Step 4: Product content that sells</h2>
<ul>
<li><strong>Photos:</strong> clear, well-lit and consistent, showing the product from useful angles.</li>
<li><strong>Descriptions:</strong> answer practical questions — size, material, use, care, delivery time.</li>
<li><strong>Unique text:</strong> avoid copying manufacturer descriptions word for word, which many other stores also use.</li>
<li><strong>Alt text:</strong> describe each image for accessibility and search.</li>
</ul>
<h2 id="step-5-speed-mobile-and-security">Step 5: Speed, mobile and security</h2>
<p>Most shoppers browse on their phones. Pages must load quickly, buttons must be easy to tap and checkout must be secure (HTTPS everywhere). Read <a href="/blogs/website-speed-security-mobile-responsiveness">why speed, security and mobile design matter</a>.</p>
<h2 id="step-6-seo-for-online-stores">Step 6: SEO for online stores</h2>
<ul>
<li>Clear category pages with a short introduction.</li>
<li>Unique titles and descriptions for products and categories.</li>
<li>Clean URLs, such as <code>/products/cotton-kurta-blue</code>.</li>
<li>Structured data for products that matches visible prices and availability.</li>
<li>No duplicate pages for the same product.</li>
</ul>
<h2 id="step-7-bring-your-first-buyers">Step 7: Bring your first buyers</h2>
<p>Launching the store is the start, not the finish. Plan how visitors will arrive: existing customers, social media, search, and paid ads on Meta or Google with landing pages and tracking. Measure orders and cost per order, not just clicks.</p>
<h2 id="platform-or-custom-store">Platform or custom store?</h2>
<p>Hosted store platforms are quick to set up but may charge per sale or limit customisation. A custom store fits your exact process and avoids platform fees you do not need, but takes more time to build. Decide based on catalogue size, special requirements and long-term costs.</p>
<h2 id="common-mistakes-that-cost-sales">Common mistakes that cost sales</h2>
<ul>
<li><strong>Forcing account creation before checkout.</strong> Offer guest checkout; many first-time buyers will not create an account.</li>
<li><strong>Hidden delivery charges.</strong> Show delivery costs and time early, ideally on the product page.</li>
<li><strong>Too few or poor photos.</strong> Online buyers cannot touch the product; photos and clear details replace that.</li>
<li><strong>No clear return policy.</strong> Uncertainty about returns stops many people from ordering.</li>
<li><strong>Slow pages on mobile data.</strong> Heavy images and scripts make shoppers leave before the page loads.</li>
<li><strong>No follow-up after the order.</strong> Confirmation and dispatch messages build trust and reduce "where is my order?" calls.</li>
</ul>
<p>Fixing these basics often does more for sales than adding new features.</p>
<h2 id="conclusion">Conclusion</h2>
<p>A good online store is easy to browse, quick to pay on, simple to manage and backed by a plan to bring buyers. Get the basics right first and add features as orders grow. Learn about our <a href="/services/ecommerce-development">e-commerce development</a> and <a href="/services/digital-marketing">digital marketing</a> services.</p>
<p><strong>Planning a project?</strong> Our team offers a free first consultation. <a href="/contact-us">Tell us what you need</a> and we will suggest the right approach for your business.</p>', '[{"id": "step-1-decide-what-and-how-you-will-sell", "text": "Step 1: Decide what and how you will sell", "level": 2}, {"id": "step-2-must-have-features", "text": "Step 2: Must-have features", "level": 2}, {"id": "useful-additions-as-you-grow", "text": "Useful additions as you grow", "level": 3}, {"id": "step-3-payments-policies-and-trust", "text": "Step 3: Payments, policies and trust", "level": 2}, {"id": "step-4-product-content-that-sells", "text": "Step 4: Product content that sells", "level": 2}, {"id": "step-5-speed-mobile-and-security", "text": "Step 5: Speed, mobile and security", "level": 2}, {"id": "step-6-seo-for-online-stores", "text": "Step 6: SEO for online stores", "level": 2}, {"id": "step-7-bring-your-first-buyers", "text": "Step 7: Bring your first buyers", "level": 2}, {"id": "platform-or-custom-store", "text": "Platform or custom store?", "level": 2}, {"id": "common-mistakes-that-cost-sales", "text": "Common mistakes that cost sales", "level": 2}, {"id": "conclusion", "text": "Conclusion", "level": 2}]', NULL, 4, 0, 'published', '2026-12-07 09:06:00', '2026-12-07 09:06:00', '2026-12-07 09:06:00' FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `blog_posts` WHERE `slug` = 'ecommerce-website-development-guide');
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'ecommerce-website-development-guide' AND t.`slug` = 'e-commerce';
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'ecommerce-website-development-guide' AND t.`slug` = 'website-development';
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'ecommerce-website-development-guide' AND t.`slug` = 'buying-guide';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'ecommerce-website-development-guide' AND s.`slug` = 'ecommerce-development';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'ecommerce-website-development-guide' AND s.`slug` = 'digital-marketing';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'What pages does an online store need before launch?','A product catalogue, product pages, cart and checkout, plus privacy, terms, refund and cancellation, and shipping policies, and clear contact details.','published',360,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'What pages does an online store need before launch?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 0 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'What pages does an online store need before launch?' AND b.`slug` = 'ecommerce-website-development-guide';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Can I manage products and orders myself?','Yes, if the store has an admin panel. You can add products, change prices, track orders and manage stock without a developer.','published',361,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Can I manage products and orders myself?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 1 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Can I manage products and orders myself?' AND b.`slug` = 'ecommerce-website-development-guide';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Should I use a store platform or a custom online store?','A platform is quick to start but may add per-sale fees or limits. A custom store fits your process more closely. Compare long-term costs and requirements before deciding.','published',362,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Should I use a store platform or a custom online store?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 2 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Should I use a store platform or a custom online store?' AND b.`slug` = 'ecommerce-website-development-guide';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'How do I get the first customers to a new online store?','Start with existing customers and social media, then add search optimisation and paid ads with tracking, so you can measure orders and cost per order.','published',363,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'How do I get the first customers to a new online store?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 3 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'How do I get the first customers to a new online store?' AND b.`slug` = 'ecommerce-website-development-guide';
INSERT IGNORE INTO `seo_meta` (`entity_type`,`entity_id`) SELECT 'post', `id` FROM `blog_posts` WHERE `slug` = 'ecommerce-website-development-guide';
UPDATE `seo_meta` SET `meta_title` = 'E-Commerce Website Development Guide for Indian Businesses', `meta_description` = 'A step-by-step guide to building an online store in India: must-have features, payments and policies, product content, speed, SEO and getting the first orders.', `updated_at` = CURRENT_TIMESTAMP WHERE `entity_type` = 'post' AND `entity_id` = (SELECT `id` FROM `blog_posts` WHERE `slug` = 'ecommerce-website-development-guide') AND (`meta_title` IS NULL OR `meta_title` = '');
INSERT INTO `blog_posts` (`category_id`,`author_id`,`title`,`slug`,`excerpt`,`content`,`toc`,`cover_media_id`,`reading_minutes`,`is_featured`,`status`,`published_at`,`created_at`,`updated_at`) SELECT (SELECT `id` FROM `blog_categories` WHERE `slug` = 'automation-ai'), NULL, 'How WhatsApp Automation Helps Businesses Manage Customer Enquiries', 'whatsapp-automation-customer-enquiries', 'WhatsApp automation answers common questions, follows up with leads and sends order updates automatically. Here is how it works and what the rules are.', '<p><strong>Quick answer:</strong> WhatsApp automation uses the WhatsApp Business Platform to send replies, follow-ups, reminders and order updates automatically. It helps businesses answer enquiries faster, avoid missed leads and reduce repeated typing — as long as it follows WhatsApp''s rules on customer permission and gives people an easy way to reach a person.</p>
<p>Many customers in India prefer WhatsApp to email or phone calls. That makes it a natural place to handle enquiries. But when messages pile up, replies slow down and leads are lost. Automation handles the repetitive parts so your team can focus on real conversations.</p>
<h2 id="what-can-be-automated-on-whatsapp">What can be automated on WhatsApp?</h2>
<h3 id="instant-replies-to-common-questions">Instant replies to common questions</h3>
<p>Questions about working hours, location, services or prices can be answered with a menu or keyword replies the moment a customer writes.</p>
<h3 id="lead-capture-and-follow-ups">Lead capture and follow-ups</h3>
<p>A short guided chat can collect a name, requirement and preferred time, then pass the details to your team or CRM. Follow-up messages can be scheduled so no enquiry is forgotten.</p>
<h3 id="reminders">Reminders</h3>
<p>Appointment, class, payment or renewal reminders reduce no-shows and late payments.</p>
<h3 id="order-and-status-updates">Order and status updates</h3>
<p>Online stores and service businesses can send confirmations, dispatch updates and completion messages automatically.</p>
<h2 id="whatsapp-business-app-vs-whatsapp-business-platform">WhatsApp Business app vs WhatsApp Business Platform</h2>
<table><thead><tr><th>Point</th><th>WhatsApp Business app</th><th>WhatsApp Business Platform (API)</th></tr></thead><tbody>
<tr><td>Best for</td><td>Small teams replying by hand</td><td>Businesses that need automation and integrations</td></tr>
<tr><td>Automation</td><td>Basic greeting and away messages, quick replies</td><td>Full workflows, chatbots, scheduled messages</td></tr>
<tr><td>Integrations</td><td>Very limited</td><td>Connects with websites, CRMs and other software</td></tr>
<tr><td>Team use</td><td>Limited devices</td><td>Shared inbox tools for several agents</td></tr>
</tbody></table>
<h2 id="the-rules-you-need-to-know">The rules you need to know</h2>
<p>WhatsApp''s <a href="https://business.whatsapp.com/policy" target="_blank" rel="noopener">Business Messaging Policy</a> sets clear rules. In simple terms:</p>
<ul>
<li><strong>Permission first:</strong> you may message people only if they gave you their number and agreed (opted in) to receive messages from your business.</li>
<li><strong>The 24-hour window:</strong> after a customer messages you, you can reply freely for 24 hours. Outside that window, you must use pre-approved message templates.</li>
<li><strong>A path to a person:</strong> when you use automation, customers must have a clear way to reach a human, such as an agent hand-over, a phone number or an email.</li>
<li><strong>Charges:</strong> Meta charges for some message types. Check the current pricing before planning large campaigns.</li>
</ul>
<h2 id="connecting-whatsapp-with-your-other-tools">Connecting WhatsApp with your other tools</h2>
<p>Automation becomes much more useful when it is connected:</p>
<ul>
<li><strong>Website forms:</strong> a form submission triggers a WhatsApp confirmation.</li>
<li><strong>CRM:</strong> every WhatsApp lead is saved with its source and owner — see <a href="/blogs/crm-vs-erp-which-software-does-your-business-need">CRM vs ERP</a>.</li>
<li><strong>Store or billing software:</strong> order status changes send updates to the customer.</li>
</ul>
<h2 id="good-practice-for-automated-messages">Good practice for automated messages</h2>
<ul>
<li>Keep messages short and useful; avoid sending too many.</li>
<li>Use the customer''s name and the details they shared.</li>
<li>Offer a "talk to our team" option in every flow.</li>
<li>Let people opt out easily.</li>
<li>Review the conversations regularly and improve the replies.</li>
</ul>
<h2 id="which-businesses-benefit-most">Which businesses benefit most?</h2>
<p>Any business that receives many similar questions or needs regular updates: clinics and salons (appointments), coaching institutes (admissions and classes), online stores (orders), real estate and travel agents (enquiries), and service businesses (bookings and follow-ups).</p>
<h2 id="how-to-start">How to start</h2>
<ol>
<li>List the ten questions customers ask most often.</li>
<li>Write clear answers and decide when a person should take over.</li>
<li>Decide which updates and reminders to automate.</li>
<li>Plan how leads will reach your team or CRM.</li>
<li>Test with a small group before using it for everyone.</li>
</ol>
<h2 id="example-an-enquiry-flow-for-a-coaching-institute">Example: an enquiry flow for a coaching institute</h2>
<ol>
<li>A parent clicks the WhatsApp button on the website and sends "Hi".</li>
<li>An automatic reply greets them and offers options: course details, fees, batch timings or talk to a counsellor.</li>
<li>If they choose course details, the flow asks which class the student is in and sends the matching information.</li>
<li>The parent''s name, number and interest are saved in the CRM and a counsellor is assigned.</li>
<li>If the parent does not book a visit, the counsellor gets a reminder to follow up the next day.</li>
<li>At any point, the parent can choose to talk to a person.</li>
</ol>
<p>The institute''s team no longer types the same answers many times a day, and every enquiry has an owner and a next step.</p>
<h2 id="conclusion">Conclusion</h2>
<p>WhatsApp automation helps you reply faster and follow up reliably, while your team handles the conversations that need a person. Respect permission, keep a human option and connect it with the tools you already use. Learn about our <a href="/services/whatsapp-automation">WhatsApp automation</a> and <a href="/services/crm-development">CRM development</a> services.</p>
<p><strong>Planning a project?</strong> Our team offers a free first consultation. <a href="/contact-us">Tell us what you need</a> and we will suggest the right approach for your business.</p>', '[{"id": "what-can-be-automated-on-whatsapp", "text": "What can be automated on WhatsApp?", "level": 2}, {"id": "instant-replies-to-common-questions", "text": "Instant replies to common questions", "level": 3}, {"id": "lead-capture-and-follow-ups", "text": "Lead capture and follow-ups", "level": 3}, {"id": "reminders", "text": "Reminders", "level": 3}, {"id": "order-and-status-updates", "text": "Order and status updates", "level": 3}, {"id": "whatsapp-business-app-vs-whatsapp-business-platform", "text": "WhatsApp Business app vs WhatsApp Business Platform", "level": 2}, {"id": "the-rules-you-need-to-know", "text": "The rules you need to know", "level": 2}, {"id": "connecting-whatsapp-with-your-other-tools", "text": "Connecting WhatsApp with your other tools", "level": 2}, {"id": "good-practice-for-automated-messages", "text": "Good practice for automated messages", "level": 2}, {"id": "which-businesses-benefit-most", "text": "Which businesses benefit most?", "level": 2}, {"id": "how-to-start", "text": "How to start", "level": 2}, {"id": "example-an-enquiry-flow-for-a-coaching-institute", "text": "Example: an enquiry flow for a coaching institute", "level": 2}, {"id": "conclusion", "text": "Conclusion", "level": 2}]', NULL, 4, 0, 'published', '2026-12-07 09:07:00', '2026-12-07 09:07:00', '2026-12-07 09:07:00' FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `blog_posts` WHERE `slug` = 'whatsapp-automation-customer-enquiries');
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'whatsapp-automation-customer-enquiries' AND t.`slug` = 'whatsapp';
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'whatsapp-automation-customer-enquiries' AND t.`slug` = 'automation';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'whatsapp-automation-customer-enquiries' AND s.`slug` = 'whatsapp-automation';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'whatsapp-automation-customer-enquiries' AND s.`slug` = 'crm-development';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Do customers need to opt in before I send them WhatsApp messages?','Yes. WhatsApp’s Business Messaging Policy says you may contact people only if they shared their number with you and agreed to receive messages from your business.','published',370,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Do customers need to opt in before I send them WhatsApp messages?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 0 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Do customers need to opt in before I send them WhatsApp messages?' AND b.`slug` = 'whatsapp-automation-customer-enquiries';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'What is the 24-hour window on WhatsApp?','After a customer messages you, you can reply freely for 24 hours. Outside that window, businesses must use pre-approved message templates.','published',371,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'What is the 24-hour window on WhatsApp?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 1 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'What is the 24-hour window on WhatsApp?' AND b.`slug` = 'whatsapp-automation-customer-enquiries';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Will automation stop customers from reaching a real person?','It should not. WhatsApp requires a clear path to a human, such as an agent hand-over, phone number or email, when automation is used.','published',372,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Will automation stop customers from reaching a real person?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 2 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Will automation stop customers from reaching a real person?' AND b.`slug` = 'whatsapp-automation-customer-enquiries';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Can WhatsApp automation connect to my CRM?','Yes. With the WhatsApp Business Platform, leads and conversations can be saved in your CRM automatically.','published',373,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Can WhatsApp automation connect to my CRM?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 3 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Can WhatsApp automation connect to my CRM?' AND b.`slug` = 'whatsapp-automation-customer-enquiries';
INSERT IGNORE INTO `seo_meta` (`entity_type`,`entity_id`) SELECT 'post', `id` FROM `blog_posts` WHERE `slug` = 'whatsapp-automation-customer-enquiries';
UPDATE `seo_meta` SET `meta_title` = 'WhatsApp Automation for Business Enquiries: Practical Guide', `meta_description` = 'How WhatsApp automation helps businesses handle enquiries: instant replies, follow-ups, reminders, order updates, CRM links and WhatsApp’s messaging rules.', `updated_at` = CURRENT_TIMESTAMP WHERE `entity_type` = 'post' AND `entity_id` = (SELECT `id` FROM `blog_posts` WHERE `slug` = 'whatsapp-automation-customer-enquiries') AND (`meta_title` IS NULL OR `meta_title` = '');
INSERT INTO `blog_posts` (`category_id`,`author_id`,`title`,`slug`,`excerpt`,`content`,`toc`,`cover_media_id`,`reading_minutes`,`is_featured`,`status`,`published_at`,`created_at`,`updated_at`) SELECT (SELECT `id` FROM `blog_categories` WHERE `slug` = 'websites'), NULL, 'Why Website Speed, Security and Mobile Responsiveness Matter', 'website-speed-security-mobile-responsiveness', 'Slow, unsafe or hard-to-use websites lose visitors and trust. Learn what Core Web Vitals measure, the basics of website security and how to check mobile design.', '<p><strong>Quick answer:</strong> visitors judge a business by its website within seconds. A fast site keeps them reading, a secure site protects them and your data, and a mobile-friendly site works on the phones most people use. These three also affect how search engines see your pages, so they support both sales and SEO.</p>
<p>Design and content get most of the attention, but speed, security and mobile usability decide whether visitors stay long enough to read them.</p>
<h2 id="why-website-speed-matters">Why website speed matters</h2>
<p>When a page loads slowly, people leave before they see your offer. Speed also matters for search: Google measures real-world page experience using <strong>Core Web Vitals</strong>.</p>
<table><thead><tr><th>Metric</th><th>What it measures</th><th>"Good" threshold</th></tr></thead><tbody>
<tr><td>Largest Contentful Paint (LCP)</td><td>How quickly the main content appears</td><td>2.5 seconds or less</td></tr>
<tr><td>Interaction to Next Paint (INP)</td><td>How quickly the page responds to taps and clicks</td><td>200 milliseconds or less</td></tr>
<tr><td>Cumulative Layout Shift (CLS)</td><td>How much the layout jumps while loading</td><td>0.1 or less</td></tr>
</tbody></table>
<p>These thresholds are published by Google on <a href="https://web.dev/articles/defining-core-web-vitals-thresholds" target="_blank" rel="noopener">web.dev</a>.</p>
<h3 id="common-causes-of-a-slow-website">Common causes of a slow website</h3>
<ul>
<li>Large, uncompressed images and videos</li>
<li>Too many scripts and plugins</li>
<li>Slow or overloaded hosting</li>
<li>No caching</li>
<li>Fonts and files loaded from many outside sources</li>
</ul>
<h3 id="how-to-speed-it-up">How to speed it up</h3>
<ul>
<li>Compress images and use modern formats such as WebP.</li>
<li>Load images below the fold only when needed (lazy loading), but never the main hero image.</li>
<li>Give images a fixed width and height to prevent layout jumps.</li>
<li>Use page caching and good hosting.</li>
<li>Remove scripts and plugins you do not use.</li>
</ul>
<h2 id="why-website-security-matters">Why website security matters</h2>
<p>A hacked website can show spam, steal enquiry data or be flagged by browsers, which damages trust quickly. Security is not only for large companies.</p>
<h3 id="security-basics-every-business-site-needs">Security basics every business site needs</h3>
<ul>
<li><strong>HTTPS everywhere:</strong> an SSL certificate encrypts data between visitors and your site. Browsers warn visitors on pages that are not secure.</li>
<li><strong>Strong admin logins:</strong> unique passwords, limited login attempts and only the access each person needs.</li>
<li><strong>Updates:</strong> keep the platform, plugins and server software up to date.</li>
<li><strong>Safe forms:</strong> spam protection and checks on everything visitors submit.</li>
<li><strong>Safe uploads:</strong> only allowed file types, and no scripts running from upload folders.</li>
<li><strong>Backups:</strong> regular backups stored safely, and a tested way to restore them.</li>
</ul>
<h2 id="why-mobile-responsiveness-matters">Why mobile responsiveness matters</h2>
<p>A responsive website adjusts its layout to any screen size. On a phone, that means readable text without zooming, buttons large enough to tap, menus that are easy to open, and forms that are simple to fill. Search engines also primarily look at the mobile version of a page.</p>
<h3 id="quick-mobile-checks-you-can-do-yourself">Quick mobile checks you can do yourself</h3>
<ul>
<li>Open your site on your phone. Can you read the text without zooming?</li>
<li>Can you tap every button and link easily?</li>
<li>Does the page scroll sideways? It should not.</li>
<li>Can you fill and send the enquiry form in under a minute?</li>
<li>Do phone numbers open the dialler or WhatsApp when tapped?</li>
</ul>
<h2 id="a-simple-checklist">A simple checklist</h2>
<ol>
<li>Test your pages with a speed tool such as PageSpeed Insights.</li>
<li>Check that every page uses HTTPS.</li>
<li>Confirm who handles updates and backups.</li>
<li>Test the site on at least two phones.</li>
<li>Fix the biggest problems first: heavy images, slow hosting, broken forms.</li>
</ol>
<h2 id="how-the-three-work-together-an-example">How the three work together: an example</h2>
<p>A visitor finds a business on Google from their phone while on mobile data. If the page takes too long, they go back and choose a competitor. If it loads quickly but the text is tiny and the call button is hard to tap, they give up. If everything works but the browser shows a "Not secure" warning on the enquiry form, they hesitate to share their number.</p>
<p>Each problem alone can lose the enquiry. Fixing all three turns the same visit into a phone call or a WhatsApp message. That is why speed, security and mobile design should be planned together, from the first design to the hosting setup, and checked again after every major change to the website.</p>
<h2 id="conclusion">Conclusion</h2>
<p>Speed, security and mobile design are the foundation of a website that earns trust and enquiries. They are easier and cheaper to build in from the start than to fix later. See how they fit into <a href="/blogs/seo-vs-aeo-vs-geo">SEO, AEO and GEO</a>, or learn about our <a href="/services/website-development">website development</a> and <a href="/services/seo-aeo-services">SEO &amp; AEO</a> services.</p>
<p><strong>Planning a project?</strong> Our team offers a free first consultation. <a href="/contact-us">Tell us what you need</a> and we will suggest the right approach for your business.</p>', '[{"id": "why-website-speed-matters", "text": "Why website speed matters", "level": 2}, {"id": "common-causes-of-a-slow-website", "text": "Common causes of a slow website", "level": 3}, {"id": "how-to-speed-it-up", "text": "How to speed it up", "level": 3}, {"id": "why-website-security-matters", "text": "Why website security matters", "level": 2}, {"id": "security-basics-every-business-site-needs", "text": "Security basics every business site needs", "level": 3}, {"id": "why-mobile-responsiveness-matters", "text": "Why mobile responsiveness matters", "level": 2}, {"id": "quick-mobile-checks-you-can-do-yourself", "text": "Quick mobile checks you can do yourself", "level": 3}, {"id": "a-simple-checklist", "text": "A simple checklist", "level": 2}, {"id": "how-the-three-work-together-an-example", "text": "How the three work together: an example", "level": 2}, {"id": "conclusion", "text": "Conclusion", "level": 2}]', NULL, 4, 0, 'published', '2026-12-07 09:08:00', '2026-12-07 09:08:00', '2026-12-07 09:08:00' FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `blog_posts` WHERE `slug` = 'website-speed-security-mobile-responsiveness');
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'website-speed-security-mobile-responsiveness' AND t.`slug` = 'performance';
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'website-speed-security-mobile-responsiveness' AND t.`slug` = 'security';
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'website-speed-security-mobile-responsiveness' AND t.`slug` = 'website-development';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'website-speed-security-mobile-responsiveness' AND s.`slug` = 'website-development';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'website-speed-security-mobile-responsiveness' AND s.`slug` = 'seo-aeo-services';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'What are Core Web Vitals?','They are three measurements Google uses for page experience: Largest Contentful Paint (loading), Interaction to Next Paint (responsiveness) and Cumulative Layout Shift (visual stability).','published',380,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'What are Core Web Vitals?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 0 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'What are Core Web Vitals?' AND b.`slug` = 'website-speed-security-mobile-responsiveness';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Does every website need HTTPS?','Yes. HTTPS encrypts data between visitors and your website, and browsers warn visitors when a page is not secure.','published',381,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Does every website need HTTPS?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 1 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Does every website need HTTPS?' AND b.`slug` = 'website-speed-security-mobile-responsiveness';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'How can I check if my website is mobile-friendly?','Open it on a phone: text should be readable without zooming, buttons easy to tap, forms simple to fill, and the page should not scroll sideways.','published',382,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'How can I check if my website is mobile-friendly?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 2 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'How can I check if my website is mobile-friendly?' AND b.`slug` = 'website-speed-security-mobile-responsiveness';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'What makes a website slow?','Common causes are large images and videos, too many scripts or plugins, slow hosting and no caching.','published',383,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'What makes a website slow?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 3 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'What makes a website slow?' AND b.`slug` = 'website-speed-security-mobile-responsiveness';
INSERT IGNORE INTO `seo_meta` (`entity_type`,`entity_id`) SELECT 'post', `id` FROM `blog_posts` WHERE `slug` = 'website-speed-security-mobile-responsiveness';
UPDATE `seo_meta` SET `meta_title` = 'Website Speed, Security and Mobile Design: Why They Matter', `meta_description` = 'Why speed, security and mobile-friendly design matter for business websites, what Core Web Vitals measure, and a practical checklist you can use today.', `updated_at` = CURRENT_TIMESTAMP WHERE `entity_type` = 'post' AND `entity_id` = (SELECT `id` FROM `blog_posts` WHERE `slug` = 'website-speed-security-mobile-responsiveness') AND (`meta_title` IS NULL OR `meta_title` = '');
INSERT INTO `blog_posts` (`category_id`,`author_id`,`title`,`slug`,`excerpt`,`content`,`toc`,`cover_media_id`,`reading_minutes`,`is_featured`,`status`,`published_at`,`created_at`,`updated_at`) SELECT (SELECT `id` FROM `blog_categories` WHERE `slug` = 'automation-ai'), NULL, 'How AI and Business Automation Can Improve Everyday Operations', 'ai-business-automation-everyday-operations', 'Automation handles repeatable tasks by rules; AI helps with tasks that involve language and judgement. Here is where each fits in everyday business work.', '<p><strong>Quick answer:</strong> business automation handles repeatable tasks that follow fixed rules, such as sending reminders or moving form data into a CRM. AI helps with tasks that involve language or judgement, such as drafting replies, summarising documents or producing creative content. Used together, with a person checking important outputs, they save time on routine work so your team can focus on customers.</p>
<p>You do not need a large budget or a technical team to benefit. Most businesses start with one or two everyday tasks that take too much time.</p>
<h2 id="automation-and-ai-what-is-the-difference">Automation and AI: what is the difference?</h2>
<table><thead><tr><th>Point</th><th>Rule-based automation</th><th>AI</th></tr></thead><tbody>
<tr><td>How it works</td><td>Follows fixed "if this, then that" rules</td><td>Works with language, images and patterns</td></tr>
<tr><td>Good for</td><td>Reminders, data transfer, notifications</td><td>Drafting, summarising, classifying, creating content</td></tr>
<tr><td>Predictability</td><td>Same input, same result</td><td>Results can vary; needs review</td></tr>
<tr><td>Example</td><td>New enquiry → save in CRM → notify sales</td><td>Draft a reply to the enquiry for a person to check</td></tr>
</tbody></table>
<h2 id="where-automation-helps-in-everyday-operations">Where automation helps in everyday operations</h2>
<h3 id="enquiries-and-follow-ups">Enquiries and follow-ups</h3>
<p>Website and WhatsApp enquiries can be saved automatically, assigned to the right person and followed up with reminders. See <a href="/blogs/whatsapp-automation-customer-enquiries">how WhatsApp automation helps</a>.</p>
<h3 id="data-entry-between-systems">Data entry between systems</h3>
<p>If your team copies the same details from one sheet or tool to another, that is a strong candidate for automation. Connected systems reduce typing and errors.</p>
<h3 id="reports">Reports</h3>
<p>Daily or weekly reports can be generated and shared automatically instead of being prepared by hand.</p>
<h3 id="reminders-and-notifications">Reminders and notifications</h3>
<p>Payment due dates, renewals, appointments and internal approvals can trigger messages without anyone remembering to send them.</p>
<h2 id="where-ai-helps">Where AI helps</h2>
<h3 id="writing-and-replying">Writing and replying</h3>
<p>AI can draft emails, replies to common questions or product descriptions. A team member then checks and edits before sending.</p>
<h3 id="summarising-and-sorting">Summarising and sorting</h3>
<p>Long documents, meeting notes or customer feedback can be summarised, and incoming messages can be sorted by topic so the right person sees them.</p>
<h3 id="creative-content">Creative content</h3>
<p>Design teams use AI tools to produce brand reels, mascots, posters and social media creatives faster, while keeping brand colours, tone and style consistent.</p>
<h2 id="a-simple-way-to-start">A simple way to start</h2>
<ol>
<li><strong>List repeated tasks.</strong> Note the tasks your team repeats every day or week and how long they take.</li>
<li><strong>Pick one or two.</strong> Choose tasks that are frequent, rule-based or text-heavy, and low risk if something goes wrong.</li>
<li><strong>Map the steps.</strong> Write down what happens today, step by step.</li>
<li><strong>Automate and test.</strong> Start small, test with real examples and keep a person reviewing important outputs.</li>
<li><strong>Measure.</strong> Compare time spent and errors before and after, then decide what to automate next.</li>
</ol>
<h2 id="risks-to-manage">Risks to manage</h2>
<ul>
<li><strong>Accuracy:</strong> AI can produce confident but wrong answers. Keep a human check on anything sent to customers or used for decisions.</li>
<li><strong>Privacy:</strong> be careful about which customer or business data is shared with outside AI tools, and follow applicable laws.</li>
<li><strong>Over-automation:</strong> customers should always be able to reach a person.</li>
<li><strong>Dependence on one tool:</strong> prefer setups where your data stays accessible if you change tools.</li>
</ul>
<h2 id="ready-made-tools-or-a-custom-setup">Ready-made tools or a custom setup?</h2>
<p>Many tasks can be handled with existing tools connected together. When your process is specific, or tools do not connect well, a small custom application can link them. Compare both in <a href="/blogs/custom-software-vs-ready-made-software">custom software vs ready-made software</a>.</p>
<h2 id="examples-by-type-of-business">Examples by type of business</h2>
<table><thead><tr><th>Business</th><th>Task</th><th>Automation or AI</th></tr></thead><tbody>
<tr><td>Clinic</td><td>Appointment reminders</td><td>Automation sends a reminder the day before</td></tr>
<tr><td>Coaching institute</td><td>Answering admission questions</td><td>Automation for common replies; a counsellor takes over</td></tr>
<tr><td>Online store</td><td>Writing product descriptions</td><td>AI drafts; a person checks facts and tone</td></tr>
<tr><td>Distributor</td><td>Daily stock report</td><td>Automation builds and emails the report</td></tr>
<tr><td>Service business</td><td>Sorting incoming emails</td><td>AI labels messages by topic for the right person</td></tr>
<tr><td>Any business</td><td>Social media visuals</td><td>AI-assisted creatives that follow brand guidelines</td></tr>
</tbody></table>
<p>Notice that in each example a person still owns the outcome. The tools take over the repetitive part of the job, not the responsibility for it.</p>
<h2 id="conclusion">Conclusion</h2>
<p>Automation removes repetitive work; AI helps with language and creative tasks. Start with one clear task, keep people in control of important decisions and grow step by step. Explore our <a href="/services/whatsapp-automation">WhatsApp automation</a>, <a href="/services/ai-creative-solutions">AI &amp; creative solutions</a> and <a href="/services/custom-software-development">custom software</a> services.</p>
<p><strong>Planning a project?</strong> Our team offers a free first consultation. <a href="/contact-us">Tell us what you need</a> and we will suggest the right approach for your business.</p>', '[{"id": "automation-and-ai-what-is-the-difference", "text": "Automation and AI: what is the difference?", "level": 2}, {"id": "where-automation-helps-in-everyday-operations", "text": "Where automation helps in everyday operations", "level": 2}, {"id": "enquiries-and-follow-ups", "text": "Enquiries and follow-ups", "level": 3}, {"id": "data-entry-between-systems", "text": "Data entry between systems", "level": 3}, {"id": "reports", "text": "Reports", "level": 3}, {"id": "reminders-and-notifications", "text": "Reminders and notifications", "level": 3}, {"id": "where-ai-helps", "text": "Where AI helps", "level": 2}, {"id": "writing-and-replying", "text": "Writing and replying", "level": 3}, {"id": "summarising-and-sorting", "text": "Summarising and sorting", "level": 3}, {"id": "creative-content", "text": "Creative content", "level": 3}, {"id": "a-simple-way-to-start", "text": "A simple way to start", "level": 2}, {"id": "risks-to-manage", "text": "Risks to manage", "level": 2}, {"id": "ready-made-tools-or-a-custom-setup", "text": "Ready-made tools or a custom setup?", "level": 2}, {"id": "examples-by-type-of-business", "text": "Examples by type of business", "level": 2}, {"id": "conclusion", "text": "Conclusion", "level": 2}]', NULL, 4, 0, 'published', '2026-12-07 09:09:00', '2026-12-07 09:09:00', '2026-12-07 09:09:00' FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `blog_posts` WHERE `slug` = 'ai-business-automation-everyday-operations');
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'ai-business-automation-everyday-operations' AND t.`slug` = 'ai';
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'ai-business-automation-everyday-operations' AND t.`slug` = 'automation';
INSERT IGNORE INTO `blog_post_tags` (`post_id`,`tag_id`) SELECT b.`id`, t.`id` FROM `blog_posts` b, `tags` t WHERE b.`slug` = 'ai-business-automation-everyday-operations' AND t.`slug` = 'custom-software';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'ai-business-automation-everyday-operations' AND s.`slug` = 'ai-creative-solutions';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'ai-business-automation-everyday-operations' AND s.`slug` = 'whatsapp-automation';
INSERT IGNORE INTO `blog_post_services` (`post_id`,`service_id`) SELECT b.`id`, s.`id` FROM `blog_posts` b, `services` s WHERE b.`slug` = 'ai-business-automation-everyday-operations' AND s.`slug` = 'custom-software-development';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'What is the difference between automation and AI?','Automation follows fixed rules to repeat tasks the same way every time. AI works with language and patterns, such as drafting replies or summarising text, and its output should be reviewed.','published',390,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'What is the difference between automation and AI?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 0 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'What is the difference between automation and AI?' AND b.`slug` = 'ai-business-automation-everyday-operations';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Which tasks should a small business automate first?','Frequent, rule-based and low-risk tasks, such as saving enquiries, sending reminders, moving data between tools and preparing regular reports.','published',391,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Which tasks should a small business automate first?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 1 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Which tasks should a small business automate first?' AND b.`slug` = 'ai-business-automation-everyday-operations';
INSERT INTO `faqs` (`question`,`answer`,`status`,`sort_order`,`created_at`,`updated_at`) SELECT 'Is it safe to use AI for customer replies?','It is safest to let AI draft replies and have a person check them before sending, especially for anything important. Also be careful about which data you share with outside tools.','published',392,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP FROM `settings` WHERE `group_key` = 'site' AND `setting_key` = 'name' AND NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Is it safe to use AI for customer replies?');
INSERT IGNORE INTO `faq_assignments` (`faq_id`,`entity_type`,`entity_id`,`sort_order`) SELECT f.`id`, 'post', b.`id`, 2 FROM `faqs` f, `blog_posts` b WHERE f.`question` = 'Is it safe to use AI for customer replies?' AND b.`slug` = 'ai-business-automation-everyday-operations';
INSERT IGNORE INTO `seo_meta` (`entity_type`,`entity_id`) SELECT 'post', `id` FROM `blog_posts` WHERE `slug` = 'ai-business-automation-everyday-operations';
UPDATE `seo_meta` SET `meta_title` = 'AI and Business Automation for Everyday Operations: A Guide', `meta_description` = 'Where AI and automation help small and growing businesses: enquiries, data entry, reports, content and reminders — with practical steps and risks to manage.', `updated_at` = CURRENT_TIMESTAMP WHERE `entity_type` = 'post' AND `entity_id` = (SELECT `id` FROM `blog_posts` WHERE `slug` = 'ai-business-automation-everyday-operations') AND (`meta_title` IS NULL OR `meta_title` = '');
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'website-development-cost-india-pricing-factors' AND b.`slug` = 'how-to-choose-website-development-company';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'website-development-cost-india-pricing-factors' AND b.`slug` = 'static-vs-dynamic-websites';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'website-development-cost-india-pricing-factors' AND b.`slug` = 'ecommerce-website-development-guide';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'static-vs-dynamic-websites' AND b.`slug` = 'website-development-cost-india-pricing-factors';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'static-vs-dynamic-websites' AND b.`slug` = 'website-speed-security-mobile-responsiveness';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'static-vs-dynamic-websites' AND b.`slug` = 'how-to-choose-website-development-company';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'how-to-choose-website-development-company' AND b.`slug` = 'website-development-cost-india-pricing-factors';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'how-to-choose-website-development-company' AND b.`slug` = 'static-vs-dynamic-websites';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'how-to-choose-website-development-company' AND b.`slug` = 'website-speed-security-mobile-responsiveness';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'seo-vs-aeo-vs-geo' AND b.`slug` = 'website-speed-security-mobile-responsiveness';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'seo-vs-aeo-vs-geo' AND b.`slug` = 'how-to-choose-website-development-company';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'seo-vs-aeo-vs-geo' AND b.`slug` = 'website-development-cost-india-pricing-factors';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'crm-vs-erp-which-software-does-your-business-need' AND b.`slug` = 'custom-software-vs-ready-made-software';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'crm-vs-erp-which-software-does-your-business-need' AND b.`slug` = 'whatsapp-automation-customer-enquiries';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'crm-vs-erp-which-software-does-your-business-need' AND b.`slug` = 'ai-business-automation-everyday-operations';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'custom-software-vs-ready-made-software' AND b.`slug` = 'crm-vs-erp-which-software-does-your-business-need';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'custom-software-vs-ready-made-software' AND b.`slug` = 'ai-business-automation-everyday-operations';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'custom-software-vs-ready-made-software' AND b.`slug` = 'static-vs-dynamic-websites';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'ecommerce-website-development-guide' AND b.`slug` = 'website-development-cost-india-pricing-factors';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'ecommerce-website-development-guide' AND b.`slug` = 'website-speed-security-mobile-responsiveness';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'ecommerce-website-development-guide' AND b.`slug` = 'whatsapp-automation-customer-enquiries';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'whatsapp-automation-customer-enquiries' AND b.`slug` = 'ai-business-automation-everyday-operations';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'whatsapp-automation-customer-enquiries' AND b.`slug` = 'crm-vs-erp-which-software-does-your-business-need';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'whatsapp-automation-customer-enquiries' AND b.`slug` = 'ecommerce-website-development-guide';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'website-speed-security-mobile-responsiveness' AND b.`slug` = 'seo-vs-aeo-vs-geo';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'website-speed-security-mobile-responsiveness' AND b.`slug` = 'static-vs-dynamic-websites';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'website-speed-security-mobile-responsiveness' AND b.`slug` = 'how-to-choose-website-development-company';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'ai-business-automation-everyday-operations' AND b.`slug` = 'whatsapp-automation-customer-enquiries';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'ai-business-automation-everyday-operations' AND b.`slug` = 'custom-software-vs-ready-made-software';
INSERT IGNORE INTO `blog_related` (`post_id`,`related_id`) SELECT a.`id`, b.`id` FROM `blog_posts` a, `blog_posts` b WHERE a.`slug` = 'ai-business-automation-everyday-operations' AND b.`slug` = 'crm-vs-erp-which-software-does-your-business-need';
INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('010_small_fixes');
