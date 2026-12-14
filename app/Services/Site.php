<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Database, Settings, Upload};

/** Public website: URLs, links, published-only content queries and page metadata. */
final class Site
{
    public const RESERVED = ['services', 'work', 'blogs', 'admin', 'api', 'assets', 'src', 'uploads', 'storage', 'app', 'database', 'tests', 'data',
        'sitemap', 'sitemap-xml', 'robots', 'robots-txt', 'llms', 'llms-txt', 'index', 'index-html', 'work-html', '404', 'send', 'send-php', 'home', 'feed', 'search'];

    public static string $base = '';
    public static string $path = '/';
    private static array $cache = [];

    /* ---------------------------------------------------------------- URLs */
    public static function url(string $path = '/'): string { return self::$base . '/' . ltrim($path, '/'); }
    /** Prefix root-relative internal href/src attributes inside CMS rich HTML when running in a subfolder. */
    public static function richHtml(?string $html): string
    {
        $html = (string)$html;
        if ($html === '' || self::$base === '') return $html;
        $base = self::$base;
        return preg_replace_callback('/\b(href|src)=([\'"])(\/(?!\/)[^\'"]*)\2/i', function ($m) use ($base) {
            $p = $m[3];
            if ($p === $base || str_starts_with($p, $base . '/')) return $m[0];
            return $m[1] . '=' . $m[2] . $base . $p . $m[2];
        }, $html) ?? $html;
    }
    public static function asset(string $file): string
    {
        $file = ltrim($file, '/'); $v = @filemtime(CCT_ROOT . '/' . strtok($file, '?'));
        return self::$base . '/' . $file . ($v && !str_contains($file, '?') ? '?v=' . $v : '');
    }
    public static function abs(string $path = '/'): string
    {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        // local / development copies use their own address; production uses the configured HTTPS domain
        $local = ($host !== '' && ((bool)preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$/', $host) || is_dev())) || PHP_SAPI === 'cli-server';
        if ($local) {
            $scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
            $d = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . self::$base;
        } else {
            $d = rtrim((string)(Settings::get('seo.canonical_domain') ?: Settings::get('site.url') ?: \App\Core\Config::get('app.url', '')), '/');
            if ($d === '') $d = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . self::$base;
        }
        return $d . '/' . ltrim($path, '/');
    }
    public static function media(?int $id): ?array
    {
        if (!$id) return null;
        return self::$cache["m$id"] ??= (Database::one('SELECT * FROM `media` WHERE `id` = ? AND `deleted_at` IS NULL', [$id]) ?: null);
    }
    public static function mediaUrl(?int $id): ?string { $m = self::media($id); return $m ? self::url(Upload::url($m)) : null; }
    public static function fileUrl(?string $path): ?string { return $path ? (preg_match('~^https?://~', $path) ? $path : self::url($path)) : null; }

    public static function serviceUrl(string $slug): string { return self::url('/services/' . $slug); }
    public static function projectUrl(string $slug): string { return self::url('/work/' . $slug); }
    public static function postUrl(string $slug): string { return self::url('/blogs/' . $slug); }
    public static function pageUrl(string $slug): string { return self::url($slug === 'home' ? '/' : ($slug === 'work' ? '/work' : '/' . $slug)); }

    /** a link stored in the CMS (url, or internal reference) → href, or null when the target isn't public */
    public static function href(array $l): ?string
    {
        $type = $l['link_type'] ?? 'url'; $id = (int)($l['ref_id'] ?? 0);
        if ($type === 'url') return self::fixUrl((string)($l['url'] ?? ''));
        $map = ['page' => ['pages', 'pageUrl'], 'service' => ['services', 'serviceUrl'], 'project' => ['projects', 'projectUrl'], 'post' => ['blog_posts', 'postUrl']];
        if ($type === 'service_category') { $s = Database::value("SELECT `slug` FROM `service_categories` WHERE `id` = ? AND `status` = 'published' AND `deleted_at` IS NULL", [$id]); return $s ? self::url('/services/category/' . $s) : null; }
        if (!isset($map[$type])) return null;
        [$t, $fn] = $map[$type];
        $s = Database::value("SELECT `slug` FROM `$t` WHERE `id` = ? AND `status` = 'published' AND `deleted_at` IS NULL", [$id]);
        return $s ? self::$fn((string)$s) : null;
    }
    /** CMS free-text link → safe href (old single-page links are mapped to the new pages) */
    public static function fixUrl(string $u): ?string
    {
        $u = trim($u); if ($u === '') return null;
        if (preg_match('~^(https?://|mailto:|tel:)~i', $u)) return $u;
        if (preg_match('~^(javascript|data|vbscript):~i', $u)) return null;
        $legacy = ['index.html' => '/', 'index.html#top' => '/', 'work.html' => '/work', 'index.html#about' => '/about-us', 'index.html#services' => '/services', 'index.html#why' => '/why-choose-us',
                   'index.html#process' => '/our-process', 'index.html#contact' => '/contact-us', '#about' => '/about-us', '#services' => '/services', '#why' => '/why-choose-us', '#process' => '/our-process'];
        if (isset($legacy[$u])) return self::url($legacy[$u]);
        if ($u[0] === '#') return self::$path === '/' ? $u : self::url('/contact-us') . ($u === '#contact' ? '#enquiry' : '');
        return self::url($u[0] === '/' ? $u : '/' . $u);
    }
    public static function isCurrent(?string $href): bool
    {
        if (!$href || $href[0] === '#' || preg_match('~^(https?|mailto|tel):~', $href)) return false;
        $p = '/' . trim(substr((string)parse_url($href, PHP_URL_PATH), strlen(self::$base)), '/');
        $cur = '/' . trim(self::$path, '/');
        return $p === '/' ? $cur === '/' : ($cur === $p || str_starts_with($cur, $p . '/'));
    }

    /* ---------------------------------------------------------------- settings shortcuts */
    public static function s(string $k, string $d = ''): string { $v = Settings::get($k); return $v === null || $v === '' ? $d : (string)$v; }
    public static function wa(string $text = ''): ?string { $n = preg_replace('/\D/', '', self::s('contact.whatsapp')); return $n ? 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '') : null; }
    public static function socials(): array
    {
        $o = [];
        foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'x' => 'X'] as $k => $l) if (($u = self::s("social.$k")) && preg_match('~^https?://~', $u)) $o[$k] = [$l, $u];
        return $o;
    }

    /* ---------------------------------------------------------------- navigation */
    public static function menu(string $location): array
    {
        $mid = Database::value('SELECT `id` FROM `menus` WHERE `location` = ? ORDER BY `id` LIMIT 1', [$location]); if (!$mid) return [];
        $rows = Database::all('SELECT * FROM `menu_items` WHERE `menu_id` = ? AND `is_active` = 1 ORDER BY `sort_order`, `id`', [$mid]);
        $out = [];
        foreach ($rows as $r) if (!$r['parent_id'] && ($h = self::href($r))) {
            $kids = [];
            foreach ($rows as $k) if ((int)$k['parent_id'] === (int)$r['id'] && ($kh = self::href($k))) $kids[] = ['label' => $k['label'], 'href' => $kh, 'target' => $k['target']];
            $out[] = ['label' => $r['label'], 'href' => $h, 'target' => $r['target'], 'children' => $kids, 'mega' => rtrim((string)parse_url($h, PHP_URL_PATH), '/') === self::url('/services') && !$kids];
        }
        return $out;
    }
    /** services grouped by category for the mega menu */
    public static function serviceTree(): array
    {
        return self::$cache['tree'] ??= (function () {
            $cats = Database::all("SELECT * FROM `service_categories` WHERE `status` = 'published' AND `deleted_at` IS NULL ORDER BY `sort_order`, `name`");
            $svcs = self::services();
            $tree = [];
            foreach ($cats as $c) { $items = array_values(array_filter($svcs, fn($s) => (int)$s['category_id'] === (int)$c['id'])); if ($items) $tree[] = $c + ['items' => $items]; }
            $loose = array_values(array_filter($svcs, fn($s) => !in_array((int)$s['category_id'], array_map(fn($c) => (int)$c['id'], $cats), true)));
            if ($loose) $tree[] = ['id' => 0, 'name' => 'More services', 'slug' => '', 'items' => $loose];
            return $tree;
        })();
    }
    public static function footer(): array
    {
        $secs = Database::all('SELECT * FROM `footer_sections` WHERE `is_active` = 1 ORDER BY `sort_order`, `id`');
        foreach ($secs as &$s) {
            $s['links'] = [];
            if ($s['type'] === 'links') foreach (Database::all('SELECT * FROM `footer_links` WHERE `section_id` = ? AND `is_active` = 1 ORDER BY `sort_order`, `id`', [$s['id']]) as $l) if ($h = self::href($l)) $s['links'][] = ['label' => $l['label'], 'href' => $h, 'target' => $l['target']];
        }
        return $secs;
    }

    /* ---------------------------------------------------------------- content (published only) */
    private const PUB = "`status` = 'published' AND `deleted_at` IS NULL";
    public static function services(?string $where = null, array $p = []): array
    {
        return Database::all('SELECT * FROM `services` WHERE ' . self::PUB . ($where ? " AND $where" : '') . ' ORDER BY `sort_order`, `title`', $p);
    }
    public static function service(string $slug): ?array { return Database::one('SELECT * FROM `services` WHERE `slug` = ? AND ' . self::PUB, [$slug]) ?: null; }
    public static function items(string $table, string $fk, int $id, string $type): array
    {
        return Database::all("SELECT `title`, `description` FROM `$table` WHERE `$fk` = ? AND `type` = ? ORDER BY `sort_order`, `id`", [$id, $type]);
    }
    public static function related(string $pivot, string $fk, string $other, int $id, string $table, string $order = '`sort_order`'): array
    {
        return Database::all("SELECT t.* FROM `$pivot` x JOIN `$table` t ON t.`id` = x.`$other` WHERE x.`$fk` = ? AND t.`status` = 'published'" . (self::hasSoft($table) ? ' AND t.`deleted_at` IS NULL' : '') . " ORDER BY t.$order", [$id]);
    }
    private static function hasSoft(string $t): bool { return !in_array($t, ['technologies', 'industries', 'tags'], true); }
    public static function projects(?string $where = null, array $p = [], int $limit = 0): array
    {
        return Database::all('SELECT * FROM `projects` WHERE ' . self::PUB . ($where ? " AND $where" : '') . ' ORDER BY `is_featured` DESC, `sort_order`, `id`' . ($limit ? " LIMIT $limit" : ''), $p);
    }
    public static function project(string $slug): ?array { return Database::one('SELECT * FROM `projects` WHERE `slug` = ? AND ' . self::PUB, [$slug]) ?: null; }
    public static function posts(string $where = '1=1', array $p = [], int $limit = 9, int $offset = 0): array
    {
        return Database::all("SELECT b.*, c.`name` AS category, c.`slug` AS category_slug, u.`name` AS author FROM `blog_posts` b LEFT JOIN `blog_categories` c ON c.`id` = b.`category_id` LEFT JOIN `users` u ON u.`id` = b.`author_id`
            WHERE b.`status` = 'published' AND b.`deleted_at` IS NULL AND (b.`published_at` IS NULL OR b.`published_at` <= ?) AND $where ORDER BY COALESCE(b.`published_at`, b.`created_at`) DESC LIMIT $limit OFFSET $offset", array_merge([now()], $p));
    }
    public static function postCount(string $where = '1=1', array $p = []): int
    {
        return (int)Database::value("SELECT COUNT(*) FROM `blog_posts` b WHERE b.`status` = 'published' AND b.`deleted_at` IS NULL AND (b.`published_at` IS NULL OR b.`published_at` <= ?) AND $where", array_merge([now()], $p));
    }
    public static function page(string $slug): ?array { return Database::one('SELECT * FROM `pages` WHERE `slug` = ? AND ' . self::PUB, [$slug]) ?: null; }
    public static function sections(int $pageId): array
    {
        return Database::all('SELECT * FROM `page_sections` WHERE `page_id` = ? AND `is_active` = 1 ORDER BY `sort_order`, `id`', [$pageId]);
    }
    public static function faqsFor(string $type, int $id): array
    {
        return Database::all("SELECT f.* FROM `faq_assignments` a JOIN `faqs` f ON f.`id` = a.`faq_id` WHERE a.`entity_type` = ? AND a.`entity_id` = ? AND f.`status` = 'published' AND f.`deleted_at` IS NULL ORDER BY a.`sort_order`, f.`sort_order`", [$type, $id]);
    }
    public static function faqs(array $ids = []): array
    {
        if ($ids) { $in = implode(',', array_map('intval', $ids)); return Database::all("SELECT * FROM `faqs` WHERE `id` IN ($in) AND " . self::PUB . ' ORDER BY `sort_order`, `id`'); }
        return Database::all('SELECT * FROM `faqs` WHERE ' . self::PUB . ' ORDER BY `sort_order`, `id`');
    }
    /** FAQs not tied to a service, project or post (the /faqs page; item FAQs show on their own pages) */
    public static function generalFaqs(): array
    {
        return Database::all("SELECT f.* FROM `faqs` f WHERE f.`status` = 'published' AND f.`deleted_at` IS NULL AND NOT EXISTS (SELECT 1 FROM `faq_assignments` a WHERE a.`faq_id` = f.`id` AND a.`entity_type` IN ('service', 'project', 'post')) ORDER BY f.`sort_order`, f.`id`");
    }
    public static function testimonials(array $ids = [], int $limit = 6): array
    {
        $w = $ids ? ' AND `id` IN (' . implode(',', array_map('intval', $ids)) . ')' : '';
        return Database::all('SELECT * FROM `testimonials` WHERE ' . self::PUB . $w . ' ORDER BY `sort_order`, `id`' . ($limit ? " LIMIT $limit" : ''));
    }
    public static function team(): array { return Database::all('SELECT * FROM `team_members` WHERE ' . self::PUB . ' ORDER BY `sort_order`, `name`'); }
    public static function techs(): array { return Database::all("SELECT * FROM `technologies` WHERE `status` = 'published' ORDER BY `sort_order`, `name`"); }
    public static function industries(): array { return Database::all("SELECT * FROM `industries` WHERE `status` = 'published' ORDER BY `sort_order`, `name`"); }
    public static function seo(string $type, int $id): array { return Database::one('SELECT * FROM `seo_meta` WHERE `entity_type` = ? AND `entity_id` = ?', [$type, $id]) ?: []; }
    public static function processSteps(): array
    {
        $r = Database::one("SELECT s.`settings` FROM `page_sections` s JOIN `pages` p ON p.`id` = s.`page_id` WHERE p.`slug` = 'home' AND s.`type` = 'process' LIMIT 1");
        return $r ? (json_decode((string)$r['settings'], true)['steps'] ?? []) : [];
    }
    public static function whyItems(): array
    {
        $r = Database::one("SELECT s.`settings` FROM `page_sections` s JOIN `pages` p ON p.`id` = s.`page_id` WHERE p.`slug` = 'home' AND s.`type` = 'why' LIMIT 1");
        return $r ? (json_decode((string)$r['settings'], true)['items'] ?? []) : [];
    }

    public static function orgSchema(): array { return schema_organization(); }

    /** kept for older callers — metadata now lives in app/includes/seo.php */
    public static function meta(array $m): array { return seo_meta($m); }
}
