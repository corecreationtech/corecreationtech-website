<?php
/* Non-generic screens: sign-in page, enquiries, account, JSON helpers. */
use App\Core\{Activity, Auth, Csrf, Database, Repository, Upload};

const ENQ_STATUS = ['new' => 'New', 'contacted' => 'Contacted', 'in_progress' => 'In progress', 'follow_up' => 'Follow-up', 'converted' => 'Converted', 'closed' => 'Closed', 'rejected' => 'Rejected', 'spam' => 'Spam'];

function auth_page(string $title, string $sub, string $act, string $err): never
{
    page_head($title, 'auth-body'); $setup = $act === 'setup'; ?>
    <main class="auth"><form method="post" class="auth-card" autocomplete="on">
      <img src="../assets/logo-dark.png" alt="CoreCreationTech" class="auth-logo"><h1><?= e($title) ?></h1><p class="muted"><?= e($sub) ?></p>
      <?php if ($err): ?><p class="flash err"><?= e($err) ?></p><?php endif; ?>
      <?php if (!empty($_SESSION['flash'])) { [$t, $m] = $_SESSION['flash']; unset($_SESSION['flash']); echo '<p class="flash ' . e($t) . '">' . e($m) . '</p>'; } ?>
      <?= Csrf::field() ?><input type="hidden" name="act" value="<?= e($act) ?>">
      <?php if ($setup): ?>
        <label>Install key<input name="install_key" required autocomplete="off"></label>
        <label>Your name<input name="name" maxlength="100"></label>
        <label>Username<input name="username" required maxlength="40" autocomplete="username"></label>
        <label>Email <small class="muted">for password reset</small><input type="email" name="email" maxlength="190" autocomplete="email"></label>
        <label>Password<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <label>Confirm password<input type="password" name="password2" required minlength="8" autocomplete="new-password"></label>
      <?php else: ?>
        <label>Username or email<input name="user" required autocomplete="username" maxlength="190" autofocus></label>
        <label>Password<input type="password" name="pass" required autocomplete="current-password"></label>
      <?php endif; ?>
      <button class="btn" type="submit"><?= $setup ? 'Create admin' : 'Sign in' ?></button>
      <?php if (!$setup): ?><a class="muted" href="?p=forgot">Forgot password?</a><?php endif; ?>
    </form></main>
    <?php page_foot(); exit;
}

function enquiries_with_services(string $where, array $params, int $limit = 1000): array
{
    $rows = Database::all("SELECT * FROM `enquiries` WHERE `deleted_at` IS NULL AND $where ORDER BY `created_at` DESC LIMIT $limit", $params);
    if (!$rows) return [];
    $in = implode(',', array_map('intval', array_column($rows, 'id'))); $svc = [];
    foreach (Database::all("SELECT `enquiry_id`, `label` FROM `enquiry_services` WHERE `enquiry_id` IN ($in) ORDER BY `id`") as $s) $svc[$s['enquiry_id']][] = $s['label'];
    foreach ($rows as &$r) $r['services'] = implode(', ', $svc[$r['id']] ?? []);
    return $rows;
}

