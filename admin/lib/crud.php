<?php
/* ==========================================================
   Generic CRUD engine: list, form, save, bulk, duplicate, trash.
   Driven by app/config/admin.php (screens) + resources.php (rules).
   ========================================================== */
use App\Core\{Activity, Auth, Csrf, Database, Repository, Validator};

const SEO_TYPES = ['page', 'service', 'project', 'post', 'service_category', 'project_category', 'blog_category'];
const FAQ_TYPES = ['page' => ['pages', 'title'], 'service' => ['services', 'title'], 'project' => ['projects', 'title'], 'post' => ['blog_posts', 'title']];

function mod(string $key): ?array { return admin_cfg()['modules'][$key] ?? null; }
function mod_perm(array $m, string $action): string { return Repository::for($m['resource'])->def['perm'] . '.' . $action; }
function mod_fields(array $m): array { $f = []; foreach ($m['form'] as $group) foreach ($group as $fd) $f[$fd[0]] = $fd; return $f; }
function soft(array $m): bool { return !empty(Repository::for($m['resource'])->def['soft']); }
function label_col(array $m): string { return $m['columns'][array_search('link', array_column($m['columns'], 2), true) ?: 0][0]; }

/** id => label for a related table (alive rows only) */
function rel_options(string $resource, string $label, ?int $exclude = null): array
{
    static $cache = [];
    $k = "$resource.$label";
    if (!isset($cache[$k])) {
        if ($resource === 'users') $rows = Database::all("SELECT `id`, `name` AS l FROM `users` WHERE `deleted_at` IS NULL ORDER BY `name`");
        else {
            $r = Repository::for($resource); $t = $r->def['table'];
            $rows = Database::all("SELECT `id`, `$label` AS l FROM `$t`" . (!empty($r->def['soft']) ? ' WHERE `deleted_at` IS NULL' : '') . " ORDER BY `$label`");
        }
        $cache[$k] = array_column($rows, 'l', 'id');
    }
    $o = $cache[$k]; if ($exclude) unset($o[$exclude]); return $o;
}

