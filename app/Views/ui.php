<?php
/* Public website — shared UI pieces (layout, header, footer, cards, forms). All output escaped with e(). */
use App\Core\Settings;
use App\Services\Site;

function u(string $p = '/'): string { return Site::url($p); }
/** Highlight 20–40% in the theme's accent cyan/blue after HTML escaping. */
function hl_pct(string $escaped): string { return (string)preg_replace('/(20[–-]40%)/u', '<span class="hl-num">$1</span>', $escaped); }
/** <img> with a WebP <source> when a .webp copy exists next to the file, plus width/height to prevent layout shift */
function pic(string $src, string $alt, array $a = []): string
{
    $path = ltrim(substr((string)parse_url($src, PHP_URL_PATH), strlen(Site::$base)), '/');
    $webp = null;
    if ($path !== '' && !str_ends_with($path, '.webp')) foreach ([$path . '.webp', preg_replace('/\.(png|jpe?g)$/i', '.webp', $path)] as $cand) if ($cand !== $path && is_file(CCT_ROOT . '/' . $cand)) { $webp = Site::url($cand); break; }
    $at = ''; foreach ($a + ['loading' => 'lazy', 'decoding' => 'async'] as $k => $v) if ($v !== null && $v !== false) $at .= ' ' . $k . '="' . e((string)$v) . '"';
    $img = '<img src="' . e($src) . '" alt="' . e($alt) . '"' . $at . '>';
    return $webp ? '<picture><source srcset="' . e($webp) . '" type="image/webp">' . $img . '</picture>' : $img;
}
/** media-library image with real dimensions */
function media_pic(?int $id, string $fallbackAlt, array $a = []): string
{
    $m = Site::media($id); if (!$m) return '';
    return pic((string)Site::mediaUrl($id), ($m['alt_text'] ?: $fallbackAlt), $a + ['width' => $m['width'] ?: null, 'height' => $m['height'] ?: null]);
}
function logo_pic(string $setting, string $default, string $alt, bool $eager): string
{
    $file = Site::s($setting, $default);
    $small = ['assets/logo-dark.png' => 'assets/logo-dark-sm.png', 'assets/logo.png' => 'assets/logo-sm.png'][$file] ?? $file;
    return pic(u($small), $alt, ['class' => 'brand-img', 'width' => 600, 'height' => 188, 'loading' => $eager ? 'eager' : 'lazy', 'fetchpriority' => $eager ? 'high' : null]);
}
function arrow(): string { return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>'; }
function arrow_diag(): string { return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17L17 7M10 7h7v7"/></svg>'; }

/** heading split into animated mask lines; last line optionally outlined */
function mask_title(string $t, string $outline = '', int $maxLines = 2): string
{
    $t = trim($t); if ($t === '') return '';
    if (preg_match('/\R/', $t)) {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R+/', $t)), fn($x) => $x !== ''));
    } else {
        $words = preg_split('/\s+/', $t); $n = count($words);
        if ($n < 2 || $maxLines < 2 || ($n === 2 && $outline === '')) $lines = [$t];
        else {
            $best = 1; $bestDiff = PHP_INT_MAX; $total = mb_strlen($t);
            for ($i = 1; $i < $n; $i++) { $d = abs(mb_strlen(implode(' ', array_slice($words, 0, $i))) - $total / 2); if ($d < $bestDiff) { $bestDiff = $d; $best = $i; } }
            $lines = [implode(' ', array_slice($words, 0, $best)), implode(' ', array_slice($words, $best))];
        }
    }
    $out = [];
    foreach ($lines as $i => $l) $out[] = '<span class="mask"><span>' . ($outline && count($lines) > 1 && $i === count($lines) - 1 ? '<span class="' . $outline . '">' . e($l) . '</span>' : e($l)) . '</span></span>';
    return implode(' ', $out);
}

function soc_svg(string $k): string
{
    return match ($k) {
        'instagram' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" class="st"/><circle cx="12" cy="12" r="4" class="st"/><circle cx="17.5" cy="6.5" r="1.2" class="fl"/></svg>',
        'facebook' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path class="fl" d="M14 8.5h2.5V5H14c-2.6 0-4 1.7-4 4.2V11H7.5v3.4H10V22h3.4v-7.6h2.7l.6-3.4h-3.3V9.6c0-.7.3-1.1.6-1.1z"/></svg>',
        'linkedin' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path class="fl" d="M5 9h3v11H5zM6.5 4a1.7 1.7 0 1 1 0 3.4 1.7 1.7 0 0 1 0-3.4zM10 9h2.9v1.5c.4-.8 1.5-1.7 3.1-1.7 3.3 0 3.9 2.1 3.9 4.9V20h-3v-5.5c0-1.3 0-3-1.8-3s-2.1 1.4-2.1 2.9V20h-3z"/></svg>',
        'youtube' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path class="fl" d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2 26 26 0 0 0 2 12a26 26 0 0 0 .4 4.8 2.5 2.5 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8A26 26 0 0 0 22 12a26 26 0 0 0-.4-4.8zM10 15V9l5.2 3z"/></svg>',
        'x' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path class="fl" d="M17.8 3h3.1l-6.8 7.8L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.3-8.3L2 3h6.4l4.4 5.8zm-1.1 16.2h1.7L7.4 4.7H5.6z"/></svg>',
        'whatsapp' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path class="fl" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.6-3.9-4.7-4.1-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.2.3.7 1.2 1.6 2 1.1 1 2 1.3 2.3 1.4.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.3z"/></svg>',
        default => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5" class="st"/><path class="st" d="m4 7 8 6 8-6"/></svg>',
    };
}
function socials(string $cls): string
{
    $h = '<div class="socials ' . $cls . '">';
    foreach (Site::socials() as $k => [$l, $url]) $h .= '<a class="soc" href="' . e($url) . '" target="_blank" rel="noopener" aria-label="' . e($l) . '">' . soc_svg($k) . '</a>';
    if ($w = Site::wa()) $h .= '<a class="soc" href="' . e($w) . '" target="_blank" rel="noopener" aria-label="WhatsApp">' . soc_svg('whatsapp') . '</a>';
    if ($m = Site::s('contact.email')) $h .= '<a class="soc" href="mailto:' . e($m) . '" aria-label="Email ' . e($m) . '">' . soc_svg('mail') . '</a>';
    return $h . '</div>';
}
function phone_fmt(string $p): string { $d = preg_replace('/\D/', '', $p); return strlen($d) === 12 && str_starts_with($d, '91') ? '+91 ' . substr($d, 2, 5) . ' ' . substr($d, 7) : $p; }

/* ===================================================================== layout */
function site_head(array $meta, string $bodyClass = '', bool $home = false): void
{
    $name = Site::s('site.name', 'CoreCreationTech'); $logo = Site::s('site.logo', 'assets/logo-dark.png'); $fav = Site::s('site.favicon', 'assets/favicon.png');
    $favUrl = preg_match('~^https?://~i', $fav) ? $fav : Site::asset($fav);
    ?><!DOCTYPE html>
<html lang="<?= e(Site::s('site.language', 'en-IN')) ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <?= seo_tags($meta) ?>
  <script><?= CCT_INLINE_JS ?></script>
  <noscript><style>.preloader{display:none}</style></noscript>
  <link rel="icon" type="image/png" href="<?= e($favUrl) ?>" /><link rel="apple-touch-icon" href="<?= e($favUrl) ?>" />
  <?php if ($home): ?><link rel="preload" href="<?= e(u('assets/robot-poster.jpg')) ?>" as="image" /><?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com" /><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet" />
  <?php if ($home): ?><link rel="stylesheet" href="<?= e(Site::asset('src/robot-banner.css')) ?>" /><?php endif; ?>
  <link rel="stylesheet" href="<?= e(Site::asset('style.css')) ?>" />
  <link rel="stylesheet" href="<?= e(Site::asset('src/pages.css')) ?>" />
</head>
<body class="<?= e(trim(($home ? '' : 'subpage ') . $bodyClass)) ?>" data-base="<?= e(Site::$base) ?>">
<a class="skip-link" href="#top">Skip to content</a>
<?php if ($home): ?>
  <div class="preloader" id="preloader" aria-hidden="true"><div class="pl-cols"><span></span><span></span><span></span><span></span><span></span></div>
    <div class="pl-center"><div class="pl-stripes"><i></i><i></i><i></i></div><img class="pl-brand" src="<?= e(u('assets/logo.png')) ?>" alt="" width="1420" height="444" /></div>
    <div class="pl-count"><span id="plCount">0</span>%</div></div>
<?php endif;
    site_header($logo, $name);
    echo '<main id="top">';
}

function nav_link(array $i, string $cls = ''): string
{
    $cur = Site::isCurrent($i['href']);
    return '<a href="' . e($i['href']) . '"' . ($i['target'] === '_blank' ? ' target="_blank" rel="noopener"' : '') . ($cur ? ' aria-current="page"' : '') . ' class="' . trim($cls . ($cur ? ' is-current' : '')) . '"><span class="mm-mask"><span>' . e($i['label']) . '</span></span>' . arrow() . '</a>';
}

function site_header(string $logo, string $name): void
{
    $menu = Site::menu('header'); $email = Site::s('contact.email'); $phone = Site::s('contact.phone');
    $cta = ['label' => Site::s('header.cta_label', 'Get a Quote'), 'href' => Site::fixUrl(Site::s('header.cta_url', '/contact-us')) ?? u('/contact-us')];
    ?>
  <header class="site-header" id="nav">
    <div class="topbar"><div class="topbar-in">
      <div class="tb-left">
        <?php if ($email): ?><a href="mailto:<?= e($email) ?>"><?= soc_svg('mail') ?><span><?= e($email) ?></span></a><?php endif; ?>
        <?php if ($phone): ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $phone)) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="st" d="M5 4h3.5l1.5 4-2 1.5a11 11 0 0 0 6.5 6.5l1.5-2 4 1.5V19a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg><span><?= e(phone_fmt($phone)) ?></span></a><?php endif; ?>
      </div>
      <div class="tb-right"><span class="tb-label">Follow us</span><?= socials('socials-sm') ?></div>
    </div></div>
    <div class="nav"><div class="nav-in">
      <a href="<?= e(u('/')) ?>" class="brand" aria-label="<?= e($name) ?> home"><?= logo_pic('site.logo', 'assets/logo-dark.png', $name, true) ?></a>
      <nav class="nav-links" aria-label="Primary">
        <?php foreach ($menu as $i => $item):
            if (!$item['children'] && !$item['mega']) { echo nav_link($item); continue; }
            $id = 'dd-' . $i; ?>
          <div class="nav-dd<?= $item['mega'] ? ' is-mega' : '' ?>" data-dd>
            <?= str_replace('<a ', '<a aria-haspopup="true" aria-expanded="false" aria-controls="' . $id . '" data-dd-trigger ', nav_link($item)) ?>
            <div class="dd-panel" id="<?= $id ?>" role="region" aria-label="<?= e($item['label']) ?>">
              <?php if ($item['mega']): ?>
                <div class="mega">
                  <?php foreach (Site::serviceTree() as $cat): ?>
                    <div class="mega-col"><p class="mega-h"><?= $cat['slug'] ? '<a href="' . e(u('/services/category/' . $cat['slug'])) . '">' . e($cat['name']) . '</a>' : e($cat['name']) ?></p>
                      <?php foreach ($cat['items'] as $s): ?><a class="mega-item" href="<?= e(Site::serviceUrl($s['slug'])) ?>"><span class="mega-ico"><?= icon_svg((string)$s['icon']) ?></span><b><?= e($s['title']) ?></b></a><?php endforeach; ?>
                    </div>
                  <?php endforeach; ?>
                  <div class="mega-foot"><a href="<?= e($item['href']) ?>" class="btn btn-dark btn-sm"><span>All services</span><?= arrow() ?></a></div>
                </div>
              <?php else: foreach ($item['children'] as $c): ?><a class="dd-item" href="<?= e($c['href']) ?>"<?= $c['target'] === '_blank' ? ' target="_blank" rel="noopener"' : '' ?>><?= e($c['label']) ?></a><?php endforeach; endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </nav>
      <div class="nav-actions">
        <a href="<?= e($cta['href']) ?>" class="btn btn-dark btn-sm magnetic nav-cta"><span><?= e($cta['label']) ?></span><?= arrow() ?></a>
        <button class="burger" id="burger" aria-label="Open menu" aria-expanded="false" aria-controls="mobileMenu"><span class="burger-txt"><span>Menu</span><span>Close</span></span><span class="burger-ico"><i></i><i></i></span></button>
      </div>
    </div></div>
  </header>
  <div class="mobile-menu" id="mobileMenu" hidden>
    <nav aria-label="Mobile">
      <?php foreach ($menu as $i => $item): ?>
        <?php if (!$item['children'] && !$item['mega']) { echo nav_link($item); continue; } ?>
        <div class="mm-group"><div class="mm-row"><?= nav_link($item) ?><button type="button" class="mm-toggle" aria-expanded="false" aria-controls="mm-<?= $i ?>" aria-label="Show <?= e($item['label']) ?> links"><span></span></button></div>
          <div class="mm-sub" id="mm-<?= $i ?>" hidden><?php
            if ($item['mega']) foreach (Site::serviceTree() as $cat) foreach ($cat['items'] as $s) echo '<a href="' . e(Site::serviceUrl($s['slug'])) . '">' . e($s['title']) . '</a>';
            else foreach ($item['children'] as $c) echo '<a href="' . e($c['href']) . '">' . e($c['label']) . '</a>'; ?></div></div>
      <?php endforeach; ?>
    </nav>
    <div class="mm-foot">
      <a href="<?= e($cta['href']) ?>" class="btn btn-light"><?= e($cta['label']) ?></a>
      <?php if ($email): ?><a class="mm-mail" href="mailto:<?= e($email) ?>"><?= e($email) ?></a><?php endif; ?>
      <?= socials('socials-light') ?>
    </div>
  </div>
<?php }

