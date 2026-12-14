<?php
/* ==========================================================
   Page metadata — titles, descriptions, canonical, robots, Open Graph, X cards.
   Uses each item's SEO tab first, then Settings → SEO defaults, then sensible
   defaults generated from the real content. Everything is server-rendered.
   ========================================================== */
use App\Core\Settings;
use App\Services\Site;

const ROBOTS_OPTIONS = ['index, follow', 'index, nofollow', 'noindex, follow', 'noindex, nofollow'];

function seo_clean(?string $s, int $max = 0): string
{
    $s = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string)$s), ENT_QUOTES, 'UTF-8')));
    if ($max && mb_strlen($s) > $max) { $s = mb_substr($s, 0, $max - 1); $s = preg_replace('/\s+\S*$/u', '', $s) . '…'; }
    return $s;
}

/** natural local phrase for a service, only when the business city is set ("Website Development Company in Bhopal") */
function seo_local_title(string $service): string
{
    $city = trim((string)Settings::get('contact.city', '')); if ($city === '') return $service;
    if (preg_match('/\b(Services?|Solutions)$/i', $service)) return "$service in $city";
    if (preg_match('/(Development|Marketing|Automation)$/i', $service)) return "$service Company in $city";
    return "$service in $city";
}

/** self-referencing canonical: preferred domain + path, tracking parameters dropped, page kept */
function seo_canonical(string $path, array $keep = []): string
{
    $q = array_filter(array_intersect_key($_GET, array_flip($keep)), fn($v) => is_scalar($v) && $v !== '' && $v !== '1');
    return Site::abs($path) . ($q ? '?' . http_build_query($q) : '');
}

/**
 * $m: title, description, path, image (abs), type (og), robots, seo (seo_meta row), crumbs, page_type,
 *     nodes (extra schema nodes), image_node, published, modified, keep (query params that change content)
 */
function seo_meta(array $m): array
{
    $seo = $m['seo'] ?? []; $name = Site::s('site.name', 'CoreCreationTech');
    $base = trim((string)($m['title'] ?? ''));
    $title = seo_clean(($seo['meta_title'] ?? '') ?: ($base !== '' ? $base . ' | ' . $name : (Site::s('seo.default_title') ?: $name . ' — ' . Site::s('site.tagline'))), 0);
    $descSrc = ($seo['meta_description'] ?? '') ?: (($m['description'] ?? '') ?: Site::s('seo.default_description', Site::s('site.description')));
    $desc = seo_clean($descSrc, 160); $descFull = seo_clean($descSrc, 0);   // meta tag is trimmed to 160; JSON-LD keeps the full text
    $canonical = ($seo['canonical_url'] ?? '') && preg_match('~^https?://~', $seo['canonical_url']) ? $seo['canonical_url'] : seo_canonical($m['path'] ?? Site::$path, $m['keep'] ?? []);
    // social image: item SEO image → project cover / service banner / page banner → site default image
    $img = null;
    if (!empty($seo['og_image_id']) && ($u = Site::mediaUrl((int)$seo['og_image_id']))) $img = abs_media($u);
    $img ??= ($m['image'] ?? null) ?: null;
    $img ??= Site::s('seo.og_image') ? Site::abs(Site::s('seo.og_image')) : Site::abs('assets/robot-poster.jpg');
    $global = str_contains(Site::s('seo.robots'), 'noindex') || is_dev();   // global noindex, or a development copy
    $robots = $global ? 'noindex, nofollow' : (!empty($m['force_robots']) ? $m['force_robots'] : (in_array($seo['robots'] ?? '', ROBOTS_OPTIONS, true) ? $seo['robots'] : (($m['robots'] ?? '') ?: 'index, follow')));
    if (str_starts_with($robots, 'index')) $robots .= ', max-image-preview:large, max-snippet:-1';
    $out = ['title' => $title, 'description' => $desc, 'description_full' => $descFull, 'canonical' => $canonical, 'image' => $img, 'robots' => $robots, 'type' => $m['type'] ?? 'website',
        'og_title' => seo_clean(($seo['og_title'] ?? '') ?: $title), 'og_description' => seo_clean(($seo['og_description'] ?? '') ?: $desc, 200),
        'tw_title' => seo_clean(($seo['twitter_title'] ?? '') ?: (($seo['og_title'] ?? '') ?: $title)), 'tw_description' => seo_clean(($seo['twitter_description'] ?? '') ?: (($seo['og_description'] ?? '') ?: $desc), 200),
        'crumbs' => $m['crumbs'] ?? [], 'published' => $m['published'] ?? null, 'modified' => $m['modified'] ?? null];

    // ---- structured data graph (de-duplicated by @id)
    Schema::add(schema_organization());
    Schema::add(schema_website());
    $pageType = in_array($seo['schema_type'] ?? '', ['WebPage', 'AboutPage', 'ContactPage', 'CollectionPage', 'FAQPage'], true) ? $seo['schema_type'] : ($m['page_type'] ?? 'WebPage');
    Schema::add(schema_webpage($out, $pageType, $m['image_node'] ?? null, $out['published'], $out['modified']));
    Schema::add(breadcrumb_node($out['crumbs'], $canonical, $seo['breadcrumb_title'] ?? null));
    foreach ($m['nodes'] ?? [] as $n) Schema::add($n);
    if (!empty($GLOBALS['__faq_ld'])) Schema::add(schema_faq($GLOBALS['__faq_ld'], $canonical));
    foreach (schema_custom($seo['schema_json'] ?? null) as $n) Schema::add($n);
    return $out;
}

