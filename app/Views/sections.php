<?php
/* Renders CMS sections (homepage + page builder). Empty sections render nothing. */
use App\Services\Site;

function render_sections(array $sections, array $ctx = []): string
{
    $o = '';
    foreach ($sections as $s) { $s['cfg'] = json_decode((string)$s['settings'], true) ?: []; $fn = 'sec_' . str_replace('-', '_', $s['type']); if (function_exists($fn)) $o .= $fn($s, $ctx); }
    return $o;
}
function btns(array $b, string $first = 'btn btn-dark magnetic', string $rest = 'btn btn-line magnetic'): string
{
    $h = '';
    foreach (array_values($b) as $i => $x) { $href = Site::fixUrl((string)($x['url'] ?? '')); if (!$href || empty($x['label'])) continue; $ext = preg_match('~^https?://~', $href) && !str_starts_with($href, Site::abs('/'));
        $h .= '<a href="' . e($href) . '" class="' . ($i ? $rest : $first) . '"' . ($ext ? ' target="_blank" rel="noopener"' : '') . '><span>' . e($x['label']) . '</span>' . ($i ? '' : arrow()) . '</a>'; }
    return $h;
}
function sid(array $s): string { return ' id="' . e(preg_replace('/[^a-z0-9-]/', '', $s['section_key'])) . '"'; }

const ABOUT_ICONS = ['<circle cx="9" cy="8" r="3.2"/><path d="M3.5 19c.6-3.2 2.8-5 5.5-5s4.9 1.8 5.5 5"/><circle cx="17" cy="9" r="2.4"/><path d="M15.8 14.2c2.3.2 4.1 1.8 4.7 4.8"/>', '<path d="M4 6h16M4 12h10M4 18h7"/><path d="m15 16 2 2 4-4"/>', '<path d="M4 17 9.5 11.5l3.5 3.5L20 8"/><path d="M14.5 8H20v5.5"/>', '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.4"/>'];
const WHY_ICONS = [
    'bolt' => '<path d="M13 3 5 14h6l-1 7 8-11h-6z"/>',
    'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>',
    'lock' => '<rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
    'support' => '<path d="M4 13a8 8 0 0 1 16 0v4a2 2 0 0 1-2 2h-1v-6h3M4 13v4a2 2 0 0 0 2 2h1v-6H4"/>',
    'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
    'layout' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11"/>',
    'smartphone' => '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
    'code' => '<path d="m8 8-5 4 5 4M16 8l5 4-5 4M14 4l-4 16"/>',
    'chart' => '<path d="M3 20h18M5 16l5-5 4 3 6-7"/><path d="M16 7h4v4"/>',
    'sliders' => '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>',
    'shield' => '<path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z"/><path d="m9 12 2 2 4-4"/>',
    'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a13 13 0 0 1 0 18M12 3a13 13 0 0 0 0 18"/>',
    'cart' => '<path d="M3 5h3l2.2 10.5h10.5l2.3-7.5H7.2"/><circle cx="10" cy="19" r="1.3"/><circle cx="17.5" cy="19" r="1.3"/>',
    'chat' => '<path d="M4 20l1.4-4A8 8 0 1 1 9 19.3z"/><path d="M9 11h6M9 14h4"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'pin' => '<path d="M12 21s-6-5.2-6-10a6 6 0 1 1 12 0c0 4.8-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/>',
    'file' => '<path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
    'spark' => '<path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/>',
];
const STEP_ICONS = ['<circle cx="11" cy="11" r="7" class="st"/><path class="st" d="m20 20-4-4"/>', '<path class="st" d="M4 20l4-1L19 8l-3-3L5 16z"/><path class="st" d="M14 7l3 3"/>', '<path class="st" d="m8 8-4 4 4 4M16 8l4 4-4 4M14 5l-4 14"/>', '<path class="st" d="M12 3c3 2 5 5.5 5 9.5L15 16H9l-2-3.5C7 8.5 9 5 12 3z"/><circle cx="12" cy="10" r="1.6" class="st"/><path class="st" d="M9 16l-2 4 3-1.5M15 16l2 4-3-1.5"/>'];
function svg24(string $p): string { return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $p . '</svg>'; }

