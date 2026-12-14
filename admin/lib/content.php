<?php
/* WEBSITE CONTENT screens: Homepage + page section builder, Media Library, Navigation Menus, Footer. */
use App\Core\{Activity, Auth, Csrf, Database, Upload};

/* =====================================================================
   SECTION TYPES  — settings fields: [name, label, type, options]
   types: text, textarea, number, select, bool, repeater(cols), multi(rel), file(kind), gallery
   ===================================================================== */
function section_types(): array
{
    $btn = ['buttons', 'Buttons', 'repeater', ['cols' => ['label' => 'Label', 'url' => 'Link (/page, #contact, https://…)'], 'max' => 3]];
    $items = fn($label = 'Items', $icon = false) => ['items', $label, 'repeater', ['cols' => ['title' => 'Title', 'text' => 'Text'] + ($icon ? ['icon' => 'Icon key (optional)'] : [])]];
    $steps = ['steps', 'Steps', 'repeater', ['cols' => ['title' => 'Title', 'text' => 'Text']]];
    $limit = ['limit', 'How many to show', 'number', ['default' => 3]];
    return [
        // ---- homepage sections
        'hero' => ['Hero banner (robot)', 'home', ['eyebrow', 'title', 'subtitle'], [$btn, ['robot_video', 'Robot video', 'file', ['kind' => 'video']], ['robot_poster', 'Robot poster image', 'file', ['kind' => 'image']], ['greeting_audio', 'Greeting audio', 'file', ['kind' => 'audio']]]],
        'about' => ['About overview', 'any', ['eyebrow', 'title', 'subtitle'], [$items('Cards'), ['facts', 'Fact band', 'repeater', ['cols' => ['value' => 'Value', 'label' => 'Label'], 'help' => 'Only true, verifiable facts.']]]],
        'services' => ['Services overview', 'home', ['eyebrow', 'title', 'subtitle'], [['source', 'Show', 'select', ['options' => ['all' => 'All published services', 'featured' => 'Featured services only']]], ['limit', 'Maximum (0 = all)', 'number', ['default' => 0]]]],
        'work' => ['Featured projects', 'home', ['eyebrow', 'title', 'subtitle'], [['source', 'Show', 'select', ['options' => ['featured' => 'Featured projects', 'latest' => 'Latest projects']]], $limit]],
        'why' => ['Why choose us', 'any', ['eyebrow', 'title', 'subtitle'], [$items('Reasons', true)]],
        'process' => ['Process', 'any', ['eyebrow', 'title', 'subtitle'], [$steps]],
        'technologies' => ['Technologies', 'any', ['eyebrow', 'title', 'subtitle'], []],
        'industries' => ['Industries', 'any', ['eyebrow', 'title', 'subtitle'], []],
        'testimonials' => ['Testimonials', 'any', ['eyebrow', 'title', 'subtitle'], [['testimonial_ids', 'Choose testimonials (empty = all published)', 'multi', ['rel' => 'testimonials', 'label' => 'author_name']], $limit]],
        'blogs' => ['Latest blogs', 'home', ['eyebrow', 'title', 'subtitle'], [$limit]],
        'faqs' => ['FAQs', 'any', ['eyebrow', 'title', 'subtitle'], [['faq_ids', 'Choose FAQs (empty = all published FAQs)', 'multi', ['rel' => 'faqs', 'label' => 'question']]]],
        'contact' => ['Contact / CTA', 'home', ['eyebrow', 'title', 'subtitle'], [$btn]],
        // ---- reusable page sections
        'rich_text' => ['Rich text', 'page', ['title', 'body'], []],
        'image_text' => ['Image with text', 'page', ['eyebrow', 'title', 'body', 'media'], [['image_side', 'Image position', 'select', ['options' => ['left' => 'Left', 'right' => 'Right']]], $btn]],
        'features' => ['Features', 'page', ['eyebrow', 'title', 'subtitle'], [$items('Features', true)]],
        'benefits' => ['Benefits', 'page', ['eyebrow', 'title', 'subtitle'], [$items('Benefits', true)]],
        'statistics' => ['Statistics', 'page', ['eyebrow', 'title', 'subtitle'], [['facts', 'Numbers', 'repeater', ['cols' => ['value' => 'Value', 'label' => 'Label'], 'help' => 'Only real, verifiable numbers — no estimates.']]]],
        'process_steps' => ['Process steps', 'page', ['eyebrow', 'title', 'subtitle'], [$steps]],
        'gallery' => ['Gallery', 'page', ['eyebrow', 'title', 'subtitle'], [['gallery', 'Images', 'gallery']]],
        'video' => ['Video', 'page', ['eyebrow', 'title', 'subtitle'], [['video', 'Video file', 'file', ['kind' => 'video']], ['youtube', 'or YouTube link', 'text'], ['poster', 'Poster image', 'file', ['kind' => 'image']]]],
        'cta' => ['Call to action', 'page', ['title', 'subtitle'], [$btn]],
        'related_services' => ['Related services', 'page', ['eyebrow', 'title'], [['service_ids', 'Services', 'multi', ['rel' => 'services', 'label' => 'title']]]],
        'team' => ['Team members', 'page', ['eyebrow', 'title', 'subtitle'], []],
        'related_projects' => ['Related projects', 'page', ['eyebrow', 'title'], [['project_ids', 'Projects', 'multi', ['rel' => 'projects', 'label' => 'title']]]],
    ];
}

function sec_page(): ?array
{
    if (($_GET['p'] ?? '') === 'homepage') return Database::one("SELECT * FROM `pages` WHERE `slug` = 'home' AND `deleted_at` IS NULL");
    return Database::one('SELECT * FROM `pages` WHERE `id` = ? AND `deleted_at` IS NULL', [(int)($_GET['page'] ?? 0)]);
}
function sec_back(array $page): string { return $page['slug'] === 'home' ? 'p=homepage' : 'p=page_sections&page=' . (int)$page['id']; }