/* ---------------------------------------------------------------- LIST */
function crud_list(string $key, array $m): void
{
    need(mod_perm($m, 'view'));
    $repo = Repository::for($m['resource']); $def = $repo->def; $isSoft = soft($m);
    $trash = $isSoft && !empty($_GET['trash']);
    $f = array_intersect_key((array)($_GET['f'] ?? []), $m['filters'] ?? []);
    $q = clean_line($_GET['q'] ?? '', 100);
    $sort = (string)($_GET['sort'] ?? ''); $dir = ($_GET['dir'] ?? '') === 'desc' ? 'desc' : 'asc';
    $per = in_array((int)($_GET['per'] ?? 20), [10, 20, 50, 100], true) ? (int)($_GET['per'] ?? 20) : 20;
    $res = $repo->paginate(['q' => $q, 'filter' => $f, 'sort' => $sort ?: null, 'dir' => $sort ? $dir : null, 'page' => (int)($_GET['pg'] ?? 1), 'per_page' => $per, 'trashed' => $trash]);
    $rows = $res['data']; $meta = $res['meta'];
    $canC = Auth::can(mod_perm($m, 'create')); $canE = Auth::can(mod_perm($m, 'edit')); $canD = Auth::can(mod_perm($m, 'delete'));
    $orderable = $canE && !$trash && isset($def['rules']['sort_order']) && !$q && !array_filter($f) && (!$sort || $sort === 'sort_order') && ($def['default'] ?? '') === 'sort_order';
    $trashCount = $isSoft ? (int)Database::value("SELECT COUNT(*) FROM `{$def['table']}` WHERE `deleted_at` IS NOT NULL") : 0;
    $base = ['p' => $key, 'q' => $q, 'trash' => $trash ? 1 : null, 'per' => $per !== 20 ? $per : null] + array_combine(array_map(fn($k) => "f[$k]", array_keys($f)), $f);

    // counts for "count:" columns
    $counts = [];
    foreach ($m['columns'] as $c) if (str_starts_with($c[2] ?? '', 'count:') && $rows) {
        [$t, $col] = explode('.', substr($c[2], 6));
        $soft = in_array($t, ['services', 'projects', 'blog_posts'], true) ? ' AND `deleted_at` IS NULL' : '';
        $counts[$c[0]] = array_column(Database::all("SELECT `$col` AS k, COUNT(*) AS n FROM `$t` WHERE `$col` IN (" . implode(',', array_map('intval', array_column($rows, 'id'))) . ")$soft GROUP BY `$col`"), 'n', 'k');
    }

    layout_start($m['title'], $m['nav'] ?? $key, [[$m['title'], null]]);
    $acts = ($canC && !$trash ? '<a class="btn" href="' . adm_url(['p' => $key, 'edit' => 'new']) . '">' . ico('plus') . 'Add ' . e(strtolower($m['singular'])) . '</a>' : '');
    page_title($m['title'], $trash ? 'Deleted items — restore them or delete permanently.' : e($m['empty'] ?? ''), $acts);
    if (!empty($m['tabs'])) { echo '<div class="tabs">'; foreach ($m['tabs'] as $tk => $tl) echo '<a class="' . ($tk === $key ? 'on' : '') . '" href="?p=' . $tk . '">' . e($tl) . '</a>'; echo '</div>'; }
    ?>
    <form class="toolbar" method="get" data-autosubmit>
      <input type="hidden" name="p" value="<?= e($key) ?>"><?php if ($trash): ?><input type="hidden" name="trash" value="1"><?php endif; ?>
      <label class="tsearch"><?= ico('search') ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search <?= e(strtolower($m['title'])) ?>…"></label>
      <?php foreach ($m['filters'] ?? [] as $col => $opts):
        if (is_string($opts)) { [$rt, $rl] = explode('.', substr($opts, 4)); $opts = rel_options($rt, $rl); } ?>
        <select name="f[<?= e($col) ?>]" aria-label="Filter"><option value=""><?= e(ucfirst(str_replace(['_id', '_', 'is '], ['', ' ', ''], $col))) ?>: all</option>
          <?php foreach ($opts as $v => $l): ?><option value="<?= e((string)$v) ?>" <?= (string)($f[$col] ?? '') === (string)$v ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
      <?php endforeach; ?>
      <?php if ($q || array_filter($f)): ?><a class="link" href="<?= adm_url(['p' => $key, 'trash' => $trash ? 1 : null]) ?>">Clear</a><?php endif; ?>
      <span class="grow"></span>
      <?php if ($isSoft): ?><a class="link" href="<?= adm_url(['p' => $key, 'trash' => $trash ? null : 1]) ?>"><?= $trash ? '← Back to list' : ico('trash') . 'Trash (' . $trashCount . ')' ?></a><?php endif; ?>
    </form>
    <?php if (!$rows) {
        echo empty_state($q || array_filter($f) ? 'Nothing matches this search' : ($trash ? 'Trash is empty' : 'No ' . strtolower($m['title']) . ' yet'),
            $q || array_filter($f) ? 'Try a different word or clear the filters.' : ($m['empty'] ?? ''),
            $canC && !$trash && !$q ? '<a class="btn" href="' . adm_url(['p' => $key, 'edit' => 'new']) . '">' . ico('plus') . 'Add the first one</a>' : '');
        layout_end(); return;
    } ?>
    <form method="post" class="card tbl-card" data-bulk>
      <?= Csrf::field() ?><input type="hidden" name="act" value="crud_bulk"><input type="hidden" name="m" value="<?= e($key) ?>"><input type="hidden" name="back" value="<?= e($_SERVER['QUERY_STRING'] ?? '') ?>">
      <div class="bulkbar" data-bulkbar hidden><b data-bulk-n>0</b> selected
        <select name="do" required><option value="">Choose action…</option>
          <?php if ($trash): ?><?php if ($canE): ?><option value="restore">Restore</option><?php endif; ?><?php if ($canD): ?><option value="purge">Delete permanently</option><?php endif; ?>
          <?php else: ?><?php if ($canE && isset($def['rules']['status'])): ?><option value="publish">Publish</option><option value="draft">Move to draft</option><?php endif; ?>
            <?php if ($canE && isset($def['rules']['is_active'])): ?><option value="enable">Enable</option><option value="disable">Disable</option><?php endif; ?>
            <?php if ($canD): ?><option value="delete">Delete</option><?php endif; ?><?php endif; ?></select>
        <button class="btn sm" type="submit" data-confirm="Apply this action to the selected items?">Apply</button></div>
      <div class="tbl-wrap"><table class="tbl"><thead><tr>
        <th class="cb"><input type="checkbox" data-check-all aria-label="Select all"></th><?php if ($orderable): ?><th class="drag-h"></th><?php endif; ?>
        <?php foreach ($m['columns'] as [$col, $label]):
            $sortable = in_array($col, $def['sort'] ?? [], true); $on = $sort === $col; ?>
          <th><?= $sortable ? '<a href="' . adm_url($base + ['sort' => $col, 'dir' => $on && $dir === 'asc' ? 'desc' : 'asc']) . '" class="' . ($on ? 'on ' . $dir : '') . '">' . e($label) . '</a>' : e($label) ?></th>
        <?php endforeach; ?><th class="acts-h"><span class="sr">Actions</span></th></tr></thead>
      <tbody <?= $orderable ? 'data-sortable data-m="' . e($key) . '"' : '' ?>>
      <?php foreach ($rows as $r): $id = (int)$r['id']; $edit = adm_url(['p' => $key, 'edit' => $id]); ?>
        <tr data-id="<?= $id ?>"><td class="cb"><input type="checkbox" name="ids[]" value="<?= $id ?>" aria-label="Select"></td><?php if ($orderable): ?><td class="drag" title="Drag to reorder"><?= ico('drag') ?></td><?php endif; ?>
        <?php foreach ($m['columns'] as $c): [$col, , $type] = $c + [2 => 'text']; $v = $r[$col] ?? null; ?>
          <td class="c-<?= e(explode(':', $type)[0]) ?>"><?php
            switch (true) {
                case $type === 'link': echo $trash || !$canE ? '<b>' . e((string)$v) . '</b>' : '<a class="strong" href="' . $edit . '">' . e((string)$v) . '</a>'; break;
                case $type === 'slug': echo '<code>/' . e((string)$v) . '</code>'; break;
                case $type === 'status': echo $canE && !$trash && in_array($v, ['published', 'draft'], true) ? btn_post('crud_toggle', ['m' => $key, 'id' => $id, 'field' => 'status', 'back' => $_SERVER['QUERY_STRING'] ?? ''], badge((string)$v), 'badge-btn') : badge((string)$v); break;
                case $type === 'bool': echo $canE && !$trash ? btn_post('crud_toggle', ['m' => $key, 'id' => $id, 'field' => $col, 'back' => $_SERVER['QUERY_STRING'] ?? ''], '<span class="tog ' . ($v ? 'on' : '') . '"></span>', 'tog-btn') : ($v ? 'Yes' : '—'); break;
                case $type === 'date': echo e(when($v)); break;
                case $type === 'num': echo $v === null ? '—' : (int)$v; break;
                case $type === 'min': echo $v ? (int)$v . ' min' : '—'; break;
                case $type === 'thumb': echo ($s = media_src((int)$v)) ? '<img class="thumb" src="' . e($s) . '" alt="" loading="lazy">' : '<span class="thumb ph"></span>'; break;
                case str_starts_with($type, 'rel:'): [$rt, $rl] = explode('.', substr($type, 4)); echo e(rel_options($rt, $rl)[$v] ?? '—'); break;
                case str_starts_with($type, 'count:'): echo (int)($counts[$col][$id] ?? 0); break;
                default: echo e(str_cut((string)$v, 80));
            } ?></td>
        <?php endforeach; ?>
          <td class="acts"><div class="row-acts">
            <?php if ($trash): ?>
              <?= $canE ? btn_post('crud_restore', ['m' => $key, 'id' => $id], ico('undo') . '<span>Restore</span>', 'ra') : '' ?>
            <?php else: ?>
              <?php if ($canE): ?><a class="ra" href="<?= $edit ?>" title="Edit"><?= ico('pen') ?><span>Edit</span></a><?php endif; ?>
              <?php if (!empty($m['preview'])): ?><a class="ra" href="<?= adm_url(['p' => 'preview', 'm' => $key, 'id' => $id]) ?>" target="_blank" title="Preview"><?= ico('eye') ?></a><?php endif; ?>
              <?php if (!empty($m['duplicate']) && $canC) echo btn_post('crud_duplicate', ['m' => $key, 'id' => $id], ico('copy'), 'ra', ''); ?>
              <?php if ($canD && !in_array($r['slug'] ?? '', $m['protect'] ?? [], true)) echo btn_post('crud_delete', ['m' => $key, 'id' => $id, 'back' => $_SERVER['QUERY_STRING'] ?? ''], ico('trash'), 'ra red', 'Delete “' . str_cut((string)($r[label_col($m)] ?? ''), 60) . '”?' . ($isSoft ? ' You can restore it from Trash.' : '')); ?>
            <?php endif; ?></div></td></tr>
      <?php endforeach; ?></tbody></table></div>
      <div class="tbl-foot"><span class="muted"><?= $meta['total'] ?> item<?= $meta['total'] === 1 ? '' : 's' ?><?= $orderable ? ' · drag rows to change the order' : '' ?></span>
        <span class="grow"></span>
        <select data-per aria-label="Rows per page"><?php foreach ([10, 20, 50, 100] as $n): ?><option value="<?= e(adm_url($base + ['per' => $n, 'sort' => $sort ?: null, 'dir' => $sort ? $dir : null])) ?>" <?= $per === $n ? 'selected' : '' ?>><?= $n ?> / page</option><?php endforeach; ?></select>
        <?php if ($meta['pages'] > 1): ?><nav class="pager"><?php for ($i = 1; $i <= $meta['pages']; $i++):
            if ($meta['pages'] > 7 && $i > 2 && $i < $meta['pages'] - 1 && abs($i - $meta['page']) > 1) { if ($i === 3 || $i === $meta['pages'] - 2) echo '<span>…</span>'; continue; } ?>
          <a class="<?= $i === $meta['page'] ? 'on' : '' ?>" href="<?= adm_url($base + ['sort' => $sort ?: null, 'dir' => $sort ? $dir : null, 'pg' => $i]) ?>"><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
      </div>
    </form>
    <?php layout_end();
}