/** <head> tags */
function seo_tags(array $meta): string
{
    $name = Site::s('site.name', 'CoreCreationTech');
    $t = '<title>' . e($meta['title']) . "</title>\n"
       . '  <meta name="description" content="' . e($meta['description']) . "\" />\n"
       . '  <meta name="keywords" content="CoreCreationTech, Core Creation Tech, CoreCreation Tech, Core CreationTech" />' . "\n"
       . '  <meta name="robots" content="' . e($meta['robots']) . "\" />\n"
       . '  <link rel="canonical" href="' . e($meta['canonical']) . "\" />\n"
       . '  <link rel="alternate" hreflang="' . e(Site::s('site.language', 'en-IN')) . '" href="' . e($meta['canonical']) . "\" />\n"
       . '  <meta property="og:type" content="' . e($meta['type']) . '" /><meta property="og:site_name" content="' . e($name) . '" /><meta property="og:locale" content="' . e(str_replace('-', '_', Site::s('site.language', 'en-IN'))) . "\" />\n"
       . '  <meta property="og:url" content="' . e($meta['canonical']) . '" /><meta property="og:title" content="' . e($meta['og_title']) . '" /><meta property="og:description" content="' . e($meta['og_description']) . "\" />\n"
       . '  <meta property="og:image" content="' . e($meta['image']) . '" /><meta property="og:image:alt" content="' . e($meta['og_title']) . "\" />\n"
       . ($meta['published'] && $meta['type'] === 'article' ? '  <meta property="article:published_time" content="' . e(date('c', strtotime($meta['published']))) . '" />' . ($meta['modified'] ? '<meta property="article:modified_time" content="' . e(date('c', strtotime($meta['modified']))) . '" />' : '') . "\n" : '')
       . '  <meta name="twitter:card" content="summary_large_image" /><meta name="twitter:title" content="' . e($meta['tw_title']) . '" /><meta name="twitter:description" content="' . e($meta['tw_description']) . '" /><meta name="twitter:image" content="' . e($meta['image']) . "\" />\n";
    if ($h = Site::s('seo.twitter_handle')) $t .= '  <meta name="twitter:site" content="' . e('@' . ltrim($h, '@')) . "\" />\n";
    if ($g = Site::s('seo.google_verification')) $t .= '  <meta name="google-site-verification" content="' . e($g) . "\" />\n";
    if ($b = Site::s('seo.bing_verification')) $t .= '  <meta name="msvalidate.01" content="' . e($b) . "\" />\n";
    return $t . '  ' . schema_render() . "\n";
}