/* ------------------------------------------------------------------ homepage sections */
function sec_hero(array $s): string
{
    $c = $s['cfg']; $t = trim((string)$s['title']);
    $words = preg_split('/\s+/', $t); $half = (int)ceil(count($words) / 2);
    $l = array_slice($words, 0, $half); $r = array_slice($words, $half);
    // words are joined with real spaces (the .ht flex/grid layout ignores whitespace, so nothing moves on screen)
    $mask = fn($ws, $outlineLast = false) => implode(' ', array_map(fn($w, $i) => '<span class="mask"><span' . ($outlineLast && $i === count($ws) - 1 ? ' class="outline"' : '') . '>' . e($w) . '</span></span>', $ws, array_keys($ws)));
    $video = Site::fileUrl($c['robot_video'] ?? 'assets/robot-banner.mp4'); $poster = Site::fileUrl($c['robot_poster'] ?? 'assets/robot-poster.jpg'); $voice = Site::fileUrl($c['greeting_audio'] ?? '');
    ob_start(); ?>
    <section class="hero">
      <?php /* the visible service line is the page's H1 (what we do, where); the big tagline is a styled paragraph */ ?>
      <?php if ($s['eyebrow']): ?><h1 class="eyebrow hero-eyebrow"><span class="dot" aria-hidden="true"></span><?= e($s['eyebrow']) ?></h1><?php endif; ?>
      <div class="hero-stage">
        <<?= $s['eyebrow'] ? 'p' : 'h1' ?> class="hero-title"><span class="ht ht-l"><?= $mask($l) ?></span> <span class="ht ht-r"><?= $mask($r, true) ?></span></<?= $s['eyebrow'] ? 'p' : 'h1' ?>>
        <div class="rb hero-robot" id="robot" data-robot<?= $voice ? ' data-voice="' . e($voice) . '"' : '' ?>>
          <div class="rb__stage">
            <video class="rb__video" data-src="<?= e((string)$video) ?>" poster="<?= e((string)$poster) ?>" playsinline muted preload="auto" disablepictureinpicture aria-label="<?= e(Site::s('site.name', 'CoreCreationTech')) ?> robot mascot waving hello"></video>
            <button class="rb__sound" type="button" data-rb-sound aria-label="Play greeting with sound"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M19 5a10 10 0 0 1 0 14"/></svg>Tap to hear me</button>
          </div>
        </div>
      </div>
      <div class="hero-foot"><?php if ($s['subtitle']): ?><p class="hero-sub"><?= hl_pct(e($s['subtitle'])) ?></p><?php endif; ?><div class="hero-ctas"><?= btns($c['buttons'] ?? []) ?></div></div>
      <div class="hero-meta"><a href="#about" class="scroll-cue" aria-label="Scroll down">Scroll <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M6 13l6 6 6-6"/></svg></a></div>
    </section>
    <?php
    $svcs = array_column(Site::services(), 'title');
    if ($svcs) { $m = implode('', array_map(fn($x) => '<span>' . e($x) . '</span><b>✦</b>', $svcs)); echo '<div class="marquee" aria-hidden="true"><div class="marquee-track">' . $m . $m . '</div></div>'; }
    return (string)ob_get_clean();
}

function sec_about(array $s): string
{
    $c = $s['cfg']; $items = $c['items'] ?? []; $facts = $c['facts'] ?? [];
    if (!$s['title'] && !$items) return '';
    $paras = array_filter(preg_split('/\n{2,}/', trim((string)$s['subtitle'])));
    ob_start(); ?>
    <section class="section about"<?= sid($s) ?>><div class="wrap">
      <?php if ($s['eyebrow']): ?><p class="eyebrow reveal-up"><?= e($s['eyebrow']) ?></p><?php endif; ?>
      <?php if ($s['title'] || $paras): ?>
        <div class="about-top"><div class="about-head"><?php if ($s['title']): ?><h2 class="h-lg"><?= mask_title((string)$s['title'], 'outline-dark') ?></h2><?php endif; ?></div>
          <?php if ($paras): ?><div class="about-intro reveal-up"><?php foreach (array_values($paras) as $i => $p) echo '<p' . ($i ? '' : ' class="about-lead"') . '>' . hl_pct(e($p)) . '</p>'; ?></div><?php endif; ?></div>
      <?php else: ?><h2 class="sr-only">Who we are &amp; what drives us</h2><?php endif; ?>
      <?php if ($items): ?><div class="about-bento"><?php foreach (array_values($items) as $i => $it): ?>
        <article class="ab<?= $i === 3 ? ' ab-dark' : '' ?> reveal-card"><div class="ab-top"><span class="ab-ico"><?= svg24(ABOUT_ICONS[$i % 4]) ?></span><span class="ab-no"><?= sprintf('%02d', $i + 1) ?></span></div><h3><?= e($it['title'] ?? '') ?></h3><?php if (!empty($it['text'])): ?><p><?= e($it['text']) ?></p><?php endif; ?></article>
      <?php endforeach; ?></div><?php endif; ?>
      <?php if ($facts): ?><ul class="about-facts"><?php foreach ($facts as $f): ?><li><span class="af-mask"><b><?= e($f['value'] ?? '') ?></b></span><span class="af-txt"><?= e($f['label'] ?? '') ?></span></li><?php endforeach; ?></ul><?php endif; ?>
    </div></section>
    <?php return (string)ob_get_clean();
}