/* ---------------------------------------------------------------- FORM */
function crud_form(string $key, array $m, string $idParam): void
{
    $repo = Repository::for($m['resource']);
    $id = $idParam === 'new' ? 0 : (int)$idParam;
    $row = $id ? $repo->find($id) : null;
    if ($id && !$row) go('p=' . $key, 'That item was not found (it may have been deleted).', 'err');
    need(mod_perm($m, $id ? 'edit' : 'create'));
    $old = $_SESSION['form_old'] ?? null; $errs = $_SESSION['form_err'] ?? []; unset($_SESSION['form_old'], $_SESSION['form_err']);
    if ($old && (int)($old['_id'] ?? -1) === $id) $row = array_merge($row ?? [], $old); else $errs = [];
    $row ??= [];
    $seo = !empty($m['seo']) && $id ? (Database::one('SELECT * FROM `seo_meta` WHERE `entity_type` = ? AND `entity_id` = ?', [$m['seo'], $id]) ?? []) : [];
    if ($old && isset($old['seo'])) $seo = array_merge($seo, (array)$old['seo']);
    $title = $id ? ($row[label_col($m)] ?? $m['singular']) : 'Add ' . strtolower($m['singular']);
    layout_start($title, $m['nav'] ?? $key, [[$m['title'], '?p=' . $key], [$id ? 'Edit' : 'Add new', null]]);
    $groups = $m['form']; if (!empty($m['seo'])) $groups['SEO'] = [['_seo', 'SEO', 'seo']];
    $preview = !empty($m['preview']) && $id ? '<a class="btn-ghost" target="_blank" href="' . adm_url(['p' => 'preview', 'm' => $key, 'id' => $id]) . '">' . ico('eye') . 'Preview</a>' : '';
    page_title((string)$title, $id && !empty($row['updated_at']) ? 'Last updated ' . e(when($row['updated_at'])) : '', $preview);
    if ($errs) echo '<div class="flash err">Please fix the highlighted fields' . (isset($errs['_']) ? ': ' . e($errs['_']) : '.') . '</div>';
    ?>
    <form method="post" class="eform" data-eform data-dirty-guard>
      <?= Csrf::field() ?><input type="hidden" name="act" value="crud_save"><input type="hidden" name="m" value="<?= e($key) ?>"><input type="hidden" name="id" value="<?= $id ?>">
      <?php if (count($groups) > 1): ?><div class="ftabs" role="tablist"><?php $i = 0; foreach ($groups as $g => $_): ?><button type="button" role="tab" class="<?= $i++ ? '' : 'on' ?>" data-ftab="<?= e(slugify($g)) ?>"><?= e($g) ?></button><?php endforeach; ?></div><?php endif; ?>
      <?php $i = 0; foreach ($groups as $g => $fields): ?>
        <section class="card fpanel" data-fpanel="<?= e(slugify($g)) ?>" <?= $i++ ? 'hidden' : '' ?>>
          <?php foreach ($fields as $fd) render_field($fd, $row, $errs, $key, $m, $id, $seo); ?>
        </section>
      <?php endforeach; ?>
      <div class="savebar"><a class="btn-ghost" href="?p=<?= e($key) ?>">Cancel</a><span class="grow"></span>
        <button class="btn-ghost" type="submit" name="after" value="stay">Save</button><button class="btn" type="submit" name="after" value="close">Save &amp; close</button></div>
    </form>
    <?php layout_end();
}

function field_wrap(string $name, string $label, array $o, array $errs, string $inner): void
{
    $err = $errs[$name] ?? null;
    echo '<div class="field' . ($err ? ' has-err' : '') . (!empty($o['wide']) ? ' wide' : '') . '"><label class="flabel" for="f-' . e($name) . '">' . e($label) . (!empty($o['required']) ? ' <i class="req">*</i>' : '') . '</label>'
        . $inner . ($err ? '<p class="ferr">' . e($err) . '</p>' : (!empty($o['help']) ? '<p class="fhelp">' . e($o['help']) . '</p>' : '')) . '</div>';
}

