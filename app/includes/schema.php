<?php
/* ==========================================================
   Structured data (JSON-LD) — the only place schema is built.
   Everything comes from published content and the business facts entered in
   Settings / Schema Management. No ratings, reviews, hours or addresses are invented,
   and no Person / founder / employee nodes are ever output (the team is presented as a company).
   Output: one <script type="application/ld+json"> with an @graph; nodes are de-duplicated by @id.
   ========================================================== */
use App\Core\{Database, Settings};
use App\Services\Site;

final class Schema
{
    private static array $nodes = [];
    public static function add(?array $node): void
    {
        if (!$node) return;
        $id = $node['@id'] ?? ('_' . md5(json_encode($node)));
        self::$nodes[$id] = isset(self::$nodes[$id]) ? array_replace(self::$nodes[$id], $node) : $node;
    }
    public static function has(string $type): bool { foreach (self::$nodes as $n) if (in_array($type, (array)($n['@type'] ?? []), true)) return true; return false; }
    public static function reset(): void { self::$nodes = []; }
    public static function graph(): array { return array_values(self::$nodes); }
}

function sx(string $k): string { return trim((string)Settings::get($k, '')); }
function schema_enabled(): bool { $v = Settings::get('schema.enabled'); return $v === null || ($v !== false && $v !== '0' && $v !== 0); }
function org_id(): string { return Site::abs('/') . '#organization'; }
function site_id(): string { return Site::abs('/') . '#website'; }
function abs_media(?string $siteUrl): ?string { return $siteUrl ? (preg_match('~^https?://~', $siteUrl) ? $siteUrl : Site::abs(substr($siteUrl, strlen(Site::$base)))) : null; }

/** ImageObject for a media-library item (with real dimensions) */
function image_node(?int $mediaId, ?string $fallbackUrl = null): ?array
{
    $m = $mediaId ? Site::media($mediaId) : null;
    if ($m) return array_filter(['@type' => 'ImageObject', 'url' => abs_media(Site::mediaUrl($mediaId)), 'width' => $m['width'] ? (int)$m['width'] : null, 'height' => $m['height'] ? (int)$m['height'] : null, 'caption' => $m['alt_text'] ?: null]);
    return $fallbackUrl ? ['@type' => 'ImageObject', 'url' => $fallbackUrl] : null;
}

/** opening hours from Settings → Schema, one rule per line: "Mo-Sa 10:00-19:00" (days: Mo Tu We Th Fr Sa Su) */
function schema_hours(string $txt): array
{
    $names = ['mo' => 'Monday', 'tu' => 'Tuesday', 'we' => 'Wednesday', 'th' => 'Thursday', 'fr' => 'Friday', 'sa' => 'Saturday', 'su' => 'Sunday']; $keys = array_keys($names); $out = [];
    foreach (preg_split('/\R|;/', $txt) as $line) {
        if (!preg_match('/^\s*([a-z]{2})(?:\s*-\s*([a-z]{2}))?\s+(\d{1,2}:\d{2})\s*-\s*(\d{1,2}:\d{2})\s*$/i', $line, $m)) continue;
        $a = array_search(strtolower($m[1]), $keys, true); $b = $m[2] !== '' ? array_search(strtolower($m[2]), $keys, true) : $a;
        if ($a === false || $b === false || $b < $a) continue;
        $out[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => array_map(fn($k) => $names[$k], array_slice($keys, $a, $b - $a + 1)), 'opens' => str_pad($m[3], 5, '0', STR_PAD_LEFT), 'closes' => str_pad($m[4], 5, '0', STR_PAD_LEFT)];
    }
    return $out;
}

/** brand name for search (WebSite / Organization name, og:site_name, title suffix):
    Settings → schema.brand_name, else the website name. The visible site keeps using site.name. */
function schema_brand_name(): string { return sx('schema.brand_name') ?: (sx('site.name') ?: 'CoreCreationTech'); }