function site_foot(bool $home = false, array $extraJs = []): void
{
    $name = Site::s('site.name', 'CoreCreationTech'); $logo = Site::s('site.logo_footer', 'assets/logo.png');
    $country = in_array(Site::s('contact.country'), ['IN', ''], true) ? 'India' : Site::s('contact.country');
    $cityLine = trim(implode(', ', array_filter([Site::s('contact.city'), Site::s('contact.region'), Site::s('contact.city') || Site::s('contact.region') ? $country : ''])));
    $addr = trim((string)Site::s('contact.address'));
    $loc = ($addr !== '' && mb_strtolower($addr) !== mb_strtolower($cityLine)) ? $addr : $cityLine;
    $copy = str_replace('{year}', date('Y'), Site::s('footer.copyright', '© {year} ' . $name . '. All rights reserved.'));
    $legal = array_filter([Site::page('privacy-policy') ? ['Privacy Policy', u('/privacy-policy')] : null, Site::page('terms-and-conditions') ? ['Terms & Conditions', u('/terms-and-conditions')] : null]);
    $cols = Site::footer();
    $pin = '<svg viewBox="0 0 24 24" aria-hidden="true"><path class="st" d="M12 21s-6-5.2-6-10a6 6 0 1 1 12 0c0 4.8-6 10-6 10z"/><circle class="st" cx="12" cy="11" r="2.2"/></svg>';
    ?>
</main>
  <footer class="footer">
    <div class="wrap">
      <div class="foot-top" style="--foot-cols: <?= max(1, count($cols)) ?>">
        <div class="foot-brand">
          <a href="<?= e(u('/')) ?>" class="brand brand-foot" aria-label="<?= e($name) ?> home"><?= logo_pic('site.logo_footer', 'assets/logo.png', $name, false) ?></a>
          <?php if ($d = Site::s('footer.description')): ?><p class="foot-desc"><?= e($d) ?></p><?php endif; ?>
          <?= socials('socials-light foot-socials') ?>
        </div>
        <?php foreach ($cols as $col): ?>
          <div class="foot-col foot-col-<?= e($col['type']) ?>"><p class="eyebrow light"><?= e($col['title']) ?></p>
          <?php if ($col['type'] === 'links') foreach ($col['links'] as $l) echo '<a href="' . e($l['href']) . '"' . ($l['target'] === '_blank' ? ' target="_blank" rel="noopener"' : '') . '>' . e($l['label']) . '</a>';
          elseif ($col['type'] === 'text') echo '<p class="foot-text">' . nl2br(e((string)$col['content'])) . '</p>';
          elseif ($col['type'] === 'contact') {
              echo '<ul class="foot-contact">';
              $phone = Site::s('contact.phone', Site::s('contact.whatsapp'));
              if (($w = Site::wa()) && $phone !== '') echo '<li><a href="' . e($w) . '" target="_blank" rel="noopener" aria-label="WhatsApp ' . e(phone_fmt($phone)) . '"><span class="fc-ico">' . soc_svg('whatsapp') . '</span><span class="fc-txt fc-phone">' . e(phone_fmt($phone)) . '</span></a></li>';
              elseif ($phone !== '') echo '<li><a href="tel:' . e(preg_replace('/[^\d+]/', '', $phone)) . '" aria-label="Call ' . e(phone_fmt($phone)) . '"><span class="fc-ico"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="st" d="M5 4h3.5l1.5 4-2 1.5a11 11 0 0 0 6.5 6.5l1.5-2 4 1.5V19a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg></span><span class="fc-txt fc-phone">' . e(phone_fmt($phone)) . '</span></a></li>';
              if ($m = Site::s('contact.email')) echo '<li><a href="mailto:' . e($m) . '" aria-label="Email ' . e($m) . '"><span class="fc-ico">' . soc_svg('mail') . '</span><span class="fc-txt fc-mail">' . e($m) . '</span></a></li>';
              if ($loc !== '') echo '<li><span class="fc-row"><span class="fc-ico">' . $pin . '</span><span class="fc-txt">' . e($loc) . '</span></span></li>';
              if ($h = Site::s('contact.hours')) echo '<li><span class="fc-row"><span class="fc-ico"><svg viewBox="0 0 24 24" aria-hidden="true"><circle class="st" cx="12" cy="12" r="9"/><path class="st" d="M12 7v5l3 2"/></svg></span><span class="fc-txt">' . e($h) . '</span></span></li>';
              echo '</ul><a class="btn btn-light btn-sm foot-cta" href="' . e(u('/contact-us') . '#enquiry') . '"><span>Start a Project</span>' . arrow() . '</a>';
          } else foreach (Site::socials() as $k => [$l, $url]) echo '<a href="' . e($url) . '" target="_blank" rel="noopener">' . e($l) . '</a>'; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="foot-big" aria-hidden="true"><?= e($name) ?></div>
      <div class="foot-bottom">
        <span><?= e($copy) ?></span>
        <span class="foot-legal"><?php foreach ($legal as [$l, $h]) echo '<a href="' . e($h) . '">' . e($l) . '</a>'; ?><a href="#top">Back to top ↑</a></span>
      </div>
    </div>
  </footer>
  <?php if ($w = Site::wa('Hi ' . $name . ', I\'d like to discuss a project.')): ?>
  <a class="wa-float" href="<?= e($w) ?>" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp"><?= str_replace(' class="fl"', '', soc_svg('whatsapp')) ?></a>
  <?php endif; ?>
  <?php if ($home): ?><script src="<?= e(Site::asset('src/robot-banner.js')) ?>" defer></script><?php endif; ?>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" defer></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js" defer></script>
  <script src="<?= e(Site::asset('script.js')) ?>" defer></script>
  <script src="<?= e(Site::asset('src/site.js')) ?>" defer></script>
</body>
</html>
<?php }