/* ---------------- POST actions for these screens ---------------- */
function screen_action(string $act): void
{
    foreach (['system_action', 'content_action', 'seo_action'] as $fn) if (function_exists($fn)) $fn($act);
    if ($act === 'enq_update') {
        need('enquiries.edit');
        $id = (string)($_POST['id'] ?? ''); $q = Repository::for('enquiries')->find($id); if (!$q) go('p=enquiries', 'Not found.', 'err');
        $assignee = (int)($_POST['assigned_to'] ?? 0);
        if ($assignee && !Database::value("SELECT 1 FROM `users` WHERE `id` = ? AND `deleted_at` IS NULL AND `status` = 'active'", [$assignee])) $assignee = 0;
        $fu = (string)($_POST['follow_up_at'] ?? '');
        [, $err] = Repository::for('enquiries')->update($id, ['status' => (string)($_POST['status'] ?? 'new'), 'is_read' => 1, 'assigned_to' => $assignee ?: null, 'follow_up_at' => $fu !== '' ? $fu : null]);
        if ($err) go('p=enquiry&id=' . urlencode($id), implode(' ', $err), 'err');
        $note = clean_text($_POST['note'] ?? '', 2000);
        if ($note !== '') Database::insert('enquiry_notes', ['enquiry_id' => (int)$q['id'], 'user_id' => Auth::id(), 'note' => $note, 'created_at' => now()]);
        Activity::log('update', 'enquiries', $id, 'Status: ' . ($_POST['status'] ?? ''));
        go('p=enquiry&id=' . urlencode($id), 'Enquiry updated.');
    }
    if ($act === 'enq_delete') {
        need('enquiries.delete');
        $id = (string)($_POST['id'] ?? ''); Repository::for('enquiries')->delete($id); Activity::log('delete', 'enquiries', $id);
        go('p=enquiries', 'Enquiry deleted.');
    }
    if ($act === 'enq_read_all') {
        need('enquiries.edit');
        Database::run('UPDATE `enquiries` SET `is_read` = 1 WHERE `is_read` = 0 AND `deleted_at` IS NULL');
        go('p=enquiries', 'All marked as read.');
    }
    if ($act === 'password') {
        $e = Auth::changePassword((string)($_POST['cur'] ?? ''), (string)($_POST['pass'] ?? ''), (string)($_POST['pass2'] ?? ''));
        if (!$e) Activity::log('password_change', 'users', (string)Auth::id());
        go('p=account', $e ?? 'Password changed.', $e ? 'err' : 'ok');
    }
    if ($act === 'profile') {
        $email = clean_line($_POST['email'] ?? '', 190);
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) go('p=account', 'Enter a valid email address.', 'err');
        try { Database::update('users', ['name' => clean_line($_POST['name'] ?? '', 100) ?: Auth::user()['username'], 'email' => $email ?: null, 'updated_at' => now()], '`id` = ?', [Auth::id()]); }
        catch (\PDOException) { go('p=account', 'That email is already used by another admin.', 'err'); }
        go('p=account', 'Profile saved.');
    }
}

/* ---------------- screens ---------------- */
function screen(string $p): void
{
    if ($p === 'export') {
        need('enquiries.export');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="enquiries-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Date', 'Name', 'Business', 'Phone', 'Email', 'Services', 'Budget', 'Brief', 'Status', 'Source page', 'Referrer', 'UTM source', 'UTM medium', 'UTM campaign', 'Follow-up']);
        $safe = fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : $v;
        foreach (enquiries_with_services('1=1', [], 20000) as $q) fputcsv($out, array_map($safe, [$q['created_at'], $q['name'], $q['business'], $q['phone'], $q['email'], $q['services'], $q['budget'], $q['brief'], ENQ_STATUS[$q['status']] ?? $q['status'], $q['source_page'], $q['referrer'], $q['utm_source'], $q['utm_medium'], $q['utm_campaign'], $q['follow_up_at']]));
        Activity::log('export', 'enquiries');
        exit;
    }
    if ($p === 'enquiries') { enquiries_list(); return; }
    if ($p === 'enquiry') { enquiry_detail(); return; }
    if ($p === 'account') { account(); return; }
    $map = ['settings' => 'settings_screen', 'email' => 'email_screen', 'users' => 'users_screen', 'roles' => 'roles_screen', 'logs' => 'logs_screen', 'backups' => 'backups_screen', 'backup_download' => 'backup_download',
            'media' => 'media_screen', 'homepage' => 'sections_screen', 'page_sections' => 'sections_screen', 'section' => 'section_edit', 'menus' => 'menus_screen', 'footer' => 'footer_screen',
            'seo' => 'seo_overview', 'seo_pages' => 'seo_pages', 'schema' => 'schema_screen', 'sitemap' => 'sitemap_screen', 'ai' => 'ai_screen'];
    if (isset($map[$p]) && function_exists($map[$p])) { ($map[$p])(); return; }

    // screens of the next checkpoint
    $label = null; foreach (admin_cfg()['nav'] as $items) if (isset($items[$p])) { $label = $items[$p]; break; }
    if (!$label) go('', 'Page not found.', 'err');
    need($label[2]);
    layout_start($label[0], $p, [[$label[0], null]]);
    page_title($label[0]);
    echo empty_state('Being built in the next checkpoint', 'This screen is part of Part 2 · Checkpoint B. Everything else in the menu already works.');
    layout_end();
}