function render_field(array $fd, array $row, array $errs, string $key, array $m, int $id, array $seo): void
{
    [$name, $label, $type] = $fd; $o = $fd[3] ?? [];
    $v = $row[$name] ?? ($id ? null : ($o['default'] ?? null));
    $nm = e($name); $attr = 'id="f-' . $nm . '" name="' . $nm . '"' . (!empty($o['required']) ? ' required' : '') . (isset($o['max']) ? ' maxlength="' . (int)$o['max'] . '"' : '') . (isset($o['placeholder']) ? ' placeholder="' . e($o['placeholder']) . '"' : '');
    $count = isset($o['count']) ? ' data-count="' . (int)$o['count'] . '"' : '';
    switch ($type) {
        case 'text': field_wrap($name, $label, $o, $errs, '<input type="text" ' . $attr . $count . ' value="' . e((string)$v) . '">'); break;
        case 'number': field_wrap($name, $label, $o, $errs, '<input type="number" ' . $attr . (isset($o['min']) ? ' min="' . (int)$o['min'] . '"' : '') . ' value="' . e((string)$v) . '">'); break;
        case 'date': field_wrap($name, $label, $o, $errs, '<input type="date" ' . $attr . ' value="' . e($v ? substr((string)$v, 0, 10) : '') . '">'); break;
        case 'textarea': field_wrap($name, $label, $o, $errs, '<textarea rows="4" ' . $attr . $count . '>' . e((string)$v) . '</textarea>'); break;
        case 'slug': field_wrap($name, $label, $o + ['help' => 'Leave empty to create it from the name. Lowercase letters, numbers and dashes.'], $errs,
            '<div class="slug"><span>/</span><input type="text" ' . $attr . ' value="' . e((string)$v) . '" data-slug-from="' . e($o['from'] ?? 'title') . '"' . ($id ? ' data-locked' : '') . ' pattern="[a-z0-9\-]*"></div>'); break;
        case 'readonly': field_wrap($name, $label, $o, $errs, '<div class="ro">' . e($v === null || $v === '' ? '—' : (str_ends_with($name, '_at') ? date('d M Y, h:i A', strtotime((string)$v)) : (string)$v)) . '</div>'); break;
        case 'bool': echo '<div class="field"><label class="switch"><input type="hidden" name="' . $nm . '" value="0"><input type="checkbox" name="' . $nm . '" value="1" ' . ((int)$v ? 'checked' : '') . '><span></span>' . e($label) . '</label>' . (!empty($o['help']) ? '<p class="fhelp">' . e($o['help']) . '</p>' : '') . '</div>'; break;
        case 'select':
            $opts = isset($o['rel']) ? rel_options($o['rel'], $o['label'], $o['rel'] === $m['resource'] ? $id : null) : $o['options'];
            $h = '<select ' . $attr . '>' . (isset($o['empty']) ? '<option value="">' . e($o['empty']) . '</option>' : '');
            foreach ($opts as $k => $l) $h .= '<option value="' . e((string)$k) . '"' . ((string)$v === (string)$k ? ' selected' : '') . '>' . e($l) . '</option>';
            field_wrap($name, $label, $o, $errs, $h . '</select>'); break;
        case 'icon':
            $h = '<div class="icons">'; foreach ((require CCT_APP . '/config/icons.php') as $k => [$l, $_]) $h .= '<label title="' . e($l) . '"><input type="radio" name="' . $nm . '" value="' . e($k) . '"' . ((string)$v === $k ? ' checked' : '') . '><span>' . icon_svg($k) . '</span></label>';
            field_wrap($name, $label, $o, $errs, $h . '</div>'); break;
        case 'richtext':
            field_wrap($name, $label, $o + ['wide' => 1], $errs, '<div class="rte" data-rte><div class="rte-bar">'
                . '<button type="button" data-cmd="formatBlock" data-val="p" title="Paragraph">¶</button><button type="button" data-cmd="formatBlock" data-val="h2" title="Heading 2">H2</button><button type="button" data-cmd="formatBlock" data-val="h3" title="Heading 3">H3</button>'
                . '<button type="button" data-cmd="bold" title="Bold"><b>B</b></button><button type="button" data-cmd="italic" title="Italic"><i>I</i></button><button type="button" data-cmd="insertUnorderedList" title="Bullet list">• List</button><button type="button" data-cmd="insertOrderedList" title="Numbered list">1. List</button>'
                . '<button type="button" data-cmd="formatBlock" data-val="blockquote" title="Quote">❝</button><button type="button" data-cmd="link" title="Link">Link</button><button type="button" data-cmd="unlink" title="Remove link">Unlink</button><button type="button" data-cmd="image" title="Insert image">Image</button>'
                . '<button type="button" data-cmd="removeFormat" title="Clear formatting">Clear</button><span class="grow"></span><button type="button" data-cmd="html" title="Edit HTML">&lt;/&gt;</button></div>'
                . '<div class="rte-area" contenteditable="true"></div><textarea ' . $attr . ' class="rte-src" hidden>' . e((string)$v) . '</textarea></div>'); break;
        case 'media': field_wrap($name, $label, $o, $errs, media_input($name, $v ? (int)$v : null)); break;
        case 'cta':
            $c = is_array($v) ? $v : (json_decode((string)$v, true) ?: []);
            field_wrap($name, $label, $o + ['wide' => 1], $errs, '<div class="grid2">'
                . '<input type="text" name="' . $nm . '[heading]" placeholder="Heading" maxlength="160" value="' . e($c['heading'] ?? '') . '"><input type="text" name="' . $nm . '[text]" placeholder="Short text" maxlength="300" value="' . e($c['text'] ?? '') . '">'
                . '<input type="text" name="' . $nm . '[label]" placeholder="Button label" maxlength="60" value="' . e($c['label'] ?? '') . '"><input type="text" name="' . $nm . '[url]" placeholder="Button link e.g. /#contact" maxlength="300" value="' . e($c['url'] ?? '') . '"></div>'); break;
        case 'repeater':
            $items = $row[$name] ?? ($id ? Database::all("SELECT `title`, `description` FROM `{$o['table']}` WHERE `{$o['fk']}` = ? AND `type` = ? ORDER BY `sort_order`, `id`", [$id, $o['type']]) : []);
            $simple = !empty($o['simple']); $tpl = fn($i, $it) => '<div class="rep-row" data-rep-row><span class="drag">' . ico('drag') . '</span><div class="rep-in"><input type="text" name="' . $nm . '[' . $i . '][title]" placeholder="Title" maxlength="190" value="' . e($it['title'] ?? '') . '">'
                . ($simple ? '' : '<textarea rows="2" name="' . $nm . '[' . $i . '][description]" placeholder="Description (optional)" maxlength="2000">' . e($it['description'] ?? '') . '</textarea>') . '</div><button type="button" class="icon-btn red" data-rep-del title="Remove">' . ico('x') . '</button></div>';
            $h = '<div class="rep" data-rep data-name="' . $nm . '"><div class="rep-list" data-rep-list>'; foreach (array_values((array)$items) as $i => $it) $h .= $tpl($i, $it);
            $h .= '</div><template>' . $tpl('__i__', []) . '</template><button type="button" class="btn-ghost sm" data-rep-add>' . ico('plus') . 'Add ' . e(strtolower(rtrim($label, 's'))) . '</button></div>';
            field_wrap($name, $label, $o + ['wide' => 1], $errs, $h); break;
        case 'multi':
            $sel = isset($row[$name]) ? array_map('intval', (array)$row[$name]) : ($id ? array_map('intval', array_column(Database::all("SELECT `{$o['other']}` AS x FROM `{$o['pivot']}` WHERE `{$o['fk']}` = ?", [$id]), 'x')) : []);
            field_wrap($name, $label, $o + ['wide' => 1], $errs, multi_box($name, rel_options($o['rel'], $o['label'], !empty($o['self']) ? $id : null), $sel)); break;
        case 'faqs':
            $sel = isset($row[$name]) ? array_map('intval', (array)$row[$name]) : ($id ? array_map('intval', array_column(Database::all('SELECT `faq_id` FROM `faq_assignments` WHERE `entity_type` = ? AND `entity_id` = ? ORDER BY `sort_order`', [$m['faqs'], $id]), 'faq_id')) : []);
            $opts = array_column(Database::all('SELECT `id`, `question` FROM `faqs` WHERE `deleted_at` IS NULL ORDER BY `question`'), 'question', 'id');
            field_wrap($name, $label, $o + ['wide' => 1, 'help' => 'FAQs are managed once under Company Content → FAQs and can be shown on many pages.'], $errs, $opts ? multi_box($name, $opts, $sel) : '<p class="muted">No FAQs yet. <a href="?p=faqs&edit=new">Add one</a>.</p>'); break;
        case 'assign':
            $cur = []; if ($id) foreach (Database::all('SELECT `entity_type`, `entity_id` FROM `faq_assignments` WHERE `faq_id` = ?', [$id]) as $a) $cur[$a['entity_type']][] = (int)$a['entity_id'];
            if (isset($row['_assign'])) $cur = array_map(fn($a) => array_map('intval', (array)$a), (array)$row['_assign']);
            $h = '<div class="assign">'; foreach (FAQ_TYPES as $t => [$res, $lbl]) $h .= '<div><b>' . e(ucfirst($t === 'post' ? 'blog post' : $t)) . 's</b>' . multi_box("_assign[$t]", rel_options($res, $lbl), $cur[$t] ?? []) . '</div>';
            field_wrap($name, $label, $o + ['wide' => 1], $errs, $h . '</div>'); break;
        case 'gallery':
            $items = $id ? Database::all('SELECT `media_id`, `caption` FROM `project_media` WHERE `project_id` = ? ORDER BY `sort_order`, `id`', [$id]) : [];
            $tpl = fn($i, $mid, $cap) => '<div class="gal-item" data-rep-row><img src="' . e((string)media_src($mid)) . '" alt=""><input type="hidden" name="_gallery[' . $i . '][id]" value="' . (int)$mid . '"><input type="text" name="_gallery[' . $i . '][caption]" placeholder="Caption" maxlength="255" value="' . e((string)$cap) . '"><button type="button" class="icon-btn red" data-rep-del title="Remove">' . ico('x') . '</button></div>';
            $h = '<div class="gallery" data-gallery><div class="gal-list" data-rep-list>'; foreach ($items as $i => $it) if (media_src((int)$it['media_id'])) $h .= $tpl($i, (int)$it['media_id'], $it['caption']);
            field_wrap($name, $label, $o + ['wide' => 1, 'help' => 'Drag to reorder.'], $errs, $h . '</div><button type="button" class="btn-ghost sm" data-gal-add>' . ico('plus') . 'Add images</button></div>'); break;
        case 'sections':
            $secs = $id ? Database::all('SELECT `section_key`, `type`, `title`, `is_active` FROM `page_sections` WHERE `page_id` = ? ORDER BY `sort_order`', [$id]) : [];
            $h = $secs ? '<ul class="plain-list">' . implode('', array_map(fn($s) => '<li><b>' . e($s['title'] ?: $s['section_key']) . '</b> <small class="muted">' . e($s['type']) . ($s['is_active'] ? '' : ' · hidden') . '</small></li>', $secs)) . '</ul>' : '<p class="muted">No sections on this page yet.</p>';
            $h .= $id ? '<a class="btn-ghost sm mt" href="?' . (($row['slug'] ?? '') === 'home' ? 'p=homepage' : 'p=page_sections&page=' . $id) . '">' . ico('layers') . 'Open section builder</a>' : '<p class="fhelp">Save the page first, then add sections.</p>';
            field_wrap($name, $label, $o + ['wide' => 1, 'help' => 'Rich text, image + text, features, benefits, statistics, steps, FAQs, testimonials, gallery, video, CTA, related services and projects.'], $errs, $h); break;
        case 'seo': seo_panel($seo, $row, $errs); break;
    }
}

