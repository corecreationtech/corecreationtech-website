<?php
/* SYSTEM screens: Settings, Email, Users, Roles, Activity Logs, Backup & Restore. */
use App\Core\{Activity, Auth, Config, Crypto, Csrf, Database, Settings};
use App\Services\Mailer;

const BACKUP_SKIP = ['login_attempts', 'password_resets', 'sessions'];

/* ------------------------------------------------ settings */
function settings_tabs(): array
{
    return [
        'general' => ['General', [
            ['site.name', 'Website name', 'text', ['required' => 1]], ['site.tagline', 'Tagline', 'text'], ['site.url', 'Website URL', 'url', ['help' => 'e.g. https://corecreationtech.com']],
            ['site.description', 'Short description', 'textarea'], ['site.logo', 'Logo (header)', 'image'], ['site.logo_footer', 'Logo (footer)', 'image'], ['site.favicon', 'Favicon', 'image'],
            ['site.language', 'Language code', 'text', ['help' => 'e.g. en-IN']], ['site.timezone', 'Time zone', 'text', ['help' => 'e.g. Asia/Kolkata']],
            ['header.cta_label', 'Header button label', 'text'], ['header.cta_url', 'Header button link', 'link'], ['footer.description', 'Footer text', 'textarea'], ['faq.home_intro', 'FAQ block intro (home page and other pages)', 'textarea'], ['faq.service_intro', 'FAQ block intro on service pages', 'textarea', ['help' => '{service} is replaced with the service name, e.g. "SEO & AEO"']], ['footer.copyright', 'Copyright line', 'text', ['help' => '{year} is replaced with the current year']]]],
        'contact' => ['Contact', [
            ['contact.email', 'Public email', 'email'], ['contact.phone', 'Phone', 'text'], ['contact.whatsapp', 'WhatsApp number', 'text', ['help' => 'With country code, digits only, e.g. 919301601414']],
            ['contact.address', 'Address', 'textarea'], ['contact.city', 'City', 'text'], ['contact.region', 'State / region', 'text'], ['contact.country', 'Country', 'text'],
            ['contact.hours', 'Working hours', 'text'], ['contact.map_url', 'Google Maps link', 'url']]],
        'social' => ['Social', [['social.instagram', 'Instagram', 'url'], ['social.facebook', 'Facebook', 'url'], ['social.linkedin', 'LinkedIn', 'url'], ['social.youtube', 'YouTube', 'url'], ['social.x', 'X (Twitter)', 'url']]],
        'seo' => ['SEO defaults', [
            ['seo.default_title', 'Default meta title', 'text', ['count' => 60]], ['seo.default_description', 'Default meta description', 'textarea', ['count' => 160]], ['seo.og_image', 'Default social image', 'image'],
            ['seo.canonical_domain', 'Canonical domain', 'url', ['help' => 'Use one version, e.g. https://corecreationtech.com']], ['seo.robots', 'Default robots', 'select', ['options' => ['index, follow' => 'index, follow', 'noindex, nofollow' => 'noindex, nofollow (hide whole site)']]],
            ['seo.google_verification', 'Google Search Console code', 'text'], ['seo.bing_verification', 'Bing Webmaster code', 'text'], ['seo.twitter_handle', 'X / Twitter handle', 'text', ['help' => 'e.g. @corecreationtech']]]],
        'advanced' => ['Advanced', [
            ['advanced.maintenance', 'Maintenance mode', 'bool', ['help' => 'Shows a maintenance page to visitors (admins still see the site).']],
            ['advanced.cache_minutes', 'Content cache (minutes)', 'int', ['help' => '0 = no cache']], ['advanced.backup_keep', 'Backups to keep', 'int', ['help' => 'Older automatic backups are deleted']]]],
    ];
}

function setting_field(array $f, $v): string
{
    [$k, $label, $type] = $f; $o = $f[3] ?? []; $n = 's[' . e($k) . ']'; $id = 'f-' . e(str_replace('.', '-', $k));
    $count = isset($o['count']) ? ' data-count="' . (int)$o['count'] . '"' : '';
    $in = match ($type) {
        'textarea' => '<textarea id="' . $id . '" name="' . $n . '" rows="3"' . $count . '>' . e((string)$v) . '</textarea>',
        'bool' => '', 'int' => '<input type="number" min="0" id="' . $id . '" name="' . $n . '" value="' . e((string)$v) . '">',
        'select' => '<select id="' . $id . '" name="' . $n . '">' . implode('', array_map(fn($a, $b) => '<option value="' . e($a) . '"' . ((string)$v === (string)$a ? ' selected' : '') . '>' . e($b) . '</option>', array_keys($o['options']), $o['options'])) . '</select>',
        'image' => '<div class="mpick" data-mpick data-store="url"><div class="mpick-prev">' . ($v ? '<img src="../' . e(ltrim((string)$v, '/')) . '" alt="">' : '<span class="muted">No file chosen</span>') . '</div><input type="hidden" name="' . $n . '" value="' . e((string)$v) . '"><div class="mpick-acts"><button type="button" class="btn-ghost sm" data-mpick-open>' . ico('image') . 'Choose from library</button><button type="button" class="link red" data-mpick-clear' . ($v ? '' : ' hidden') . '>Remove</button></div></div>',
        default => '<input type="' . ($type === 'email' ? 'email' : 'text') . '" id="' . $id . '" name="' . $n . '" value="' . e((string)$v) . '"' . $count . (!empty($o['required']) ? ' required' : '') . '>',
    };
    if ($type === 'bool') return '<div class="field"><label class="switch"><input type="hidden" name="' . $n . '" value="0"><input type="checkbox" name="' . $n . '" value="1"' . ($v ? ' checked' : '') . '><span></span>' . e($label) . '</label>' . (!empty($o['help']) ? '<p class="fhelp">' . e($o['help']) . '</p>' : '') . '</div>';
    return '<div class="field' . ($type === 'textarea' ? ' wide' : '') . '"><label class="flabel" for="' . $id . '">' . e($label) . '</label>' . $in . (!empty($o['help']) ? '<p class="fhelp">' . e($o['help']) . '</p>' : '') . '</div>';
}