/* ===================================================================== components */
/** page hero used by every inner page */
function page_hero(string $eyebrow, string $h1, string $intro, array $crumbs, string $side = '', ?string $img = null): void
{ ?>
  <section class="section page-hero">
    <div class="wrap">
      <?= crumbs($crumbs) ?>
      <div class="sec-head">
        <div><?php if ($eyebrow): ?><p class="eyebrow reveal-up"><?= e($eyebrow) ?></p><?php endif; ?><h1 class="h-lg"><?= mask_title($h1, 'outline-dark') ?></h1></div>
        <?php if ($intro || $side): ?><div class="sec-head-side reveal-up"><?= $intro ? '<p>' . e($intro) . '</p>' : '' ?><?= $side ?></div><?php endif; ?>
      </div>
      <?php if ($img): ?><div class="page-hero-media reveal-up"><?= pic($img, '', ['loading' => 'eager', 'fetchpriority' => 'high']) ?></div><?php endif; ?>
    </div>
  </section>
<?php }

function sec_head(?string $eyebrow, ?string $title, ?string $intro = null, string $side = '', string $tag = 'h2'): string
{
    if (!$eyebrow && !$title && !$intro && !$side) return '';
    return '<div class="sec-head"><div>' . ($eyebrow ? '<p class="eyebrow reveal-up">' . e($eyebrow) . '</p>' : '') . ($title ? "<$tag class=\"h-lg\">" . mask_title($title) . "</$tag>" : '') . '</div>'
        . ($intro || $side ? '<div class="sec-head-side reveal-up">' . ($intro ? '<p>' . e($intro) . '</p>' : '') . $side . '</div>' : '') . '</div>';
}