function media_input(string $name, ?int $mid): string
{
    $src = media_src($mid); $nm = e($name);
    return '<div class="mpick" data-mpick><div class="mpick-prev">' . ($src ? '<img src="' . e($src) . '" alt="">' : '<span class="muted">No file chosen</span>') . '</div>'
        . '<input type="hidden" name="' . $nm . '" value="' . ($mid ?: '') . '"><div class="mpick-acts"><button type="button" class="btn-ghost sm" data-mpick-open>' . ico('image') . 'Choose from library</button>'
        . '<button type="button" class="link red" data-mpick-clear' . ($src ? '' : ' hidden') . '>Remove</button></div></div>';
}
function multi_box(string $name, array $opts, array $sel): string
{
    if (!$opts) return '<p class="muted">Nothing to choose from yet.</p>';
    $h = '<div class="multi" data-multi>' . (count($opts) > 8 ? '<input type="search" class="multi-q" placeholder="Filter…" data-multi-q>' : '') . '<div class="multi-list">';
    foreach ($opts as $k => $l) $h .= '<label><input type="checkbox" name="' . e($name) . '[]" value="' . (int)$k . '"' . (in_array((int)$k, $sel, true) ? ' checked' : '') . '><span>' . e($l) . '</span></label>';
    return $h . '</div><input type="hidden" name="' . e($name) . '[]" value=""></div>';
}

function seo_panel(array $s, array $row, array $errs): void
{
    $title = $row['title'] ?? $row['name'] ?? '';
    $desc = $row['excerpt'] ?? $row['short_description'] ?? $row['summary'] ?? $row['description'] ?? '';
    $url = rtrim((string)\App\Core\Config::get('app.url', 'https://corecreationtech.com'), '/') . '/' . ($row['slug'] ?? '');
    $in = fn($k, $l, $max, $help = '', $type = 'text') => field_wrap("seo.$k", $l, ['help' => $help], $errs, $type === 'textarea'
        ? '<textarea rows="3" name="seo[' . $k . ']" maxlength="' . $max . '" data-count="' . ($max > 200 ? 160 : $max) . '" data-seo="' . $k . '">' . e((string)($s[$k] ?? '')) . '</textarea>'
        : '<input type="text" name="seo[' . $k . ']" maxlength="' . $max . '" ' . ($max <= 190 ? 'data-count="' . min($max, 60) . '"' : '') . ' data-seo="' . $k . '" value="' . e((string)($s[$k] ?? '')) . '">');
    echo '<div class="seo-grid"><div>';
    $in('meta_title', 'Meta title', 190, 'Best under 60 characters. Leave empty to use the name.');
    $in('meta_description', 'Meta description', 320, 'Best 120–160 characters.', 'textarea');
    $in('focus_keyword', 'Focus keyword', 120);
    $in('canonical_url', 'Canonical URL', 300, 'Leave empty for the default URL.');
    field_wrap('seo.robots', 'Robots', [], $errs, '<select name="seo[robots]">' . implode('', array_map(fn($r) => '<option' . (($s['robots'] ?? '') === $r ? ' selected' : '') . ' value="' . $r . '">' . ($r ?: 'Default (index, follow)') . '</option>', ['', 'index, follow', 'index, nofollow', 'noindex, follow', 'noindex, nofollow'])) . '</select>');
    $in('breadcrumb_title', 'Breadcrumb title', 120);
    echo '<h4 class="sub">Social sharing</h4>';
    $in('og_title', 'Open Graph title', 190); $in('og_description', 'Open Graph description', 320, '', 'textarea');
    field_wrap('seo.og_image_id', 'Open Graph image', ['help' => '1200 × 630 px works best'], $errs, media_input('seo[og_image_id]', !empty($s['og_image_id']) ? (int)$s['og_image_id'] : null));
    $in('twitter_title', 'X / Twitter title', 190); $in('twitter_description', 'X / Twitter description', 320, '', 'textarea');
    echo '<h4 class="sub">Structured data</h4>';
    field_wrap('seo.schema_type', 'Schema type', [], $errs, '<select name="seo[schema_type]">' . implode('', array_map(fn($r) => '<option' . (($s['schema_type'] ?? '') === $r ? ' selected' : '') . ' value="' . $r . '">' . ($r ?: 'Automatic') . '</option>', ['', 'WebPage', 'Service', 'CreativeWork', 'Article', 'BlogPosting', 'FAQPage', 'AboutPage', 'ContactPage', 'CollectionPage'])) . '</select>');
    field_wrap('seo.schema_json', 'Custom schema JSON (optional)', ['help' => 'Must be valid JSON. Only add facts that are true.'], $errs, '<textarea rows="5" class="mono" name="seo[schema_json]">' . e((string)($s['schema_json'] ?? '')) . '</textarea>');
    echo '</div><aside class="seo-prev"><p class="flabel">Google preview</p><div class="gprev"><small data-gp-url>' . e($url) . '</small><b data-gp-title data-fallback="' . e($title) . '">' . e($s['meta_title'] ?? '' ?: $title) . '</b><p data-gp-desc data-fallback="' . e(str_cut(strip_tags((string)$desc), 160)) . '">' . e($s['meta_description'] ?? '' ?: str_cut(strip_tags((string)$desc), 160)) . '</p></div>'
        . '<p class="flabel">Social preview</p><div class="sprev"><div class="sprev-img" data-sp-img>' . (($i = media_src(!empty($s['og_image_id']) ? (int)$s['og_image_id'] : null)) ? '<img src="' . e($i) . '" alt="">' : '') . '</div><div><small>' . e(parse_url($url, PHP_URL_HOST) ?: '') . '</small><b data-sp-title>' . e($s['og_title'] ?? '' ?: ($s['meta_title'] ?? '' ?: $title)) . '</b><p data-sp-desc>' . e(str_cut((string)($s['og_description'] ?? '' ?: ($s['meta_description'] ?? '')), 120)) . '</p></div></div></aside></div>';
}

