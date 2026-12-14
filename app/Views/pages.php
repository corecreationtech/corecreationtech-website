<?php
/* Public page templates. Each returns [meta-array, body-html]; the router wraps them in the layout. */
use App\Core\{Database, Html};
use App\Services\Site;

function sys_page(string $slug, string $title): array
{
    return Site::page($slug) ?? ['id' => 0, 'slug' => $slug, 'title' => $title, 'banner_heading' => null, 'banner_description' => null, 'excerpt' => null, 'content' => null, 'cta' => null, 'banner_media_id' => null];
}
function hero_of(array $p, string $fallback): array { return [(string)($p['banner_heading'] ?: $p['title'] ?: $fallback), (string)($p['banner_description'] ?: $p['excerpt'] ?: '')]; }
function chips(array $names, string $cls = 'chips'): string { return $names ? '<ul class="' . $cls . '">' . implode('', array_map(fn($n) => '<li>' . e($n) . '</li>', $names)) . '</ul>' : ''; }
/** "SEO & AEO Services" → "SEO & AEO" (a trailing "Services"/"Solutions" is dropped only after an acronym, so "AI & Creative Solutions" stays whole) */
function svc_short(string $title): string { return preg_match('/^(.*\b\p{Lu}{2,})\s+(Services|Solutions)$/u', trim($title), $m) ? $m[1] : trim($title); }
function svc_plural(string $name): bool { $w = (string)preg_replace('/^.*\s/u', '', trim($name)); return (bool)preg_match('/\p{Ll}s$/u', $w) && !preg_match('/ss$/u', $w); }
/** natural question for the "What is …?" heading: "What is SEO & AEO?", "What are AI & Creative Solutions?" */
function svc_question(string $title): string { $n = svc_short($title); return (svc_plural($n) ? 'What are ' : 'What is ') . $n . '?'; }
/** service name for use inside a sentence: lower-case, but acronyms and brand words stay as written (CRM, UI/UX, SEO & AEO, WhatsApp) */
function svc_lower(string $name): string
{
    return implode(' ', array_map(fn($w) => !preg_match('/\p{Ll}/u', $w) || preg_match('/\p{Ll}\p{Lu}/u', $w) ? $w : mb_strtolower($w), preg_split('/\s+/u', trim($name))));
}
function page_extras(array $p, string $faqType = 'page'): string
{
    $o = ''; if (!empty($p['id'])) { $o .= render_sections(Site::sections((int)$p['id'])); $o .= faq_list(Site::faqsFor($faqType, (int)$p['id'])); }
    return $o;
}

/* ---------------------------------------------------------------- home */
function view_home(): array
{
    $p = Site::page('home'); if (!$p) return view_404();
    $body = render_sections(Site::sections((int)$p['id']));
    $local = Site::s('contact.city') ? 'Website, App & Software Development Company in ' . Site::s('contact.city') : '';
    return [['title' => '', 'description' => $p['excerpt'] ?: Site::s('site.description'), 'path' => '/', 'seo' => Site::seo('page', (int)$p['id']) + (Site::s('seo.default_title') || !$local ? [] : ['meta_title' => $local . ' | ' . Site::s('site.name', 'CoreCreationTech')]),
        'modified' => $p['updated_at'], 'image_node' => image_node(null, Site::abs('assets/robot-poster.jpg'))], $body, true];
}

/* ---------------------------------------------------------------- generic CMS page */
function view_legal(array $p): array
{
    [$h1, $intro] = hero_of($p, $p['title']);
    $crumbs = [[$p['title'], null]];
    if ($p['parent_id'] && ($par = Database::one("SELECT `title`, `slug` FROM `pages` WHERE `id` = ? AND `status` = 'published' AND `deleted_at` IS NULL", [$p['parent_id']]))) array_unshift($crumbs, [$par['title'], Site::pageUrl($par['slug'])]);
    $side = !empty($p['updated_at']) ? '<p class="legal-updated">Last updated ' . e(date('d M Y', strtotime($p['updated_at']))) . '</p>' : '';
    ob_start();
    echo '<div class="legal-page">';
    page_hero('Legal', $h1, $intro, $crumbs, $side);
    if (trim((string)$p['content']) !== ''): ?>
    <section class="section sec-tight legal-section">
      <div class="wrap">
        <div class="prose legal-prose reveal-up"><?= Site::richHtml($p['content']) ?></div>
      </div>
    </section>
    <?php endif;
    echo page_extras($p);
    echo '</div>';
    $GLOBALS['__crumbs'] = $crumbs;
    return [['title' => $p['title'], 'description' => $p['excerpt'] ?: ($p['banner_description'] ?: seo_clean($p['content'], 160)), 'path' => '/' . $p['slug'], 'seo' => Site::seo('page', (int)$p['id']), 'crumbs' => $crumbs,
        'page_type' => 'WebPage', 'published' => $p['published_at'] ?: $p['created_at'], 'modified' => $p['updated_at'], 'image' => abs_media(Site::mediaUrl((int)($p['banner_media_id'] ?: $p['featured_media_id']))), 'image_node' => image_node((int)($p['banner_media_id'] ?: $p['featured_media_id']))], (string)ob_get_clean()];
}