function schema_brand_aliases(): array
{
    $name = schema_brand_name();
    $raw = sx('schema.alternate_names');
    $list = $raw !== ''
        ? array_map('trim', preg_split('/\s*,\s*|\R+/', $raw))
        : ['Core Creation Tech', 'CoreCreation Tech', 'Core CreationTech'];
    array_unshift($list, sx('site.name'));   // the website name is always the first alternate when the brand name differs
    return array_values(array_unique(array_filter($list, fn($v) => $v !== '' && strcasecmp($v, $name) !== 0)));
}

/** Organization / ProfessionalService / LocalBusiness — only verified facts from Settings (empty settings are left out) */
function schema_organization(): array
{
    $type = in_array(sx('schema.org_type'), ['Organization', 'ProfessionalService', 'LocalBusiness'], true) ? sx('schema.org_type') : 'ProfessionalService';
    $addr = array_filter(['@type' => 'PostalAddress', 'streetAddress' => sx('schema.street'), 'addressLocality' => schema_office_city(), 'addressRegion' => sx('contact.region'), 'postalCode' => sx('schema.postal_code'), 'addressCountry' => sx('contact.country')]);
    $logo = sx('site.logo');
    $lat = sx('schema.latitude'); $lng = sx('schema.longitude');
    $geo = is_numeric($lat) && is_numeric($lng) ? ['@type' => 'GeoCoordinates', 'latitude' => (float)$lat, 'longitude' => (float)$lng] : null;
    $staff = sx('schema.team_size');
    $aliases = schema_brand_aliases();
    $n = ['@type' => $type, '@id' => org_id(), 'name' => schema_brand_name(), 'alternateName' => $aliases ?: null, 'url' => Site::abs('/'),
        'description' => sx('site.description') ?: null, 'legalName' => sx('schema.legal_name') ?: null, 'foundingDate' => sx('schema.founding_date') ?: null,
        'logo' => $logo ? ['@type' => 'ImageObject', 'url' => Site::abs($logo)] : null, 'image' => $logo ? Site::abs($logo) : null,
        'email' => sx('contact.email') ?: null, 'telephone' => sx('contact.phone') ?: null,
        'address' => count($addr) > 1 ? $addr : null, 'geo' => $type !== 'Organization' ? $geo : null, 'areaServed' => schema_area(), 'priceRange' => $type !== 'Organization' ? (sx('schema.price_range') ?: null) : null,
        'hasMap' => sx('contact.map_url') ?: null,
        'numberOfEmployees' => preg_match('/^\d+$/', $staff) ? ['@type' => 'QuantitativeValue', 'value' => (int)$staff] : (preg_match('/^(\d+)\s*-\s*(\d+)$/', $staff, $sm) ? ['@type' => 'QuantitativeValue', 'minValue' => (int)$sm[1], 'maxValue' => (int)$sm[2]] : null)];
    if ($type !== 'Organization' && ($h = schema_hours(sx('schema.opening_hours')))) $n['openingHoursSpecification'] = $h;
    // company profiles only (Settings → Social)
    $same = array_values(array_unique(array_filter(array_map('sx', ['social.instagram', 'social.facebook', 'social.linkedin', 'social.youtube', 'social.x']), fn($u) => preg_match('~^https?://~', $u))));
    if ($same) $n['sameAs'] = $same;
    try { $known = array_values(array_unique(array_column(Site::services(), 'title'))); } catch (\Throwable $e) { $known = []; }
    if ($known) $n['knowsAbout'] = $known;
    if (sx('contact.phone') || sx('contact.email')) $n['contactPoint'] = array_filter(['@type' => 'ContactPoint', 'contactType' => 'customer service', 'telephone' => sx('contact.phone') ?: null, 'email' => sx('contact.email') ?: null, 'areaServed' => sx('contact.country') ?: null]);
    return array_filter($n, fn($v) => $v !== null && $v !== '' && $v !== []);
}