function sections_screen(): void
{
    need('pages.view');
    $page = sec_page(); if (!$page) go('p=pages', 'Page not found.', 'err');
    $home = $page['slug'] === 'home'; $types = section_types(); $canE = Auth::can('pages.edit');
    $rows = Database::all('SELECT * FROM `page_sections` WHERE `page_id` = ? ORDER BY `sort_order`, `id`', [(int)$page['id']]);
    $title = $home ? 'Homepage' : 'Sections: ' . $page['title'];
    layout_start($title, $home ? 'homepage' : 'pages', $home ? [['Homepage', null]] : [['Pages', '?p=pages'], [$page['title'], '?p=pages&edit=' . (int)$page['id']], ['Sections', null]]);
    page_title($title, $home ? 'Show, hide and reorder homepage sections, and edit their text, buttons and media.' : 'Build this page from reusable sections. Drag to reorder.',
        '<a class="btn-ghost" href="../' . ($home ? '' : e($page['slug'])) . '" target="_blank" rel="noopener">' . ico('ext') . 'View page</a>'); ?>
    <?php if (!$rows): echo empty_state('No sections yet', 'Add the first section below.'); else: ?>
    <div class="card"><ul class="sec-list" <?= $canE ? 'data-sec-sort data-page="' . (int)$page['id'] . '"' : '' ?>>
    <?php foreach ($rows as $r): $t = $types[$r['type']] ?? [ucfirst($r['type'])]; ?>
      <li data-id="<?= (int)$r['id'] ?>" class="<?= $r['is_active'] ? '' : 'off' ?>">
        <?php if ($canE): ?><span class="drag" title="Drag to reorder"><?= ico('drag') ?></span><?php endif; ?>
        <div class="sec-main"><b><?= e($r['title'] ?: $t[0]) ?></b><small class="muted"><?= e($t[0]) ?><?= $r['is_active'] ? '' : ' · hidden' ?></small></div>
        <?php if ($canE): ?>
          <?= btn_post('section_toggle', ['id' => $r['id']], '<span class="tog ' . ($r['is_active'] ? 'on' : '') . '"></span>', 'tog-btn') ?>
          <a class="ra" href="?p=section&id=<?= (int)$r['id'] ?>"><?= ico('pen') ?><span>Edit</span></a>
          <?= btn_post('section_duplicate', ['id' => $r['id']], ico('copy'), 'ra') ?>
          <?= $home && isset($types[$r['type']]) && $types[$r['type']][1] === 'home' ? '' : btn_post('section_delete', ['id' => $r['id']], ico('trash'), 'ra red', 'Delete this section?') ?>
        <?php endif; ?></li>
    <?php endforeach; ?></ul></div>
    <?php endif; if ($canE): ?>
    <form method="post" class="card stack narrow"><?= Csrf::field() ?><input type="hidden" name="act" value="section_add"><input type="hidden" name="page_id" value="<?= (int)$page['id'] ?>">
      <h2>Add a section</h2><select name="type" required><option value="">Choose a section type…</option>
      <?php foreach ($types as $k => [$l, $scope]) if ($scope !== 'home' || $home) echo '<option value="' . e($k) . '">' . e($l) . '</option>'; ?></select><button class="btn" type="submit"><?= ico('plus') ?>Add section</button></form>
    <?php endif;
    layout_end();
}

function sec_value(array $s, string $k, $default = null) { return array_key_exists($k, $s) ? $s[$k] : $default; }

function section_edit(): void
{
    need('pages.edit');
    $r = Database::one('SELECT * FROM `page_sections` WHERE `id` = ?', [(int)($_GET['id'] ?? 0)]); if (!$r) go('p=pages', 'Section not found.', 'err');
    $page = Database::one('SELECT * FROM `pages` WHERE `id` = ?', [(int)$r['page_id']]); $types = section_types();
    $t = $types[$r['type']] ?? [ucfirst($r['type']), 'page', ['eyebrow', 'title', 'subtitle', 'body'], []];
    $s = json_decode((string)$r['settings'], true) ?: [];
    $errs = $_SESSION['form_err'] ?? []; unset($_SESSION['form_err']);
    $home = $page['slug'] === 'home';
    layout_start('Edit section', $home ? 'homepage' : 'pages', $home ? [['Homepage', '?p=homepage'], [$t[0], null]] : [['Pages', '?p=pages'], [$page['title'], '?' . sec_back($page)], [$t[0], null]]);
    page_title($t[0], 'Section on “' . e($page['title']) . '”');
    if ($errs) echo '<div class="flash err">' . e(implode(' ', $errs)) . '</div>'; ?>
    <form method="post" class="eform" data-eform data-dirty-guard><?= Csrf::field() ?><input type="hidden" name="act" value="section_save"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <section class="card fpanel">
        <?php if (in_array('eyebrow', $t[2], true)): ?><div class="field"><label class="flabel">Small label above heading</label><input name="eyebrow" maxlength="120" value="<?= e((string)$r['eyebrow']) ?>"></div><?php endif; ?>
        <?php if (in_array('title', $t[2], true)): ?><div class="field"><label class="flabel">Heading</label><input name="title" maxlength="255" value="<?= e((string)$r['title']) ?>"></div><?php endif; ?>
        <?php if (in_array('subtitle', $t[2], true)): ?><div class="field wide"><label class="flabel">Intro text</label><textarea name="subtitle" rows="3" maxlength="2000"><?= e((string)$r['subtitle']) ?></textarea></div><?php endif; ?>
        <?php if (in_array('body', $t[2], true)) render_field(['body', 'Content', 'richtext'], ['body' => $r['body']], [], 'section', ['resource' => 'pages'], 1, []); ?>
        <?php if (in_array('media', $t[2], true)) render_field(['media_id', 'Image', 'media'], ['media_id' => $r['media_id']], [], 'section', ['resource' => 'pages'], 1, []); ?>
        <?php foreach ($t[3] as $f) echo sec_field($f, $s); ?>
        <div class="field"><label class="switch"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" <?= $r['is_active'] ? 'checked' : '' ?>><span></span>Visible on the website</label></div>
      </section>
      <div class="savebar"><a class="btn-ghost" href="?<?= e(sec_back($page)) ?>">Back</a><span class="grow"></span><button class="btn-ghost" name="after" value="stay">Save</button><button class="btn" name="after" value="close">Save &amp; close</button></div></form>
    <?php layout_end();
}