function view_page(array $p): array
{
    if ($p['template'] === 'legal') return view_legal($p);
    [$h1, $intro] = hero_of($p, $p['title']);
    $crumbs = [[$p['title'], null]];
    if ($p['parent_id'] && ($par = Database::one("SELECT `title`, `slug` FROM `pages` WHERE `id` = ? AND `status` = 'published' AND `deleted_at` IS NULL", [$p['parent_id']]))) array_unshift($crumbs, [$par['title'], Site::pageUrl($par['slug'])]);
    $content = Site::richHtml(trim((string)$p['content']));
    $heroInline = $p['slug'] === 'about-us' && $content !== '' && !preg_match('/<h[1-6]\b/i', $content);
    ob_start();
    page_hero('', $h1, $intro, $crumbs, $heroInline ? '<div class="hero-intro-note">' . $content . '</div>' : '', Site::mediaUrl((int)$p['banner_media_id']));
    if ($content !== '' && !$heroInline) echo '<section class="section sec-tight"><div class="wrap narrow-wrap"><div class="prose reveal-up">' . $content . '</div></div></section>';
    if ($p['template'] === 'faqs') echo faq_list(Site::generalFaqs(), '', '');
    echo page_extras($p);
    if ($p['template'] === 'contact') {
        echo contact_section(['compact' => true]);
        $info = array_filter(['Working hours' => Site::s('contact.hours')]);
        if ($info || Site::s('contact.map_url')) { echo '<section class="section sec-tight contact-info-band"><div class="wrap"><div class="info-row">';
            foreach ($info as $k => $v) echo '<div class="info-box reveal-up"><p class="eyebrow">' . e($k) . '</p><p>' . nl2br(e($v)) . '</p></div>';
            if ($m = Site::s('contact.map_url')) echo '<div class="info-box reveal-up"><p class="eyebrow">Find us</p><a class="btn btn-line btn-sm" href="' . e($m) . '" target="_blank" rel="noopener"><span>Open in Google Maps</span></a></div>';
            echo '</div></div></section>'; }
        if (trim((string)$p['cta']) !== '') echo cta_from($p['cta']);
    } else echo cta_from($p['cta']);
    $GLOBALS['__crumbs'] = $crumbs;
    $ptype = $p['template'] === 'contact' ? 'ContactPage' : ($p['slug'] === 'about-us' ? 'AboutPage' : 'WebPage');
    return [['title' => $p['title'], 'description' => $p['excerpt'] ?: ($p['banner_description'] ?: seo_clean($p['content'], 160)), 'path' => '/' . $p['slug'], 'seo' => Site::seo('page', (int)$p['id']), 'crumbs' => $crumbs,
        'page_type' => $ptype, 'published' => $p['published_at'] ?: $p['created_at'], 'modified' => $p['updated_at'], 'image' => abs_media(Site::mediaUrl((int)($p['banner_media_id'] ?: $p['featured_media_id']))), 'image_node' => image_node((int)($p['banner_media_id'] ?: $p['featured_media_id']))], (string)ob_get_clean()];
}

/* ---------------------------------------------------------------- services */
function view_services(): array
{
    $p = sys_page('services', 'Services'); [$h1, $intro] = hero_of($p, 'Services'); $crumbs = [['Services', null]];
    ob_start();
    page_hero('Services', $h1 === 'Services' ? 'What we build & scale.' : $h1, $intro ?: 'One engineer-led team for websites, apps, business software and growth marketing.', $crumbs, '<a href="' . e(u('/contact-us')) . '#enquiry" class="btn btn-dark btn-sm magnetic"><span>Get a Quote</span>' . arrow() . '</a>');
    $tree = Site::serviceTree();
    if (!$tree) echo '<section class="section"><div class="wrap"><p class="empty-note">Services will appear here soon.</p></div></section>';
    foreach ($tree as $i => $cat) {
        echo '<section class="section ' . ($i % 2 ? '' : 'ivory') . ' sec-tight" id="cat-' . e($cat['slug'] ?: 'more') . '"><div class="wrap"><div class="cat-head reveal-up"><div class="cat-head-copy"><h2 class="h-md">' . e($cat['name']) . '</h2>'
            . (!empty($cat['description']) ? '<p>' . e($cat['description']) . '</p>' : '') . '</div>' . ($cat['slug'] ? '<a class="btn btn-line btn-sm magnetic" href="' . e(u('/services/category/' . $cat['slug'])) . '"><span>View category</span>' . arrow() . '</a>' : '') . '</div>'
            . '<div class="svc-grid">' . implode('', array_map('svc_card', $cat['items'])) . '</div></div></section>';
    }
    if ($all = Site::services()) {
        echo '<section class="section sec-tight" id="compare"><div class="wrap">' . sec_head('Compare', 'Which service do you need?', 'A quick overview of every service, so you can pick the right starting point.') . '<div class="table-wrap reveal-up"><table class="cmp-table"><caption class="sr-only">Services compared</caption><thead><tr><th scope="col">Service</th><th scope="col">What it is</th><th scope="col">Category</th></tr></thead><tbody>';
        $catNames = array_column(Database::all('SELECT `id`, `name` FROM `service_categories`'), 'name', 'id');
        foreach ($all as $x) echo '<tr><th scope="row"><a href="' . e(Site::serviceUrl($x['slug'])) . '">' . e($x['title']) . '</a></th><td>' . e((string)$x['short_description']) . '</td><td>' . e($catNames[$x['category_id']] ?? '—') . '</td></tr>';
        echo '</tbody></table></div></div></section>';
    }
    echo page_extras($p); echo cta_from($p['cta']);
    $list = ['@type' => 'ItemList', '@id' => Site::abs('/services') . '#services', 'name' => 'Services', 'itemListElement' => array_map(fn($x, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => Site::abs('/services/' . $x['slug']), 'name' => $x['title']], $all, array_keys($all))];
    return [['title' => Site::s('contact.city') ? 'IT Services in ' . Site::s('contact.city') . ' — Websites, Apps, Software & Marketing' : ($p['title'] ?: 'Services'), 'description' => $intro ?: null, 'path' => '/services', 'seo' => $p['id'] ? Site::seo('page', (int)$p['id']) : [], 'crumbs' => $crumbs, 'page_type' => 'CollectionPage', 'nodes' => [$list], 'modified' => $p['updated_at'] ?? null], (string)ob_get_clean()];
}