function schema_website(): array
{
    $aliases = schema_brand_aliases();
    return array_filter([
        '@type' => 'WebSite',
        '@id' => site_id(),
        'url' => Site::abs('/'),
        'name' => schema_brand_name(),
        'alternateName' => $aliases ?: null,
        'description' => sx('site.tagline') ?: null,
        'inLanguage' => sx('site.language') ?: 'en-IN',
        'publisher' => ['@id' => org_id()],
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => [
                '@type' => 'EntryPoint',
                'urlTemplate' => Site::abs('/blogs?q={search_term_string}'),
            ],
            'query-input' => 'required name=search_term_string',
        ],
    ], fn($v) => $v !== null && $v !== '');
}

/** WebPage (or AboutPage / ContactPage / CollectionPage / FAQPage) for the current URL */
function schema_webpage(array $meta, string $type = 'WebPage', ?array $image = null, ?string $published = null, ?string $modified = null): array
{
    $allowed = ['WebPage', 'AboutPage', 'ContactPage', 'CollectionPage', 'ItemPage', 'FAQPage', 'SearchResultsPage'];
    $n = ['@type' => in_array($type, $allowed, true) ? $type : 'WebPage', '@id' => $meta['canonical'] . '#webpage', 'url' => $meta['canonical'], 'name' => $meta['title'], 'description' => ($meta['description_full'] ?? '') ?: ($meta['description'] ?: null),
        'isPartOf' => ['@id' => site_id()], 'about' => ['@id' => org_id()], 'inLanguage' => sx('site.language') ?: 'en-IN',
        'primaryImageOfPage' => $image, 'datePublished' => $published ? date('c', strtotime($published)) : null, 'dateModified' => $modified ? date('c', strtotime($modified)) : null];
    if ($meta['crumbs']) $n['breadcrumb'] = ['@id' => $meta['canonical'] . '#breadcrumb'];
    return array_filter($n, fn($v) => $v !== null && $v !== '');
}

/** business cities for schema: Settings → Contact city split into single cities ("Bhopal, Indore" → Bhopal, Indore).
    Structured data only — the visible address line keeps the setting exactly as entered. */
function schema_cities(): array
{
    return array_values(array_unique(array_filter(array_map('trim', preg_split('/\s*(?:,|;|&|\band\b)\s*/i', sx('contact.city'))))));
}

/** physical office city for PostalAddress: Settings → schema.address_locality, else the first business city */
function schema_office_city(): string { return sx('schema.address_locality') ?: (schema_cities()[0] ?? ''); }

/** area served: each business city + the wider area from Settings → Schema (e.g. Bhopal + Indore + India) */
function schema_area(): array|string|null
{
    $cities = schema_cities(); $area = sx('schema.area_served') ?: (sx('contact.country') === 'IN' ? 'India' : sx('contact.country'));
    $list = array_map(fn($c) => ['@type' => 'City', 'name' => $c], $cities);
    if ($area && !in_array(mb_strtolower($area), array_map('mb_strtolower', $cities), true)) $list[] = ['@type' => strcasecmp($area, 'India') === 0 ? 'Country' : 'Place', 'name' => $area];
    return count($list) > 1 ? $list : ($list[0] ?? null);
}

function schema_service(array $s, ?array $cat, string $url, array $features = []): array
{
    $n = ['@type' => 'Service', '@id' => $url . '#service', 'name' => $s['title'], 'serviceType' => $s['title'], 'url' => $url, 'description' => trim(strip_tags((string)($s['short_description'] ?: $s['description']))) ?: null,
        'provider' => ['@id' => org_id()], 'category' => $cat['name'] ?? null, 'areaServed' => schema_area(), 'image' => image_node((int)($s['image_id'] ?: $s['banner_media_id']))];
    if ($features) $n['hasOfferCatalog'] = ['@type' => 'OfferCatalog', 'name' => $s['title'] . ' — what is included', 'itemListElement' => array_map(fn($f) => ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $f['title']]], $features)];
    return array_filter($n, fn($v) => $v !== null && $v !== '');
}

function schema_project(array $p, string $url, array $techs = []): array
{
    return array_filter(['@type' => 'CreativeWork', '@id' => $url . '#project', 'name' => $p['title'], 'url' => $url, 'headline' => $p['subtitle'] ?: null, 'abstract' => $p['summary'] ?: null,
        'creator' => ['@id' => org_id()], 'image' => image_node((int)$p['cover_media_id']), 'keywords' => $techs ? implode(', ', $techs) : null,
        'dateCreated' => $p['completed_on'] ?: null, 'genre' => Database::value('SELECT `name` FROM `project_categories` WHERE `id` = ?', [(int)$p['category_id']]) ?: null], fn($v) => $v !== null && $v !== '');
}