function enquiries_list(): void
{
    need('enquiries.view');
    $f = (string)($_GET['f']['status'] ?? ''); $qs = clean_line($_GET['q'] ?? '', 60);
    $where = '1=1'; $params = [];
    if (isset(ENQ_STATUS[$f])) { $where .= ' AND `status` = ?'; $params[] = $f; } else { $where .= " AND `status` <> 'spam'"; $f = ''; }
    if ($qs !== '') { $where .= ' AND (`name` LIKE ? OR `business` LIKE ? OR `phone` LIKE ? OR `email` LIKE ? OR `brief` LIKE ?)'; $like = '%' . addcslashes($qs, '%_\\') . '%'; array_push($params, $like, $like, $like, $like, $like); }
    $rows = enquiries_with_services($where, $params, 300);
    $unread = (int)Database::value('SELECT COUNT(*) FROM `enquiries` WHERE `is_read` = 0 AND `deleted_at` IS NULL');
    layout_start('Enquiries', 'enquiries', [['Enquiries', null]]);
    $acts = ($unread && Auth::can('enquiries.edit') ? btn_post('enq_read_all', [], 'Mark all read') : '') . (Auth::can('enquiries.export') ? '<a class="btn-ghost" href="?p=export">Export CSV</a>' : '');
    page_title('Enquiries', 'Every contact-form submission from the website.', $acts); ?>
    <form class="toolbar" method="get" data-autosubmit><input type="hidden" name="p" value="enquiries">
      <label class="tsearch"><?= ico('search') ?><input type="search" name="q" value="<?= e($qs) ?>" placeholder="Search name, phone, email, brief…"></label>
      <select name="f[status]"><option value="">All (except spam)</option><?php foreach (ENQ_STATUS as $k => $l): ?><option value="<?= $k ?>" <?= $f === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></form>
    <?php if (!$rows): echo empty_state($qs !== '' || $f !== '' ? 'Nothing matches this filter' : 'No enquiries yet', 'They appear here as soon as someone submits the contact form.');
    else: ?><div class="card list"><?php foreach ($rows as $q): ?>
      <a class="row <?= $q['is_read'] ? '' : 'unread' ?>" href="?p=enquiry&id=<?= urlencode($q['public_id']) ?>">
        <span class="who"><b><?= e($q['name']) ?></b><small><?= e($q['business'] ?: '—') ?> · +91 <?= e($q['phone']) ?></small></span>
        <span class="what"><?= e($q['services']) ?><small><?= e($q['budget']) ?></small></span>
        <?= badge($q['status']) ?><span class="when"><?= e(when($q['created_at'])) ?></span></a>
    <?php endforeach; ?></div><?php endif;
    layout_end();
}