/** validate + save a list of setting fields from $_POST['s'] → error string or null */
function save_settings(array $fields): ?string
{
    $in = (array)($_POST['s'] ?? []); $clean = [];
    foreach ($fields as [$k, $label, $type]) {
        if (!array_key_exists($k, $in)) continue;
        $v = is_scalar($in[$k]) ? trim((string)$in[$k]) : '';
        switch ($type) {
            case 'bool': $v = $v === '1' ? '1' : '0'; break;
            case 'int': if ($v !== '' && !ctype_digit($v)) return "$label must be a whole number."; break;
            case 'email': if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) return "$label: enter a valid email."; break;
            case 'url': if ($v !== '' && !preg_match('~^https?://[^\s<>"]+$~i', $v)) return "$label must start with https://"; break;
            case 'link': if ($v !== '' && !preg_match('~^(https?://|/|#|mailto:|tel:)[^\s<>"]*$~i', $v)) return "$label must start with /, #, https://, mailto: or tel:"; break;
            case 'image': if ($v !== '' && !preg_match('~^(uploads|assets)/[A-Za-z0-9/_.-]+$~', ltrim($v, '/'))) return "$label: choose a file from the library."; $v = ltrim($v, '/'); break;
            case 'textarea': $v = clean_text($v, 4000); break;
            default: $v = clean_line($v, 300);
        }
        $clean[$k] = $v;
    }
    foreach ($clean as $k => $v) Settings::set($k, $v);
    return null;
}

function settings_screen(): void
{
    need('settings.view');
    $tabs = settings_tabs(); $tab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'general';
    layout_start('General Settings', 'settings', [['Settings', null]]);
    page_title('Settings', 'Company details, contact info and defaults used across the website.');
    echo '<div class="tabs">'; foreach ($tabs as $k => [$l]) echo '<a class="' . ($k === $tab ? 'on' : '') . '" href="?p=settings&tab=' . $k . '">' . e($l) . '</a>'; echo '<a href="?p=email">Email</a></div>';
    $can = Auth::can('settings.edit'); ?>
    <form method="post" class="eform" data-dirty-guard><?= Csrf::field() ?><input type="hidden" name="act" value="settings_save"><input type="hidden" name="tab" value="<?= e($tab) ?>">
      <section class="card fpanel"><?php foreach ($tabs[$tab][1] as $f) echo setting_field($f, Settings::get($f[0])); ?></section>
      <?php if ($can): ?><div class="savebar"><span class="grow"></span><button class="btn" type="submit">Save settings</button></div><?php endif; ?>
    </form>
    <?php layout_end();
}

/* ------------------------------------------------ email */
function email_screen(): void
{
    need('settings.edit');
    if (($re = Crypto::rekey((string)Settings::get('mail.smtp_pass_enc'))) !== null) Settings::set('mail.smtp_pass_enc', $re);   // after an install-key change
    $hasPass = (bool)Settings::get('mail.smtp_pass_enc') || (string)Config::get('mail.smtp_pass') !== ''; $cfgHost = Config::get('mail.smtp_host');
    layout_start('Email Settings', 'email', [['Email Settings', null]]);
    page_title('Email settings', 'Where enquiry notifications go and how the website sends email.'); ?>
    <form method="post" class="eform"><?= Csrf::field() ?><input type="hidden" name="act" value="email_save">
      <section class="card fpanel">
        <?= setting_field(['mail.notify_to', 'Send enquiry notifications to', 'email', ['help' => 'Empty = the address in config.php']], Settings::get('mail.notify_to')) ?>
        <?= setting_field(['mail.from_name', 'Sender name', 'text'], Settings::get('mail.from_name')) ?>
        <?= setting_field(['mail.from_email', 'Sender email (when not using SMTP)', 'email'], Settings::get('mail.from_email')) ?>
        <h4 class="sub">SMTP (Hostinger / custom SMTP — secrets live in <code>.env</code> or encrypted below)</h4>
        <?= setting_field(['mail.smtp_host', 'SMTP host', 'text', ['help' => 'Empty = use .env / config.php' . ($cfgHost ? ' (currently ' . $cfgHost . ')' : '')]], Settings::get('mail.smtp_host')) ?>
        <?= setting_field(['mail.smtp_port', 'Port', 'int', ['help' => '465 for SSL, 587 for TLS']], Settings::get('mail.smtp_port')) ?>
        <?= setting_field(['mail.smtp_secure', 'Encryption', 'select', ['options' => ['ssl' => 'SSL', 'tls' => 'TLS (STARTTLS)', 'none' => 'None']]], Settings::get('mail.smtp_secure')) ?>
        <?= setting_field(['mail.smtp_user', 'SMTP username', 'text'], Settings::get('mail.smtp_user')) ?>
        <div class="field"><label class="flabel" for="f-pass">SMTP password</label><input type="password" id="f-pass" name="smtp_pass" autocomplete="new-password" placeholder="<?= $hasPass ? '•••••••• configured (.env / encrypted) — leave empty to keep' : 'Not set' ?>">
          <p class="fhelp">Stored encrypted. It is never shown again.</p><?php if ($hasPass): ?><label class="chk"><input type="checkbox" name="smtp_pass_clear" value="1"> Remove saved password</label><?php endif; ?></div>
      </section>
      <div class="savebar"><span class="grow"></span><button class="btn" type="submit">Save email settings</button></div>
    </form>
    <form method="post" class="card stack narrow"><?= Csrf::field() ?><input type="hidden" name="act" value="email_test"><h2>Send a test email</h2>
      <label class="field"><span class="flabel">Send to</span><input type="email" name="to" required value="<?= e((string)(Auth::user()['email'] ?? '')) ?>"></label>
      <button class="btn-ghost" type="submit">Send test email</button></form>
    <?php layout_end();
}