/* ---------------------------------------------------------------- SAVE */
function crud_save(string $key, array $m): never
{
    $repo = Repository::for($m['resource']); $id = (int)($_POST['id'] ?? 0);
    need(mod_perm($m, $id ? 'edit' : 'create'));
    if ($id && !$repo->find($id)) go('p=' . $key, 'That item no longer exists.', 'err');
    $fields = mod_fields($m); $rules = $repo->def['rules']; $in = []; $errs = [];
    foreach ($fields as $name => $fd) {
        if (!array_key_exists($name, $rules) || in_array($fd[2], ['readonly'], true)) continue;
        $v = $_POST[$name] ?? null;
        if ($fd[2] === 'cta') { $c = array_filter(array_map(fn($x) => clean_line($x, 300), (array)$v)); $v = $c ? json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : ''; if (!empty($c['url']) && !preg_match('~^(https?://|/|#|mailto:|tel:)~i', $c['url'])) $errs[$name] = 'Button link must start with /, #, https://, mailto: or tel:'; }
        if ($fd[2] === 'bool') $v = (int)!empty($v);
        if ($fd[2] === 'select' && isset($fd[3]['options']) && $v !== null && $v !== '' && !isset($fd[3]['options'][$v])) $errs[$name] = 'Choose a valid option.';
        if ($fd[2] === 'select' && isset($fd[3]['rel']) && $v !== null && $v !== '' && !isset(rel_options($fd[3]['rel'], $fd[3]['label'])[(int)$v])) $errs[$name] = 'Choose a valid option.';
        if ($fd[2] === 'media' && $v !== null && $v !== '' && !media_src((int)$v)) $v = '';
        if ($name === 'external_url' && is_string($v) && $v !== '' && !preg_match('~^https?://~i', $v)) $v = 'https://' . $v;
        if ($name === 'parent_id' && $id && (int)$v === $id) $errs[$name] = 'A page cannot be its own parent.';
        if ($name === 'slug' && $m['resource'] === 'pages') {
            $cur = $id ? (string)Database::value('SELECT `slug` FROM `pages` WHERE `id` = ?', [$id]) : null;
            $want = $v !== null && $v !== '' ? slugify((string)$v) : slugify((string)($_POST['title'] ?? ''));
            if ($want !== $cur && in_array($want, App\Services\Site::RESERVED, true)) $errs[$name] = 'This URL is reserved by the website (' . $want . '). Choose another slug.';
        }
        $in[$name] = $v;
    }
    // SEO validation (before saving anything)
    $seoIn = null;
    if (!empty($m['seo']) && isset($_POST['seo'])) {
        [$seoIn, $se] = Validator::run((array)$_POST['seo'], ['meta_title' => 'nullable|max:190', 'meta_description' => 'nullable|text|max:320', 'focus_keyword' => 'nullable|max:120', 'canonical_url' => 'nullable|url|max:300',
            'robots' => 'nullable|max:80', 'og_title' => 'nullable|max:190', 'og_description' => 'nullable|text|max:320', 'og_image_id' => 'nullable|int', 'twitter_title' => 'nullable|max:190',
            'twitter_description' => 'nullable|text|max:320', 'breadcrumb_title' => 'nullable|max:120', 'schema_type' => 'nullable|max:60', 'schema_json' => 'nullable|json|max:20000']);
        foreach ($se as $k => $msg) $errs["seo.$k"] = $msg;
        if (!empty($seoIn['schema_json']) && !isset($errs['seo.schema_json'])) { [$ok, $why] = schema_validate_custom((string)$seoIn['schema_json']); if (!$ok) $errs['seo.schema_json'] = $why; }
        if (!empty($seoIn['schema_type']) && !in_array($seoIn['schema_type'], ['WebPage', 'Service', 'CreativeWork', 'Article', 'BlogPosting', 'FAQPage', 'AboutPage', 'ContactPage', 'CollectionPage'], true)) $errs['seo.schema_type'] = 'Choose a valid type.';
        if (!empty($seoIn['canonical_url']) && !preg_match('~^https?://~i', (string)$seoIn['canonical_url'])) $errs['seo.canonical_url'] = 'Canonical must be a full https:// address (leave empty for the default).';
        if (!empty($seoIn['robots']) && !in_array($seoIn['robots'], ['index, follow', 'index, nofollow', 'noindex, follow', 'noindex, nofollow'], true)) $errs['seo.robots'] = 'Choose a valid option.';
    }
    if (isset($m['validate'])) $errs += ($m['validate'])($in, $id);
    $before = $id ? $repo->find($id) : null;
    if (!$errs) {
        if ($id) [, $e] = $repo->update($id, $in); else [$newId, $e] = $repo->create($in);
        $errs = $e;
        if (!$id && !$e) $id = (int)$newId;
    }
    if ($errs) {
        $_SESSION['form_old'] = $_POST + ['_id' => (int)($_POST['id'] ?? 0)]; unset($_SESSION['form_old']['csrf']); $_SESSION['form_err'] = $errs;
        go('p=' . $key . '&edit=' . ((int)($_POST['id'] ?? 0) ?: 'new'), '', 'err');
    }
    Database::transaction(function () use ($m, $fields, $id, $seoIn) {
        foreach ($fields as $name => $fd) {
            $o = $fd[3] ?? []; $v = $_POST[$name] ?? null;
            if ($fd[2] === 'repeater') {
                Database::run("DELETE FROM `{$o['table']}` WHERE `{$o['fk']}` = ? AND `type` = ?", [$id, $o['type']]);
                $n = 0; foreach ((array)$v as $it) { $t = clean_line($it['title'] ?? '', 190); if ($t === '') continue;
                    Database::insert($o['table'], [$o['fk'] => $id, 'type' => $o['type'], 'title' => $t, 'description' => clean_text($it['description'] ?? '', 2000) ?: null, 'sort_order' => $n++]); }
            } elseif ($fd[2] === 'multi') {
                $valid = rel_options($o['rel'], $o['label'], !empty($o['self']) ? $id : null);
                Database::run("DELETE FROM `{$o['pivot']}` WHERE `{$o['fk']}` = ?", [$id]);
                foreach (array_unique(array_map('intval', (array)$v)) as $x) if (isset($valid[$x])) Database::insert($o['pivot'], [$o['fk'] => $id, $o['other'] => $x]);
            } elseif ($fd[2] === 'faqs') {
                Database::run('DELETE FROM `faq_assignments` WHERE `entity_type` = ? AND `entity_id` = ?', [$m['faqs'], $id]);
                $n = 0; foreach (array_unique(array_filter(array_map('intval', (array)$v))) as $x) if (Database::value('SELECT 1 FROM `faqs` WHERE `id` = ? AND `deleted_at` IS NULL', [$x])) Database::insert('faq_assignments', ['faq_id' => $x, 'entity_type' => $m['faqs'], 'entity_id' => $id, 'sort_order' => $n++]);
            } elseif ($fd[2] === 'assign') {
                Database::run('DELETE FROM `faq_assignments` WHERE `faq_id` = ?', [$id]);
                foreach (FAQ_TYPES as $t => [$res, $lbl]) { $valid = rel_options($res, $lbl);
                    foreach (array_unique(array_map('intval', (array)($_POST['_assign'][$t] ?? []))) as $x) if (isset($valid[$x])) Database::insert('faq_assignments', ['faq_id' => $id, 'entity_type' => $t, 'entity_id' => $x, 'sort_order' => 0]); }
            } elseif ($fd[2] === 'gallery') {
                Database::run('DELETE FROM `project_media` WHERE `project_id` = ?', [$id]);
                $n = 0; foreach ((array)$v as $it) { $mid = (int)($it['id'] ?? 0); if ($mid && media_src($mid)) Database::insert('project_media', ['project_id' => $id, 'media_id' => $mid, 'caption' => clean_line($it['caption'] ?? '', 255) ?: null, 'sort_order' => $n++]); }
            }
        }
        if ($seoIn !== null) {
            $seoIn = array_map(fn($x) => $x === '' ? null : $x, $seoIn);
            if (!empty($seoIn['og_image_id']) && !media_src((int)$seoIn['og_image_id'])) $seoIn['og_image_id'] = null;
            $ex = Database::value('SELECT `id` FROM `seo_meta` WHERE `entity_type` = ? AND `entity_id` = ?', [$m['seo'], $id]);
            if ($ex) Database::update('seo_meta', $seoIn + ['updated_at' => now()], '`id` = ?', [(int)$ex]);
            elseif (array_filter($seoIn)) Database::insert('seo_meta', $seoIn + ['entity_type' => $m['seo'], 'entity_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
        }
    });
    if (isset($m['after_save'])) ($m['after_save'])($id);
    $r = $repo->find($id);
    // published URL changed → permanent redirect from the old address (no loops, no chains)
    if ($before && isset($before['slug'], $r['slug']) && $before['slug'] !== $r['slug'] && ($before['status'] ?? 'published') === 'published' && ($pathFn = public_path_fn($m['resource'])))
        redirect_add($pathFn($before['slug']), $pathFn($r['slug']), 'auto: ' . $m['singular'] . ' URL changed');
    Activity::log((int)($_POST['id'] ?? 0) ? 'update' : 'create', $m['resource'], (string)$id, str_cut((string)($r[label_col($m)] ?? ''), 160));
    go(($_POST['after'] ?? '') === 'close' ? 'p=' . $key : 'p=' . $key . '&edit=' . $id, $m['singular'] . ' saved.');
}

/* ---------------------------------------------------------------- other actions */
function in_use(array $m, int $id): ?string
{
    foreach ($m['in_use'] ?? [] as [$t, $col, $what]) {
        $soft = in_array($t, ['services', 'projects', 'blog_posts', 'clients'], true) ? ' AND `deleted_at` IS NULL' : '';
        if ($n = (int)Database::value("SELECT COUNT(*) FROM `$t` WHERE `$col` = ?$soft", [$id])) return "It is used by $n $what. Move them to another category first.";
    }
    if ($m['resource'] === 'pages' && ($n = (int)Database::value('SELECT COUNT(*) FROM `pages` WHERE `parent_id` = ? AND `deleted_at` IS NULL', [$id]))) return "It has $n child page(s).";
    return null;
}

function crud_action(string $act, string $key, array $m): never
{
    $repo = Repository::for($m['resource']); $id = (int)($_POST['id'] ?? 0); $back = 'p=' . $key . (($b = (string)($_POST['back'] ?? '')) && str_starts_with($b, 'p=') ? substr($b, strlen('p=' . $key)) : '');
    $back = preg_replace('/[^\w=&%\[\]\-.+]/', '', $back) ?: 'p=' . $key;
    switch ($act) {
        case 'crud_toggle':
            need(mod_perm($m, 'edit')); $row = $repo->find($id); $field = (string)($_POST['field'] ?? '');
            if (!$row || !in_array($field, ['status', 'is_featured', 'is_active'], true) || !array_key_exists($field, $repo->def['rules'])) go($back, 'Not allowed.', 'err');
            $new = $field === 'status' ? ($row['status'] === 'published' ? 'draft' : 'published') : (int)!$row[$field];
            $repo->update($id, [$field => $new]);
            if (isset($m['after_save'])) ($m['after_save'])($id);
            Activity::log('update', $m['resource'], (string)$id, "$field → $new");
            if (is_ajax()) json_out(['ok' => true, 'value' => $new]);
            go($back, $field === 'status' ? ($new === 'published' ? 'Published.' : 'Moved to draft.') : 'Updated.');
        case 'crud_delete':
            need(mod_perm($m, 'delete')); $row = $repo->find($id); if (!$row) go($back, 'Already deleted.', 'err');
            if (in_array($row['slug'] ?? '', $m['protect'] ?? [], true)) go($back, 'This system page cannot be deleted.', 'err');
            if ($why = in_use($m, $id)) go($back, 'Cannot delete: ' . $why, 'err');
            $repo->delete($id); Activity::log('delete', $m['resource'], (string)$id, str_cut((string)($row[label_col($m)] ?? ''), 160));
            go($back, soft($m) ? 'Moved to Trash.' : 'Deleted.');
        case 'crud_restore':
            need(mod_perm($m, 'edit')); $repo->restore($id); Activity::log('restore', $m['resource'], (string)$id);
            go('p=' . $key . '&trash=1', 'Restored.');
        case 'crud_duplicate':
            need(mod_perm($m, 'create')); $row = $repo->find($id); if (!$row) go($back, 'Not found.', 'err');
            $new = crud_duplicate($m, $row); Activity::log('duplicate', $m['resource'], (string)$new, 'from #' . $id);
            go('p=' . $key . '&edit=' . $new, 'Copy created as a draft — edit and publish when ready.');
        case 'crud_bulk':
            $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? [])))); $do = (string)($_POST['do'] ?? '');
            if (!$ids) go($back, 'Select at least one item.', 'err');
            $done = 0; $skipped = [];
            foreach ($ids as $i) {
                if (in_array($do, ['publish', 'draft', 'enable', 'disable'], true)) { need(mod_perm($m, 'edit'));
                    $f = in_array($do, ['publish', 'draft'], true) ? ['status' => $do === 'publish' ? 'published' : 'draft'] : ['is_active' => (int)($do === 'enable')];
                    [$ok] = $repo->update($i, $f); if ($ok) { $done++; if (isset($m['after_save'])) ($m['after_save'])($i); } }
                elseif ($do === 'delete') { need(mod_perm($m, 'delete')); $row = $repo->find($i); if (!$row) continue;
                    if (in_array($row['slug'] ?? '', $m['protect'] ?? [], true) || in_use($m, $i)) { $skipped[] = $row[label_col($m)] ?? "#$i"; continue; }
                    $repo->delete($i); $done++; }
                elseif ($do === 'restore') { need(mod_perm($m, 'edit')); if ($repo->restore($i)) $done++; }
                elseif ($do === 'purge') { need(mod_perm($m, 'delete'));
                    try { $n = Database::run("DELETE FROM `{$repo->def['table']}` WHERE `id` = ? AND `deleted_at` IS NOT NULL", [$i])->rowCount(); $done += $n; } catch (\PDOException) { $skipped[] = "#$i"; } }
            }
            Activity::log('bulk_' . $do, $m['resource'], null, "$done item(s): " . implode(',', $ids));
            go($back, "$done item(s) updated." . ($skipped ? ' Skipped (in use or protected): ' . implode(', ', array_slice($skipped, 0, 5)) . '.' : ''), $done || !$skipped ? 'ok' : 'err');
        case 'crud_reorder':
            need(mod_perm($m, 'edit')); $ids = array_map('intval', (array)($_POST['ids'] ?? []));
            $repo->reorder($ids); Activity::log('reorder', $m['resource'], null, count($ids) . ' items');
            json_out(['ok' => true]);
    }
    go($back, 'Unknown action.', 'err');
}