function sec_field(array $f, array $s): string
{
    [$k, $label, $type] = $f; $o = $f[3] ?? []; $v = sec_value($s, $k, $o['default'] ?? null); $n = 's[' . e($k) . ']';
    $help = !empty($o['help']) ? '<p class="fhelp">' . e($o['help']) . '</p>' : '';
    $wrap = fn($in, $wide = false) => '<div class="field' . ($wide ? ' wide' : '') . '"><span class="flabel">' . e($label) . '</span>' . $in . $help . '</div>';
    switch ($type) {
        case 'text': return $wrap('<input name="' . $n . '" maxlength="300" value="' . e((string)$v) . '">');
        case 'number': return $wrap('<input type="number" min="0" max="50" name="' . $n . '" value="' . e((string)$v) . '">');
        case 'select': return $wrap('<select name="' . $n . '">' . implode('', array_map(fn($a, $b) => '<option value="' . e($a) . '"' . ((string)$v === (string)$a ? ' selected' : '') . '>' . e($b) . '</option>', array_keys($o['options']), $o['options'])) . '</select>');
        case 'multi': return $wrap(multi_box("s[$k]", rel_options($o['rel'], $o['label']), array_map('intval', (array)$v)), true);
        case 'file':
            $src = $v ? '../' . ltrim((string)$v, '/') : '';
            $prev = !$v ? '<span class="muted">No file chosen</span>' : (($o['kind'] ?? '') === 'image' ? '<img src="' . e($src) . '" alt="">' : '<span class="ficon">' . e(basename((string)$v)) . '</span>');
            return $wrap('<div class="mpick" data-mpick data-store="url" data-kind="' . e($o['kind'] ?? '') . '"><div class="mpick-prev">' . $prev . '</div><input type="hidden" name="' . $n . '" value="' . e((string)$v) . '"><div class="mpick-acts"><button type="button" class="btn-ghost sm" data-mpick-open>' . ico('image') . 'Choose from library</button><button type="button" class="link red" data-mpick-clear' . ($v ? '' : ' hidden') . '>Remove</button></div></div>');
        case 'gallery':
            $h = '<div class="gallery" data-gallery data-name="s[gallery]"><div class="gal-list" data-rep-list>';
            foreach (array_values((array)$v) as $i => $it) { $mid = (int)($it['id'] ?? 0); if (!($src = media_src($mid))) continue;
                $h .= '<div class="gal-item" data-rep-row><img src="' . e($src) . '" alt=""><input type="hidden" name="s[gallery][' . $i . '][id]" value="' . $mid . '"><input type="text" name="s[gallery][' . $i . '][caption]" placeholder="Caption" maxlength="255" value="' . e((string)($it['caption'] ?? '')) . '"><button type="button" class="icon-btn red" data-rep-del title="Remove">' . ico('x') . '</button></div>'; }
            return $wrap($h . '</div><button type="button" class="btn-ghost sm" data-gal-add>' . ico('plus') . 'Add images</button></div>', true);
        case 'repeater':
            $cols = $o['cols']; $row = function ($i, $it) use ($k, $cols) {
                $h = '<div class="rep-row" data-rep-row><span class="drag">' . ico('drag') . '</span><div class="rep-in rep-cols">';
                foreach ($cols as $c => $cl) $h .= ($c === 'text' ? '<textarea rows="2"' : '<input') . ' name="s[' . e($k) . '][' . $i . '][' . e($c) . ']" placeholder="' . e($cl) . '" maxlength="' . ($c === 'text' ? 1000 : 300) . '"' . ($c === 'text' ? '>' . e((string)($it[$c] ?? '')) . '</textarea>' : ' value="' . e((string)($it[$c] ?? '')) . '">');
                return $h . '</div><button type="button" class="icon-btn red" data-rep-del title="Remove">' . ico('x') . '</button></div>'; };
            $h = '<div class="rep" data-rep><div class="rep-list" data-rep-list>'; foreach (array_values((array)$v) as $i => $it) $h .= $row($i, (array)$it);
            return $wrap($h . '</div><template>' . $row('__i__', []) . '</template><button type="button" class="btn-ghost sm" data-rep-add>' . ico('plus') . 'Add</button></div>', true);
    }
    return '';
}

/** clean the posted settings for a section type → [settings, errors] */
function sec_clean(array $t, array $in, array $old): array
{
    $out = []; $err = [];
    foreach ($old as $k => $v) if (!in_array($k, array_column($t[3], 0), true)) $out[$k] = $v;   // keep unknown keys (forward-compatible)
    foreach ($t[3] as [$k, $label, $type, $o]) {
        $o ??= []; $v = $in[$k] ?? null;
        switch ($type) {
            case 'text': $v = clean_line($v ?? '', 300); if ($k === 'youtube' && $v !== '' && !preg_match('~^https://(www\.)?(youtube\.com|youtu\.be)/~i', $v)) $err[] = 'YouTube link must start with https://www.youtube.com or https://youtu.be'; break;
            case 'number': $v = max(0, min(50, (int)$v)); break;
            case 'select': $v = isset($o['options'][$v]) ? $v : array_key_first($o['options']); break;
            case 'multi': $valid = rel_options($o['rel'], $o['label']); $v = array_values(array_filter(array_unique(array_map('intval', (array)$v)), fn($x) => isset($valid[$x]))); break;
            case 'file': $v = ltrim(clean_line($v ?? '', 300), '/'); if ($v !== '' && !preg_match('~^(uploads|assets)/[A-Za-z0-9/_.-]+$~', $v)) { $err[] = "$label: choose a file from the library."; $v = ''; } break;
            case 'gallery': $v = array_values(array_filter(array_map(fn($g) => ['id' => (int)($g['id'] ?? 0), 'caption' => clean_line($g['caption'] ?? '', 255)], (array)$v), fn($g) => $g['id'] && media_src($g['id']))); break;
            case 'repeater':
                $rows = [];
                foreach ((array)$v as $it) {
                    $r = []; foreach ($o['cols'] as $c => $_) $r[$c] = $c === 'text' ? clean_text(strip_tags((string)($it[$c] ?? '')), 1000) : clean_line(strip_tags((string)($it[$c] ?? '')), 300);
                    if (!array_filter($r)) continue;
                    if (isset($r['url']) && $r['url'] !== '' && !preg_match('~^(https?://|/|#|mailto:|tel:|[a-z0-9-]+(\.html)?([#?].*)?$)~i', $r['url'])) { $err[] = 'Button links must start with /, #, https://, mailto: or tel:'; $r['url'] = ''; }
                    $rows[] = $r;
                }
                $v = isset($o['max']) ? array_slice($rows, 0, $o['max']) : $rows; break;
        }
        $out[$k] = $v;
    }
    return [$out, $err];
}

/* =====================================================================  MEDIA LIBRARY */
function media_screen(): void
{
    need('media.view');
    if (isset($_GET['id'])) { media_edit((int)$_GET['id']); return; }
    $kind = in_array($_GET['kind'] ?? '', ['image', 'video', 'audio', 'document'], true) ? $_GET['kind'] : '';
    $q = clean_line($_GET['q'] ?? '', 80); $pg = max(1, (int)($_GET['pg'] ?? 1));
    $res = App\Core\Repository::for('media')->paginate(['q' => $q, 'filter' => $kind ? ['kind' => $kind] : [], 'sort' => 'created_at', 'dir' => 'desc', 'page' => $pg, 'per_page' => 48]);
    $total = (int)Database::value('SELECT COUNT(*) FROM `media` WHERE `deleted_at` IS NULL');
    $bytes = (int)Database::value('SELECT COALESCE(SUM(`size_bytes`), 0) FROM `media` WHERE `deleted_at` IS NULL');
    layout_start('Media Library', 'media', [['Media Library', null]]);
    page_title('Media library', $total . ' files · ' . number_format($bytes / 1048576, 1) . ' MB', Auth::can('media.delete') ? btn_post('media_purge_unused', [], 'Delete unused files…', 'btn-ghost', 'Delete every file that is not used anywhere on the website? This cannot be undone.') : ''); ?>
    <?php if (Auth::can('media.create')): ?><form method="post" enctype="multipart/form-data" class="card upl" data-upl><?= Csrf::field() ?><input type="hidden" name="act" value="media_upload_form">
      <label class="drop-zone" data-drop><?= ico('plus') ?> Drop files here or <b>click to upload</b> — images, video (MP4/WEBM ≤ 50 MB), audio, PDF/Office documents<input type="file" name="files[]" multiple hidden data-upl-input></label></form><?php endif; ?>
    <form class="toolbar" method="get" data-autosubmit><input type="hidden" name="p" value="media">
      <label class="tsearch"><?= ico('search') ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search file name, title, alt text…"></label>
      <select name="kind"><option value="">All types</option><?php foreach (['image' => 'Images', 'video' => 'Video', 'audio' => 'Audio', 'document' => 'Documents'] as $k => $l): ?><option value="<?= $k ?>" <?= $kind === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      <?php if ($q || $kind): ?><a class="link" href="?p=media">Clear</a><?php endif; ?></form>
    <?php if (!$res['data']) { echo empty_state($q || $kind ? 'No files match' : 'No files yet', 'Uploaded files appear here and can be used on any page.'); layout_end(); return; } ?>
    <div class="mgrid"><?php foreach ($res['data'] as $m): $url = '../' . Upload::url($m); ?>
      <a class="mcard" href="?p=media&id=<?= (int)$m['id'] ?>"><?= $m['kind'] === 'image' ? '<img src="' . e($url) . '" alt="' . e((string)$m['alt_text']) . '" loading="lazy">' : '<span class="ficon big">' . e(strtoupper(pathinfo($m['file_name'], PATHINFO_EXTENSION))) . '</span>' ?>
        <span><b><?= e($m['title'] ?: $m['original_name']) ?></b><small><?= e($m['kind']) ?> · <?= number_format($m['size_bytes'] / 1024) ?> KB<?= $m['kind'] === 'image' && !$m['alt_text'] ? ' · <i class="red">no alt</i>' : '' ?></small></span></a>
    <?php endforeach; ?></div>
    <?php if ($res['meta']['pages'] > 1): ?><nav class="pager center"><?php for ($i = 1; $i <= $res['meta']['pages']; $i++): ?><a class="<?= $i === $pg ? 'on' : '' ?>" href="<?= e(adm_url(['p' => 'media', 'q' => $q, 'kind' => $kind, 'pg' => $i])) ?>"><?= $i ?></a><?php endfor; ?></nav><?php endif;
    layout_end();
}