function view_category(string $slug): array
{
    $c = Database::one("SELECT * FROM `service_categories` WHERE `slug` = ? AND `status` = 'published' AND `deleted_at` IS NULL", [$slug]); if (!$c) return view_404();
    $list = Site::services('`category_id` = ?', [$c['id']]); if (!$list) return view_404();
    $crumbs = [['Services', u('/services')], [$c['name'], null]];
    ob_start();
    page_hero('Service category', $c['name'], (string)$c['description'], $crumbs);
    echo '<section class="section ivory sec-tight"><div class="wrap"><h2 class="sr-only">' . e($c['name']) . ' services</h2><div class="svc-grid">' . implode('', array_map('svc_card', $list)) . '</div></div></section>';
    $others = array_filter(Site::serviceTree(), fn($t) => (int)$t['id'] !== (int)$c['id'] && $t['slug']);
    if ($others) echo '<section class="section sec-tight"><div class="wrap"><p class="eyebrow">Other categories</p><div class="tag-row">' . implode('', array_map(fn($t) => '<a class="tag-pill" href="' . e(u('/services/category/' . $t['slug'])) . '">' . e($t['name']) . '</a>', $others)) . '</div></div></section>';
    echo cta_band();
    return [['title' => $c['name'] . ' Services' . (Site::s('contact.city') ? ' in ' . Site::s('contact.city') : ''), 'description' => $c['description'] ?: $c['name'] . ' services by ' . Site::s('site.name', 'CoreCreationTech') . ': ' . implode(', ', array_column($list, 'title')) . '.', 'path' => '/services/category/' . $slug, 'seo' => Site::seo('service_category', (int)$c['id']), 'crumbs' => $crumbs, 'page_type' => 'CollectionPage', 'modified' => $c['updated_at']], (string)ob_get_clean()];
}