function sec_services(array $s): string
{
    $c = $s['cfg']; $list = ($c['source'] ?? 'all') === 'featured' ? Site::services('`is_featured` = 1') : Site::services();
    if (!$list) return '';
    $limit = (int)($c['limit'] ?? 0); $more = $limit && count($list) > $limit; if ($limit) $list = array_slice($list, 0, $limit);
    $side = '<a href="' . e(u('/services')) . '" class="btn btn-line btn-sm magnetic"><span>All services</span></a>';
    return '<section class="section ivory"' . sid($s) . '><div class="wrap">' . sec_head($s['eyebrow'], $s['title'], $s['subtitle'], $side) . '<div class="svc-grid">' . implode('', array_map('svc_card', $list)) . '</div>'
        . ($more ? '<div class="work-more reveal-up"><a href="' . e(u('/services')) . '" class="btn btn-dark magnetic"><span>View all services</span>' . arrow() . '</a></div>' : '') . '</div></section>';
}

function sec_work(array $s): string
{
    $c = $s['cfg']; $limit = max(1, (int)($c['limit'] ?? 3));
    $list = ($c['source'] ?? 'featured') === 'featured' ? Site::projects('`is_featured` = 1', [], $limit) : Site::projects(null, [], $limit);
    if (!$list) $list = Site::projects(null, [], $limit);
    if (!$list) return '';
    return '<section class="section"' . sid($s) . '><div class="wrap">' . sec_head($s['eyebrow'], $s['title'], $s['subtitle']) . '<div class="work-grid">' . implode('', array_map('proj_card', $list)) . '</div>'
        . '<div class="work-more reveal-up"><a href="' . e(u('/work')) . '" class="btn btn-dark magnetic"><span>View All Projects</span>' . arrow() . '</a></div></div></section>';
}

function sec_why(array $s): string
{
    $items = $s['cfg']['items'] ?? []; if (!$items && !$s['title']) return '';
    ob_start(); ?>
    <section class="section dark"<?= sid($s) ?>><div class="wrap">
      <div class="sec-head"><div><?php if ($s['eyebrow']): ?><p class="eyebrow reveal-up"><?= e($s['eyebrow']) ?></p><?php endif; ?><h2 class="h-lg"><?= mask_title((string)$s['title']) ?></h2><?php if ($s['subtitle']): ?><p class="why-intro reveal-up"><?= hl_pct(e($s['subtitle'])) ?></p><?php endif; ?></div>
        <?php if ($items): ?><aside class="why-side reveal-up"><p class="ws-label">Included in every project</p><ul class="ws-list">
          <?php foreach (array_values($items) as $i => $it): ?><li><i class="ws-ico"><?= svg24(WHY_ICONS[$it['icon'] ?? ''] ?? WHY_ICONS['check']) ?></i><b><?= sprintf('%02d', $i + 1) ?></b><span><strong><?= e($it['title'] ?? '') ?></strong><?php if (!empty($it['text'])): ?><em><?= e($it['text']) ?></em><?php endif; ?></span></li><?php endforeach; ?>
        </ul></aside><?php endif; ?></div>
      <?php $body = trim((string)$s['body']); if ($body !== ''): ?><div class="prose prose-light reveal-up"><?= Site::richHtml($body) ?></div><?php endif; ?>
    </div></section>
    <?php return (string)ob_get_clean();
}

