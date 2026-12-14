<?php
/* /sitemap.xml, /robots.txt, /llms.txt — generated from the CMS (published + indexable content only). */
use App\Core\{Database, Settings};
use App\Services\Site;

/** AI crawlers with their own switch (key => [robots.txt user-agent, purpose]). Sources: OpenAI, Anthropic and Perplexity crawler docs. */
function ai_crawlers(): array
{
    return [
        'allow_oai_searchbot' => ['OAI-SearchBot', 'search'], 'allow_claude_searchbot' => ['Claude-SearchBot', 'search'], 'allow_perplexity' => ['PerplexityBot', 'search'],
        'allow_chatgpt_user' => ['ChatGPT-User', 'user'], 'allow_claude_user' => ['Claude-User', 'user'], 'allow_perplexity_user' => ['Perplexity-User', 'user'],
        'allow_gptbot' => ['GPTBot', 'training'], 'allow_claudebot' => ['ClaudeBot', 'training'], 'allow_google_extended' => ['Google-Extended', 'training'],
    ];
}
function feed_on(string $k): bool { $v = Settings::get("sitemap.include_$k"); return $v === null || (bool)$v; }
function feed_noindex(string $type, int $id): bool { return str_contains((string)Database::value('SELECT `robots` FROM `seo_meta` WHERE `entity_type` = ? AND `entity_id` = ?', [$type, $id]), 'noindex'); }

/** /blogs and /work are noindex while nothing is published there, so they stay out of the sitemap and llms.txt */
function feed_empty_blog(string $slug): bool { return ($slug === 'blogs' && Site::postCount() === 0) || ($slug === 'work' && !Site::projects(null, [], 1)); }
/** an item whose SEO tab points its canonical at another URL is a duplicate — never listed */
function feed_noncanonical(string $type, int $id, string $path): bool
{
    $c = trim((string)Database::value('SELECT `canonical_url` FROM `seo_meta` WHERE `entity_type` = ? AND `entity_id` = ?', [$type, $id]));
    return $c !== '' && rtrim($c, '/') !== rtrim(Site::abs($path), '/');
}
function feed_skip(string $type, int $id, string $path): bool { return feed_noindex($type, $id) || feed_noncanonical($type, $id, $path); }

function feed_urls(bool $ignoreEnv = false): array
{
    if (str_contains((string)Settings::get('seo.robots'), 'noindex') || (is_dev() && !$ignoreEnv)) return [];   // dev copies list nothing   // whole site is noindex
    $home = Database::one("SELECT MAX(s.`updated_at`) AS m, MAX(p.`updated_at`) AS p, MAX(p.`id`) AS id FROM `pages` p LEFT JOIN `page_sections` s ON s.`page_id` = p.`id` WHERE p.`slug` = 'home'");
    $u = [];
    if (empty($home['id']) || !feed_skip('page', (int)$home['id'], '/')) $u[] = ['/', max((string)($home['m'] ?? ''), (string)($home['p'] ?? '')) ?: null];
    $pub = "`status` = 'published' AND `deleted_at` IS NULL";
    if (feed_on('pages')) {
        foreach (Database::all("SELECT `id`, `slug`, `updated_at` FROM `pages` WHERE $pub AND `slug` <> 'home' ORDER BY `sort_order`") as $r) { $pp = $r['slug'] === 'work' ? '/work' : '/' . $r['slug']; if (!feed_skip('page', (int)$r['id'], $pp) && !feed_empty_blog($r['slug'])) $u[] = [$pp, $r['updated_at']]; }
        $u[] = ['/sitemap', null];
    }
    if (feed_on('services')) {
        $sp = Database::one("SELECT `id` FROM `pages` WHERE `slug` = 'services'");   // the listing follows its own SEO tab
        if (!in_array('/services', array_column($u, 0), true) && (!$sp || (!feed_skip('page', (int)$sp['id'], '/services') && Database::value("SELECT 1 FROM `pages` WHERE `slug` = 'services' AND $pub")))) $u[] = ['/services', null];
        foreach (Database::all("SELECT `id`, `slug`, `updated_at` FROM `services` WHERE $pub ORDER BY `sort_order`") as $r) if (!feed_skip('service', (int)$r['id'], '/services/' . $r['slug'])) $u[] = ['/services/' . $r['slug'], $r['updated_at']];
    }
    if (feed_on('categories')) foreach (Database::all("SELECT c.`id`, c.`slug`, c.`updated_at` FROM `service_categories` c WHERE c.$pub AND EXISTS (SELECT 1 FROM `services` s WHERE s.`category_id` = c.`id` AND s.`status` = 'published' AND s.`deleted_at` IS NULL)") as $r) if (!feed_skip('service_category', (int)$r['id'], '/services/category/' . $r['slug'])) $u[] = ['/services/category/' . $r['slug'], $r['updated_at']];
    if (feed_on('projects')) foreach (Database::all("SELECT `id`, `slug`, `updated_at` FROM `projects` WHERE $pub ORDER BY `sort_order`") as $r) if (!feed_skip('project', (int)$r['id'], '/work/' . $r['slug'])) $u[] = ['/work/' . $r['slug'], $r['updated_at']];
    if (feed_on('posts') && feed_on('categories')) foreach (Database::all("SELECT c.`id`, c.`slug`, MAX(b.`updated_at`) AS m FROM `blog_categories` c JOIN `blog_posts` b ON b.`category_id` = c.`id` AND b.`status` = 'published' AND b.`deleted_at` IS NULL WHERE c.`deleted_at` IS NULL GROUP BY c.`id`, c.`slug`") as $r) if (!feed_noindex('blog_category', (int)$r['id'])) $u[] = ['/blogs/category/' . $r['slug'], $r['m']];
    if (feed_on('posts')) foreach (Database::all("SELECT `id`, `slug`, `updated_at` FROM `blog_posts` WHERE $pub AND (`published_at` IS NULL OR `published_at` <= ?) ORDER BY `published_at` DESC", [now()]) as $r) if (!feed_skip('post', (int)$r['id'], '/blogs/' . $r['slug'])) $u[] = ['/blogs/' . $r['slug'], $r['updated_at']];
    // never list redirected addresses or duplicates
    $redirected = array_flip(array_column(Database::all('SELECT `source_path` FROM `redirects` WHERE `is_active` = 1'), 'source_path'));
    $seen = []; return array_values(array_filter($u, function ($x) use (&$seen, $redirected) { if (isset($seen[$x[0]]) || isset($redirected[$x[0]])) return false; $seen[$x[0]] = 1; return true; }));
}