/* ------------------------------------------------ users + roles */
function users_screen(): void
{
    need('users.view');
    $roles = array_column(Database::all('SELECT `id`, `name` FROM `roles` ORDER BY `id`'), 'name', 'id');
    if (isset($_GET['edit'])) {
        $id = $_GET['edit'] === 'new' ? 0 : (int)$_GET['edit']; need($id ? 'users.edit' : 'users.create');
        $u = $id ? Database::one('SELECT * FROM `users` WHERE `id` = ? AND `deleted_at` IS NULL', [$id]) : ['name' => '', 'username' => '', 'email' => '', 'role_id' => array_key_last($roles), 'status' => 'active'];
        if (!$u) go('p=users', 'User not found.', 'err');
        if ($old = $_SESSION['form_old'] ?? null) { $u = array_merge($u, $old); unset($_SESSION['form_old']); }
        $errs = $_SESSION['form_err'] ?? []; unset($_SESSION['form_err']);
        layout_start($id ? $u['name'] : 'Add user', 'users', [['Users', '?p=users'], [$id ? 'Edit' : 'Add', null]]);
        page_title($id ? 'Edit user' : 'Add user');
        if ($errs) echo '<div class="flash err">' . e(implode(' ', $errs)) . '</div>'; ?>
        <form method="post" class="eform"><?= Csrf::field() ?><input type="hidden" name="act" value="user_save"><input type="hidden" name="id" value="<?= $id ?>">
          <section class="card fpanel">
            <div class="field"><label class="flabel">Full name <i class="req">*</i></label><input name="name" required maxlength="100" value="<?= e($u['name']) ?>"></div>
            <div class="field"><label class="flabel">Username <i class="req">*</i></label><input name="username" required maxlength="40" value="<?= e($u['username']) ?>" autocomplete="off"></div>
            <div class="field"><label class="flabel">Email</label><input type="email" name="email" maxlength="190" value="<?= e((string)$u['email']) ?>"></div>
            <div class="field"><label class="flabel">Role</label><select name="role_id"><?php foreach ($roles as $rid => $rn): ?><option value="<?= $rid ?>" <?= (int)$u['role_id'] === (int)$rid ? 'selected' : '' ?>><?= e($rn) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label class="flabel">Status</label><select name="status"><option value="active">Active</option><option value="disabled" <?= $u['status'] === 'disabled' ? 'selected' : '' ?>>Disabled (cannot sign in)</option></select></div>
            <div class="field"></div>
            <div class="field"><label class="flabel"><?= $id ? 'New password' : 'Password <i class="req">*</i>' ?></label><input type="password" name="password" minlength="8" autocomplete="new-password" <?= $id ? 'placeholder="Leave empty to keep the current password"' : 'required' ?>></div>
            <div class="field"><label class="flabel">Confirm password</label><input type="password" name="password2" minlength="8" autocomplete="new-password"></div>
          </section>
          <div class="savebar"><a class="btn-ghost" href="?p=users">Cancel</a><span class="grow"></span><button class="btn" type="submit">Save user</button></div></form>
        <?php layout_end(); return;
    }
    $rows = Database::all('SELECT u.*, r.`name` AS role_name FROM `users` u JOIN `roles` r ON r.`id` = u.`role_id` WHERE u.`deleted_at` IS NULL ORDER BY u.`name`');
    layout_start('User Management', 'users', [['Users', null]]);
    page_title('Users', 'Who can sign in to the admin panel.', (Auth::can('users.edit') ? '<a class="btn-ghost" href="?p=roles">Roles &amp; permissions</a>' : '') . (Auth::can('users.create') ? '<a class="btn" href="?p=users&edit=new">' . ico('plus') . 'Add user</a>' : '')); ?>
    <div class="card tbl-card"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Last sign-in</th><th class="acts-h"></th></tr></thead><tbody>
    <?php foreach ($rows as $u): $me = (int)$u['id'] === Auth::id(); ?>
      <tr><td><b><?= e($u['name']) ?></b><?= $me ? ' <small class="muted">(you)</small>' : '' ?></td><td><?= e($u['username']) ?></td><td><?= e((string)$u['email'] ?: '—') ?></td><td><?= e($u['role_name']) ?></td><td><?= badge($u['status']) ?></td><td><?= e(when($u['last_login_at'])) ?></td>
        <td class="acts"><div class="row-acts"><?php if (Auth::can('users.edit')): ?><a class="ra" href="?p=users&edit=<?= (int)$u['id'] ?>"><?= ico('pen') ?><span>Edit</span></a><?php endif; ?>
          <?php if (!$me && Auth::can('users.delete')) echo btn_post('user_delete', ['id' => $u['id']], ico('trash'), 'ra red', 'Delete user “' . $u['name'] . '”? They will no longer be able to sign in.'); ?></div></td></tr>
    <?php endforeach; ?></tbody></table></div></div>
    <?php layout_end();
}