function process_steps(array $steps, bool $robot = true): string
{
    static $robotRendered = false;
    if ($robot && $robotRendered) $robot = false;
    if ($robot) $robotRendered = true;
    ob_start(); ?>
    <div class="process-grid<?= $robot ? '' : ' no-robot' ?>"><ol class="steps"><li class="steps-rail" aria-hidden="true"><span id="processFill"></span></li>
      <?php foreach (array_values($steps) as $i => $st): $tags = array_filter(array_map('trim', explode(',', (string)($st['tags'] ?? '')))); ?>
      <li class="step reveal-card"><span class="step-dot" aria-hidden="true"></span><div class="step-card card-hover"><span class="card-circle"></span><span class="step-no" aria-hidden="true"><?= sprintf('%02d', $i + 1) ?></span>
        <div class="step-head"><span class="step-icon"><?= svg24(STEP_ICONS[$i % 4]) ?></span><h3><span class="sr-only">Step <?= $i + 1 ?>: </span><?= e($st['title'] ?? '') ?></h3></div>
        <?php if (!empty($st['text'])): ?><p><?= e($st['text']) ?></p><?php endif; ?>
        <div class="step-foot"><?php if ($tags): ?><ul class="chips"><?php foreach ($tags as $t) echo '<li>' . e($t) . '</li>'; ?></ul><?php endif; ?><span class="card-slot" aria-hidden="true"></span></div></div></li>
      <?php endforeach; ?></ol>
      <?php if ($robot): ?><aside class="process-side" aria-hidden="true"><div class="pr-robot" id="procRobot"><div class="pr-glide"><div class="pr-float"><video class="pr-video" data-src="<?= e(u('assets/robot-process.mp4')) ?>" poster="<?= e(u('assets/robot-process-poster.jpg')) ?>" muted playsinline preload="auto" disablepictureinpicture></video></div></div></div></aside><?php endif; ?>
    </div>
    <?php return (string)ob_get_clean();
}
function sec_process(array $s): string
{
    $steps = $s['cfg']['steps'] ?? []; if (!$steps) return '';
    $side = '<a href="' . e(u('/contact-us')) . '#enquiry" class="btn btn-dark btn-sm magnetic"><span>Start Your Project</span>' . arrow() . '</a>';
    return '<section class="section process-sec"' . sid($s) . '><div class="wrap process-wrap">' . str_replace('class="sec-head"', 'class="sec-head process-head"', sec_head($s['eyebrow'], $s['title'], $s['subtitle'], $side)) . process_steps($steps) . '</div></section>';
}
function sec_process_steps(array $s): string
{
    $steps = $s['cfg']['steps'] ?? []; if (!$steps) return '';
    return '<section class="section process-sec"' . sid($s) . '><div class="wrap process-wrap">' . sec_head($s['eyebrow'], $s['title'], $s['subtitle']) . process_steps($steps) . '</div></section>';
}

function chip_section(array $s, array $rows, string $cls): string
{
    if (!$rows) return '';
    return '<section class="section ' . $cls . '"' . sid($s) . '><div class="wrap">' . sec_head($s['eyebrow'], $s['title'], $s['subtitle']) . '<ul class="chip-cloud reveal-up">' . implode('', array_map(fn($r) => '<li>' . e($r['name']) . '</li>', $rows)) . '</ul></div></section>';
}
function sec_technologies(array $s): string { return chip_section($s, Site::techs(), 'tech-sec'); }
function sec_industries(array $s): string { return chip_section($s, Site::industries(), 'ivory'); }