function feed_header(string $h): void { if (empty($GLOBALS['__feed_preview'])) header($h); }
function serve_feed_body(string $path): void { $GLOBALS['__feed_preview'] = true; serve_feed($path); $GLOBALS['__feed_preview'] = false; }
function serve_feed(string $path): void
{
    feed_header('X-Robots-Tag: noindex');
    feed_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    feed_header('Pragma: no-cache');
    if ($path === '/sitemap.xml') {
        feed_header('Content-Type: application/xml; charset=utf-8');
        $urls = feed_urls();
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        if (!$urls && is_dev()) echo "  <!-- XML sitemap URLs are omitted while APP_ENV is not production. Set APP_ENV=\"production\" in .env on your live site. -->\n";
        foreach ($urls as [$p, $mod]) echo '  <url><loc>' . e(Site::abs($p)) . '</loc>' . ($mod ? '<lastmod>' . e(substr($mod, 0, 10)) . '</lastmod>' : '') . "</url>\n";
        echo "</urlset>\n"; return;
    }
    feed_header('Content-Type: text/plain; charset=utf-8');
    if ($path === '/robots.txt') {
        $closed = str_contains((string)Settings::get('seo.robots'), 'noindex') || Settings::get('advanced.maintenance') || is_dev();
        if (is_dev()) { echo "# Development copy (app.env is not 'production') — nothing here should be indexed.\nUser-agent: *\nDisallow: /\n"; return; }
        $l = ['# Search engines and AI assistants are welcome to read the public website.', 'User-agent: *', $closed ? 'Disallow: /' : 'Allow: /', 'Disallow: /admin/', 'Disallow: /api/', 'Disallow: /send.php', ''];
        // each AI crawler has its own switch in Admin → AI Search Settings (allowed = covered by the rules above)
        foreach (ai_crawlers() as $k => [$bot]) if (Settings::get("ai.$k") !== null && !Settings::get("ai.$k")) array_push($l, "User-agent: $bot", 'Disallow: /', '');
        if ($x = trim((string)Settings::get('robots.extra'))) array_push($l, $x, '');
        $canon = rtrim((string)Settings::get('seo.canonical_domain'), '/');
        $l[] = 'Sitemap: ' . ($canon && preg_match('~^https?://[^/]+$~', $canon) && !preg_match('~^https?://(localhost|127\.)~', Site::abs('/')) ? $canon . Site::$base . '/sitemap.xml' : Site::abs('/sitemap.xml'));
        echo implode("\n", $l) . "\n"; return;
    }
    // llms.txt — public, published content only (no admin, API, drafts, private data or personal names)
    if (Settings::get('ai.llms_enabled') !== null && !Settings::get('ai.llms_enabled')) { if (empty($GLOBALS['__feed_preview'])) http_response_code(404); echo "(llms.txt is switched off)\n"; return; }
    $one = fn(?string $s) => trim(preg_replace('/\s+/', ' ', strip_tags((string)$s)));
    $name = Site::s('site.name', 'CoreCreationTech');
    $o = '# ' . $name . "\n\n> " . $one(Site::s('ai.summary') ?: Site::s('site.description')) . "\n";   // exactly one summary

    // key facts — only the ones filled in Settings
    $country = Site::s('contact.country') === 'IN' ? 'India' : Site::s('contact.country');
    $cityLine = trim(implode(', ', array_filter([Site::s('contact.city'), Site::s('contact.region'), $country])));
    $addr = trim((string)Site::s('contact.address'));
    $facts = array_filter([
        'Also known as' => 'CoreCreationTech, Core Creation Tech, CoreCreation Tech, Core CreationTech',
        'Location' => ($addr !== '' && mb_strtolower($addr) !== mb_strtolower($cityLine)) ? $addr : $cityLine,
        'Service areas' => Site::s('ai.service_areas') ?: Site::s('schema.area_served'),
        'Founded' => Site::s('schema.founding_date'),
        'Team size' => Site::s('schema.team_size'),
        'Team experience' => Site::s('ai.team_experience'),
        'Skill areas' => Site::s('ai.team_skills'),
        'Working hours' => Site::s('contact.hours'),
        'Website' => Site::abs('/'),
    ], fn($v) => trim((string)$v) !== '');
    $o .= "\n## Key facts\n"; foreach ($facts as $k => $v) $o .= "- $k: " . $one($v) . "\n";

    $o .= "\n## Services\n";
    foreach (Site::serviceTree() as $cat) {
        if (count(Site::serviceTree()) > 1) $o .= "\n### " . $cat['name'] . "\n" . (!empty($cat['description']) ? $one($cat['description']) . "\n" : '');
        foreach ($cat['items'] as $s) if (!feed_skip('service', (int)$s['id'], '/services/' . $s['slug'])) $o .= '- [' . $s['title'] . '](' . Site::abs('/services/' . $s['slug']) . ')' . ($s['short_description'] ? ': ' . $one($s['short_description']) : '') . "\n";
    }
    $listed = array_column(feed_urls(true), 0);   // only URLs that are published, indexable, canonical and not redirected
    $imp = array_filter(array_map('trim', preg_split('/\R/', Site::s('ai.important_urls'))));
    if ($imp) { $o .= "\n## Important pages\n"; foreach ($imp as $l) { [$path, $label] = array_pad(array_map('trim', explode('|', $l, 2)), 2, ''); if (preg_match('~^/[a-z0-9/_-]*$~i', $path) && !preg_match('~^/(admin|api|app|storage|database|tests)~', $path) && !feed_empty_blog(trim($path, '/')) && ($path === '/' || in_array($path, $listed, true))) $o .= '- [' . ($label ?: $path) . '](' . Site::abs($path) . ")\n"; } }
    $pages = Database::all("SELECT p.`id`, p.`title`, p.`slug`, p.`excerpt` FROM `pages` p WHERE p.`status` = 'published' AND p.`deleted_at` IS NULL AND p.`slug` NOT IN ('home') ORDER BY p.`sort_order`");
    $pages = array_filter($pages, fn($p) => in_array($p['slug'] === 'work' ? '/work' : '/' . $p['slug'], $listed, true));
    if ($pages) { $o .= "\n## Pages\n"; foreach ($pages as $p) $o .= '- [' . $p['title'] . '](' . Site::abs($p['slug'] === 'work' ? '/work' : '/' . $p['slug']) . ')' . ($p['excerpt'] ? ': ' . $one($p['excerpt']) : '') . "\n"; }
    $proj = array_filter(Site::projects(), fn($p) => in_array('/work/' . $p['slug'], $listed, true)); if ($proj) { $o .= "\n## Portfolio\n"; foreach ($proj as $p) $o .= '- [' . $p['title'] . '](' . Site::abs('/work/' . $p['slug']) . ')' . ($p['subtitle'] ? ': ' . $one($p['subtitle']) : '') . "\n"; }
    $posts = array_filter(Site::posts('1=1', [], 20), fn($p) => in_array('/blogs/' . $p['slug'], $listed, true)); if ($posts) { $o .= "\n## Latest articles\n"; foreach ($posts as $p) $o .= '- [' . $p['title'] . '](' . Site::abs('/blogs/' . $p['slug']) . ')' . ($p['excerpt'] ? ': ' . $one($p['excerpt']) : '') . "\n"; }
    $faqs = Site::generalFaqs(); if ($faqs) { $o .= "\n## FAQs\n"; foreach ($faqs as $f) $o .= '- Q: ' . $one($f['question']) . "\n  A: " . $one($f['answer']) . "\n"; }
    $sf = '';
    foreach (Site::services() as $s) { if (!in_array('/services/' . $s['slug'], $listed, true)) continue; $list = Site::faqsFor('service', (int)$s['id']); if (!$list) continue; $sf .= "\n### " . $s['title'] . "\n"; foreach ($list as $f) $sf .= '- Q: ' . $one($f['question']) . "\n  A: " . $one($f['answer']) . "\n"; }
    if ($sf !== '') $o .= "\n## Service FAQs\n" . $sf;
    if ($x = trim(Site::s('ai.llms_extra'))) $o .= "\n## Notes\n" . strip_tags($x) . "\n";
    $o .= "\n## Contact\n" . (Site::s('contact.email') ? '- Email: ' . Site::s('contact.email') . "\n" : '') . (Site::s('contact.phone') ? '- Phone: ' . Site::s('contact.phone') . "\n" : '') . (($w = Site::wa()) ? '- WhatsApp: ' . $w . "\n" : '') . '- Enquiry form (free first consultation): ' . Site::abs('/contact-us') . "\n";
    echo $o;
}