function roles_screen(): void
{
    need('users.edit');
    $roles = Database::all('SELECT * FROM `roles` ORDER BY `id`'); $perms = Database::all('SELECT * FROM `permissions` ORDER BY `module`, `id`');
    $has = []; foreach (Database::all('SELECT `role_id`, `permission_id` FROM `role_permissions`') as $r) $has[$r['role_id']][$r['permission_id']] = true;
    $byMod = []; foreach ($perms as $p) $byMod[$p['module']][] = $p;
    layout_start('Roles & permissions', 'users', [['Users', '?p=users'], ['Roles & permissions', null]]);
    page_title('Roles & permissions', 'Tick what each role may do. Super Admin always has full access.'); ?>
    <form method="post" class="card tbl-card"><?= Csrf::field() ?><input type="hidden" name="act" value="roles_save">
      <div class="tbl-wrap"><table class="tbl perm"><thead><tr><th>Permission</th><?php foreach ($roles as $r): ?><th><?= e($r['name']) ?></th><?php endforeach; ?></tr></thead><tbody>
      <?php foreach ($byMod as $mod => $ps): ?><tr class="grp-row"><td colspan="<?= count($roles) + 1 ?>"><?= e(ucfirst($mod)) ?></td></tr>
        <?php foreach ($ps as $p): ?><tr><td><?= e($p['name']) ?> <code><?= e($p['slug']) ?></code></td>
          <?php foreach ($roles as $r): $sa = $r['slug'] === 'super-admin'; ?><td><input type="checkbox" <?= $sa ? 'checked disabled' : 'name="perm[' . (int)$r['id'] . '][]" value="' . (int)$p['id'] . '"' . (isset($has[$r['id']][$p['id']]) ? ' checked' : '') ?> aria-label="<?= e($r['name'] . ': ' . $p['name']) ?>"></td><?php endforeach; ?></tr>
      <?php endforeach; endforeach; ?></tbody></table></div>
      <div class="tbl-foot"><span class="muted">Changes apply on the user's next page load.</span><span class="grow"></span><button class="btn" type="submit">Save permissions</button></div></form>
    <form method="post" class="card stack narrow"><?= Csrf::field() ?><input type="hidden" name="act" value="role_add"><h2>Add a role</h2>
      <label class="field"><span class="flabel">Role name</span><input name="name" required maxlength="60" placeholder="e.g. Blog Writer"></label>
      <label class="field"><span class="flabel">Description</span><input name="description" maxlength="255"></label><button class="btn-ghost" type="submit">Add role</button></form>
    <?php layout_end();
}

/* ------------------------------------------------ logs */
function logs_screen(): void
{
    need('logs.view');
    $w = '1=1'; $p = [];
    $uid = (int)($_GET['user'] ?? 0); if ($uid) { $w .= ' AND a.`user_id` = ?'; $p[] = $uid; }
    $act = preg_replace('/[^a-z_]/', '', (string)($_GET['action'] ?? '')); if ($act) { $w .= ' AND a.`action` = ?'; $p[] = $act; }
    $ent = preg_replace('/[^a-z_]/', '', (string)($_GET['entity'] ?? '')); if ($ent) { $w .= ' AND a.`entity_type` = ?'; $p[] = $ent; }
    $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : ''; if ($from) { $w .= ' AND a.`created_at` >= ?'; $p[] = "$from 00:00:00"; }
    $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : ''; if ($to) { $w .= ' AND a.`created_at` <= ?'; $p[] = "$to 23:59:59"; }
    $total = (int)Database::value("SELECT COUNT(*) FROM `activity_logs` a WHERE $w", $p);
    $per = 50; $pages = max(1, (int)ceil($total / $per)); $pg = min(max(1, (int)($_GET['pg'] ?? 1)), $pages);
    $rows = Database::all("SELECT a.*, u.`name` FROM `activity_logs` a LEFT JOIN `users` u ON u.`id` = a.`user_id` WHERE $w ORDER BY a.`id` DESC LIMIT $per OFFSET " . (($pg - 1) * $per), $p);
    $users = array_column(Database::all('SELECT `id`, `name` FROM `users` ORDER BY `name`'), 'name', 'id');
    $actions = array_column(Database::all('SELECT DISTINCT `action` FROM `activity_logs` ORDER BY `action`'), 'action');
    $ents = array_filter(array_column(Database::all('SELECT DISTINCT `entity_type` FROM `activity_logs` ORDER BY `entity_type`'), 'entity_type'));
    layout_start('Activity Logs', 'logs', [['Activity Logs', null]]);
    page_title('Activity logs', 'Who changed what, and when.'); ?>
    <form class="toolbar" method="get" data-autosubmit><input type="hidden" name="p" value="logs">
      <select name="user"><option value="">All users</option><?php foreach ($users as $k => $v): ?><option value="<?= (int)$k ?>" <?= $uid === (int)$k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
      <select name="action"><option value="">All actions</option><?php foreach ($actions as $a): ?><option <?= $act === $a ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?></select>
      <select name="entity"><option value="">All areas</option><?php foreach ($ents as $a): ?><option <?= $ent === $a ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?></select>
      <input type="date" name="from" value="<?= e($from) ?>" aria-label="From" class="w-auto"><input type="date" name="to" value="<?= e($to) ?>" aria-label="To" class="w-auto"><button class="btn-ghost sm">Filter</button>
      <?php if ($w !== '1=1'): ?><a class="link" href="?p=logs">Clear</a><?php endif; ?></form>
    <?php if (!$rows) { echo empty_state('No activity found'); layout_end(); return; } ?>
    <div class="card tbl-card"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>When</th><th>User</th><th>Action</th><th>Area</th><th>Details</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td title="<?= e($r['created_at']) ?>"><?= e(date('d M Y, h:i A', strtotime($r['created_at']))) ?></td><td><?= e($r['name'] ?? 'System / visitor') ?></td><td><code><?= e($r['action']) ?></code></td><td><?= e(str_replace('_', ' ', (string)$r['entity_type'])) ?><?= $r['entity_id'] ? ' <small class="muted">#' . e($r['entity_id']) . '</small>' : '' ?></td><td><?= e(str_cut((string)$r['description'], 120)) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <div class="tbl-foot"><span class="muted"><?= $total ?> entries</span><span class="grow"></span><?php if ($pages > 1): ?><nav class="pager">
      <?php if ($pg > 1): ?><a href="<?= e(adm_url(['p' => 'logs', 'user' => $uid ?: null, 'action' => $act, 'entity' => $ent, 'from' => $from, 'to' => $to, 'pg' => $pg - 1])) ?>">‹</a><?php endif; ?><a class="on"><?= $pg ?> / <?= $pages ?></a>
      <?php if ($pg < $pages): ?><a href="<?= e(adm_url(['p' => 'logs', 'user' => $uid ?: null, 'action' => $act, 'entity' => $ent, 'from' => $from, 'to' => $to, 'pg' => $pg + 1])) ?>">›</a><?php endif; ?></nav><?php endif; ?></div></div>
    <?php layout_end();
}