function schema_post(array $b, string $url): array
{
    $pub = $b['published_at'] ?: $b['created_at'];
    $author = ['@id' => org_id()];   // articles are published by the company (no personal names)
    $words = str_word_count(strip_tags((string)$b['content']));
    return array_filter(['@type' => 'BlogPosting', '@id' => $url . '#article', 'headline' => mb_substr($b['title'], 0, 110), 'description' => $b['excerpt'] ?: null, 'url' => $url, 'mainEntityOfPage' => ['@id' => $url . '#webpage'],
        'datePublished' => date('c', strtotime($pub)), 'dateModified' => date('c', strtotime($b['updated_at'] ?: $pub)), 'author' => $author, 'publisher' => ['@id' => org_id()],
        'image' => image_node((int)$b['cover_media_id']), 'articleSection' => $b['category'] ?: null, 'wordCount' => $words ?: null, 'inLanguage' => sx('site.language') ?: 'en-IN'], fn($v) => $v !== null && $v !== '');
}

function schema_faq(array $faqs, string $url): ?array
{
    if (!$faqs) return null;
    $seen = []; $q = [];
    foreach ($faqs as $f) { if (isset($seen[$f['id']])) continue; $seen[$f['id']] = 1; $q[] = ['@type' => 'Question', 'name' => $f['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['answer']]]; }
    return ['@type' => 'FAQPage', '@id' => $url . '#faq', 'mainEntity' => $q];
}

/** VideoObject only when the facts Google requires are real (file + poster + upload date) */
function schema_video(string $name, string $desc, ?array $media, ?string $poster): ?array
{
    if (!$media || !$poster) return null;
    return ['@type' => 'VideoObject', 'name' => $name, 'description' => $desc ?: $name, 'thumbnailUrl' => abs_media($poster), 'contentUrl' => abs_media(Site::mediaUrl((int)$media['id'])), 'uploadDate' => date('c', strtotime($media['created_at']))];
}

/** custom JSON-LD from an item's SEO tab — already validated on save; re-checked here */
function schema_custom(?string $json): array
{
    if (!$json) return [];
    [$ok, $data] = schema_validate_custom($json);
    if (!$ok) return [];
    $list = array_is_list($data) ? $data : (isset($data['@graph']) ? $data['@graph'] : [$data]);
    return array_map(function ($n) { unset($n['@context']); return $n; }, array_filter($list, 'is_array'));
}

/** → [true, decoded] or [false, error message]  (used by the admin SEO tab too) */
function schema_validate_custom(string $json): array
{
    $d = json_decode($json, true);
    if (!is_array($d)) return [false, 'Custom schema must be valid JSON (an object or an array of objects).'];
    $list = array_is_list($d) ? $d : (isset($d['@graph']) && is_array($d['@graph']) ? $d['@graph'] : [$d]);
    $types = [];
    array_walk_recursive($list, function ($v, $k) use (&$types) { if ($k === '@type') $types[] = $v; });
    foreach ($list as $n) if (!is_array($n) || empty($n['@type'])) return [false, 'Every schema object needs an "@type".'];
    foreach (['AggregateRating', 'Review', 'Rating'] as $bad) if (in_array($bad, $types, true)) return [false, "\"$bad\" is not allowed here — ratings and reviews must come from real, visible customer reviews."];
    if (preg_match('~<\s*/?\s*script~i', $json)) return [false, 'Custom schema may not contain script tags.'];
    if (in_array('Person', $types, true)) return [false, '"Person" schema is not used on this site — the business is presented as a company, without personal names.'];
    return [true, $d];
}

/** final graph for the page */
function schema_render(): string
{
    if (!schema_enabled()) return '';
    $g = Schema::graph(); if (!$g) return '';
    return '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@graph' => $g], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
}