function svc_card(array $s, int $i = 0): string
{
    $tags = array_column(Site::items('service_items', 'service_id', (int)$s['id'], 'tag'), 'title');
    return '<article class="svc card-hover reveal-card"><a class="svc-link" href="' . e(Site::serviceUrl($s['slug'])) . '" aria-label="' . e($s['title']) . '"></a><span class="card-circle"></span><div class="svc-icon">' . icon_svg((string)$s['icon']) . '</div>'
        . '<h3>' . e($s['title']) . '</h3>' . ($s['short_description'] ? '<p>' . e($s['short_description']) . '</p>' : '')
        . ($tags ? '<ul class="chips">' . implode('', array_map(fn($t) => '<li>' . e($t) . '</li>', array_slice($tags, 0, 4))) . '</ul>' : '') . '<span class="svc-more">Learn more ' . arrow() . '</span></article>';
}

function proj_card(array $p, bool $link = true): string
{
    $themes = ['m-engage', 'm-ekara', 'm-erp', 'm-health', 'm-store', 'm-shadi'];
    $theme = $themes[((int)($p['id'] ?? 0)) % count($themes)];
    $hasCover = !empty($p['cover_media_id']) && Site::media((int)$p['cover_media_id']);
    $media = $hasCover
        ? '<div class="mock proj-shot ' . $theme . ' parallax"><div class="proj-win"><div class="m-bar"><i></i><i></i><i></i></div><div class="proj-frame">' . media_pic((int)$p['cover_media_id'], $p['title'], ['class' => 'proj-img']) . '</div></div></div>'
        : ($p['mock_html'] ?: '<div class="mock parallax"></div>');
    $inner = '<div class="proj-media' . ($hasCover ? ' has-shot' : '') . '">' . $media . '<span class="proj-shade" aria-hidden="true"></span><span class="proj-circle" aria-hidden="true"></span><div class="proj-card-info"><div class="pi-top">'
        . ($p['subtitle'] ? '<span class="pi-sub">' . e($p['subtitle']) . '</span>' : '') . '<h3>' . e($p['title']) . '</h3></div><div class="view-wrap" aria-hidden="true"><span class="view">View</span></div></div></div>';
    return '<article class="proj">' . ($link ? '<a class="proj-link" href="' . e(Site::projectUrl($p['slug'])) . '" aria-label="View case study: ' . e($p['title']) . '">' . $inner . '</a>' : $inner) . '</article>';
}