/* ------------------------------------------------ backups */
function backup_dir(): string { return CCT_ROOT . '/storage/backups'; }
function backup_tables(): array
{
    $pdo = Database::pdo();
    $names = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
        ? array_column(Database::all("SELECT `name` FROM sqlite_master WHERE `type` = 'table' AND `name` NOT LIKE 'sqlite_%' ORDER BY `name`"), 'name')
        : array_map(fn($r) => array_values($r)[0], Database::all('SHOW TABLES'));
    return array_values(array_diff($names, BACKUP_SKIP));
}
function backup_columns(string $t): array
{
    return Database::pdo()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' ? array_column(Database::all("PRAGMA table_info(`$t`)"), 'name') : array_column(Database::all("SHOW COLUMNS FROM `$t`"), 'Field');
}
/** writes storage/backups/cct-backup-*.json.gz → [file|null, error|null] */
function backup_create(string $note = 'manual'): array
{
    $dir = backup_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0750, true)) return [null, 'storage/backups is not writable on this hosting.'];
    if (!is_writable($dir)) return [null, 'storage/backups is not writable on this hosting.'];
    if (!function_exists('gzencode')) return [null, 'The zlib PHP extension is not available on this hosting.'];
    $data = []; $counts = [];
    foreach (backup_tables() as $t) { $data[$t] = Database::all("SELECT * FROM `$t`"); $counts[$t] = count($data[$t]); }
    $payload = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    $doc = json_encode(['format' => 'cct-backup', 'version' => 1, 'created_at' => now(), 'note' => clean_line($note, 60), 'by' => Auth::user()['username'] ?? 'system',
        'migrations' => array_column(Database::all('SELECT `version` FROM `schema_migrations` ORDER BY `version`'), 'version'), 'counts' => $counts, 'sha256' => hash('sha256', $payload)], JSON_UNESCAPED_SLASHES);
    $file = 'cct-backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.json.gz';
    if (@file_put_contents("$dir/$file", gzencode($doc . "\n" . $payload, 6)) === false) return [null, 'Could not write the backup file.'];
    @chmod("$dir/$file", 0640);
    backup_rotate();
    Activity::log('backup', 'backups', $file, $note);
    return [$file, null];
}
function backup_list(): array
{
    $out = [];
    foreach (glob(backup_dir() . '/cct-backup-*.json.gz') ?: [] as $f) $out[] = ['file' => basename($f), 'size' => filesize($f), 'time' => filemtime($f), 'meta' => backup_meta($f)];
    usort($out, fn($a, $b) => $b['time'] <=> $a['time']); return $out;
}
function backup_meta(string $path): ?array
{
    $gz = @gzopen($path, 'rb'); if (!$gz) return null;
    $line = gzgets($gz, 200000); gzclose($gz);
    $m = json_decode((string)$line, true); return is_array($m) && ($m['format'] ?? '') === 'cct-backup' ? $m : null;
}
function backup_rotate(): void
{
    $keep = max(3, (int)(Settings::get('advanced.backup_keep') ?: 10));
    foreach (array_slice(backup_list(), $keep) as $b) @unlink(backup_dir() . '/' . $b['file']);
}
function backup_path(string $file): ?string
{
    if (!preg_match('/^cct-backup-[0-9]{8}-[0-9]{6}-[a-f0-9]{6}\.json\.gz$/', $file)) return null;
    $p = backup_dir() . '/' . $file; return is_file($p) ? $p : null;
}
/** validates + restores → error string or null */
function backup_restore(string $path): ?string
{
    $raw = @gzdecode((string)file_get_contents($path, false, null, 0, 300 * 1048576));
    if ($raw === false || $raw === '') return 'This is not a valid backup file.';
    [$head, $payload] = array_pad(explode("\n", $raw, 2), 2, '');
    $m = json_decode($head, true);
    if (!is_array($m) || ($m['format'] ?? '') !== 'cct-backup' || (int)($m['version'] ?? 0) !== 1) return 'This is not a CoreCreationTech backup file.';
    if (!hash_equals((string)($m['sha256'] ?? ''), hash('sha256', $payload))) return 'The backup file is damaged (checksum does not match).';
    $data = json_decode($payload, true); if (!is_array($data)) return 'The backup data could not be read.';
    $current = backup_tables();
    foreach ($data as $t => $rows) {
        if (!in_array($t, $current, true)) return "Backup contains an unknown table ($t). It may be from a different version.";
        if (!is_array($rows)) return 'The backup data is invalid.';
        if ($rows) { $cols = backup_columns($t); foreach (array_keys($rows[0]) as $c) if (!in_array($c, $cols, true)) return "Column $t.$c does not exist in this database. Run the latest migrations first."; }
    }
    if (!isset($data['users']) || !array_filter($data['users'], fn($u) => empty($u['deleted_at']))) return 'Backup has no admin users — restoring it would lock you out.';
    $pdo = Database::pdo(); $sqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    [$safe, $err] = backup_create('before restore'); if ($err) return 'Could not create a safety backup first: ' . $err;
    $sqlite ? $pdo->exec('PRAGMA foreign_keys = OFF') : $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    try {
        Database::transaction(function () use ($data) {
            foreach (array_keys($data) as $t) Database::run("DELETE FROM `$t`");
            foreach ($data as $t => $rows) foreach ($rows as $r) Database::insert($t, $r);
        });
    } catch (\Throwable $e) {
        error_log('CCT restore failed: ' . $e->getMessage());
        return 'Restore failed and nothing was changed (' . str_cut($e->getMessage(), 120) . '). Safety backup: ' . $safe;
    } finally { $sqlite ? $pdo->exec('PRAGMA foreign_keys = ON') : $pdo->exec('SET FOREIGN_KEY_CHECKS = 1'); }
    return null;
}