function view_service(string $slug): array
{
    $s = Site::service($slug); if (!$s) return view_404();
    $id = (int)$s['id'];
    $cat = $s['category_id'] ? Database::one("SELECT * FROM `service_categories` WHERE `id` = ? AND `status` = 'published' AND `deleted_at` IS NULL", [$s['category_id']]) : null;
    $crumbs = array_values(array_filter([['Services', u('/services')], $cat ? [$cat['name'], u('/services/category/' . $cat['slug'])] : null, [$s['title'], null]]));
    $feat = Site::items('service_items', 'service_id', $id, 'feature'); $ben = Site::items('service_items', 'service_id', $id, 'benefit');
    $steps = array_map(fn($x) => ['title' => $x['title'], 'text' => $x['description']], Site::items('service_items', 'service_id', $id, 'process_step')) ?: Site::processSteps();
    $tech = array_column(Site::related('service_technologies', 'service_id', 'technology_id', $id, 'technologies'), 'name');
    $ind = array_column(Site::related('service_industries', 'service_id', 'industry_id', $id, 'industries'), 'name');
    $tags = array_column(Site::items('service_items', 'service_id', $id, 'tag'), 'title');
    $projects = Database::all("SELECT p.* FROM `project_services` x JOIN `projects` p ON p.`id` = x.`project_id` WHERE x.`service_id` = ? AND p.`status` = 'published' AND p.`deleted_at` IS NULL ORDER BY p.`sort_order` LIMIT 3", [$id]);
    $rel = Site::related('service_related', 'service_id', 'related_id', $id, 'services');
    if (!$rel && $cat) $rel = array_slice(Site::services('`category_id` = ? AND `id` <> ?', [$cat['id'], $id]), 0, 3);
    $faqs = Site::faqsFor('service', $id);
    $banner = Site::mediaUrl((int)$s['banner_media_id']) ?: Site::mediaUrl((int)$s['image_id']);
    ob_start();
    page_hero($cat['name'] ?? 'Service', $s['title'], (string)$s['short_description'], $crumbs,
        '<div class="hero-ctas"><a href="#contact" class="btn btn-dark btn-sm magnetic"><span>Get a free consultation</span>' . arrow() . '</a>' . (($w = Site::wa('Hi, I\'m interested in ' . $s['title'] . '.')) ? '<a href="' . e($w) . '" class="btn btn-line btn-sm" target="_blank" rel="noopener"><span>WhatsApp us</span></a>' : '') . '</div>', $banner);
    if (trim((string)$s['description']) !== '' || $tech || $tags) { ?>
      <section class="section sec-tight"><div class="wrap detail-grid">
        <div class="reveal-up"><h2 class="h-md"><?= e(svc_question((string)$s['title'])) ?></h2><?php if (trim((string)$s['description']) === '' && $s['short_description']): ?><p class="answer-lead"><?= e($s['short_description']) ?></p><?php endif; ?>
          <div class="prose"><?= Site::richHtml($s['description'] ?: '') ?></div>
          <?php if (Site::s('contact.city')): ?><p class="local-note">We provide <?= e(svc_lower((string)$s['title'])) ?> for businesses in <?= e(Site::s('contact.city')) ?> and across <?= e(in_array(Site::s('contact.country'), ['IN', ''], true) ? 'India' : Site::s('contact.country')) ?> — in person or online.</p><?php endif; ?></div>
        <aside class="detail-side reveal-up"><div class="side-box card-hover"><span class="card-circle"></span>
          <div class="side-top"><span class="svc-icon"><?= icon_svg((string)$s['icon']) ?></span><?php if ($cat): ?><span class="side-cat"><?= e($cat['name']) ?></span><?php endif; ?></div>
          <p class="h-sm"><?= e($s['title']) ?></p>
          <?php if ($tech): ?><div class="side-group"><p class="side-label">Technologies</p><?= chips($tech) ?></div>
          <?php elseif ($tags): ?><div class="side-group"><p class="side-label">Key areas</p><?= chips($tags) ?></div><?php endif; ?>
          <?php if ($ind): ?><div class="side-group"><p class="side-label">Industries</p><?= chips($ind) ?></div><?php endif; ?>
          <div class="side-acts"><a href="#contact" class="btn btn-dark btn-sm"><span>Discuss your project</span><?= arrow() ?></a></div></div></aside>
      </div></section>
    <?php }
    if ($feat) echo '<section class="section ivory sec-tight"><div class="wrap">' . sec_head('Features', "What's included in " . $s['title'] . '?') . item_grid($feat) . '</div></section>';
    $short = svc_short((string)$s['title']);
    if ($ben) echo '<section class="section sec-tight"><div class="wrap">' . sec_head('Benefits', (svc_plural($short) ? 'How do ' : 'How does ') . $short . ' help your business?') . item_grid($ben, 'feat-soft') . '</div></section>';
    if ($steps) echo '<section class="section process-sec" id="process"><div class="wrap process-wrap">' . sec_head('Process', 'How does the ' . $short . ' process work?') . process_steps($steps) . '</div></section>';
    if ($projects) echo '<section class="section sec-tight"><div class="wrap">' . sec_head('Related work', 'Projects in this area', null, '<a href="' . e(u('/work')) . '" class="btn btn-line btn-sm"><span>All projects</span></a>') . '<div class="work-grid">' . implode('', array_map('proj_card', $projects)) . '</div></div></section>';
    if ($why = Site::whyItems()) echo '<section class="section dark sec-tight"><div class="wrap">' . sec_head('Why ' . Site::s('site.name', 'CoreCreationTech'), 'Engineer-direct ' . $s['title'] . '.') . item_grid($why, 'feat-dark') . '</div></section>';
    echo faq_list($faqs, 'Questions about ' . $s['title'], 'FAQs', true, str_replace('{service}', $short, Site::s('faq.service_intro', 'Quick answers about {service} — what\'s included, ownership and support after launch. Still unsure? Ask us.')));
    if ($rel) echo '<section class="section ivory sec-tight"><div class="wrap">' . sec_head('Related services', 'You may also need') . '<div class="svc-grid">' . implode('', array_map('svc_card', array_slice($rel, 0, 4))) . '</div></div></section>';
    echo contact_section(['service' => $s, 'eyebrow' => 'Free consultation', 'title' => 'Let\'s talk about your ' . svc_lower((string)preg_replace('/\s+(Development|Services|Solutions)$/i', '', (string)$s['title'])) . ' project.', 'intro' => 'Tell us what you need — we\'ll reply with a clear plan and budget within 24 hours.']);
    return [['title' => seo_local_title($s['title']), 'description' => $s['short_description'] ?: seo_clean($s['description'], 160), 'path' => '/services/' . $slug, 'seo' => Site::seo('service', $id), 'crumbs' => $crumbs,
        'nodes' => [schema_service($s, $cat, Site::abs('/services/' . $slug), $feat)], 'image' => abs_media($banner), 'image_node' => image_node((int)($s['banner_media_id'] ?: $s['image_id'])), 'published' => $s['created_at'], 'modified' => $s['updated_at']], (string)ob_get_clean()];
}

/* ---------------------------------------------------------------- portfolio */
function view_work(): array
{
    $p = sys_page('work', 'Our Work'); [$h1, $intro] = hero_of($p, 'Our Work'); $crumbs = [['Our Work', null]];
    $cats = Database::all("SELECT c.* FROM `project_categories` c WHERE c.`deleted_at` IS NULL AND EXISTS (SELECT 1 FROM `projects` p WHERE p.`category_id` = c.`id` AND p.`status` = 'published' AND p.`deleted_at` IS NULL) ORDER BY c.`sort_order`, c.`name`");
    $sel = preg_replace('/[^a-z0-9-]/', '', (string)($_GET['category'] ?? ''));
    $catId = $sel ? (int)(array_column($cats, 'id', 'slug')[$sel] ?? 0) : 0;
    $list = Site::projects();
    ob_start();
    page_hero('Our Work', $h1 === 'Our Work' ? "Projects we've built & shipped." : $h1, $intro, $crumbs);
    echo '<section class="section sec-tight work-list"><div class="wrap">';
    if ($cats) { echo '<nav class="filter-row reveal-up" aria-label="Filter projects"><a href="' . e(u('/work')) . '" class="tag-pill' . ($catId ? '' : ' is-on') . '" data-filter="all"' . ($catId ? '' : ' aria-current="true"') . '>All</a>';
        foreach ($cats as $c) echo '<a href="' . e(u('/work?category=' . $c['slug'])) . '" class="tag-pill' . ($catId === (int)$c['id'] ? ' is-on' : '') . '" data-filter="' . (int)$c['id'] . '"' . ($catId === (int)$c['id'] ? ' aria-current="true"' : '') . '>' . e($c['name']) . '</a>';
        echo '</nav>'; }
    if (!$list) echo '<p class="empty-note">New case studies are being added. Meanwhile, see <a href="' . e(u('/services')) . '">what we build</a> or <a href="' . e(u('/contact-us')) . '#enquiry">tell us about your project</a>.</p>';
    if ($list) echo '<h2 class="sr-only">All projects</h2>';   // keeps heading levels in order (H1 → H2 → card H3), not shown
    echo '<div class="work-grid work-grid-all">';
    foreach ($list as $pr) echo str_replace('<article class="proj"', '<article class="proj" data-cat="' . (int)$pr['category_id'] . '"' . ($catId && (int)$pr['category_id'] !== $catId ? ' hidden' : ''), proj_card($pr));
    echo '</div></div></section>';
    echo page_extras($p); echo cta_from($p['cta']);
    return [['title' => ($p['title'] ?: 'Our Work') . ($catId ? ' — ' . array_column($cats, 'name', 'id')[$catId] : '') . ' — Portfolio', 'description' => $intro ?: null, 'path' => '/work', 'keep' => ['category'], 'seo' => $p['id'] && !$catId ? Site::seo('page', (int)$p['id']) : [], 'crumbs' => $crumbs, 'page_type' => 'CollectionPage', 'modified' => $p['updated_at'] ?? null,
        'force_robots' => !$list ? 'noindex, follow' : null], (string)ob_get_clean()];   // empty portfolio stays out of Google until a project is published
}