function post_card(array $b): string
{
    $img = Site::mediaUrl((int)$b['cover_media_id']);
    $desc = $b['excerpt'] ? (str_len($b['excerpt']) > 155 ? preg_replace('/\s+\S*$/u', '', str_cut($b['excerpt'], 150)) . '…' : $b['excerpt']) : '';
    return '<article class="post-card reveal-card' . ($img ? '' : ' no-media') . '">'
        . '<a class="pc-link" href="' . e(Site::postUrl($b['slug'])) . '">'
        . ($img ? '<div class="pc-media">' . media_pic((int)$b['cover_media_id'], $b['title']) . '</div>' : '')
        . '<div class="pc-body">'
        . ($b['category'] ? '<span class="pc-cat">' . e($b['category']) . '</span>' : '')
        . '<h3>' . e($b['title']) . '</h3>'
        . ($desc !== '' ? '<p class="pc-desc">' . e($desc) . '</p>' : '')
        . '<span class="pc-more"><span>Read More</span>' . arrow_diag() . '</span>'
        . '</div></a></article>';
}

function faq_list(array $faqs, string $title = 'Questions, answered.', string $eyebrow = 'FAQs', bool $withSchema = true, ?string $intro = null, bool $compact = false): string
{
    if (!$faqs) return '';
    if ($compact) {
        $h = '<section class="section faq-sec faq-compact" id="faqs"><div class="wrap">'
            . ($eyebrow !== '' ? '<p class="eyebrow reveal-up">' . e($eyebrow) . '</p>' : '')
            . ($title !== '' ? '<h2 class="h-md post-faq-title reveal-up">' . e($title) . '</h2>' : '')
            . '<div class="faq-list">';
        foreach ($faqs as $f) $h .= '<details class="faq reveal-up"><summary><span>' . e($f['question']) . '</span><i aria-hidden="true"></i></summary><div class="faq-a">' . hl_pct(nl2br(e($f['answer']))) . '</div></details>';
        $h .= '</div></div></section>';
        if ($withSchema) $GLOBALS['__faq_ld'] = array_merge($GLOBALS['__faq_ld'] ?? [], $faqs);
        return $h;
    }
    $intro ??= Site::s('faq.home_intro', 'Straight answers about pricing, timelines, ownership and post-launch support. Still unsure about something?');
    $side = '<div class="hero-ctas"><a href="' . e(u('/contact-us')) . '#enquiry" class="btn btn-dark btn-sm magnetic"><span>Ask a question</span>' . arrow() . '</a>'
        . (($w = Site::wa('Hi, I have a question about starting a project.')) ? '<a href="' . e($w) . '" class="btn btn-line btn-sm" target="_blank" rel="noopener"><span>WhatsApp us</span></a>' : '') . '</div>';
    $head = ($eyebrow !== '' || $title !== '') ? sec_head($eyebrow, $title, $intro, $side) : '';
    $h = '<section class="section faq-sec" id="faqs"><div class="wrap faq-wrap' . ($head === '' ? ' faq-wrap-single' : '') . '">' . $head . '<div class="faq-list">';
    foreach ($faqs as $f) $h .= '<details class="faq reveal-up"><summary><span>' . e($f['question']) . '</span><i aria-hidden="true"></i></summary><div class="faq-a">' . hl_pct(nl2br(e($f['answer']))) . '</div></details>';
    $h .= '</div></div></section>';
    if ($withSchema) $GLOBALS['__faq_ld'] = array_merge($GLOBALS['__faq_ld'] ?? [], $faqs);
    return $h;
}