function backups_screen(): void
{
    need('backups.view');
    $dir = backup_dir(); $writable = (is_dir($dir) || @mkdir($dir, 0750, true)) && is_writable($dir);
    $list = $writable ? backup_list() : []; $isSuper = (Auth::user()['role'] ?? '') === 'super-admin';
    layout_start('Backup & Restore', 'backups', [['Backup & Restore', null]]);
    page_title('Backup & restore', 'Database backups are saved in <code>storage/backups</code> (not reachable from the web).',
        $writable && Auth::can('backups.create') ? btn_post('backup_create', [], ico('archive') . 'Create backup now', 'btn') : '');
    if (!$writable) echo '<div class="flash err">Backups are not available: the folder <code>storage/backups</code> cannot be created or written on this hosting. Use phpMyAdmin → Export (or Hostinger → Backups) instead.</div>'; ?>
    <div class="card note"><b>What is included:</b> all website content, settings, users (password hashes only), enquiries and logs. <b>Not included:</b> uploaded files in <code>uploads/</code> — download those with your hosting file manager / FTP. Restore replaces the whole database; a safety backup is made automatically first.</div>
    <?php if ($writable && !$list): echo empty_state('No backups yet', 'Create your first backup with the button above.'); elseif ($list): ?>
    <div class="card tbl-card"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Backup</th><th>Created</th><th>Size</th><th>Contents</th><th class="acts-h"></th></tr></thead><tbody>
    <?php foreach ($list as $b): $m = $b['meta']; ?><tr><td><code><?= e($b['file']) ?></code><?= $m && $m['note'] !== 'manual' ? ' <small class="muted">' . e($m['note']) . '</small>' : '' ?></td>
      <td><?= e(date('d M Y, h:i A', $b['time'])) ?><br><small class="muted">by <?= e($m['by'] ?? '?') ?></small></td><td><?= number_format($b['size'] / 1024, 1) ?> KB</td>
      <td><?= $m ? (int)array_sum($m['counts']) . ' rows · ' . count($m['counts']) . ' tables' : '<span class="red">unreadable</span>' ?></td>
      <td class="acts"><div class="row-acts"><a class="ra" href="?p=backup_download&f=<?= urlencode($b['file']) ?>">Download</a>
        <?php if ($isSuper && $m): ?><button type="button" class="ra" data-restore="<?= e($b['file']) ?>">Restore</button><?php endif; ?>
        <?php if (Auth::can('backups.create')) echo btn_post('backup_delete', ['f' => $b['file']], ico('trash'), 'ra red', 'Delete this backup file?'); ?></div></td></tr><?php endforeach; ?>
    </tbody></table></div></div><?php endif; ?>
    <?php if ($isSuper && $writable): ?>
      <form method="post" enctype="multipart/form-data" class="card stack narrow" id="restore-form"><?= Csrf::field() ?><input type="hidden" name="act" value="backup_restore"><input type="hidden" name="f" value="">
        <h2>Restore</h2><p class="muted">Choose <b>Restore</b> on a backup above, or upload a <code>.json.gz</code> backup file made by this panel.</p>
        <label class="field"><span class="flabel">Backup file (optional)</span><input type="file" name="upload" accept=".gz"></label><p class="fhelp" data-restore-name></p>
        <label class="field"><span class="flabel">Your password</span><input type="password" name="password" required autocomplete="current-password"></label>
        <label class="field"><span class="flabel">Type RESTORE to confirm</span><input name="confirm" required pattern="RESTORE" autocomplete="off"></label>
        <button class="btn-danger" type="submit" data-confirm="This replaces ALL website data with the backup. Continue?">Restore database</button></form>
    <?php endif;
    layout_end();
}