function view_project(string $slug): array
{
    $p = Site::project($slug); if (!$p) return view_404();
    $id = (int)$p['id']; $crumbs = [['Our Work', u('/work')], [$p['title'], null]];
    $cat = $p['category_id'] ? Database::value('SELECT `name` FROM `project_categories` WHERE `id` = ?', [$p['category_id']]) : null;
    $ind = $p['industry_id'] ? Database::value("SELECT `name` FROM `industries` WHERE `id` = ? AND `status` = 'published'", [$p['industry_id']]) : null;
    $tech = array_column(Site::related('project_technologies', 'project_id', 'technology_id', $id, 'technologies'), 'name');
    $svcs = Site::related('project_services', 'project_id', 'service_id', $id, 'services');
    $feat = Site::items('project_items', 'project_id', $id, 'feature');
    $gallery = array_filter(Database::all('SELECT `media_id`, `caption` FROM `project_media` WHERE `project_id` = ? ORDER BY `sort_order`, `id`', [$id]), fn($g) => Site::mediaUrl((int)$g['media_id']));
    $related = Site::projects('`id` <> ?' . ($p['category_id'] ? ' AND `category_id` = ' . (int)$p['category_id'] : ''), [$id], 3) ?: Site::projects('`id` <> ?', [$id], 3);
    $cover = Site::mediaUrl((int)$p['cover_media_id']);
    $facts = array_filter(['Client' => $p['client_name'], 'Category' => $cat, 'Industry' => $ind, 'Completed' => $p['completed_on'] ? date('M Y', strtotime($p['completed_on'])) : null]);
    $hasSide = $facts || $tech || $svcs || ($p['external_url'] && preg_match('~^https?://~', $p['external_url']));
    ob_start();
    page_hero((string)($p['subtitle'] ?: 'Case study'), $p['title'], (string)$p['summary'], $crumbs, $p['external_url'] && preg_match('~^https?://~', $p['external_url']) ? '<a href="' . e($p['external_url']) . '" class="btn btn-dark btn-sm magnetic" target="_blank" rel="noopener"><span>Visit live project</span>' . arrow_diag() . '</a>' : '');
    if ($cover || $p['mock_html'] || trim((string)$p['description']) !== '' || $hasSide): ?>
    <section class="section sec-tight case-main-sec"><div class="wrap">
      <div class="case-layout<?= $hasSide ? '' : ' no-side' ?>">
        <div class="case-main">
          <?php if ($cover): ?><div class="case-cover reveal-up"><?= media_pic((int)$p['cover_media_id'], $p['title'], ['loading' => 'eager', 'fetchpriority' => 'high']) ?></div>
          <?php elseif ($p['mock_html']): ?><div class="case-cover case-cover-mock reveal-up" aria-hidden="true"><div class="proj"><div class="proj-media"><?= $p['mock_html'] ?></div></div></div><?php endif; ?>
          <?php if (trim((string)$p['description']) !== ''): ?>
          <div class="case-overview reveal-up">
            <p class="eyebrow">Overview</p>
            <div class="prose"><?= Site::richHtml($p['description']) ?></div>
          </div>
          <?php endif; ?>
        </div>
        <?php if ($hasSide): ?>
        <aside class="detail-side case-side reveal-up"><div class="side-box card-hover"><span class="card-circle"></span>
          <?php if ($cat): ?><div class="side-top"><span class="side-cat"><?= e($cat) ?></span></div><?php endif; ?>
          <p class="h-sm"><?= e($p['title']) ?></p>
          <?php if ($facts): ?><dl class="case-side-facts"><?php foreach ($facts as $k => $v): ?><div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
          <?php if ($tech): ?><div class="side-group"><p class="side-label">Technologies</p><?= chips($tech) ?></div><?php endif; ?>
          <?php if ($svcs): ?><div class="side-group"><p class="side-label">Services</p><ul class="chips"><?php foreach ($svcs as $sv): ?><li><a href="<?= e(Site::serviceUrl($sv['slug'])) ?>"><?= e($sv['title']) ?></a></li><?php endforeach; ?></ul></div><?php endif; ?>
          <div class="side-acts">
            <?php if ($p['external_url'] && preg_match('~^https?://~', $p['external_url'])): ?><a href="<?= e($p['external_url']) ?>" class="btn btn-dark btn-sm" target="_blank" rel="noopener"><span>Visit live project</span><?= arrow_diag() ?></a><?php endif; ?>
            <a href="<?= e(u('/contact-us') . '#enquiry') ?>" class="btn btn-line btn-sm"><span>Build similar</span><?= arrow() ?></a>
          </div>
        </div></aside>
        <?php endif; ?>
      </div>
    </div></section>
    <?php endif;
    $cs = array_filter(['Objectives' => $p['objectives'], 'Challenges' => $p['challenges'], 'Solutions' => $p['solutions'], 'Outcomes' => $p['outcomes']], fn($v) => trim((string)$v) !== '');
    if ($cs) { echo '<section class="section ivory sec-tight"><div class="wrap"><div class="case-grid">'; foreach ($cs as $k => $v) echo '<article class="case-block reveal-card"><p class="eyebrow">' . e($k) . '</p><div>' . nl2br(e($v)) . '</div></article>'; echo '</div></div></section>'; }
    if ($feat) echo '<section class="section sec-tight"><div class="wrap">' . sec_head('Features', 'What we built') . item_grid($feat) . '</div></section>';
    if ($gallery) { echo '<section class="section sec-tight"><div class="wrap">' . sec_head('Gallery', 'A closer look') . '<div class="gallery-grid">'; foreach ($gallery as $g) { $m = Site::media((int)$g['media_id']); echo '<figure class="reveal-card">' . media_pic((int)$g['media_id'], (string)($g['caption'] ?: $p['title'])) . ($g['caption'] ? '<figcaption>' . e($g['caption']) . '</figcaption>' : '') . '</figure>'; } echo '</div></div></section>'; }
    echo faq_list(Site::faqsFor('project', $id));
    if ($related) echo '<section class="section sec-tight"><div class="wrap">' . sec_head('More work', 'Related projects') . '<div class="work-grid">' . implode('', array_map('proj_card', $related)) . '</div></div></section>';
    echo cta_band('Next could be yours', 'Want something like this?', 'Free consultation, clear quote, engineer-direct pricing.');
    $desc = $p['summary'] ?: seo_clean($p['description'], 160) ?: trim($p['title'] . ($p['subtitle'] ? ' — ' . $p['subtitle'] : '') . '. A project designed and built by ' . Site::s('site.name', 'CoreCreationTech') . ($cat ? ' (' . $cat . ')' : '') . '.');
    return [['title' => $p['title'] . ' — Case Study', 'description' => $desc, 'path' => '/work/' . $slug, 'seo' => Site::seo('project', $id), 'crumbs' => $crumbs, 'nodes' => [schema_project($p, Site::abs('/work/' . $slug), $tech)],
        'image' => abs_media($cover), 'image_node' => image_node((int)$p['cover_media_id']), 'published' => $p['created_at'], 'modified' => $p['updated_at']], (string)ob_get_clean()];
}