function media_edit(int $id): void
{
    $m = Database::one('SELECT * FROM `media` WHERE `id` = ? AND `deleted_at` IS NULL', [$id]); if (!$m) go('p=media', 'File not found.', 'err');
    $url = '../' . Upload::url($m); $used = Upload::usage($id); $canE = Auth::can('media.edit');
    layout_start($m['original_name'] ?: 'File', 'media', [['Media Library', '?p=media'], [str_cut((string)$m['original_name'], 40), null]]);
    page_title((string)($m['title'] ?: $m['original_name']), e($m['mime_type']) . ' · ' . number_format($m['size_bytes'] / 1024) . ' KB' . ($m['width'] ? ' · ' . (int)$m['width'] . '×' . (int)$m['height'] . ' px' : '') . ' · uploaded ' . e(when($m['created_at'])),
        '<button type="button" class="btn-ghost" data-copy="' . e($url) . '">' . ico('copy') . 'Copy link</button><a class="btn-ghost" href="' . e($url) . '" target="_blank" rel="noopener">' . ico('ext') . 'Open</a>'); ?>
    <div class="detail">
      <div class="card mview"><?php
        if ($m['kind'] === 'image') echo '<img src="' . e($url) . '" alt="' . e((string)$m['alt_text']) . '">';
        elseif ($m['kind'] === 'video') echo '<video src="' . e($url) . '" controls preload="metadata"></video>';
        elseif ($m['kind'] === 'audio') echo '<audio src="' . e($url) . '" controls preload="metadata"></audio>';
        else echo '<span class="ficon big">' . e(strtoupper(pathinfo($m['file_name'], PATHINFO_EXTENSION))) . '</span>'; ?>
        <p class="muted"><b>Used on:</b> <?= $used ? e(implode(', ', $used)) : 'not used anywhere yet' ?></p></div>
      <div>
        <form method="post" class="card stack"><?= Csrf::field() ?><input type="hidden" name="act" value="media_save"><input type="hidden" name="id" value="<?= $id ?>">
          <label class="field"><span class="flabel">Alt text <?= $m['kind'] === 'image' ? '<i class="req">*</i>' : '' ?></span><input name="alt_text" maxlength="255" value="<?= e((string)$m['alt_text']) ?>" <?= $canE ? '' : 'disabled' ?>><span class="fhelp">Describe the image for screen readers and Google.</span></label>
          <label class="field"><span class="flabel">Title</span><input name="title" maxlength="190" value="<?= e((string)$m['title']) ?>" <?= $canE ? '' : 'disabled' ?>></label>
          <label class="field"><span class="flabel">Caption</span><input name="caption" maxlength="255" value="<?= e((string)$m['caption']) ?>" <?= $canE ? '' : 'disabled' ?>></label>
          <?php if ($canE): ?><button class="btn" type="submit">Save details</button><?php endif; ?></form>
        <?php if ($canE): ?><form method="post" enctype="multipart/form-data" class="card stack"><?= Csrf::field() ?><input type="hidden" name="act" value="media_replace"><input type="hidden" name="id" value="<?= $id ?>">
          <h2>Replace file</h2><p class="muted">Keeps the same item everywhere it is used.</p><input type="file" name="file" required><button class="btn-ghost" type="submit">Upload replacement</button></form><?php endif; ?>
        <?php if (Auth::can('media.delete')): ?><div class="danger"><?= $used ? '<p class="muted">This file is in use, so it cannot be deleted. Remove it from the items above first.</p>' : btn_post('media_delete', ['id' => $id], 'Delete file', 'btn-danger', 'Delete this file permanently?') ?></div><?php endif; ?>
      </div></div>
    <?php layout_end();
}