function crud_duplicate(array $m, array $row): int
{
    $repo = Repository::for($m['resource']); $t = $repo->def['table']; $lc = label_col($m); $old = (int)$row['id'];
    return Database::transaction(function () use ($repo, $t, $lc, $row, $old, $m) {
        $copy = $row; unset($copy['id']);
        $copy[$lc] = str_cut($row[$lc] . ' (copy)', 190);
        if (isset($copy['slug'])) $copy['slug'] = $repo->uniqueSlug($copy[$lc]);
        if (isset($copy['status'])) $copy['status'] = 'draft';
        if (array_key_exists('published_at', $copy)) $copy['published_at'] = null;
        if (array_key_exists('is_featured', $copy)) $copy['is_featured'] = 0;
        if (array_key_exists('public_id', $copy)) unset($copy['public_id']);
        foreach (['created_at', 'updated_at'] as $c) if (array_key_exists($c, $copy)) $copy[$c] = now();
        if (array_key_exists('deleted_at', $copy)) $copy['deleted_at'] = null;
        if (array_key_exists('sort_order', $copy)) $copy['sort_order'] = (int)Database::value("SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `$t`");
        $new = Database::insert($t, $copy);
        foreach (mod_fields($m) as $fd) { $o = $fd[3] ?? [];
            if ($fd[2] === 'repeater') Database::run("INSERT INTO `{$o['table']}` (`{$o['fk']}`, `type`, `title`, `description`, `sort_order`) SELECT ?, `type`, `title`, `description`, `sort_order` FROM `{$o['table']}` WHERE `{$o['fk']}` = ? AND `type` = ?", [$new, $old, $o['type']]);
            if ($fd[2] === 'multi') Database::run("INSERT INTO `{$o['pivot']}` (`{$o['fk']}`, `{$o['other']}`) SELECT ?, `{$o['other']}` FROM `{$o['pivot']}` WHERE `{$o['fk']}` = ?", [$new, $old]);
            if ($fd[2] === 'gallery') Database::run('INSERT INTO `project_media` (`project_id`, `media_id`, `caption`, `sort_order`) SELECT ?, `media_id`, `caption`, `sort_order` FROM `project_media` WHERE `project_id` = ?', [$new, $old]);
        }
        if (!empty($m['faqs'])) Database::run('INSERT INTO `faq_assignments` (`faq_id`, `entity_type`, `entity_id`, `sort_order`) SELECT `faq_id`, `entity_type`, ?, `sort_order` FROM `faq_assignments` WHERE `entity_type` = ? AND `entity_id` = ?', [$new, $m['faqs'], $old]);
        if ($m['resource'] === 'faqs') Database::run('INSERT INTO `faq_assignments` (`faq_id`, `entity_type`, `entity_id`, `sort_order`) SELECT ?, `entity_type`, `entity_id`, `sort_order` FROM `faq_assignments` WHERE `faq_id` = ?', [$new, $old]);
        return (int)$new;
    });
}

