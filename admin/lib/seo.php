<?php
/* SEO & AEO screens: overview, page SEO table, schema, sitemap & robots, AI search settings. */
use App\Core\{Activity, Auth, Csrf, Database, Settings};

const SEO_SOURCES = [
    'page' => ['pages', 'title', 'Page', '/{slug}'], 'service' => ['services', 'title', 'Service', '/services/{slug}'], 'project' => ['projects', 'title', 'Project', '/work/{slug}'],
    'post' => ['blog_posts', 'title', 'Blog', '/blogs/{slug}'], 'service_category' => ['service_categories', 'name', 'Service category', '/services/category/{slug}'],
];

/** all public content with its SEO row → list */
function seo_rows(?string $only = null, bool $publishedOnly = true): array
{
    $out = [];
    foreach (SEO_SOURCES as $et => [$t, $col, $label, $path]) {
        if ($only && $only !== $et) continue;
        $mod = ['page' => 'pages', 'service' => 'services', 'project' => 'projects', 'post' => 'blog_posts', 'service_category' => 'service_categories'][$et];
        $rows = Database::all("SELECT x.`id`, x.`$col` AS label, x.`slug`, x.`status`, x.`updated_at`, s.`meta_title`, s.`meta_description`, s.`og_image_id`, s.`robots`, s.`focus_keyword`
            FROM `$t` x LEFT JOIN `seo_meta` s ON s.`entity_type` = ? AND s.`entity_id` = x.`id` WHERE x.`deleted_at` IS NULL" . ($publishedOnly ? " AND x.`status` = 'published'" : '') . " ORDER BY x.`$col`", [$et]);
        foreach ($rows as $r) {
            $path2 = $r['slug'] === 'home' ? '/' : str_replace('{slug}', (string)$r['slug'], $path);
            $issues = [];
            $tl = str_len((string)$r['meta_title']); $dl = str_len((string)$r['meta_description']);
            if (!$tl) $issues[] = 'No meta title'; elseif ($tl > 60) $issues[] = 'Title too long';
            if (!$dl) $issues[] = 'No meta description'; elseif ($dl < 70 || $dl > 160) $issues[] = 'Description length';
            if (str_contains((string)$r['robots'], 'noindex')) $issues[] = 'Hidden from Google';
            $out[] = $r + ['type' => $et, 'type_label' => $label, 'module' => $mod, 'path' => $path2, 'issues' => $issues];
        }
    }
    return $out;
}

/* ---------- real site check: fetches every public page like a crawler and inspects the HTML */
function seo_check_file(): string { return CCT_ROOT . '/storage/seo-check.json'; }
function seo_http(string $url): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_USERAGENT => 'CCT-SiteCheck/1.0', CURLOPT_HEADER => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0]);
    $raw = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $hs = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE); $err = curl_error($ch); curl_close($ch);
    if ($raw === false) return [0, '', '', $err];
    $head = substr($raw, 0, $hs); preg_match('/^Location:\s*(.+)$/mi', $head, $m);
    return [$code, substr($raw, $hs), trim($m[1] ?? ''), ''];
}
function seo_check_run(): array
{
    if (!function_exists('curl_init')) return ['error' => 'The PHP cURL extension is not available on this hosting, so the site check cannot run.'];
    if (!function_exists('feed_urls')) require_once CCT_APP . '/Views/feeds.php';
    @set_time_limit(300);
    $origin = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . App\Services\Site::$base;
    $inSitemap = array_flip(array_map(fn($u) => $u[0], feed_urls()));
    $queue = array_merge(['/'], array_keys($inSitemap), ['/services', '/work', '/blogs']); $seen = []; $pages = []; $links = [];
    while ($queue && count($seen) < 400) {
        $path = array_shift($queue); if (isset($seen[$path])) continue; $seen[$path] = 1;
        [$code, $html, $loc, $err] = seo_http($origin . $path);
        if ($code === 0) { if ($path === '/') return ['error' => 'The server could not load its own pages (' . $err . '). Some hosts block this; the check then has to be done with an external tool such as Google Search Console.']; $pages[$path] = ['status' => 0]; continue; }
        $r = ['status' => $code, 'redirect' => $loc, 'in_sitemap' => isset($inSitemap[$path])];
        if ($code === 200 && $html !== '') {
            $d = new DOMDocument(); libxml_use_internal_errors(true); $d->loadHTML('<?xml encoding="utf-8"?>' . $html); libxml_clear_errors(); $x = new DOMXPath($d);
            $q = fn($e) => ($n = $x->query($e)) && $n->length ? trim((string)$n->item(0)->nodeValue) : '';
            $r['title'] = $q('//title'); $r['description'] = $q('//meta[@name="description"]/@content'); $r['robots'] = $q('//meta[@name="robots"]/@content'); $r['canonical'] = $q('//link[@rel="canonical"]/@href');
            $r['h1'] = $x->query('//h1')->length; $r['img_no_alt'] = $x->query('//img[not(@alt)]')->length;
            $r['h_skip'] = (bool)($x->query('//h3')->length && !$x->query('//h2')->length);
            $ld = 0; $ldBad = 0; foreach ($x->query('//script[@type="application/ld+json"]') as $sc) { $ld++; if (json_decode($sc->nodeValue) === null) $ldBad++; }
            $r['jsonld'] = $ld; $r['jsonld_bad'] = $ldBad;
            $want = App\Services\Site::abs($path);
            $r['canonical_ok'] = $r['canonical'] !== '' && (strtok($r['canonical'], '?') === strtok($want, '?') || str_starts_with($r['canonical'], 'http'));
            $r['canonical_self'] = strtok($r['canonical'], '?') === strtok($want, '?');
            $r['links'] = [];
            foreach ($x->query('//a[@href]') as $a) {
                $h = (string)$a->getAttribute('href'); if ($h === '' || $h[0] === '#' || preg_match('~^(mailto|tel|javascript):~i', $h)) continue;
                $abs = str_starts_with($h, 'http') ? $h : (str_starts_with($h, '/') ? ((parse_url($origin, PHP_URL_SCHEME) . '://' . parse_url($origin, PHP_URL_HOST) . (parse_url($origin, PHP_URL_PORT) ? ':' . parse_url($origin, PHP_URL_PORT) : '')) . $h) : $origin . '/' . $h);
                if (parse_url($abs, PHP_URL_HOST) !== parse_url($origin, PHP_URL_HOST)) continue;
                $lp = '/' . ltrim(substr((string)parse_url($abs, PHP_URL_PATH), strlen(App\Services\Site::$base)), '/');
                if (preg_match('~^/(admin|send\.php)~', $lp) || preg_match('~\.(css|js|png|jpe?g|webp|gif|svg|mp4|mp3|pdf|ico)$~i', $lp)) continue;
                $links[$lp][$path] = 1; $r['links'][] = $lp;
                if (!isset($seen[$lp]) && count($seen) + count($queue) < 400) $queue[] = $lp;
            }
            $r['links'] = count(array_unique($r['links']));
        }
        $pages[$path] = $r;
    }
    $broken = []; foreach ($links as $to => $from) if (isset($pages[$to]) && ($pages[$to]['status'] >= 400 || $pages[$to]['status'] === 0)) $broken[] = ['to' => $to, 'status' => $pages[$to]['status'], 'from' => array_slice(array_keys($from), 0, 5)];
    $dup = fn($k) => array_filter(array_reduce(array_keys($pages), function ($c, $p) use ($pages, $k) { $v = $pages[$p][$k] ?? ''; if ($v !== '' && ($pages[$p]['status'] ?? 0) === 200 && !str_contains((string)($pages[$p]['robots'] ?? ''), 'noindex')) $c[mb_strtolower($v)][] = $p; return $c; }, []), fn($l) => count($l) > 1);
    $out = ['time' => now(), 'origin' => $origin, 'pages' => $pages, 'broken' => $broken, 'dup_titles' => $dup('title'), 'dup_descriptions' => $dup('description')];
    @file_put_contents(seo_check_file(), json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    return $out;
}
function seo_check_issues(string $path, array $r, array $c): array
{
    $i = [];
    if (($r['status'] ?? 0) !== 200) return $r['status'] >= 300 && $r['status'] < 400 ? [] : ['HTTP ' . $r['status']];
    if (($r['title'] ?? '') === '') $i[] = 'Missing title';
    if (($r['description'] ?? '') === '') $i[] = 'Missing description';
    if (($r['h1'] ?? 0) !== 1) $i[] = ($r['h1'] ?? 0) === 0 ? 'Missing H1' : 'More than one H1';
    if (!empty($r['img_no_alt'])) $i[] = $r['img_no_alt'] . ' image(s) without alt';
    if (empty($r['canonical'])) $i[] = 'No canonical'; elseif (empty($r['canonical_self'])) $i[] = 'Canonical points elsewhere';
    if (!empty($r['jsonld_bad'])) $i[] = 'Invalid JSON-LD';
    if (!empty($r['h_skip'])) $i[] = 'H3 without H2';
    $noindex = str_contains((string)($r['robots'] ?? ''), 'noindex');
    if (!$noindex && empty($r['in_sitemap'])) $i[] = 'Not in sitemap';
    foreach ($c['dup_titles'] as $l) if (in_array($path, $l, true)) { $i[] = 'Duplicate title'; break; }
    foreach ($c['dup_descriptions'] as $l) if (in_array($path, $l, true)) { $i[] = 'Duplicate description'; break; }
    return $i;
}

function seo_overview(): void
{
    need('seo.view');
    $rows = seo_rows(); $total = count($rows); $good = count(array_filter($rows, fn($r) => !$r['issues']));
    $titles = []; foreach ($rows as $r) if ($r['meta_title']) $titles[mb_strtolower($r['meta_title'])][] = $r['label'];
    $dupes = array_filter($titles, fn($l) => count($l) > 1);
    $noAlt = (int)Database::value("SELECT COUNT(*) FROM `media` WHERE `deleted_at` IS NULL AND `kind` = 'image' AND COALESCE(`alt_text`, '') = ''");
    $redirects = (int)Database::value('SELECT COUNT(*) FROM `redirects` WHERE `is_active` = 1');
    $byIssue = []; foreach ($rows as $r) foreach ($r['issues'] as $i) $byIssue[$i] = ($byIssue[$i] ?? 0) + 1;
    layout_start('SEO Overview', 'seo', [['SEO Overview', null]]);
    page_title('SEO overview', 'Health of your published pages. Everything here is calculated from your own content.'); ?>
    <section class="kpis">
      <div class="kpi"><span class="kpi-i"><?= ico('chart') ?></span><b><?= $total ? round($good / $total * 100) : 0 ?>%</b><small>published items with complete SEO (<?= $good ?>/<?= $total ?>)</small></div>
      <a class="kpi" href="?p=media"><span class="kpi-i"><?= ico('image') ?></span><b><?= $noAlt ?></b><small>images without alt text</small></a>
      <div class="kpi"><span class="kpi-i"><?= ico('copy') ?></span><b><?= count($dupes) ?></b><small>duplicate meta titles</small></div>
      <a class="kpi" href="?p=redirects"><span class="kpi-i"><?= ico('shuffle') ?></span><b><?= $redirects ?></b><small>active redirects</small></a>
    </section>
    <?php $chk = is_file(seo_check_file()) ? json_decode((string)file_get_contents(seo_check_file()), true) : null; ?>
    <section class="card stack mb"><div class="card-h"><h2>Full site check</h2><?= Auth::can('seo.edit') ? btn_post('seo_check', [], ico('search') . 'Run site check now', 'btn') : '' ?></div>
      <p class="muted">Loads every public page the way a search engine does and checks the real HTML: status codes, titles, descriptions, H1, image alt text, canonical, JSON-LD, sitemap inclusion, index/noindex, duplicates and broken internal links. No scores or ranking predictions — only facts.</p>
      <?php if (!empty($chk['error'])): ?><div class="flash err"><?= e($chk['error']) ?></div>
      <?php elseif ($chk): $rows = []; foreach ($chk['pages'] as $pth => $r) { $iss = seo_check_issues($pth, $r, $chk); if ($iss) $rows[$pth] = [$r, $iss]; }
        $okN = count(array_filter($chk['pages'], fn($r) => ($r['status'] ?? 0) === 200)) - count($rows); ?>
        <p><b><?= count($chk['pages']) ?></b> URLs checked <?= e(when($chk['time'])) ?> · <b><?= max(0, $okN) ?></b> pages without issues · <b><?= count($rows) ?></b> with issues · <b><?= count($chk['broken']) ?></b> broken internal links</p>
        <?php if ($chk['broken']): ?><h3 class="sub">Broken internal links</h3><ul class="mini"><?php foreach ($chk['broken'] as $bk): ?><li><span><code><?= e($bk['to']) ?></code> → HTTP <?= (int)$bk['status'] ?><br><small class="muted">linked from <?= e(implode(', ', $bk['from'])) ?></small></span></li><?php endforeach; ?></ul><?php endif; ?>
        <?php if ($rows): ?><div class="tbl-wrap"><table class="tbl"><thead><tr><th>URL</th><th>Search snippet</th><th>Issues</th></tr></thead><tbody>
          <?php foreach ($rows as $pth => [$r, $iss]): ?><tr><td><a href="<?= e(App\Services\Site::url($pth)) ?>" target="_blank" rel="noopener"><code><?= e($pth) ?></code></a><br><small class="muted"><?= str_contains((string)($r['robots'] ?? ''), 'noindex') ? 'noindex' : 'index' ?> · <?= !empty($r['in_sitemap']) ? 'in sitemap' : 'not in sitemap' ?></small></td>
            <td><div class="gprev mini-prev"><small><?= e((string)($r['canonical'] ?? '')) ?></small><b><?= e(str_cut((string)($r['title'] ?? ''), 70)) ?></b><p><?= e(str_cut((string)($r['description'] ?? ''), 160)) ?></p></div></td>
            <td><?php foreach ($iss as $x) echo '<span class="badge b-follow_up">' . e($x) . '</span> '; ?></td></tr><?php endforeach; ?></tbody></table></div>
        <?php else: ?><p class="muted">No issues found in the last check.</p><?php endif; ?>
      <?php else: ?><p class="muted">No check has been run yet.</p><?php endif; ?>
    </section>
    <div class="dash-grid">
      <section class="card"><div class="card-h"><h2>Issues to fix</h2><a class="link" href="?p=seo_pages&issue=1">See all</a></div>
        <?php if (!$byIssue) echo '<p class="muted">No issues found on published items. 🎉</p>'; else { echo '<ul class="mini">'; foreach ($byIssue as $i => $n) echo '<li><a href="?p=seo_pages&issue=' . urlencode($i) . '"><b>' . e($i) . '</b></a><b>' . $n . '</b></li>'; echo '</ul>'; } ?></section>
      <section class="card"><div class="card-h"><h2>Duplicate meta titles</h2></div>
        <?php if (!$dupes) echo '<p class="muted">None — every title is unique.</p>'; else { echo '<ul class="mini">'; foreach ($dupes as $t => $l) echo '<li><span><b>' . e($t) . '</b><br><small class="muted">' . e(implode(', ', $l)) . '</small></span></li>'; echo '</ul>'; } ?></section>
      <section class="card"><div class="card-h"><h2>Quick links</h2></div><ul class="mini">
        <li><a href="?p=settings&tab=seo"><b>Default meta title, description &amp; social image</b></a></li><li><a href="?p=schema"><b>Organization schema</b></a></li>
        <li><a href="?p=sitemap"><b>Sitemap &amp; robots.txt</b></a></li><li><a href="?p=ai"><b>AI search (llms.txt, AI crawlers)</b></a></li></ul></section>
    </div>
    <?php layout_end();
}

function seo_pages(): void
{
    need('seo.view');
    $type = isset(SEO_SOURCES[$_GET['type'] ?? '']) ? $_GET['type'] : null; $issue = (string)($_GET['issue'] ?? '');
    $rows = seo_rows($type, empty($_GET['all']));
    if ($issue !== '') $rows = array_filter($rows, fn($r) => $issue === '1' ? (bool)$r['issues'] : in_array($issue, $r['issues'], true));
    layout_start('Page SEO', 'seo_pages', [['Page SEO', null]]);
    page_title('Page SEO', 'Meta titles and descriptions for every page, service, project and blog. Click a row to edit its SEO tab.'); ?>
    <form class="toolbar" method="get" data-autosubmit><input type="hidden" name="p" value="seo_pages">
      <select name="type"><option value="">All types</option><?php foreach (SEO_SOURCES as $k => $s): ?><option value="<?= $k ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($s[2]) ?></option><?php endforeach; ?></select>
      <select name="issue"><option value="">All items</option><option value="1" <?= $issue === '1' ? 'selected' : '' ?>>Only with issues</option><?php foreach (['No meta title', 'Title too long', 'No meta description', 'Description length', 'Hidden from Google'] as $i): ?><option <?= $issue === $i ? 'selected' : '' ?>><?= $i ?></option><?php endforeach; ?></select>
      <label class="chk"><input type="checkbox" name="all" value="1" <?= !empty($_GET['all']) ? 'checked' : '' ?> data-autosubmit-check> Include drafts</label></form>
    <?php if (!$rows) { echo empty_state('Nothing to show', 'No items match this filter.'); layout_end(); return; } ?>
    <div class="card tbl-card"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Item</th><th>URL</th><th>Meta title</th><th>Description</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($rows as $r): $tl = str_len((string)$r['meta_title']); $dl = str_len((string)$r['meta_description']); ?>
      <tr><td><a class="strong" href="?p=<?= e($r['module']) ?>&edit=<?= (int)$r['id'] ?>"><?= e($r['label']) ?></a><br><small class="muted"><?= e($r['type_label']) ?></small></td><td><code><?= e($r['path']) ?></code></td>
        <td><?= $tl ? e(str_cut((string)$r['meta_title'], 60)) . ' <small class="' . ($tl > 60 ? 'red' : 'muted') . '">' . $tl . '</small>' : '<span class="red">missing</span>' ?></td>
        <td><?= $dl ? '<small class="' . ($dl < 70 || $dl > 160 ? 'red' : 'muted') . '">' . $dl . ' chars</small>' : '<span class="red">missing</span>' ?></td>
        <td><?= $r['issues'] ? '<span class="badge b-follow_up">' . e(implode(' · ', $r['issues'])) . '</span>' : '<span class="badge b-published">OK</span>' ?><?= $r['status'] !== 'published' ? ' ' . badge($r['status']) : '' ?></td></tr>
    <?php endforeach; ?></tbody></table></div></div>
    <?php layout_end();
}

/* ---------- organization schema (only facts the owner enters — nothing is invented) */
function schema_fields(): array
{
    return [['schema.org_type', 'Business type', 'select', ['options' => ['ProfessionalService' => 'Professional service (agency)', 'Organization' => 'Organization', 'LocalBusiness' => 'Local business']]],
        ['schema.legal_name', 'Legal / registered name (optional)', 'text'], ['schema.founding_date', 'Founding year (optional)', 'text', ['help' => 'Only if true, e.g. 2024']],
        ['schema.area_served', 'Area served', 'text', ['help' => 'e.g. India']], ['schema.price_range', 'Price range (optional)', 'text', ['help' => 'e.g. ₹₹']],
        ['schema.street', 'Street address (optional)', 'text'], ['schema.postal_code', 'PIN code (optional)', 'text'],
        ['schema.latitude', 'Map latitude (optional)', 'text', ['help' => 'From Google Maps, e.g. 23.2599']], ['schema.longitude', 'Map longitude (optional)', 'text', ['help' => 'e.g. 77.4126']],
        ['schema.opening_hours', 'Opening hours (optional)', 'textarea', ['help' => 'One rule per line, e.g. Mo-Sa 10:00-19:00. Leave empty if you do not keep fixed hours.']],
        ['schema.team_size', 'Team size (optional)', 'text', ['help' => 'Only if true: a number like 8, or a range like 5-10. Also shown in /llms.txt.']],
        ['schema.enabled', 'Add organization schema to every page', 'bool']];
}
function org_schema(): array { return App\Services\Site::orgSchema(); }
function schema_screen(): void
{
    need('seo.edit');
    $types = array_column(Database::all("SELECT COALESCE(`schema_type`, 'Automatic') AS t, COUNT(*) AS n FROM `seo_meta` GROUP BY COALESCE(`schema_type`, 'Automatic')"), 'n', 't');
    $custom = (int)Database::value("SELECT COUNT(*) FROM `seo_meta` WHERE COALESCE(`schema_json`, '') <> ''");
    layout_start('Schema Management', 'schema', [['Schema Management', null]]);
    page_title('Schema (structured data)', 'Helps Google and AI search understand your business. Name, contact and social links come from Settings.'); ?>
    <div class="detail">
      <form method="post" class="eform"><?= Csrf::field() ?><input type="hidden" name="act" value="seo_settings"><input type="hidden" name="screen" value="schema">
        <section class="card fpanel"><?php foreach (schema_fields() as $f) echo setting_field($f, Settings::get($f[0])); ?></section>
        <div class="savebar"><span class="grow"></span><button class="btn" type="submit">Save schema</button></div></form>
      <div><section class="card stack"><h2>Preview (JSON-LD)</h2><pre class="code"><?= e(json_encode(org_schema(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?></pre>
        <p class="fhelp">Empty fields are left out. Test after launch with Google's Rich Results Test.</p></section>
        <section class="card stack"><h2>Per-page schema</h2><p class="muted">Set on each item's SEO tab.</p><ul class="mini"><?php foreach ($types as $t => $n): ?><li><span><?= e($t) ?></span><b><?= (int)$n ?></b></li><?php endforeach; ?><li><span>Items with custom JSON</span><b><?= $custom ?></b></li></ul></section></div>
    </div>
    <?php layout_end();
}

/* ---------- sitemap + robots */
function sitemap_fields(): array
{
    return [['sitemap.include_pages', 'Pages', 'bool'], ['sitemap.include_services', 'Services', 'bool'], ['sitemap.include_projects', 'Projects', 'bool'], ['sitemap.include_posts', 'Blog posts', 'bool'], ['sitemap.include_categories', 'Service categories', 'bool'],
        ['robots.extra', 'Extra robots.txt rules (optional)', 'textarea', ['help' => 'e.g. Disallow: /private-offer']]];
}
function sitemap_urls(): array { if (!function_exists('feed_urls')) require_once CCT_APP . '/Views/feeds.php'; return array_map(fn($u) => ['loc' => App\Services\Site::abs($u[0]), 'lastmod' => substr((string)$u[1], 0, 10)], feed_urls()); }
function robots_txt(): string { if (!function_exists('serve_feed')) require_once CCT_APP . '/Views/feeds.php'; ob_start(); serve_feed_body('/robots.txt'); return (string)ob_get_clean(); }
function sitemap_screen(): void
{
    need('seo.view'); $urls = sitemap_urls();
    layout_start('Sitemap & Robots', 'sitemap', [['Sitemap & Robots', null]]);
    page_title('Sitemap & robots.txt', 'Choose what goes into the sitemap. Only published items that are not hidden from Google are listed.'); ?>
    <div class="card note">Live at <code>/sitemap.xml</code> and <code>/robots.txt</code>, updated automatically. Drafts, deleted items, noindex pages and redirected URLs are left out. robots.txt only guides search engines — private areas are protected by login, not by robots.txt.</div>
    <div class="detail">
      <form method="post" class="eform"><?= Csrf::field() ?><input type="hidden" name="act" value="seo_settings"><input type="hidden" name="screen" value="sitemap">
        <section class="card fpanel"><h4 class="sub">Include in sitemap</h4><?php foreach (sitemap_fields() as $f) echo setting_field($f, $f[2] === 'bool' && Settings::get($f[0]) === null ? true : Settings::get($f[0])); ?></section>
        <?php if (Auth::can('seo.edit')): ?><div class="savebar"><span class="grow"></span><button class="btn" type="submit">Save</button></div><?php endif; ?></form>
      <div><section class="card stack"><h2>robots.txt preview</h2><pre class="code"><?= e(robots_txt()) ?></pre></section>
        <section class="card stack"><h2>Sitemap preview <small class="muted"><?= count($urls) ?> URLs</small></h2><ul class="mini"><?php foreach (array_slice($urls, 0, 60) as $u): ?><li><code><?= e($u['loc']) ?></code><small class="muted"><?= e($u['lastmod']) ?></small></li><?php endforeach; ?></ul></section></div>
    </div>
    <?php layout_end();
}

/* ---------- AI search */
function ai_fields(): array
{
    return [['ai.llms_enabled', 'Publish /llms.txt (a plain summary for AI assistants)', 'bool'],
        ['ai.summary', 'Company overview for AI', 'textarea', ['help' => 'Plain, factual: what you do, for whom, where. No claims you cannot prove.']],
        ['ai.service_areas', 'Service areas', 'text', ['help' => 'e.g. Bhopal, Madhya Pradesh and clients across India']],
        ['ai.important_urls', 'Important public URLs', 'textarea', ['help' => 'One per line: /path | Label   (public pages only — admin and API paths are ignored)']],
        ['ai.team_experience', 'Team experience (optional)', 'text', ['help' => 'Only if true, e.g. "10+ years combined". Team-level only — no personal names.']],
        ['ai.team_skills', 'Team skill areas (optional)', 'text', ['help' => 'e.g. React, Next.js, PHP/MySQL, Android, Meta & Google Ads']],
        ['ai.llms_extra', 'Extra notes for llms.txt (optional)', 'textarea'],
        // AI search crawlers — index pages so AI search tools can show and cite them
        ['ai.allow_oai_searchbot', 'AI search: OpenAI OAI-SearchBot (ChatGPT search)', 'bool'], ['ai.allow_claude_searchbot', 'AI search: Anthropic Claude-SearchBot', 'bool'], ['ai.allow_perplexity', 'AI search: PerplexityBot', 'bool'],
        // user-triggered fetchers — open a page when a person asks the assistant about it
        ['ai.allow_chatgpt_user', 'User requests: ChatGPT-User', 'bool', ['help' => 'OpenAI says robots.txt rules may not apply to user-initiated requests.']], ['ai.allow_claude_user', 'User requests: Claude-User', 'bool'], ['ai.allow_perplexity_user', 'User requests: Perplexity-User', 'bool', ['help' => 'Perplexity says this fetcher generally ignores robots.txt.']],
        // model-training crawlers — blocking these does not remove you from AI search
        ['ai.allow_gptbot', 'Model training: OpenAI GPTBot', 'bool'], ['ai.allow_claudebot', 'Model training: Anthropic ClaudeBot', 'bool'], ['ai.allow_google_extended', 'Google AI training & grounding: Google-Extended (not Google Search)', 'bool']];
}
function llms_txt(): string
{
    if (!function_exists('serve_feed')) require_once CCT_APP . '/Views/feeds.php';
    ob_start(); serve_feed_body('/llms.txt'); return (string)ob_get_clean();
}
function ai_screen(): void
{
    need('seo.edit');
    layout_start('AI Search Settings', 'ai', [['AI Search Settings', null]]);
    page_title('AI search settings', 'Control how AI assistants (ChatGPT, Gemini, Claude, Perplexity) can read your website.'); ?>
    <div class="detail">
      <form method="post" class="eform"><?= Csrf::field() ?><input type="hidden" name="act" value="seo_settings"><input type="hidden" name="screen" value="ai">
        <section class="card fpanel"><?php foreach (ai_fields() as $f) echo setting_field($f, $f[2] === 'bool' && Settings::get($f[0]) === null ? true : Settings::get($f[0])); /* unset switch = allowed, as in robots.txt */ ?></section>
        <div class="savebar"><span class="grow"></span><button class="btn" type="submit">Save</button></div></form>
      <section class="card stack"><h2>llms.txt preview</h2><pre class="code"><?= e(llms_txt()) ?></pre><p class="fhelp">Live at <code>/llms.txt</code>. Only published, public content is included. This helps AI tools read your site; it does not guarantee they will show or cite it.</p></section>
    </div>
    <?php layout_end();
}

function seo_action(string $act): void
{
    if ($act === 'seo_check') { need('seo.edit'); $r = seo_check_run(); Activity::log('seo_check', 'seo', null, isset($r['error']) ? 'failed' : count($r['pages']) . ' URLs'); go('p=seo', isset($r['error']) ? $r['error'] : 'Site check finished.', isset($r['error']) ? 'err' : 'ok'); }
    if ($act !== 'seo_settings') return;
    need('seo.edit');
    $screen = in_array($_POST['screen'] ?? '', ['schema', 'sitemap', 'ai'], true) ? $_POST['screen'] : 'schema';
    $fields = ['schema' => 'schema_fields', 'sitemap' => 'sitemap_fields', 'ai' => 'ai_fields'][$screen]();
    $err = save_settings($fields);
    if (!$err && $screen === 'schema' && !in_array(Settings::get('schema.org_type'), ['ProfessionalService', 'Organization', 'LocalBusiness'], true)) Settings::set('schema.org_type', 'ProfessionalService');
    if (!$err) Activity::log('update', 'settings', $screen);
    go('p=' . $screen, $err ?? 'Saved.', $err ? 'err' : 'ok');
}