/* =====================================================================  MENUS + FOOTER */
const LINK_TYPES = ['url' => 'Custom link', 'page' => 'Page', 'service' => 'Service', 'service_category' => 'Service category', 'project' => 'Project', 'post' => 'Blog post'];
function link_ref_opts(string $type): array
{
    return match ($type) { 'page' => rel_options('pages', 'title'), 'service' => rel_options('services', 'title'), 'service_category' => rel_options('service_categories', 'name'),
        'project' => rel_options('projects', 'title'), 'post' => rel_options('blog_posts', 'title'), default => [] };
}
function link_fields(array $r): string
{
    $lt = $r['link_type'] ?? 'url';
    $h = '<div class="field"><span class="flabel">Link to</span><select name="link_type" data-lt-select>';
    foreach (LINK_TYPES as $k => $l) $h .= '<option value="' . $k . '"' . ($lt === $k ? ' selected' : '') . '>' . $l . '</option>';
    $h .= '</select></div><div class="field"><span class="flabel">Target</span>';
    foreach (LINK_TYPES as $k => $l) {
        if ($k === 'url') { $h .= '<input data-lt="url" name="url" maxlength="300" placeholder="/about-us, #contact, https://…" value="' . e((string)($r['url'] ?? '')) . '"' . ($lt === 'url' ? '' : ' hidden') . '>'; continue; }
        $h .= '<select data-lt="' . $k . '" name="ref_' . $k . '"' . ($lt === $k ? '' : ' hidden') . '><option value="">— choose —</option>';
        foreach (link_ref_opts($k) as $id => $label) $h .= '<option value="' . (int)$id . '"' . ($lt === $k && (int)($r['ref_id'] ?? 0) === (int)$id ? ' selected' : '') . '>' . e($label) . '</option>';
        $h .= '</select>';
    }
    return $h . '<p class="fhelp">Internal links update automatically when a page or service URL changes.</p></div>';
}
/** → [row fields, error] */
function link_clean(): array
{
    $lt = isset(LINK_TYPES[$_POST['link_type'] ?? '']) ? $_POST['link_type'] : 'url';
    if ($lt === 'url') {
        $u = clean_line($_POST['url'] ?? '', 300);
        if ($u === '' || !preg_match('~^(https?://|/|#|mailto:|tel:|[a-z0-9-]+(\.html)?([#?].*)?$)~i', $u)) return [[], 'Enter a link starting with /, #, https://, mailto: or tel:'];
        return [['link_type' => 'url', 'url' => $u, 'ref_id' => null], null];
    }
    $id = (int)($_POST['ref_' . $lt] ?? 0);
    if (!isset(link_ref_opts($lt)[$id])) return [[], 'Choose what this link points to.'];
    return [['link_type' => $lt, 'ref_id' => $id, 'url' => null], null];
}
function link_label(array $r): string
{
    if (($r['link_type'] ?? 'url') === 'url') return (string)$r['url'];
    return LINK_TYPES[$r['link_type']] . ': ' . (link_ref_opts($r['link_type'])[(int)$r['ref_id']] ?? '(missing — choose again)');
}

function menus_screen(): void
{
    need('menus.view');
    $menus = Database::all('SELECT * FROM `menus` ORDER BY `id`'); if (!$menus) { layout_start('Menus', 'menus'); echo empty_state('No menus'); layout_end(); return; }
    $mid = (int)($_GET['menu'] ?? $menus[0]['id']); $menu = current(array_filter($menus, fn($m) => (int)$m['id'] === $mid)) ?: $menus[0]; $mid = (int)$menu['id'];
    $items = Database::all('SELECT * FROM `menu_items` WHERE `menu_id` = ? ORDER BY `sort_order`, `id`', [$mid]); $canE = Auth::can('menus.edit');
    $edit = isset($_GET['item']) ? ($_GET['item'] === 'new' ? ['label' => '', 'link_type' => 'page', 'target' => '_self', 'parent_id' => null, 'is_active' => 1] : Database::one('SELECT * FROM `menu_items` WHERE `id` = ? AND `menu_id` = ?', [(int)$_GET['item'], $mid])) : null;
    layout_start('Navigation Menus', 'menus', [['Navigation Menus', null]]);
    page_title('Navigation menus', 'Header and footer links. Use “Page/Service” links so URLs stay correct automatically.', $canE ? '<a class="btn" href="?p=menus&menu=' . $mid . '&item=new">' . ico('plus') . 'Add link</a>' : '');
    echo '<div class="tabs">'; foreach ($menus as $m) echo '<a class="' . ((int)$m['id'] === $mid ? 'on' : '') . '" href="?p=menus&menu=' . (int)$m['id'] . '">' . e($m['name']) . ' <small class="muted">' . e($m['location']) . '</small></a>'; echo '</div>';
    if ($edit !== null && $canE) {
        $tops = array_filter($items, fn($i) => !$i['parent_id'] && (int)$i['id'] !== (int)($edit['id'] ?? 0)); ?>
      <form method="post" class="card fpanel mb"><?= Csrf::field() ?><input type="hidden" name="act" value="menu_item_save"><input type="hidden" name="menu_id" value="<?= $mid ?>"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="field"><span class="flabel">Label <i class="req">*</i></span><input name="label" required maxlength="80" value="<?= e($edit['label']) ?>"></div>
        <div class="field"><span class="flabel">Parent (for dropdowns)</span><select name="parent_id"><option value="">— Top level —</option><?php foreach ($tops as $t): ?><option value="<?= (int)$t['id'] ?>" <?= (int)$edit['parent_id'] === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['label']) ?></option><?php endforeach; ?></select></div>
        <?= link_fields($edit) ?>
        <div class="field"><label class="switch"><input type="hidden" name="target" value="_self"><input type="checkbox" name="target" value="_blank" <?= $edit['target'] === '_blank' ? 'checked' : '' ?>><span></span>Open in new tab</label></div>
        <div class="field"><label class="switch"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" <?= $edit['is_active'] ? 'checked' : '' ?>><span></span>Visible</label></div>
        <div class="field wide row-end"><a class="btn-ghost" href="?p=menus&menu=<?= $mid ?>">Cancel</a><button class="btn" type="submit">Save link</button></div></form>
    <?php }
    if (!$items) { echo empty_state('This menu is empty', 'Add the first link.'); layout_end(); return; }
    $tree = []; foreach ($items as $i) if (!$i['parent_id']) $tree[] = $i;
    $kids = fn($pid) => array_values(array_filter($items, fn($i) => (int)$i['parent_id'] === (int)$pid));
    $li = fn($i, $child = false) => '<li data-id="' . (int)$i['id'] . '" class="' . ($i['is_active'] ? '' : 'off') . ($child ? ' child' : '') . '">' . ($canE ? '<span class="drag">' . ico('drag') . '</span>' : '')
        . '<div class="sec-main"><b>' . e($i['label']) . '</b><small class="muted">' . e(link_label($i)) . ($i['target'] === '_blank' ? ' · new tab' : '') . ($i['is_active'] ? '' : ' · hidden') . '</small></div>'
        . ($canE ? btn_post('menu_item_toggle', ['id' => $i['id'], 'menu' => $i['menu_id']], '<span class="tog ' . ($i['is_active'] ? 'on' : '') . '"></span>', 'tog-btn') . '<a class="ra" href="?p=menus&menu=' . (int)$i['menu_id'] . '&item=' . (int)$i['id'] . '">' . ico('pen') . '<span>Edit</span></a>'
        . btn_post('menu_item_delete', ['id' => $i['id'], 'menu' => $i['menu_id']], ico('trash'), 'ra red', 'Delete “' . $i['label'] . '”' . ($kids($i['id']) ? ' and its sub-links' : '') . '?') : '') . '</li>';
    echo '<div class="card"><ul class="sec-list" ' . ($canE ? 'data-sec-sort data-act="menu_reorder"' : '') . '>';
    foreach ($tree as $t) { echo $li($t); foreach ($kids($t['id']) as $k) echo $li($k, true); }
    echo '</ul></div><p class="fhelp mt">Drag to reorder. Sub-links stay under their parent.</p>';
    layout_end();
}