/* ---------------------------------------------------------------- blog */
function view_blogs(string $mode = '', string $slug = ''): array
{
    $p = sys_page('blogs', 'Blogs'); [$h1, $intro] = hero_of($p, 'Blogs');
    $w = '1=1'; $prm = []; $label = null; $crumbs = [['Blogs', $mode ? u('/blogs') : null]]; $path = '/blogs';
    if ($mode === 'category') { $c = Database::one("SELECT * FROM `blog_categories` WHERE `slug` = ? AND `deleted_at` IS NULL", [$slug]); if (!$c) return view_404(); $catDesc = trim((string)$c['description']); $w = 'b.`category_id` = ?'; $prm = [$c['id']]; $label = $c['name']; $path .= '/category/' . $slug; }
    if ($mode === 'tag') { $t = Database::one('SELECT * FROM `tags` WHERE `slug` = ?', [$slug]); if (!$t) return view_404(); $w = 'EXISTS (SELECT 1 FROM `blog_post_tags` x WHERE x.`post_id` = b.`id` AND x.`tag_id` = ?)'; $prm = [$t['id']]; $label = '#' . $t['name']; $path .= '/tag/' . $slug; }
    $q = clean_line($_GET['q'] ?? '', 80);
    if ($q !== '') { $like = '%' . addcslashes($q, '%_\\') . '%'; $w .= ' AND (b.`title` LIKE ? OR b.`excerpt` LIKE ? OR b.`content` LIKE ?)'; array_push($prm, $like, $like, $like); }
    if ($label) $crumbs[] = [$label, null];
    $per = 9; $total = Site::postCount($w, $prm); $pages = max(1, (int)ceil($total / $per)); $pg = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
    $posts = Site::posts($w, $prm, $per, ($pg - 1) * $per);
    $cats = Database::all("SELECT c.`name`, c.`slug` FROM `blog_categories` c WHERE c.`deleted_at` IS NULL AND EXISTS (SELECT 1 FROM `blog_posts` b WHERE b.`category_id` = c.`id` AND b.`status` = 'published' AND b.`deleted_at` IS NULL) ORDER BY c.`sort_order`, c.`name`");
    ob_start();
    page_hero('Blog', $label ? ($mode === 'tag' ? 'Articles tagged ' . $label : $label) : ($h1 === 'Blogs' ? 'Ideas, guides & updates.' : $h1), $label ? '' : $intro, $crumbs); ?>
    <section class="section sec-tight blog-list-sec"><div class="wrap">
      <div class="blog-tools reveal-up">
        <form class="blog-search" role="search" action="<?= e(u($path)) ?>" method="get"><label class="sr-only" for="bq">Search articles</label><input id="bq" type="search" name="q" value="<?= e($q) ?>" placeholder="Search articles…" maxlength="80"><button class="btn btn-dark btn-sm" type="submit"><span>Search</span></button></form>
        <?php if ($cats): ?><nav class="filter-row" aria-label="Blog categories"><a class="tag-pill<?= $mode ? '' : ' is-on' ?>" href="<?= e(u('/blogs')) ?>">All</a><?php foreach ($cats as $c): ?><a class="tag-pill<?= $mode === 'category' && $slug === $c['slug'] ? ' is-on' : '' ?>" href="<?= e(u('/blogs/category/' . $c['slug'])) ?>"><?= e($c['name']) ?></a><?php endforeach; ?></nav><?php endif; ?>
      </div>
      <?php if (!$posts): ?><p class="empty-note"><?= $q !== '' ? 'No articles match “' . e($q) . '”.' : 'New articles are on the way — check back soon.' ?></p>
      <?php else: ?><h2 class="sr-only"><?= $label ? e($label) . ' articles' : 'Latest articles' ?></h2><div class="post-grid"><?= implode('', array_map('post_card', $posts)) ?></div><?php endif; ?>
      <?php if ($pages > 1): ?><nav class="pagination" aria-label="Pagination"><?php for ($i = 1; $i <= $pages; $i++): $href = u($path) . '?' . http_build_query(array_filter(['q' => $q, 'page' => $i > 1 ? $i : null])); ?>
        <a href="<?= e(rtrim($href, '?')) ?>"<?= $i === $pg ? ' aria-current="page" class="is-on"' : '' ?>><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
    </div></section>
    <?php
    if (!$mode) echo page_extras($p);
    echo cta_band('Need help with your project?', 'Talk to our engineers.', 'Free consultation, clear quote, engineer-direct pricing.');
    $bdesc = $label ? ($mode === 'category' && !empty($catDesc) ? $catDesc . ' Practical articles from ' . Site::s('site.name', 'CoreCreationTech') . ', Bhopal' . ($pg > 1 ? ' — page ' . $pg : '') . '.' : ($mode === 'tag' ? 'Articles tagged ' . $label : $label . ' articles') . ' from the ' . Site::s('site.name', 'CoreCreationTech') . ' blog' . ($pg > 1 ? ' — page ' . $pg : '') . '.') : ($intro ?: null);
    if (!$label && $pg > 1) $bdesc = ($intro ?: 'Articles from our blog') . ' — page ' . $pg . '.';
    return [['title' => ($label ? ($mode === 'tag' ? 'Articles tagged ' . $label : $label) . ' — ' : '') . ($p['title'] ?: 'Blogs') . ($pg > 1 ? ' — Page ' . $pg : ''), 'description' => $bdesc, 'path' => $path, 'keep' => ['page'], 'seo' => !$mode && $pg === 1 && $p['id'] ? Site::seo('page', (int)$p['id']) : [], 'crumbs' => $crumbs, 'robots' => $q !== '' ? 'noindex, follow' : null, 'force_robots' => Site::postCount() === 0 ? 'noindex, follow' : null, 'page_type' => $q !== '' ? 'SearchResultsPage' : 'CollectionPage'], (string)ob_get_clean()];
}