/* ------------------------------------------------ actions */
function system_action(string $act): void
{
    switch ($act) {
        case 'settings_save':
            need('settings.edit'); $tabs = settings_tabs(); $tab = isset($tabs[$_POST['tab'] ?? '']) ? $_POST['tab'] : 'general';
            $err = save_settings($tabs[$tab][1]); if (!$err) Activity::log('update', 'settings', $tab);
            go('p=settings&tab=' . $tab, $err ?? 'Settings saved.', $err ? 'err' : 'ok');
        case 'email_save':
            need('settings.edit');
            $err = save_settings([['mail.notify_to', 'Notification email', 'email'], ['mail.from_name', 'Sender name', 'text'], ['mail.from_email', 'Sender email', 'email'], ['mail.smtp_host', 'SMTP host', 'text'],
                ['mail.smtp_port', 'Port', 'int'], ['mail.smtp_secure', 'Encryption', 'text'], ['mail.smtp_user', 'SMTP username', 'text']]);
            if (!$err && !in_array(Settings::get('mail.smtp_secure'), ['ssl', 'tls', 'none', null, ''], true)) Settings::set('mail.smtp_secure', 'ssl');
            if (!$err && !empty($_POST['smtp_pass_clear'])) Settings::set('mail.smtp_pass_enc', '');
            elseif (!$err && ($pw = (string)($_POST['smtp_pass'] ?? '')) !== '') Settings::set('mail.smtp_pass_enc', Crypto::encrypt($pw));
            if (!$err) Activity::log('update', 'settings', 'email', 'Email settings changed');
            go('p=email', $err ?? 'Email settings saved.', $err ? 'err' : 'ok');
        case 'email_test':
            need('settings.edit'); $to = clean_line($_POST['to'] ?? '', 190);
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) go('p=email', 'Enter a valid email address.', 'err');
            $ok = Mailer::send($to, 'Test email from your website admin', '<p>This is a test email from the CoreCreationTech admin panel. Email sending works.</p>', "This is a test email from the CoreCreationTech admin panel. Email sending works.");
            Activity::log('email_test', 'settings', null, $ok ? 'sent' : 'failed');
            go('p=email', $ok ? "Test email sent to $to — check the inbox (and spam)." : 'Sending failed. Check host, port, encryption, username and password (Gmail needs an App Password). Details are in storage/logs.', $ok ? 'ok' : 'err');
        case 'user_save':
            $id = (int)($_POST['id'] ?? 0); need($id ? 'users.edit' : 'users.create');
            $in = ['name' => clean_line($_POST['name'] ?? '', 100), 'username' => trim((string)($_POST['username'] ?? '')), 'email' => clean_line($_POST['email'] ?? '', 190), 'password' => (string)($_POST['password'] ?? ''), 'password2' => (string)($_POST['password2'] ?? '')];
            $role = (int)($_POST['role_id'] ?? 0); $status = ($_POST['status'] ?? '') === 'disabled' ? 'disabled' : 'active';
            $errs = Auth::checkUserInput($in, !$id || $in['password'] !== '');
            if ($in['name'] === '') $errs['name'] = 'Enter a name.';
            if (!Database::value('SELECT 1 FROM `roles` WHERE `id` = ?', [$role])) $errs['role'] = 'Choose a role.';
            if (Database::value('SELECT 1 FROM `users` WHERE `username` = ? AND `id` <> ?', [$in['username'], $id])) $errs['username'] = 'That username is taken.';
            if ($in['email'] !== '' && Database::value('SELECT 1 FROM `users` WHERE `email` = ? AND `id` <> ? AND `deleted_at` IS NULL', [$in['email'], $id])) $errs['email'] = 'That email is used by another user.';
            $superRole = (int)Database::value("SELECT `id` FROM `roles` WHERE `slug` = 'super-admin'");
            if ($id && ($id === Auth::id()) && ($status === 'disabled' || $role !== (int)Auth::user()['role_id'])) $errs['_'] = 'You cannot disable yourself or change your own role.';
            if ($id && !$errs && (int)Database::value('SELECT `role_id` FROM `users` WHERE `id` = ?', [$id]) === $superRole && ($role !== $superRole || $status === 'disabled')
                && (int)Database::value("SELECT COUNT(*) FROM `users` WHERE `role_id` = ? AND `status` = 'active' AND `deleted_at` IS NULL", [$superRole]) <= 1) $errs['_'] = 'There must be at least one active Super Admin.';
            if ($role === $superRole && (Auth::user()['role'] ?? '') !== 'super-admin') $errs['role'] = 'Only a Super Admin can create or promote Super Admins.';
            if ($errs) { $_SESSION['form_old'] = array_diff_key($_POST, ['password' => 1, 'password2' => 1, 'csrf' => 1]); $_SESSION['form_err'] = $errs; go('p=users&edit=' . ($id ?: 'new'), '', 'err'); }
            $row = ['name' => $in['name'], 'username' => $in['username'], 'email' => $in['email'] ?: null, 'role_id' => $role, 'status' => $status, 'updated_at' => now()];
            if ($in['password'] !== '') $row += ['password_hash' => password_hash($in['password'], PASSWORD_DEFAULT), 'password_changed_at' => now()];
            if ($id) Database::update('users', $row, '`id` = ?', [$id]); else $id = (int)Database::insert('users', $row + ['created_at' => now()]);
            Activity::log((int)($_POST['id'] ?? 0) ? 'update' : 'create', 'users', (string)$id, $in['username']);
            go('p=users', 'User saved.');
        case 'user_delete':
            need('users.delete'); $id = (int)($_POST['id'] ?? 0);
            if ($id === Auth::id()) go('p=users', 'You cannot delete yourself.', 'err');
            $superRole = (int)Database::value("SELECT `id` FROM `roles` WHERE `slug` = 'super-admin'");
            if ((int)Database::value('SELECT `role_id` FROM `users` WHERE `id` = ?', [$id]) === $superRole && (int)Database::value("SELECT COUNT(*) FROM `users` WHERE `role_id` = ? AND `status` = 'active' AND `deleted_at` IS NULL", [$superRole]) <= 1) go('p=users', 'There must be at least one active Super Admin.', 'err');
            Database::update('users', ['deleted_at' => now(), 'status' => 'disabled', 'email' => null, 'username' => 'deleted-' . $id . '-' . bin2hex(random_bytes(2))], '`id` = ?', [$id]);
            Activity::log('delete', 'users', (string)$id); go('p=users', 'User deleted.');
        case 'roles_save':
            need('users.edit'); $valid = array_column(Database::all('SELECT `id` FROM `permissions`'), 'id');
            Database::transaction(function () use ($valid) {
                foreach (Database::all("SELECT `id` FROM `roles` WHERE `slug` <> 'super-admin'") as $r) {
                    Database::run('DELETE FROM `role_permissions` WHERE `role_id` = ?', [$r['id']]);
                    foreach (array_unique(array_map('intval', (array)($_POST['perm'][$r['id']] ?? []))) as $pid) if (in_array($pid, array_map('intval', $valid), true)) Database::insert('role_permissions', ['role_id' => $r['id'], 'permission_id' => $pid]);
                }
            });
            Activity::log('update', 'roles', null, 'Permissions changed'); go('p=roles', 'Permissions saved.');
        case 'role_add':
            need('users.edit'); $n = clean_line($_POST['name'] ?? '', 60); $slug = slugify($n, 60);
            if ($n === '' || Database::value('SELECT 1 FROM `roles` WHERE `slug` = ?', [$slug])) go('p=roles', 'Enter a new, unique role name.', 'err');
            Database::insert('roles', ['name' => $n, 'slug' => $slug, 'description' => clean_line($_POST['description'] ?? '', 255) ?: null, 'created_at' => now(), 'updated_at' => now()]);
            Activity::log('create', 'roles', $slug); go('p=roles', 'Role added — now tick its permissions.');
        case 'backup_create':
            need('backups.create'); [$f, $err] = backup_create(); go('p=backups', $err ?? "Backup created: $f", $err ? 'err' : 'ok');
        case 'backup_delete':
            need('backups.create'); $p = backup_path((string)($_POST['f'] ?? '')); if ($p) { @unlink($p); Activity::log('delete', 'backups', basename($p)); }
            go('p=backups', $p ? 'Backup deleted.' : 'Backup not found.', $p ? 'ok' : 'err');
        case 'backup_restore':
            need('backups.view'); if ((Auth::user()['role'] ?? '') !== 'super-admin') deny();
            if (($_POST['confirm'] ?? '') !== 'RESTORE') go('p=backups', 'Type RESTORE to confirm.', 'err');
            $hash = (string)Database::value('SELECT `password_hash` FROM `users` WHERE `id` = ?', [Auth::id()]);
            if (!password_verify((string)($_POST['password'] ?? ''), $hash)) { Activity::log('restore_denied', 'backups', null, 'wrong password'); go('p=backups', 'Wrong password.', 'err'); }
            $path = null;
            if (!empty($_FILES['upload']['tmp_name']) && ($_FILES['upload']['error'] ?? 1) === UPLOAD_ERR_OK) {
                if ($_FILES['upload']['size'] > 300 * 1048576) go('p=backups', 'Backup file is too large.', 'err');
                $path = $_FILES['upload']['tmp_name'];
            } else $path = backup_path((string)($_POST['f'] ?? ''));
            if (!$path) go('p=backups', 'Choose a backup to restore.', 'err');
            $who = Auth::user()['username'];
            $err = backup_restore($path);
            if ($err) go('p=backups', $err, 'err');
            Activity::log('restore', 'backups', null, "Database restored by $who");
            $still = Database::value("SELECT 1 FROM `users` WHERE `id` = ? AND `status` = 'active' AND `deleted_at` IS NULL", [Auth::id()]);
            if (!$still) { Auth::logout(); Auth::start(); }
            go($still ? 'p=backups' : '', 'Database restored successfully.' . ($still ? '' : ' Please sign in with an account from the backup.'));
    }
}

function backup_download(): never
{
    need('backups.view'); $p = backup_path((string)($_GET['f'] ?? '')); if (!$p) go('p=backups', 'Backup not found.', 'err');
    Activity::log('download', 'backups', basename($p));
    header('Content-Type: application/gzip'); header('Content-Disposition: attachment; filename="' . basename($p) . '"'); header('Content-Length: ' . filesize($p));
    readfile($p); exit;
}