function footer_screen(): void
{
    need('menus.view');
    $secs = Database::all('SELECT * FROM `footer_sections` ORDER BY `sort_order`, `id`'); $canE = Auth::can('menus.edit');
    $links = []; foreach (Database::all('SELECT * FROM `footer_links` ORDER BY `sort_order`, `id`') as $l) $links[$l['section_id']][] = $l;
    $editS = isset($_GET['section']) ? ($_GET['section'] === 'new' ? ['title' => '', 'type' => 'links', 'content' => '', 'is_active' => 1] : Database::one('SELECT * FROM `footer_sections` WHERE `id` = ?', [(int)$_GET['section']])) : null;
    $editL = isset($_GET['link']) ? ($_GET['link'] === 'new' ? ['label' => '', 'link_type' => 'page', 'target' => '_self', 'is_active' => 1, 'section_id' => (int)($_GET['in'] ?? 0)] : Database::one('SELECT * FROM `footer_links` WHERE `id` = ?', [(int)$_GET['link']])) : null;
    layout_start('Footer Management', 'footer', [['Footer', null]]);
    page_title('Footer', 'Footer columns and links. Contact details and social links come from <a href="?p=settings&tab=contact">Settings</a>.', $canE ? '<a class="btn" href="?p=footer&section=new">' . ico('plus') . 'Add column</a>' : '');
    if ($canE && $editS !== null) { ?>
      <form method="post" class="card fpanel mb"><?= Csrf::field() ?><input type="hidden" name="act" value="footer_section_save"><input type="hidden" name="id" value="<?= (int)($editS['id'] ?? 0) ?>">
        <div class="field"><span class="flabel">Column title <i class="req">*</i></span><input name="title" required maxlength="80" value="<?= e($editS['title']) ?>"></div>
        <div class="field"><span class="flabel">Type</span><select name="type"><?php foreach (['links' => 'Links', 'text' => 'Text', 'contact' => 'Contact details (from Settings)', 'social' => 'Social links (from Settings)'] as $k => $l): ?><option value="<?= $k ?>" <?= $editS['type'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <div class="field wide"><span class="flabel">Text (for “Text” columns)</span><textarea name="content" rows="3" maxlength="2000"><?= e((string)$editS['content']) ?></textarea></div>
        <div class="field"><label class="switch"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" <?= $editS['is_active'] ? 'checked' : '' ?>><span></span>Visible</label></div>
        <div class="field row-end"><a class="btn-ghost" href="?p=footer">Cancel</a><button class="btn" type="submit">Save column</button></div></form>
    <?php }
    if ($canE && $editL) { ?>
      <form method="post" class="card fpanel mb"><?= Csrf::field() ?><input type="hidden" name="act" value="footer_link_save"><input type="hidden" name="id" value="<?= (int)($editL['id'] ?? 0) ?>">
        <div class="field"><span class="flabel">Label <i class="req">*</i></span><input name="label" required maxlength="80" value="<?= e($editL['label']) ?>"></div>
        <div class="field"><span class="flabel">Column</span><select name="section_id"><?php foreach ($secs as $s) if ($s['type'] === 'links'): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$editL['section_id'] === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['title']) ?></option><?php endif; ?></select></div>
        <?= link_fields($editL) ?>
        <div class="field"><label class="switch"><input type="hidden" name="target" value="_self"><input type="checkbox" name="target" value="_blank" <?= $editL['target'] === '_blank' ? 'checked' : '' ?>><span></span>Open in new tab</label></div>
        <div class="field"><label class="switch"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" <?= $editL['is_active'] ? 'checked' : '' ?>><span></span>Visible</label></div>
        <div class="field wide row-end"><a class="btn-ghost" href="?p=footer">Cancel</a><button class="btn" type="submit">Save link</button></div></form>
    <?php }
    if (!$secs) { echo empty_state('No footer columns', 'Add a column to start.'); layout_end(); return; }
    echo '<div class="fcols"' . ($canE ? ' data-sec-sort data-act="footer_section_reorder" data-items=".fcol"' : '') . '>';
    foreach ($secs as $s) {
        echo '<section class="card fcol' . ($s['is_active'] ? '' : ' off') . '" data-id="' . (int)$s['id'] . '"><div class="card-h">' . ($canE ? '<span class="drag">' . ico('drag') . '</span>' : '') . '<h2>' . e($s['title']) . '</h2><small class="muted">' . e($s['type']) . ($s['is_active'] ? '' : ' · hidden') . '</small><span class="grow"></span>'
            . ($canE ? '<a class="ra" href="?p=footer&section=' . (int)$s['id'] . '">' . ico('pen') . '</a>' . btn_post('footer_section_delete', ['id' => $s['id']], ico('trash'), 'ra red', 'Delete this column and its links?') : '') . '</div>';
        if ($s['type'] === 'links') {
            echo '<ul class="sec-list"' . ($canE ? ' data-sec-sort data-act="footer_link_reorder"' : '') . '>';
            foreach ($links[$s['id']] ?? [] as $l) echo '<li data-id="' . (int)$l['id'] . '" class="' . ($l['is_active'] ? '' : 'off') . '">' . ($canE ? '<span class="drag">' . ico('drag') . '</span>' : '') . '<div class="sec-main"><b>' . e($l['label']) . '</b><small class="muted">' . e(link_label($l)) . '</small></div>'
                . ($canE ? '<a class="ra" href="?p=footer&link=' . (int)$l['id'] . '">' . ico('pen') . '</a>' . btn_post('footer_link_delete', ['id' => $l['id']], ico('trash'), 'ra red', 'Delete this link?') : '') . '</li>';
            echo '</ul>' . (empty($links[$s['id']]) ? '<p class="muted">No links yet.</p>' : '') . ($canE ? '<a class="btn-ghost sm mt" href="?p=footer&link=new&in=' . (int)$s['id'] . '">' . ico('plus') . 'Add link</a>' : '');
        } elseif ($s['type'] === 'text') echo '<p class="pre">' . e((string)$s['content']) . '</p>';
        else echo '<p class="muted">Shows the ' . ($s['type'] === 'contact' ? 'contact details' : 'social links') . ' from Settings.</p>';
        echo '</section>';
    }
    echo '</div>';
    layout_end();
}

/* =====================================================================  ACTIONS */
function reorder_table(string $table, string $perm, string $where = '1=1', array $params = []): never
{
    need($perm); $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))));
    Database::transaction(function () use ($ids, $table, $where, $params) { foreach ($ids as $i => $id) Database::run("UPDATE `$table` SET `sort_order` = ? WHERE `id` = ? AND $where", array_merge([$i], [$id], $params)); });
    Activity::log('reorder', $table, null, count($ids) . ' items'); json_out(['ok' => true]);
}