function cta_band(string $eyebrow = 'Next could be yours', string $title = 'Have a project in mind?', string $text = 'Free consultation, clear quote, engineer-direct pricing.', array $btn = []): string
{
    $btn = $btn ?: ['label' => 'Start Your Project', 'href' => u('/contact-us') . '#enquiry'];
    return '<section class="section page-cta"><div class="wrap"><div class="cta-band reveal-up"><div>' . ($eyebrow ? '<p class="eyebrow">' . e($eyebrow) . '</p>' : '') . '<h2>' . e($title) . '</h2>' . ($text ? '<p>' . e($text) . '</p>' : '') . '</div>'
        . '<a href="' . e($btn['href']) . '" class="btn btn-light magnetic"><span>' . e($btn['label']) . '</span>' . arrow() . '</a></div></div></section>';
}
function cta_from(?string $json): string
{
    $c = json_decode((string)$json, true); if (!$c || empty($c['label'])) return cta_band();
    return cta_band('', $c['heading'] ?? 'Ready to start?', $c['text'] ?? '', ['label' => $c['label'], 'href' => Site::fixUrl($c['url'] ?? '/contact-us') ?? u('/contact-us')]);
}

/** contact section with the 3-step enquiry form (same markup the existing script.js drives) */
function contact_section(array $o = []): string
{
    $svcs = Site::services(); $pre = $o['service'] ?? null; $email = Site::s('contact.email'); $wa = Site::wa();
    $title = $o['title'] ?? "Let's build something bold."; $eyebrow = $o['eyebrow'] ?? 'Start a Project';
    $pill = fn($v, $label, $checked = false, $extra = '') => '<label><input type="checkbox" name="services" value="' . e($v) . '"' . ($checked ? ' checked' : '') . $extra . ' /><span>' . e($label) . '</span></label>';
    ob_start(); ?>
    <section class="section contact" id="contact">
      <div class="wrap">
        <?php if (!empty($o['compact'])): ?><h2 class="sr-only"><?= e($eyebrow) ?></h2><?php endif; ?>
        <?php if (empty($o['compact'])): ?>
        <div class="contact-head">
          <div><p class="eyebrow reveal-up"><?= e($eyebrow) ?></p><h2 class="h-xl"><?= mask_title($title, 'outline-dark') ?></h2></div>
          <div class="contact-head-side reveal-up"><p><?= e($o['intro'] ?? 'Three quick steps. Your enquiry lands straight in our inbox and our team gets back to you shortly.') ?></p><span class="live"><i></i>We reply within 24 hours</span></div>
        </div>
        <?php endif; ?>
        <div class="contact-grid">
          <aside class="contact-side reveal-up">
            <div class="c-offer"><span class="offer-badge"><i></i>100% Free Consultation</span>
              <h3>Want to take your business online or go fully digital?</h3>
              <p>Talk to our engineers before you spend a rupee. We'll understand your business, suggest the right website, app or marketing plan, and give you a clear budget — completely free.</p>
              <ul class="offer-points"><li>No obligation</li><li>Clear plan &amp; budget</li><li>Talk directly to engineers</li></ul></div>
            <?php if ($wa): ?><a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="c-card c-wa"><span class="c-ico"><?= soc_svg('whatsapp') ?></span><span class="c-txt"><small>Chat on WhatsApp</small><?= e(phone_fmt(Site::s('contact.phone', Site::s('contact.whatsapp')))) ?></span><span class="c-arr">→</span></a><?php endif; ?>
            <?php if ($email): ?><a href="mailto:<?= e($email) ?>" class="c-card c-mail"><span class="c-ico"><?= soc_svg('mail') ?></span><span class="c-txt"><small>Email us</small><?= e($email) ?></span><span class="c-arr">→</span></a><?php endif; ?>
            <?php if ($ig = Site::socials()['instagram'] ?? null): ?><a href="<?= e($ig[1]) ?>" target="_blank" rel="noopener" class="c-card c-ig"><span class="c-ico"><?= soc_svg('instagram') ?></span><span class="c-txt"><small>Follow us</small>@<?= e(trim((string)parse_url($ig[1], PHP_URL_PATH), '/')) ?></span><span class="c-arr">→</span></a><?php endif; ?>
            <?php if ($fb = Site::socials()['facebook'] ?? null): $fbPath = trim((string)parse_url($fb[1], PHP_URL_PATH), '/'); $fbLabel = ($fbPath && !str_starts_with($fbPath, 'share/') && !str_starts_with($fbPath, 'profile.php')) ? $fbPath : Site::s('site.name', 'CoreCreationTech'); ?><a href="<?= e($fb[1]) ?>" target="_blank" rel="noopener" class="c-card c-fb"><span class="c-ico"><?= soc_svg('facebook') ?></span><span class="c-txt"><small>Facebook</small><?= e($fbLabel) ?></span><span class="c-arr">→</span></a><?php endif; ?>
          </aside>
          <div class="form-card reveal-up" id="enquiry-card">
            <ol class="fsteps" aria-label="Form progress"><li class="is-current" data-goto="1"><span class="fs-n">1</span><span class="fs-l">About you</span></li><li data-goto="2"><span class="fs-n">2</span><span class="fs-l">Project</span></li><li data-goto="3"><span class="fs-n">3</span><span class="fs-l">Budget</span></li></ol>
            <div class="fbar"><i id="fbar"></i></div>
            <form id="enquiry" action="<?= e(u('/send.php')) ?>" method="post" novalidate>
              <fieldset class="fstep is-active" data-step="1"><legend class="fstep-title">Who are we talking to?</legend>
                <div class="field" data-field="name"><label for="f-name">Full Name <b>*</b></label><input id="f-name" type="text" name="name" autocomplete="name" placeholder="Your name" maxlength="60" required aria-describedby="e-name" /><em class="err" id="e-name" role="alert"></em></div>
                <div class="field" data-field="business"><label for="f-business">Business / Brand Name <small>(optional)</small></label><input id="f-business" type="text" name="business" autocomplete="organization" placeholder="Company or brand" maxlength="80" aria-describedby="e-business" /><em class="err" id="e-business" role="alert"></em></div>
                <div class="field" data-field="email"><label for="f-email">Email Address <b>*</b></label><input id="f-email" type="email" name="email" autocomplete="email" placeholder="you@company.com" maxlength="190" required aria-describedby="e-email" /><em class="err" id="e-email" role="alert"></em></div>
                <div class="field" data-field="phone"><label for="f-phone">Phone / WhatsApp Number <b>*</b></label><div class="phone"><span>+91</span><input id="f-phone" type="tel" name="phone" inputmode="numeric" autocomplete="tel-national" placeholder="98765 43210" required aria-describedby="e-phone" /></div><em class="err" id="e-phone" role="alert"></em></div>
                <div class="fnav"><span></span><button type="button" class="btn btn-dark fnext"><span>Next: Project</span><?= arrow() ?></button></div>
              </fieldset>
              <fieldset class="fstep" data-step="2" hidden><legend class="fstep-title">What do you need?</legend>
                <div class="field" data-field="services" role="group" aria-labelledby="l-svc" aria-describedby="e-services">
                  <span class="flabel" id="l-svc">Service Needed <b>*</b> <small>(pick one or more)</small></span>
                  <div class="pills"><?php foreach ($svcs as $s) echo $pill($s['title'], $s['title'], $pre && (int)$pre['id'] === (int)$s['id']); echo $pill('Custom', '+ Custom', false, ' data-reveal="svcCustom"'); ?></div>
                  <em class="err" id="e-services" role="alert"></em>
                  <div class="reveal-field" id="svcCustom" hidden><div class="field" data-field="serviceCustom"><label for="f-svc">Describe your custom requirement <b>*</b></label><input id="f-svc" type="text" name="serviceCustom" placeholder="e.g. Hotel booking system, Chrome extension, Tally integration" maxlength="120" aria-describedby="e-svc" /><em class="err" id="e-svc" role="alert"></em></div></div>
                </div>
                <div class="fnav"><button type="button" class="btn btn-line fback"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg><span>Back</span></button><button type="button" class="btn btn-dark fnext"><span>Next: Budget</span><?= arrow() ?></button></div>
              </fieldset>
              <fieldset class="fstep" data-step="3" hidden><legend class="fstep-title">Budget &amp; details</legend>
                <div class="field" data-field="budget" role="radiogroup" aria-labelledby="l-bud" aria-describedby="e-budget"><span class="flabel" id="l-bud">Estimated Budget <b>*</b></span>
                  <div class="pills"><?php foreach (['₹15k–₹30k', '₹30k–₹75k', '₹75k+'] as $b) echo '<label><input type="radio" name="budget" value="' . e($b) . '" /><span>' . e($b) . '</span></label>'; ?><label><input type="radio" name="budget" value="Custom" data-reveal="budgetCustom" /><span>Custom</span></label></div>
                  <em class="err" id="e-budget" role="alert"></em>
                  <div class="reveal-field" id="budgetCustom" hidden><div class="field" data-field="budgetCustom"><label for="f-budget">Your budget <b>*</b></label><input id="f-budget" type="text" name="budgetCustom" placeholder="e.g. ₹1.5 lakh, or ₹20k per month" maxlength="60" aria-describedby="e-bud" /><em class="err" id="e-bud" role="alert"></em></div></div>
                </div>
                <div class="field" data-field="brief"><label for="f-brief">Project Brief / Message <small>(optional)</small></label><textarea id="f-brief" name="brief" rows="4" maxlength="1000" placeholder="A few lines about your project, timeline or reference sites" aria-describedby="e-brief"></textarea><div class="field-meta"><em class="err" id="e-brief" role="alert"></em><span class="counter" id="briefCount">0 / 1000</span></div></div>
                <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off" /></label></div>
                <div class="fnav"><button type="button" class="btn btn-line fback"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg><span>Back</span></button><button type="submit" class="btn btn-dark btn-send magnetic" id="sendBtn"><span>Send Enquiry</span><?= arrow() ?></button></div>
              </fieldset>
              <p class="form-error" id="sendErr" role="alert" hidden></p>
              <p class="form-hint">Fields marked <b>*</b> are required · Your enquiry goes straight to our inbox.</p>
            </form>
            <div class="form-done" id="formDone" hidden tabindex="-1"><div class="done-mark"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></div><h3>Thank you!</h3><p>Your enquiry has reached our team. We'll get back to you shortly.</p><div class="done-actions"><button class="btn btn-line" type="button" id="editForm"><span>Send another enquiry</span></button></div></div>
            <div class="form-thanks" id="formThanks" hidden><video id="thanksVideo" playsinline preload="none" poster="<?= e(u('assets/thank-you-poster.jpg')) ?>" data-src="<?= e(u('assets/thank-you.mp4')) ?>" aria-label="Thank you for contacting us — our team will reach out to you shortly."></video><button type="button" class="thanks-skip" id="thanksSkip">Skip <span aria-hidden="true">×</span></button><span class="thanks-bar" aria-hidden="true"><i id="thanksBar"></i></span></div>
          </div>
        </div>
      </div>
    </section>
    <?php return (string)ob_get_clean();
}