function enquiry_detail(): void
{
    need('enquiries.view');
    $id = (string)($_GET['id'] ?? ''); $q = enquiries_with_services('`public_id` = ?', [$id])[0] ?? null;
    if (!$q) go('p=enquiries', 'Enquiry not found.', 'err');
    if (!$q['is_read'] && Auth::can('enquiries.edit')) Database::update('enquiries', ['is_read' => 1], '`id` = ?', [(int)$q['id']]);
    $notes = Database::all('SELECT n.`note`, n.`created_at`, u.`name` FROM `enquiry_notes` n LEFT JOIN `users` u ON u.`id` = n.`user_id` WHERE n.`enquiry_id` = ? ORDER BY n.`created_at` DESC', [(int)$q['id']]);
    $users = array_column(Database::all("SELECT `id`, `name` FROM `users` WHERE `deleted_at` IS NULL AND `status` = 'active' ORDER BY `name`"), 'name', 'id');
    $wa = 'https://wa.me/91' . $q['phone'] . '?text=' . rawurlencode('Hi ' . $q['name'] . ', thanks for contacting CoreCreationTech! ');
    layout_start($q['name'], 'enquiries', [['Enquiries', '?p=enquiries'], [$q['name'], null]]);
    page_title($q['name'], 'Received ' . date('d M Y, h:i A', strtotime($q['created_at'])) . ' · ' . ($q['mailed'] ? 'Email sent' : 'Email not sent (saved here only)'),
        '<a class="btn wa" href="' . e($wa) . '" target="_blank" rel="noopener">WhatsApp</a><a class="btn-ghost" href="tel:+91' . e($q['phone']) . '">Call</a>'); ?>
    <div class="detail">
      <dl class="card dl"><dt>Status</dt><dd><?= badge($q['status']) ?></dd><dt>Business / Brand</dt><dd><?= e($q['business'] ?: '—') ?></dd><dt>Phone</dt><dd>+91 <?= e($q['phone']) ?></dd>
        <?php if ($q['email']): ?><dt>Email</dt><dd><a href="mailto:<?= e($q['email']) ?>"><?= e($q['email']) ?></a></dd><?php endif; ?>
        <dt>Services</dt><dd><?= e($q['services'] ?: '—') ?></dd><dt>Budget</dt><dd><?= e($q['budget'] ?: '—') ?></dd><dt>Project brief</dt><dd class="pre"><?= e($q['brief'] ?: '—') ?></dd>
        <?php foreach (['source_page' => 'Source page', 'referrer' => 'Referrer', 'utm_source' => 'UTM source', 'utm_medium' => 'UTM medium', 'utm_campaign' => 'UTM campaign', 'utm_term' => 'UTM term', 'utm_content' => 'UTM content'] as $k => $l) if (!empty($q[$k])) echo '<dt>' . $l . '</dt><dd>' . e($q[$k]) . '</dd>'; ?>
        <?php foreach ($notes as $n): ?><dt>Note · <?= e($n['name'] ?? 'Admin') ?><br><small><?= date('d M, h:i A', strtotime($n['created_at'])) ?></small></dt><dd class="pre"><?= e($n['note']) ?></dd><?php endforeach; ?></dl>
      <?php if (Auth::can('enquiries.edit')): ?><form method="post" class="card stack"><?= Csrf::field() ?><input type="hidden" name="act" value="enq_update"><input type="hidden" name="id" value="<?= e($q['public_id']) ?>">
        <label class="field"><span class="flabel">Status</span><select name="status"><?php foreach (ENQ_STATUS as $s => $l): ?><option value="<?= $s ?>" <?= $q['status'] === $s ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
        <label class="field"><span class="flabel">Assigned to</span><select name="assigned_to"><option value="">— Nobody —</option><?php foreach ($users as $uid => $un): ?><option value="<?= (int)$uid ?>" <?= (int)$q['assigned_to'] === (int)$uid ? 'selected' : '' ?>><?= e($un) ?></option><?php endforeach; ?></select></label>
        <label class="field"><span class="flabel">Follow-up date</span><input type="date" name="follow_up_at" value="<?= e($q['follow_up_at'] ? substr($q['follow_up_at'], 0, 10) : '') ?>"></label>
        <label class="field"><span class="flabel">Add a private note</span><textarea name="note" rows="4" maxlength="2000" placeholder="Called on Monday, sending quote…"></textarea></label><button class="btn" type="submit">Save</button></form><?php endif; ?>
    </div>
    <?php if (Auth::can('enquiries.delete')): ?><div class="danger"><?= btn_post('enq_delete', ['id' => $q['public_id']], 'Delete enquiry', 'btn-danger', 'Delete this enquiry?') ?></div><?php endif;
    layout_end();
}

function account(): void
{
    $user = Auth::user();
    layout_start('My account', '', [['My account', null]]);
    page_title('My account', 'Signed in as <b>' . e($user['username']) . '</b> · ' . e($user['role_name'])); ?>
    <div class="detail">
      <form method="post" class="card stack"><?= Csrf::field() ?><input type="hidden" name="act" value="profile"><h2>Profile</h2>
        <label class="field"><span class="flabel">Name</span><input name="name" value="<?= e($user['name']) ?>" maxlength="100"></label>
        <label class="field"><span class="flabel">Email</span><input type="email" name="email" value="<?= e((string)$user['email']) ?>" maxlength="190"><span class="fhelp">Used for password reset.</span></label>
        <button class="btn" type="submit">Save profile</button></form>
      <form method="post" class="card stack"><?= Csrf::field() ?><input type="hidden" name="act" value="password"><h2>Change password</h2>
        <label class="field"><span class="flabel">Current password</span><input type="password" name="cur" required autocomplete="current-password"></label>
        <label class="field"><span class="flabel">New password</span><input type="password" name="pass" required minlength="8" autocomplete="new-password"></label>
        <label class="field"><span class="flabel">Confirm new password</span><input type="password" name="pass2" required minlength="8" autocomplete="new-password"></label>
        <button class="btn" type="submit">Update password</button></form>
    </div>
    <?php layout_end();
}