function testimonial_grid(array $list): string
{
    $h = '<div class="tst-grid">';
    foreach ($list as $t) { $img = Site::mediaUrl((int)$t['photo_id']);
        $h .= '<figure class="tst reveal-card"><blockquote>' . nl2br(e($t['content'])) . '</blockquote><figcaption>' . ($img ? '<img src="' . e($img) . '" alt="" loading="lazy">' : '<span class="tst-av" aria-hidden="true">' . e(mb_substr($t['author_name'], 0, 1)) . '</span>')
            . '<span><b>' . e($t['author_name']) . '</b>' . ($t['author_role'] || $t['company'] ? '<small>' . e(trim($t['author_role'] . ($t['author_role'] && $t['company'] ? ', ' : '') . $t['company'])) . '</small>' : '') . '</span>'
            . ($t['rating'] ? '<span class="tst-stars" aria-label="' . (int)$t['rating'] . ' out of 5">' . str_repeat('★', (int)$t['rating']) . '</span>' : '') . '</figcaption></figure>'; }
    return $h . '</div>';
}
function sec_testimonials(array $s): string
{
    $list = Site::testimonials(array_map('intval', $s['cfg']['testimonial_ids'] ?? []), (int)($s['cfg']['limit'] ?? 6)); if (!$list) return '';
    return '<section class="section ivory"' . sid($s) . '><div class="wrap">' . sec_head($s['eyebrow'], $s['title'], $s['subtitle']) . testimonial_grid($list) . '</div></section>';
}
function sec_blogs(array $s): string
{
    $list = Site::posts('1=1', [], max(1, (int)($s['cfg']['limit'] ?? 3))); if (!$list) return '';
    $side = '<a href="' . e(u('/blogs')) . '" class="btn btn-line btn-sm magnetic"><span>All articles</span></a>';
    return '<section class="section"' . sid($s) . '><div class="wrap">' . sec_head($s['eyebrow'], $s['title'], $s['subtitle'], $side) . '<div class="post-grid">' . implode('', array_map('post_card', $list)) . '</div></div></section>';
}
function sec_faqs(array $s): string
{
    $ids = array_map('intval', $s['cfg']['faq_ids'] ?? []); $faqs = $ids ? Site::faqs($ids) : array_slice(Site::faqs(), 0, 8);
    return faq_list($faqs, (string)($s['title'] ?: 'Questions, answered.'), (string)($s['eyebrow'] ?: 'FAQs'));
}
function sec_contact(array $s): string
{
    return contact_section(['title' => $s['title'] ?: "Let's build something bold.", 'eyebrow' => $s['eyebrow'] ?: 'Start a Project', 'intro' => $s['subtitle'] ?: null]);
}