function content_action(string $act): void
{
    switch ($act) {
        /* ---- sections */
        case 'section_add':
            need('pages.edit'); $pid = (int)($_POST['page_id'] ?? 0); $page = Database::one('SELECT * FROM `pages` WHERE `id` = ? AND `deleted_at` IS NULL', [$pid]);
            $types = section_types(); $type = (string)($_POST['type'] ?? '');
            if (!$page || !isset($types[$type]) || ($types[$type][1] === 'home' && $page['slug'] !== 'home')) go('p=pages', 'Choose a valid section type.', 'err');
            $key = $type; $n = 2; while (Database::value('SELECT 1 FROM `page_sections` WHERE `page_id` = ? AND `section_key` = ?', [$pid, $key])) $key = $type . '-' . $n++;
            $id = Database::insert('page_sections', ['page_id' => $pid, 'section_key' => $key, 'type' => $type, 'title' => null, 'settings' => '{}', 'sort_order' => (int)Database::value('SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `page_sections` WHERE `page_id` = ?', [$pid]), 'is_active' => 0, 'created_at' => now(), 'updated_at' => now()]);
            Activity::log('create', 'page_sections', (string)$id, "$type on {$page['slug']}");
            go('p=section&id=' . $id, 'Section added (hidden until you switch it on).');
        case 'section_save':
            need('pages.edit'); $r = Database::one('SELECT * FROM `page_sections` WHERE `id` = ?', [(int)($_POST['id'] ?? 0)]); if (!$r) go('p=pages', 'Section not found.', 'err');
            $types = section_types(); $t = $types[$r['type']] ?? [ucfirst($r['type']), 'page', ['eyebrow', 'title', 'subtitle', 'body'], []];
            [$settings, $err] = sec_clean($t, (array)($_POST['s'] ?? []), json_decode((string)$r['settings'], true) ?: []);
            if ($err) { $_SESSION['form_err'] = array_unique($err); go('p=section&id=' . $r['id'], '', 'err'); }
            $row = ['settings' => json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'is_active' => (int)!empty($_POST['is_active']), 'updated_at' => now()];
            foreach (['eyebrow' => 120, 'title' => 255] as $k => $max) if (in_array($k, $t[2], true)) $row[$k] = clean_line($_POST[$k] ?? '', $max) ?: null;
            if (in_array('subtitle', $t[2], true)) $row['subtitle'] = clean_text($_POST['subtitle'] ?? '', 2000) ?: null;
            if (in_array('body', $t[2], true)) $row['body'] = App\Core\Html::clean((string)($_POST['body'] ?? '')) ?: null;
            if (in_array('media', $t[2], true)) { $mid = (int)($_POST['media_id'] ?? 0); $row['media_id'] = $mid && media_src($mid) ? $mid : null; }
            Database::update('page_sections', $row, '`id` = ?', [(int)$r['id']]);
            Database::update('pages', ['updated_at' => now()], '`id` = ?', [(int)$r['page_id']]);
            Activity::log('update', 'page_sections', (string)$r['id'], $r['section_key']);
            $page = Database::one('SELECT * FROM `pages` WHERE `id` = ?', [(int)$r['page_id']]);
            go(($_POST['after'] ?? '') === 'close' ? sec_back($page) : 'p=section&id=' . $r['id'], 'Section saved.');
        case 'section_toggle': case 'section_delete': case 'section_duplicate':
            need('pages.edit'); $r = Database::one('SELECT * FROM `page_sections` WHERE `id` = ?', [(int)($_POST['id'] ?? 0)]); if (!$r) go('p=pages', 'Section not found.', 'err');
            $page = Database::one('SELECT * FROM `pages` WHERE `id` = ?', [(int)$r['page_id']]); $types = section_types();
            if ($act === 'section_toggle') { Database::update('page_sections', ['is_active' => (int)!$r['is_active'], 'updated_at' => now()], '`id` = ?', [(int)$r['id']]); Activity::log('update', 'page_sections', (string)$r['id'], $r['is_active'] ? 'hidden' : 'shown'); go(sec_back($page), $r['is_active'] ? 'Section hidden.' : 'Section visible.'); }
            if ($act === 'section_delete') {
                if ($page['slug'] === 'home' && ($types[$r['type']][1] ?? '') === 'home') go(sec_back($page), 'Core homepage sections can be hidden but not deleted.', 'err');
                Database::run('DELETE FROM `page_sections` WHERE `id` = ?', [(int)$r['id']]); Activity::log('delete', 'page_sections', (string)$r['id'], $r['section_key']); go(sec_back($page), 'Section deleted.');
            }
            $copy = $r; unset($copy['id']); $key = $r['type']; $n = 2; while (Database::value('SELECT 1 FROM `page_sections` WHERE `page_id` = ? AND `section_key` = ?', [$r['page_id'], $key])) $key = $r['type'] . '-' . $n++;
            $copy['section_key'] = $key; $copy['is_active'] = 0; $copy['sort_order'] = (int)$r['sort_order'] + 1; $copy['created_at'] = $copy['updated_at'] = now();
            $id = Database::insert('page_sections', $copy); Activity::log('duplicate', 'page_sections', (string)$id);
            go('p=section&id=' . $id, 'Copy created (hidden).');
        case 'section_reorder': $pid = (int)($_POST['page'] ?? 0); reorder_table('page_sections', 'pages.edit', '`page_id` = ?', [$pid]);

        /* ---- media */
        case 'media_upload_form':
            need('media.create'); $files = $_FILES['files'] ?? null; $ok = 0; $errs = [];
            if ($files && is_array($files['name'])) foreach ($files['name'] as $i => $n) {
                [$m, $e] = Upload::file(['name' => $n, 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]], 'library');
                $m ? $ok++ : $errs[] = "$n: $e";
            }
            go('p=media', $ok ? "$ok file(s) uploaded." . ($errs ? ' Not uploaded: ' . implode(' ', $errs) : '') : ($errs ? implode(' ', $errs) : 'Choose files to upload.'), $ok ? 'ok' : 'err');
        case 'media_save':
            need('media.edit'); $id = (int)($_POST['id'] ?? 0);
            [, $err] = App\Core\Repository::for('media')->update($id, ['alt_text' => (string)($_POST['alt_text'] ?? ''), 'title' => (string)($_POST['title'] ?? ''), 'caption' => (string)($_POST['caption'] ?? '')]);
            Activity::log('update', 'media', (string)$id); go('p=media&id=' . $id, $err ? implode(' ', $err) : 'Details saved.', $err ? 'err' : 'ok');
        case 'media_replace':
            need('media.edit'); $id = (int)($_POST['id'] ?? 0); $old = Database::one('SELECT * FROM `media` WHERE `id` = ? AND `deleted_at` IS NULL', [$id]); if (!$old) go('p=media', 'File not found.', 'err');
            [$m, $e] = Upload::file($_FILES['file'] ?? [], (string)$old['folder'], $id);
            if ($m && $m['kind'] !== $old['kind']) { /* allowed, but warn */ go('p=media&id=' . $id, 'Replaced — note the file type changed from ' . $old['kind'] . ' to ' . $m['kind'] . '.'); }
            go('p=media&id=' . $id, $m ? 'File replaced.' : (string)$e, $m ? 'ok' : 'err');
        case 'media_delete':
            need('media.delete'); $id = (int)($_POST['id'] ?? 0);
            if ($u = Upload::usage($id)) go('p=media&id=' . $id, 'In use: ' . implode(', ', $u), 'err');
            if (!media_force_delete($id)) go('p=media&id=' . $id, 'Could not delete this file.', 'err');
            go('p=media', 'File deleted.');
        case 'media_purge_unused':
            need('media.delete'); $n = 0;
            foreach (Database::all('SELECT `id` FROM `media` WHERE `deleted_at` IS NULL') as $m) if (!Upload::usage((int)$m['id']) && media_force_delete((int)$m['id'])) $n++;
            Activity::log('purge_unused', 'media', null, "$n files"); go('p=media', "$n unused file(s) deleted.");

        /* ---- menus */
        case 'menu_item_save':
            need('menus.edit'); $mid = (int)($_POST['menu_id'] ?? 0); $id = (int)($_POST['id'] ?? 0);
            if (!Database::value('SELECT 1 FROM `menus` WHERE `id` = ?', [$mid])) go('p=menus', 'Menu not found.', 'err');
            $label = clean_line($_POST['label'] ?? '', 80); [$link, $err] = link_clean(); if ($label === '') $err = 'Enter a label.';
            $parent = (int)($_POST['parent_id'] ?? 0) ?: null;
            if ($parent && ($parent === $id || !Database::value('SELECT 1 FROM `menu_items` WHERE `id` = ? AND `menu_id` = ? AND `parent_id` IS NULL', [$parent, $mid]))) $parent = null;
            if ($parent && $id && Database::value('SELECT 1 FROM `menu_items` WHERE `parent_id` = ?', [$id])) $err = 'This link has sub-links, so it must stay at the top level.';
            if ($err) go('p=menus&menu=' . $mid . '&item=' . ($id ?: 'new'), $err, 'err');
            $row = ['label' => $label, 'parent_id' => $parent, 'target' => ($_POST['target'] ?? '') === '_blank' ? '_blank' : '_self', 'is_active' => (int)!empty($_POST['is_active']), 'page_id' => $link['link_type'] === 'page' ? $link['ref_id'] : null, 'updated_at' => now()] + $link;
            if ($id) Database::update('menu_items', $row, '`id` = ? AND `menu_id` = ?', [$id, $mid]);
            else $id = (int)Database::insert('menu_items', $row + ['menu_id' => $mid, 'sort_order' => (int)Database::value('SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `menu_items` WHERE `menu_id` = ?', [$mid]), 'created_at' => now()]);
            Activity::log('update', 'menu_items', (string)$id, $label); go('p=menus&menu=' . $mid, 'Link saved.');
        case 'menu_item_toggle':
            need('menus.edit'); Database::run('UPDATE `menu_items` SET `is_active` = 1 - `is_active` WHERE `id` = ?', [(int)($_POST['id'] ?? 0)]); go('p=menus&menu=' . (int)($_POST['menu'] ?? 0), 'Updated.');
        case 'menu_item_delete':
            need('menus.edit'); $id = (int)($_POST['id'] ?? 0); Database::run('DELETE FROM `menu_items` WHERE `parent_id` = ?', [$id]); Database::run('DELETE FROM `menu_items` WHERE `id` = ?', [$id]);
            Activity::log('delete', 'menu_items', (string)$id); go('p=menus&menu=' . (int)($_POST['menu'] ?? 0), 'Link deleted.');
        case 'menu_reorder': reorder_table('menu_items', 'menus.edit');

        /* ---- footer */
        case 'footer_section_save':
            need('menus.edit'); $id = (int)($_POST['id'] ?? 0); $title = clean_line($_POST['title'] ?? '', 80);
            if ($title === '') go('p=footer&section=' . ($id ?: 'new'), 'Enter a title.', 'err');
            $row = ['title' => $title, 'type' => in_array($_POST['type'] ?? '', ['links', 'text', 'contact', 'social'], true) ? $_POST['type'] : 'links', 'content' => clean_text($_POST['content'] ?? '', 2000) ?: null, 'is_active' => (int)!empty($_POST['is_active']), 'updated_at' => now()];
            if ($id) Database::update('footer_sections', $row, '`id` = ?', [$id]); else $id = (int)Database::insert('footer_sections', $row + ['sort_order' => (int)Database::value('SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `footer_sections`'), 'created_at' => now()]);
            Activity::log('update', 'footer_sections', (string)$id, $title); go('p=footer', 'Column saved.');
        case 'footer_section_delete':
            need('menus.edit'); $id = (int)($_POST['id'] ?? 0); Database::run('DELETE FROM `footer_links` WHERE `section_id` = ?', [$id]); Database::run('DELETE FROM `footer_sections` WHERE `id` = ?', [$id]);
            Activity::log('delete', 'footer_sections', (string)$id); go('p=footer', 'Column deleted.');
        case 'footer_link_save':
            need('menus.edit'); $id = (int)($_POST['id'] ?? 0); $sid = (int)($_POST['section_id'] ?? 0); $label = clean_line($_POST['label'] ?? '', 80); [$link, $err] = link_clean();
            if (!Database::value("SELECT 1 FROM `footer_sections` WHERE `id` = ? AND `type` = 'links'", [$sid])) $err = 'Choose a links column.';
            if ($label === '') $err = 'Enter a label.';
            if ($err) go('p=footer&link=' . ($id ?: 'new') . '&in=' . $sid, $err, 'err');
            $row = ['section_id' => $sid, 'label' => $label, 'target' => ($_POST['target'] ?? '') === '_blank' ? '_blank' : '_self', 'is_active' => (int)!empty($_POST['is_active'])] + $link;
            if ($id) Database::update('footer_links', $row, '`id` = ?', [$id]); else $id = (int)Database::insert('footer_links', $row + ['sort_order' => (int)Database::value('SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `footer_links` WHERE `section_id` = ?', [$sid])]);
            Activity::log('update', 'footer_links', (string)$id, $label); go('p=footer', 'Link saved.');
        case 'footer_link_delete':
            need('menus.edit'); Database::run('DELETE FROM `footer_links` WHERE `id` = ?', [(int)($_POST['id'] ?? 0)]); go('p=footer', 'Link deleted.');
        case 'footer_section_reorder': reorder_table('footer_sections', 'menus.edit');
        case 'footer_link_reorder': reorder_table('footer_links', 'menus.edit');
    }
}

function media_force_delete(int $id): bool
{
    try {
        // detach from soft-deleted items (they no longer show anywhere) so the FK allows the delete
        foreach ([['services', 'image_id'], ['services', 'banner_media_id'], ['projects', 'cover_media_id'], ['pages', 'banner_media_id'], ['pages', 'featured_media_id'], ['blog_posts', 'cover_media_id'], ['team_members', 'photo_id'], ['testimonials', 'photo_id'], ['clients', 'logo_id']] as [$t, $c])
            Database::run("UPDATE `$t` SET `$c` = NULL WHERE `$c` = ? AND `deleted_at` IS NOT NULL", [$id]);
        Upload::destroy($id); Activity::log('delete', 'media', (string)$id); return true;
    } catch (\Throwable $e) { error_log('CCT media delete: ' . $e->getMessage()); return false; }
}