function view_post(string $slug): array
{
    $b = Site::posts('b.`slug` = ?', [$slug], 1)[0] ?? null; if (!$b) return view_404();
    $id = (int)$b['id']; $crumbs = array_values(array_filter([['Blogs', u('/blogs')], $b['category'] ? [$b['category'], u('/blogs/category/' . $b['category_slug'])] : null, [$b['title'], null]]));
    $tags = Database::all('SELECT t.`name`, t.`slug` FROM `blog_post_tags` x JOIN `tags` t ON t.`id` = x.`tag_id` WHERE x.`post_id` = ? ORDER BY t.`name`', [$id]);

    // Related articles: manual curated links first, then automatic match by category or shared tags (up to 3)
    $related = Site::related('blog_related', 'post_id', 'related_id', $id, 'blog_posts', '`published_at` DESC');
    if ($related) {
        $related = Site::posts('b.`id` IN (' . implode(',', array_map(fn($r) => (int)$r['id'], $related)) . ')', [], 3);
    } else {
        $tagIds = Database::all('SELECT `tag_id` FROM `blog_post_tags` WHERE `post_id` = ?', [$id]);
        $tagList = array_map(fn($t) => (int)$t['tag_id'], $tagIds);
        $conds = [];
        $scoreParts = [];
        if ($b['category_id']) {
            $catId = (int)$b['category_id'];
            $conds[] = "b.`category_id` = $catId";
            $scoreParts[] = "(CASE WHEN b.`category_id` = $catId THEN 10 ELSE 0 END)";
        }
        if ($tagList) {
            $in = implode(',', $tagList);
            $conds[] = "EXISTS (SELECT 1 FROM `blog_post_tags` x WHERE x.`post_id` = b.`id` AND x.`tag_id` IN ($in))";
            $scoreParts[] = "(SELECT COUNT(*) FROM `blog_post_tags` x WHERE x.`post_id` = b.`id` AND x.`tag_id` IN ($in))";
        }
        if ($conds) {
            $orderExpr = implode(' + ', $scoreParts);
            $matched = Database::all("SELECT b.`id` FROM `blog_posts` b WHERE b.`status` = 'published' AND b.`deleted_at` IS NULL AND (b.`published_at` IS NULL OR b.`published_at` <= ?) AND b.`id` <> ? AND (" . implode(' OR ', $conds) . ") ORDER BY ($orderExpr) DESC, COALESCE(b.`published_at`, b.`created_at`) DESC LIMIT 3", [now(), $id]);
            if ($matched) $related = Site::posts('b.`id` IN (' . implode(',', array_map(fn($r) => (int)$r['id'], $matched)) . ')', [], 3);
        }
    }

    $cover = Site::mediaUrl((int)$b['cover_media_id']);
    $pub = $b['published_at'] ?: $b['created_at'];
    $url = Site::abs('/blogs/' . $slug);

    // Extract leading Quick Answer paragraph if present while preserving full article content
    $content = (string)$b['content'];
    $quickAnswer = '';
    if (preg_match('/^\s*<p>\s*<strong>\s*Quick answer:\s*<\/strong>\s*(.*?)<\/p>\s*/is', $content, $qaMatch)) {
        $quickAnswer = trim($qaMatch[1]);
        $quickAnswer = (string)preg_replace_callback('/^((?:<[^>]+>)*)([a-z])/', fn($m) => $m[1] . strtoupper($m[2]), $quickAnswer);
        $content = (string)substr($content, strlen($qaMatch[0]));
    }

    ob_start(); ?>
    <article class="post">
      <header class="section page-hero post-hero">
        <div class="wrap">
          <?= crumbs($crumbs) ?>
          <div class="post-hero-grid<?= $cover ? '' : ' no-cover' ?>">
            <div class="post-hero-copy">
              <?php if ($b['category']): ?><p class="eyebrow post-cat"><?= e($b['category']) ?></p><?php endif; ?>
              <h1 class="post-title"><?= mask_title((string)$b['title'], 'outline-dark') ?></h1>
              <?php if (!empty($b['excerpt'])): ?><p class="post-lead"><?= e($b['excerpt']) ?></p><?php endif; ?>
            </div>
            <?php if ($cover): ?>
            <div class="post-cover"><?= media_pic((int)$b['cover_media_id'], $b['title'], ['loading' => 'eager', 'fetchpriority' => 'high']) ?></div>
            <?php endif; ?>
          </div>
        </div>
      </header>
      <div class="section sec-tight post-content-sec">
        <div class="wrap">
          <?php if ($quickAnswer !== ''): ?>
          <aside class="quick-answer" aria-label="Quick Answer">
            <p class="qa-label">Quick Answer</p>
            <p class="qa-text"><?= Site::richHtml($quickAnswer) ?></p>
          </aside>
          <?php endif; ?>
          <div class="prose post-prose"><?= Site::richHtml($content) /* sanitized on save */ ?></div>
          <?php if ($tags): ?><div class="tag-row post-tags"><?php foreach ($tags as $t): ?><a class="tag-pill" href="<?= e(u('/blogs/tag/' . $t['slug'])) ?>">#<?= e($t['name']) ?></a><?php endforeach; ?></div><?php endif; ?>
        </div>
      </div>
    </article>
    <?php
    echo faq_list(Site::faqsFor('post', $id), 'Frequently Asked Questions', 'FAQs', true, null, true);
    echo cta_band('Next step', 'Need help with your project?', 'Talk to our engineers for a clear plan, timeline, and transparent quote.');
    if ($related): ?>
    <section class="section sec-tight related-posts-sec">
      <div class="wrap">
        <div class="sec-head">
          <div><p class="eyebrow reveal-up">Keep reading</p><h2 class="h-md reveal-up">Related Articles</h2></div>
        </div>
        <div class="post-grid"><?= implode('', array_map('post_card', $related)) ?></div>
      </div>
    </section>
    <?php endif; ?>
    <div class="post-back-band">
      <div class="wrap">
        <div class="post-back-row">
          <a class="post-back" href="<?= e(u('/blogs')) ?>"><?= arrow() ?><span>Back to Blogs</span></a>
        </div>
      </div>
    </div>
    <?php
    return [['title' => $b['title'], 'description' => $b['excerpt'] ?: seo_clean($b['content'], 160), 'path' => '/blogs/' . $slug, 'seo' => Site::seo('post', $id), 'crumbs' => $crumbs, 'nodes' => [schema_post($b, $url)], 'type' => 'article',
        'image' => abs_media($cover), 'image_node' => image_node((int)$b['cover_media_id']), 'published' => $pub, 'modified' => $b['updated_at']], (string)ob_get_clean()];
}

/* ---------------------------------------------------------------- 404 / maintenance */
function view_404(): array
{
    http_response_code(404);
    ob_start(); ?>
    <section class="section page-hero nf"><div class="wrap">
      <p class="eyebrow">Error 404</p><h1 class="h-xl"><?= mask_title('Page not found.', 'outline-dark') ?></h1>
      <p class="nf-text">The page you're looking for has moved, was unpublished or never existed.</p>
      <div class="hero-ctas"><a href="<?= e(u('/')) ?>" class="btn btn-dark magnetic"><span>Back to home</span><?= arrow() ?></a><a href="<?= e(u('/services')) ?>" class="btn btn-line"><span>Our services</span></a><a href="<?= e(u('/contact-us')) ?>" class="btn btn-line"><span>Contact us</span></a></div>
    </div></section>
    <?php return [['title' => 'Page not found', 'description' => 'This page could not be found.', 'robots' => 'noindex, follow', 'path' => Site::$path], (string)ob_get_clean()];
}
