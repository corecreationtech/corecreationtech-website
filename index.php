<?php
/* ==========================================================
   CoreCreationTech — public website front controller.
   Every public URL is rendered here from the CMS database (server-side HTML).
   ========================================================== */
declare(strict_types=1);
// PHP built-in server (local testing): let real files through, block private folders like .htaccess does
if (PHP_SAPI === 'cli-server') {
    $f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (preg_match('~^/(app|storage|data|tests|admin/lib)(/|$)|\.(sql|md|log)$~', (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) { http_response_code(403); exit('Forbidden'); }
    if (is_file($f) && !preg_match('~/(sitemap\.xml|robots\.txt|llms\.txt|index\.html|work\.html)$~', $f)) return false;
    if (is_dir($f) && is_file(rtrim($f, '/') . '/index.php') && !in_array(rtrim($f, '/'), [__DIR__], true)) { if (!str_ends_with(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/')) { header('Location: ' . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) . '/'); exit; } $_SERVER['SCRIPT_NAME'] = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') . '/index.php'; require rtrim($f, '/') . '/index.php'; return; }
    $_SERVER['SCRIPT_NAME'] = '/index.php';
}
require __DIR__ . '/app/bootstrap.php';
require CCT_APP . '/includes/breadcrumbs.php';
require CCT_APP . '/includes/schema.php';
require CCT_APP . '/includes/seo.php';
require CCT_APP . '/Views/ui.php';
require CCT_APP . '/Views/sections.php';
require CCT_APP . '/Views/pages.php';

use App\Core\{Database, Settings};
use App\Services\Site;

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
if (is_dev()) header('X-Robots-Tag: noindex, nofollow');   // development copies are never indexed
if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') header('Strict-Transport-Security: max-age=31536000');
const CCT_INLINE_JS = "document.documentElement.classList.add('js');";
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdnjs.cloudflare.com 'sha256-" . base64_encode(hash('sha256', CCT_INLINE_JS, true)) . "'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob: https:; media-src 'self' blob:; frame-src https://www.youtube-nocookie.com; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");

// base path (works in a sub-folder on WAMP, e.g. /cct-website)
Site::$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
$path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
if (Site::$base !== '' && str_starts_with($path, Site::$base)) $path = substr($path, strlen(Site::$base));
$path = '/' . trim(preg_replace('~/+~', '/', $path), '/');
if ($path === '/index.php') $path = '/';
Site::$path = $path;

/* robots.txt must never answer 5xx: Google treats a 5xx robots.txt as "disallow everything"
   and keeps that verdict cached for up to 24h. If the CMS database is unavailable, serve a
   static, crawl-friendly robots.txt (200) instead of the 503 page below. */
function cct_robots_fallback(string $path): void
{
    if ($path !== '/robots.txt') return;
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    if (is_dev()) { echo "User-agent: *\nDisallow: /\n"; exit; }
    $scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
    $host = preg_replace('~[^a-z0-9.\-:]~i', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
    echo "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /api/\nDisallow: /send.php\n" . ($host !== '' ? "\nSitemap: $scheme://$host" . Site::$base . "/sitemap.xml\n" : '');
    exit;
}

if (!Database::configured()) {
    cct_robots_fallback($path);
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Database setup required</title><link rel="stylesheet" href="' . e(Site::asset('style.css')) . '"><body class="subpage"><main style="min-height:100vh;display:grid;place-items:center;text-align:center;padding:24px"><div style="max-width:560px"><p class="eyebrow">CoreCreationTech CMS</p><h1 class="h-lg">Database is not configured.</h1><p>Configure the database connection in <code>app/config/config.php</code> and import <code>database/schema.sql</code> and <code>database/seed.sql</code> before opening the website.</p></div></main>';
    exit;
}
try {
    Database::pdo();
} catch (\Throwable $e) {
    error_log('CCT DB connection error: ' . $e->getMessage());
    cct_robots_fallback($path);
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    header('Retry-After: 60');
    $detail = \App\Core\Config::get('app.env', 'production') !== 'production' ? '<p style="margin-top:12px;color:#b91c1c"><code>' . e($e->getMessage()) . '</code></p>' : '';
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Database unavailable</title><link rel="stylesheet" href="' . e(Site::asset('style.css')) . '"><body class="subpage"><main style="min-height:100vh;display:grid;place-items:center;text-align:center;padding:24px"><div style="max-width:560px"><p class="eyebrow">CoreCreationTech CMS</p><h1 class="h-lg">Database connection failed.</h1><p>Verify that MySQL is running, database <code>' . e((string)\App\Core\Config::get('db.name', '')) . '</code> exists, and credentials in <code>app/config/config.php</code> are valid.</p>' . $detail . '</div></main>';
    exit;
}

/* ---- redirects managed in the admin */
try {
    if ($r = Database::one('SELECT * FROM `redirects` WHERE `source_path` = ? AND `is_active` = 1 LIMIT 1', [$path])) {
        Database::run('UPDATE `redirects` SET `hits` = `hits` + 1 WHERE `id` = ?', [$r['id']]);
        $to = preg_match('~^https?://~', $r['target_url']) ? $r['target_url'] : Site::url($r['target_url']);
        header('Location: ' . $to, true, in_array((int)$r['status_code'], [301, 302, 307, 308], true) ? (int)$r['status_code'] : 301); exit;
    }
} catch (\Throwable $e) { /* redirects table issue never breaks the site */ }

/* ---- one URL per page: preferred domain + https, no trailing slash, lowercase */
$pref = rtrim((string)(Settings::get('seo.canonical_domain') ?: ''), '/');
$host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$local = (bool)preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$/', $host) || PHP_SAPI === 'cli-server' || is_dev();
$qs = ($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
if (!$local && $pref && ($p = parse_url($pref)) && !empty($p['host']) && (strtolower($p['host']) !== $host || (($p['scheme'] ?? 'https') === 'https' && !$https))) {
    header('Location: ' . ($p['scheme'] ?? 'https') . '://' . $p['host'] . Site::$base . ($path === '/' ? '/' : $path) . $qs, true, 301); exit;
}
$rawPath = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($path !== '/' && (str_ends_with($rawPath, '/') || preg_match('/[A-Z]/', $path)) && !preg_match('~\.(xml|txt)$~', $path)) {
    header('Location: ' . Site::url(strtolower($path)) . $qs, true, 301); exit;
}

/* ---- 301 map: legacy single-page URLs */
$legacy = ['/index.html' => '/', '/work.html' => '/work'];
if (isset($legacy[$path])) { header('Location: ' . Site::url($legacy[$path]), true, 301); exit; }

/* ---- machine files generated from the CMS */
if (in_array($path, ['/sitemap.xml', '/robots.txt', '/llms.txt'], true)) { require CCT_APP . '/Views/feeds.php'; serve_feed($path); exit; }

/* ---- maintenance mode (signed-in admins still see the site) */
if (Settings::get('advanced.maintenance')) {
    session_name('cct_admin'); if (isset($_COOKIE['cct_admin'])) @session_start(['read_and_close' => true]);
    if (empty($_SESSION['uid'])) {
        http_response_code(503); header('Retry-After: 3600');
        echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Back soon</title><link rel="stylesheet" href="' . e(Site::asset('style.css')) . '"><body class="subpage"><main style="min-height:100vh;display:grid;place-items:center;text-align:center;padding:24px"><div><p class="eyebrow">' . e(Site::s('site.name', 'CoreCreationTech')) . '</p><h1 class="h-lg">We\'ll be right back.</h1><p>We are updating the website. Please check again shortly.</p></div></main>';
        exit;
    }
}

/* ---- page cache for visitors (Settings → Advanced → cache minutes; cleared on every admin change)
   Key = normalised path + only the "page" and "q" query parameters. Requests with any other
   query parameter (utm_*, category, …) are rendered fresh and never cached. At most 500 files are kept. */
const CCT_CACHE_MAX_FILES = 500;
$cacheMin = (int)Settings::get('advanced.cache_minutes', 0);
$cacheFile = null;
$cacheQs = array_intersect_key($_GET, ['page' => 1, 'q' => 1]);
$cacheable = count($cacheQs) === count($_GET) && !array_filter($cacheQs, fn($v) => !is_scalar($v));
if ($cacheMin > 0 && $cacheable && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && empty($_COOKIE['cct_admin']) && !Settings::get('advanced.maintenance')) {
    $cdir = CCT_ROOT . '/storage/cache';
    if (is_dir($cdir) || @mkdir($cdir, 0750, true)) {
        $ver = (string)@file_get_contents($cdir . '/.version');   // changes on every admin save → old entries are never read again
        ksort($cacheQs);
        $cacheFile = $cdir . '/' . sha1($ver . '|' . strtolower($path) . '|' . http_build_query(array_map('strval', $cacheQs))) . '.html';
        if (is_file($cacheFile) && filemtime($cacheFile) > time() - $cacheMin * 60) {
            header('Content-Type: text/html; charset=utf-8'); header('X-Cache: HIT'); header('Cache-Control: public, max-age=0, must-revalidate');
            readfile($cacheFile); exit;
        }
    }
}
/** keep the page cache small: delete the oldest files above the limit */
function cct_cache_prune(string $dir, int $max): void
{
    $files = glob($dir . '/*.html') ?: [];
    if (count($files) <= $max) return;
    $times = []; foreach ($files as $f) $times[$f] = (int)@filemtime($f);
    asort($times);
    foreach (array_slice(array_keys($times), 0, count($files) - $max) as $f) @unlink($f);
}

/* ---- routes */
$seg = $path === '/' ? [] : explode('/', trim($path, '/'));
$slugOk = fn(?string $s) => $s !== null && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $s);
$res = null;
try {
    switch (true) {
        case !$seg: $res = view_home(); break;
        case $seg[0] === 'services' && count($seg) === 1: $res = view_services(); break;
        case $seg[0] === 'services' && count($seg) === 3 && $seg[1] === 'category' && $slugOk($seg[2]): $res = view_category($seg[2]); break;
        case $seg[0] === 'services' && count($seg) === 2 && $slugOk($seg[1]): $res = view_service($seg[1]); break;
        case $seg[0] === 'work' && count($seg) === 1: $res = view_work(); break;
        case $seg[0] === 'work' && count($seg) === 2 && $slugOk($seg[1]): $res = view_project($seg[1]); break;
        case $seg[0] === 'blogs' && count($seg) === 1: $res = view_blogs(); break;
        case $seg[0] === 'blogs' && count($seg) === 3 && in_array($seg[1], ['category', 'tag'], true) && $slugOk($seg[2]): $res = view_blogs($seg[1], $seg[2]); break;
        case $seg[0] === 'blogs' && count($seg) === 2 && $slugOk($seg[1]): $res = view_post($seg[1]); break;
        case count($seg) === 1 && $slugOk($seg[0]) && !in_array($seg[0], ['home', 'work', 'services', 'blogs'], true) && ($pg = Site::page($seg[0])): $res = view_page($pg); break;
        case count($seg) === 1 && $seg[0] === 'home': header('Location: ' . Site::url('/'), true, 301); exit;
        default: $res = view_404();
    }
} catch (\Throwable $e) {
    error_log('CCT page error ' . $path . ': ' . $e->getMessage() . ' @' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    $res = [['title' => 'Something went wrong', 'robots' => 'noindex'], '<section class="section page-hero"><div class="wrap"><h1 class="h-lg">Something went wrong.</h1><p>Please try again in a moment.</p><p><a class="btn btn-dark" href="' . e(Site::url('/')) . '"><span>Back to home</span></a></p></div></section>'];
}

[$m, $body] = $res; $home = !empty($res[2]);
header('Content-Type: text/html; charset=utf-8');
if ($cacheFile && http_response_code() === 200) { header('X-Cache: MISS'); ob_start(); }
$meta = seo_meta($m);
if (http_response_code() >= 400) $meta['robots'] = 'noindex, follow';
site_head($meta, $home ? 'is-home' : '', $home);
echo $body;
site_foot($home);
if ($cacheFile && http_response_code() === 200 && ob_get_level()) { $html = (string)ob_get_flush(); if (@file_put_contents($cacheFile . '.tmp', $html) && @rename($cacheFile . '.tmp', $cacheFile)) cct_cache_prune(dirname($cacheFile), CCT_CACHE_MAX_FILES); }