/* ---------------- JSON helpers ---------------- */
function api_search(): never
{
    $q = clean_line($_GET['q'] ?? '', 80); if (str_len($q) < 2) json_out(['ok' => true, 'results' => []]);
    $like = '%' . addcslashes($q, '%_\\') . '%'; $out = [];
    $src = [['pages', 'title', 'Page', 'pages.view'], ['services', 'title', 'Service', 'services.view'], ['projects', 'title', 'Project', 'projects.view'], ['blog_posts', 'title', 'Blog', 'blog.view'],
            ['faqs', 'question', 'FAQ', 'faqs.view'], ['team_members', 'name', 'Team', 'team.view'], ['testimonials', 'author_name', 'Testimonial', 'testimonials.view']];
    foreach ($src as [$t, $col, $k, $perm]) {
        if (!Auth::can($perm)) continue;
        foreach (Database::all("SELECT `id`, `$col` AS l FROM `$t` WHERE `deleted_at` IS NULL AND `$col` LIKE ? ORDER BY `$col` LIMIT 5", [$like]) as $r)
            $out[] = ['type' => $k, 'label' => $r['l'], 'url' => '?p=' . $t . '&edit=' . (int)$r['id']];
    }
    if (Auth::can('enquiries.view')) foreach (Database::all('SELECT `public_id`, `name`, `business` FROM `enquiries` WHERE `deleted_at` IS NULL AND (`name` LIKE ? OR `business` LIKE ? OR `phone` LIKE ? OR `email` LIKE ?) ORDER BY `created_at` DESC LIMIT 5', [$like, $like, $like, $like]) as $r)
        $out[] = ['type' => 'Enquiry', 'label' => $r['name'] . ($r['business'] ? ' · ' . $r['business'] : ''), 'url' => '?p=enquiry&id=' . urlencode($r['public_id'])];
    if (Auth::can('media.view')) foreach (Database::all('SELECT `id`, `original_name` FROM `media` WHERE `deleted_at` IS NULL AND (`original_name` LIKE ? OR `title` LIKE ? OR `alt_text` LIKE ?) LIMIT 5', [$like, $like, $like]) as $r)
        $out[] = ['type' => 'Media', 'label' => $r['original_name'], 'url' => '?p=media&q=' . urlencode($q)];
    json_out(['ok' => true, 'results' => array_slice($out, 0, 25)]);
}

function api_media(): never
{
    need('media.view');
    $kind = in_array($_GET['kind'] ?? '', ['image', 'video', 'audio', 'document'], true) ? $_GET['kind'] : '';
    $res = Repository::for('media')->paginate(['q' => $_GET['q'] ?? '', 'filter' => $kind ? ['kind' => $kind] : [], 'sort' => 'created_at', 'dir' => 'desc', 'page' => (int)($_GET['page'] ?? 1), 'per_page' => 40]);
    json_out(['ok' => true, 'meta' => $res['meta'], 'items' => array_map(fn($m) => ['id' => (int)$m['id'], 'url' => '../' . Upload::url($m), 'name' => $m['original_name'], 'kind' => $m['kind'] ?? 'image',
        'alt' => $m['alt_text'], 'w' => $m['width'], 'h' => $m['height'], 'size' => (int)$m['size_bytes']], $res['data'])]);
}

function api_upload(): never
{
    need('media.create');
    $files = $_FILES['files'] ?? null; if (!$files || !is_array($files['name'])) json_out(['ok' => false, 'error' => 'No file received.'], 422);
    $items = []; $errors = [];
    foreach ($files['name'] as $i => $n) {
        $f = ['name' => $n, 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
        [$m, $err] = Upload::file($f, preg_replace('/[^a-z0-9_-]/', '', (string)($_POST['folder'] ?? 'library')) ?: 'library');
        if ($m) $items[] = ['id' => (int)$m['id'], 'url' => '../' . Upload::url($m), 'name' => $m['original_name'], 'kind' => $m['kind']];
        else $errors[] = $n . ': ' . $err;
    }
    json_out(['ok' => (bool)$items, 'items' => $items, 'errors' => $errors], $items ? 200 : 422);
}