/* ---------------------------------------------------------------- preview (admin-only, works for drafts) */
function crud_preview(string $key, array $m): void
{
    need(mod_perm($m, 'view'));
    $r = Repository::for($m['resource'])->find((int)($_GET['id'] ?? 0)); if (!$r) { http_response_code(404); exit('Not found'); }
    $title = $r['title'] ?? $r['name'] ?? ''; $img = media_src((int)($r['banner_media_id'] ?? $r['cover_media_id'] ?? $r['image_id'] ?? $r['featured_media_id'] ?? 0));
    page_head('Preview: ' . $title, 'preview'); ?>
    <div class="prev-bar"><b>Preview</b> · <?= badge((string)($r['status'] ?? 'draft')) ?> <span class="muted">Content preview only — the final page design comes with the public website pages.</span><a class="btn-ghost sm" href="?p=<?= e($key) ?>&edit=<?= (int)$r['id'] ?>">Back to editor</a></div>
    <article class="prev">
      <?php if ($img): ?><img class="prev-hero" src="<?= e($img) ?>" alt=""><?php endif; ?>
      <h1><?= e($r['banner_heading'] ?? '' ?: $title) ?></h1>
      <?php foreach (['subtitle', 'banner_description', 'short_description', 'summary', 'excerpt'] as $k) if (!empty($r[$k])) { echo '<p class="lead">' . e($r[$k]) . '</p>'; break; } ?>
      <div class="prose"><?= $r['content'] ?? $r['description'] ?? '' /* already sanitized on save */ ?></div>
      <?php foreach (['objectives' => 'Objectives', 'challenges' => 'Challenges', 'solutions' => 'Solutions', 'outcomes' => 'Outcomes'] as $k => $l) if (!empty($r[$k])) echo '<h2>' . $l . '</h2><p class="pre">' . e($r[$k]) . '</p>'; ?>
    </article>
    <?php page_foot();
}

/* ---------------------------------------------------------------- redirects */
function public_path_fn(string $resource): ?callable
{
    return match ($resource) {
        'pages' => fn($s) => in_array($s, ['home', 'work', 'services', 'blogs'], true) ? null : '/' . $s,
        'services' => fn($s) => '/services/' . $s, 'projects' => fn($s) => '/work/' . $s, 'blog_posts' => fn($s) => '/blogs/' . $s,
        'service_categories' => fn($s) => '/services/category/' . $s, 'blog_categories' => fn($s) => '/blogs/category/' . $s, 'tags' => fn($s) => '/blogs/tag/' . $s,
        default => null };
}
function redirect_norm(string $p): string { $p = '/' . trim(strtolower(trim($p)), '/'); return $p; }
/** add/replace a 301 from → to; removes loops and collapses chains (A→B→C becomes A→C) */
function redirect_add(?string $from, ?string $to, string $note = ''): void
{
    if (!$from || !$to) return;
    $from = redirect_norm($from); $to = preg_match('~^https?://~', $to) ? $to : redirect_norm($to);
    if ($from === $to || $from === '/') return;
    Database::transaction(function () use ($from, $to) {
        Database::run('DELETE FROM `redirects` WHERE `source_path` = ?', [$to]);                       // the new URL is live: never redirect it away
        Database::run('UPDATE `redirects` SET `target_url` = ?, `updated_at` = ? WHERE `target_url` = ?', [$to, now(), $from]);   // collapse chains
        Database::run('DELETE FROM `redirects` WHERE `source_path` = `target_url`');
        if ($id = Database::value('SELECT `id` FROM `redirects` WHERE `source_path` = ?', [$from])) Database::update('redirects', ['target_url' => $to, 'status_code' => 301, 'is_active' => 1, 'updated_at' => now()], '`id` = ?', [(int)$id]);
        else Database::insert('redirects', ['source_path' => $from, 'target_url' => $to, 'status_code' => 301, 'hits' => 0, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
    });
    Activity::log('create', 'redirects', null, "$from → $to $note");
}
/** validation for the Redirect Manager form */
function redirect_validate(array &$in, int $id): array
{
    $e = [];
    $src = redirect_norm((string)($in['source_path'] ?? '')); $in['source_path'] = $src;
    $t = trim((string)($in['target_url'] ?? ''));
    if (!preg_match('~^(https?://[^\s]+|/[^\s]*)$~i', $t)) $e['target_url'] = 'Use a path like /new-page or a full https:// address.';
    else $in['target_url'] = $t = preg_match('~^https?://~i', $t) ? $t : redirect_norm($t);
    if ($src === '/' ) $e['source_path'] = 'The homepage cannot be redirected.';
    if (preg_match('~^/(admin|api)(/|$)~', $src)) $e['source_path'] = 'Admin and API addresses cannot be redirected.';
    if ($src === $t) $e['target_url'] = 'From and To are the same (that would loop).';
    if (!$e && Database::value('SELECT 1 FROM `redirects` WHERE `source_path` = ? AND `target_url` = ? AND `is_active` = 1 AND `id` <> ?', [$t, $src, $id])) $e['target_url'] = 'There is already a redirect back from that address — this would create a loop.';
    if (!$e && Database::value('SELECT 1 FROM `redirects` WHERE `source_path` = ? AND `id` <> ?', [$src, $id])) $e['source_path'] = 'A redirect for this address already exists — edit that one instead.';
    if (!$e && ($next = Database::value('SELECT `target_url` FROM `redirects` WHERE `source_path` = ? AND `is_active` = 1 AND `id` <> ?', [$t, $id]))) $in['target_url'] = $next;   // avoid a chain
    return $e;
}