/* ------------------------------------------------------------------ page builder sections */
function sec_rich_text(array $s): string
{
    $b = trim((string)$s['body']); if ($b === '' && !$s['title'] && !$s['eyebrow']) return '';
    return '<section class="section sec-tight"' . sid($s) . '><div class="wrap narrow-wrap">' . ($s['title'] ? '<h2 class="h-md reveal-up">' . e($s['title']) . '</h2>' : '') . '<div class="prose reveal-up">' . Site::richHtml($b) . '</div></div></section>';
}
function sec_image_text(array $s): string
{
    $img = Site::mediaUrl((int)$s['media_id']); $b = trim((string)$s['body']);
    if (!$img && !$s['title'] && $b === '') return '';
    return '<section class="section sec-tight"' . sid($s) . '><div class="wrap split' . (($s['cfg']['image_side'] ?? 'left') === 'right' ? ' split-rev' : '') . '">'
        . ($img ? '<div class="split-media reveal-up">' . media_pic((int)$s['media_id'], (string)($s['title'] ?: '')) . '</div>' : '')
        . '<div class="split-body reveal-up">' . ($s['eyebrow'] ? '<p class="eyebrow">' . e($s['eyebrow']) . '</p>' : '') . ($s['title'] ? '<h2 class="h-md">' . e($s['title']) . '</h2>' : '') . ($b !== '' ? '<div class="prose">' . Site::richHtml($b) . '</div>' : '')
        . (($bt = btns($s['cfg']['buttons'] ?? [])) !== '' ? '<div class="hero-ctas">' . $bt . '</div>' : '') . '</div></div></section>';
}
function feat_icon(array $it, int $i, array &$used = []): string
{
    if (!empty($it['icon']) && isset(WHY_ICONS[$it['icon']])) { $used[$it['icon']] = true; return WHY_ICONS[$it['icon']]; }
    $txt = mb_strtolower(($it['title'] ?? '') . ' ' . ($it['text'] ?? $it['description'] ?? ''));
    $map = [
        'pin' => '\bmaps?\b|\blocal|\bbhopal|\bindia|\baddress|\bnearby',
        'cart' => '\bstore|\bshop|\be-commerce|\becommerce|\bcart|\bpayment|\bcheckout|\border|\bcatalog|\bbilling|\binventory',
        'smartphone' => '\bmobile|\bandroid|\bios\b|\bapps?\b|\bresponsive|\bscreen',
        'clock' => '\breminder|\bschedul|\bspeed|\bfast|\boptimis|\bquick|\btime|\b24h|\binstant',
        'chat' => '\brepl(?:y|ies)|\bwhatsapp|\bchat|\bmessag|\bfollow-up|\bconsult|\bnotif',
        'code' => '\btechnical|\bschema|\bstructured data|\bcode|\bapi\b|\bintegrat|\bbackend|\bphp\b|\breact|\bsoftware|\bstack|\berp\b|\bcrm\b|\blms\b',
        'file' => '\bcontent|\bkeyword|\barticle|\bblog|\bcopy|\bpage|\bdocument',
        'layout' => '\bui/ux\b|\bdesign|\bwireframe|\bdashboard|\bportal|\blanding|\blayout|\btemplate',
        'search' => '\bseo\b|\bsearch|\bgoogle|\branking|\bvisibility|\baudit',
        'spark' => '\baeo\b|\bai\b|\bcreative|\b3d\b|\breels?\b|\bmascot|\bcite',
        'chart' => '\blead|\benquir|\bconversion|\bgrowth|\broi\b|\btraffic|\bsales|\banalytics|\breport|\bscale|\bads\b|\bcampaign',
        'shield' => '\bown\b|source code|\bdomain|\bhosting|\bsecur|\bprivacy|\breliable|\bprotect',
        'support' => '\bsupport|\bguidance|\bmaint|\bassist',
        'sliders' => '\bworkflow|\bautomat|\bupdate|\badmin|\bcms\b|\bedit|\bsetting|\bcustomiz|\bcontrol',
        'globe' => '\bwebsite|\bweb\b|\bonline|\bcloud|\bdeploy',
    ];
    foreach ($map as $k => $re) {
        if (empty($used[$k]) && preg_match('~(' . $re . ')~i', $txt)) { $used[$k] = true; return WHY_ICONS[$k]; }
    }
    foreach (['bolt', 'layout', 'chart', 'shield', 'sliders', 'search', 'globe', 'code', 'chat', 'clock', 'pin', 'file', 'spark'] as $k) {
        if (empty($used[$k])) { $used[$k] = true; return WHY_ICONS[$k]; }
    }
    return WHY_ICONS['check'];
}
function item_grid(array $items, string $cls = ''): string
{
    $h = '<div class="feat-grid ' . $cls . '">'; $used = [];
    foreach (array_values($items) as $i => $it) $h .= '<article class="feat card-hover reveal-card"><span class="card-circle"></span><span class="feat-ico">' . svg24(feat_icon($it, $i, $used)) . '</span><h3>' . e($it['title'] ?? '') . '</h3>' . (!empty($it['text']) ? '<p>' . hl_pct(e($it['text'])) . '</p>' : (!empty($it['description']) ? '<p>' . hl_pct(e($it['description'])) . '</p>' : '')) . '</article>';
    return $h . '</div>';
}
function sec_features(array $s): string { $it = $s['cfg']['items'] ?? []; return $it ? '<section class="section sec-tight"' . sid($s) . '><div class="wrap">' . sec_head($s['eyebrow'], $s['title'], $s['subtitle']) . item_grid($it) . '</div></section>' : ''; }
function sec_benefits(array $s): string { $it = $s['cfg']['items'] ?? []; return $it ? '<section class="section ivory sec-tight"' . sid($s) . '><div class="wrap">' . sec_head($s['eyebrow'], $s['title'], $s['subtitle']) . item_grid($it, 'feat-soft') . '</div></section>' : ''; }
function sec_statistics(array $s): string
{
    $f = $s['cfg']['facts'] ?? []; if (!$f) return '';
    return '<section class="section sec-tight"' . sid($s) . '><div class="wrap">' . sec_head($s['eyebrow'], $s['title'], $s['subtitle']) . '<ul class="about-facts">' . implode('', array_map(fn($x) => '<li><span class="af-mask"><b>' . e($x['value'] ?? '') . '</b></span><span class="af-txt">' . e($x['label'] ?? '') . '</span></li>', $f)) . '</ul></div></section>';
}
function sec_gallery(array $s): string
{
    $g = array_filter($s['cfg']['gallery'] ?? [], fn($x) => Site::mediaUrl((int)($x['id'] ?? 0))); if (!$g) return '';
    $h = '<div class="gallery-grid">';
    foreach ($g as $x) { $h .= '<figure class="reveal-card">' . media_pic((int)$x['id'], (string)($x['caption'] ?? 'Gallery image')) . (!empty($x['caption']) ? '<figcaption>' . e($x['caption']) . '</figcaption>' : '') . '</figure>'; }
    return '<section class="section sec-tight"' . sid($s) . '><div class="wrap">' . sec_head($s['eyebrow'], $s['title'], $s['subtitle']) . $h . '</div></section>';
}
function sec_video(array $s): string
{
    $c = $s['cfg']; $v = Site::fileUrl($c['video'] ?? ''); $yt = (string)($c['youtube'] ?? '');
    if (!$v && !$yt) return '';
    if (!$v && preg_match('~(?:v=|youtu\.be/|embed/)([A-Za-z0-9_-]{11})~', $yt, $m)) $player = '<div class="video-frame"><iframe src="https://www.youtube-nocookie.com/embed/' . $m[1] . '" title="' . e($s['title'] ?: 'Video') . '" loading="lazy" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen></iframe></div>';
    else {
        $p = Site::fileUrl($c['poster'] ?? '');
        $player = $v ? '<div class="video-frame"><video src="' . e($v) . '" controls playsinline preload="metadata"' . ($p ? ' poster="' . e($p) . '"' : '') . '></video></div>' : '';
        if ($v && preg_match('~^uploads/([^/]+)/([^/?]+)$~', ltrim((string)($c['video'] ?? ''), '/'), $mm) && ($media = App\Core\Database::one('SELECT * FROM `media` WHERE `folder` = ? AND `file_name` = ? AND `deleted_at` IS NULL', [$mm[1], $mm[2]])))
            Schema::add(schema_video((string)($s['title'] ?: $media['title'] ?: 'Video'), (string)($s['subtitle'] ?: $media['caption'] ?: ''), $media, $p));
    }
    return $player ? '<section class="section sec-tight"' . sid($s) . '><div class="wrap">' . sec_head($s['eyebrow'], $s['title'], $s['subtitle']) . '<div class="reveal-up">' . $player . '</div></div></section>' : '';
}
function sec_cta(array $s): string
{
    $b = $s['cfg']['buttons'][0] ?? null;
    if (!$s['title'] && !$s['subtitle'] && empty($b['label'])) return '';
    return cta_band('', (string)($s['title'] ?: 'Have a project in mind?'), (string)$s['subtitle'], $b && ($h = Site::fixUrl((string)($b['url'] ?? ''))) ? ['label' => $b['label'] ?: 'Contact us', 'href' => $h] : []);
}
function sec_related_services(array $s): string
{
    $ids = array_map('intval', $s['cfg']['service_ids'] ?? []); if (!$ids) return '';
    $list = Site::services('`id` IN (' . implode(',', $ids) . ')'); if (!$list) return '';
    return '<section class="section ivory sec-tight"' . sid($s) . '><div class="wrap">' . sec_head($s['eyebrow'], $s['title'] ?: 'Related services') . '<div class="svc-grid">' . implode('', array_map('svc_card', $list)) . '</div></div></section>';
}
function sec_related_projects(array $s): string
{
    $ids = array_map('intval', $s['cfg']['project_ids'] ?? []); if (!$ids) return '';
    $list = Site::projects('`id` IN (' . implode(',', $ids) . ')'); if (!$list) return '';
    return '<section class="section sec-tight"' . sid($s) . '><div class="wrap">' . sec_head($s['eyebrow'], $s['title'] ?: 'Related projects') . '<div class="work-grid">' . implode('', array_map('proj_card', $list)) . '</div></div></section>';
}
function sec_team(array $s): string
{
    $team = Site::team(); if (!$team) return '';
    $h = '<div class="team-grid">';
    foreach ($team as $m) { $img = Site::mediaUrl((int)$m['photo_id']);   // no Person schema (company-level identity only)
        $h .= '<article class="member reveal-card">' . ($img ? '<img src="' . e($img) . '" alt="' . e($m['name']) . '" loading="lazy">' : '<span class="member-ph" aria-hidden="true">' . e(mb_substr($m['name'], 0, 1)) . '</span>') . '<h3>' . e($m['name']) . '</h3>' . ($m['role_title'] ? '<p class="member-role">' . e($m['role_title']) . '</p>' : '') . ($m['bio'] ? '<p>' . e($m['bio']) . '</p>' : '')
            . ($m['linkedin_url'] && preg_match('~^https?://~', $m['linkedin_url']) ? '<a href="' . e($m['linkedin_url']) . '" target="_blank" rel="noopener" class="member-in">LinkedIn</a>' : '') . '</article>'; }
    return '<section class="section sec-tight"' . sid($s) . '><div class="wrap">' . sec_head($s['eyebrow'], $s['title'] ?: 'Our team', $s['subtitle']) . $h . '</div></section>';
}
