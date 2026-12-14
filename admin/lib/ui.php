<?php
/* Admin layout + small helpers (shared by every screen). */
use App\Core\{Auth, Csrf, Database, Upload};

function adm_url(array $q = []): string { $q = array_filter($q, fn($v) => $v !== '' && $v !== null); return '?' . http_build_query($q); }
function go(string $q = '', string $flash = '', string $type = 'ok'): never
{
    if ($flash !== '') $_SESSION['flash'] = [$type, $flash];
    header('Location: ' . ADM_SELF . ($q !== '' ? '?' . ltrim($q, '?') : '')); exit;
}
function deny(): never
{
    if (is_ajax()) { http_response_code(403); echo json_encode(['ok' => false, 'error' => 'You do not have permission for that.']); exit; }
    go('', 'You do not have permission for that.', 'err');
}
function need(string $perm): void { if (!Auth::can($perm)) deny(); }
function is_ajax(): bool { return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'; }
function json_out(array $d, int $code = 200): never { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }

function when(?string $dt): string
{
    if (!$dt) return '—';
    $t = strtotime($dt); $d = time() - $t;
    if ($d < 0) return date('d M Y', $t);
    if ($d < 60) return 'just now'; if ($d < 3600) return floor($d / 60) . ' min ago'; if ($d < 86400) return floor($d / 3600) . ' h ago';
    if ($d < 7 * 86400) return floor($d / 86400) . ' d ago'; return date('d M Y', $t);
}
function btn_post(string $act, array $fields, string $label, string $cls = 'btn-ghost', string $confirm = ''): string
{
    $h = '<form method="post" class="inline"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . Csrf::field() . '<input type="hidden" name="act" value="' . e($act) . '">';
    foreach ($fields as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e((string)$v) . '">';
    return $h . '<button class="' . e($cls) . '" type="submit">' . $label . '</button></form>';
}
function media_src(?int $id): ?string
{
    if (!$id) return null;
    static $c = [];
    if (!array_key_exists($id, $c)) { $m = Database::one('SELECT `folder`, `file_name`, `kind`, `mime_type` FROM `media` WHERE `id` = ? AND `deleted_at` IS NULL', [$id]); $c[$id] = $m ? '../' . Upload::url($m) : null; }
    return $c[$id];
}
function badge(string $status): string
{
    $l = ['published' => 'Published', 'draft' => 'Draft', 'archived' => 'Archived', 'new' => 'New', 'contacted' => 'Contacted', 'in_progress' => 'In progress', 'follow_up' => 'Follow-up',
          'converted' => 'Converted', 'closed' => 'Closed', 'rejected' => 'Rejected', 'spam' => 'Spam', 'active' => 'Active', 'disabled' => 'Disabled'][$status] ?? ucfirst($status);
    return '<span class="badge b-' . e($status) . '">' . e($l) . '</span>';
}

/** small inline icon set (stroke icons, 24px grid) */
function ico(string $k): string
{
    static $p = [
        'grid' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z', 'home' => 'M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z',
        'file' => 'M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8zM14 3v5h5M8 13h8M8 17h6', 'menu' => 'M4 6h16M4 12h16M4 18h10',
        'footer' => 'M4 4h16v16H4zM4 15h16', 'layers' => 'M12 3l9 5-9 5-9-5zM3 13l9 5 9-5', 'tag' => 'M3 12V4h8l9 9-8 8zM7.5 7.5h.01',
        'briefcase' => 'M4 7h16v12H4zM9 7V5h6v2M4 12h16', 'pen' => 'M4 20h4L19 9l-4-4L4 16zM13 7l4 4', 'hash' => 'M5 9h14M5 15h14M10 4L8 20M16 4l-2 16',
        'users' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21v-1a6 6 0 0 1 12 0v1M16 3.5a4 4 0 0 1 0 7.5M22 21v-1a6 6 0 0 0-4-5.6', 'quote' => 'M7 7h4v4c0 3-2 5-4 6M15 7h4v4c0 3-2 5-4 6',
        'award' => 'M12 14a6 6 0 1 0 0-12 6 6 0 0 0 0 12zM8.5 13L7 22l5-3 5 3-1.5-9', 'help' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zM9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01',
        'cpu' => 'M6 6h12v12H6zM9 9h6v6H9zM9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4', 'inbox' => 'M3 13l3-8h12l3 8v6H3zM3 13h5l1 3h6l1-3h5',
        'chart' => 'M4 20V10M10 20V4M16 20v-7M22 20H2', 'search' => 'M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16zM21 21l-4.3-4.3', 'code' => 'M8 7l-5 5 5 5M16 7l5 5-5 5',
        'shuffle' => 'M16 3h5v5M4 20L21 3M21 16v5h-5M15 15l6 6M4 4l5 5', 'map' => 'M9 4L3 6v14l6-2 6 2 6-2V4l-6 2zM9 4v14M15 6v14', 'spark' => 'M12 3l2 7 7 2-7 2-2 7-2-7-7-2 7-2z',
        'image' => 'M4 4h16v16H4zM8.5 10a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zM20 15l-5-5L4 20', 'settings' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z',
        'mail' => 'M3 5h18v14H3zM3 6l9 7 9-7', 'shield' => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z', 'activity' => 'M3 12h4l3-8 4 16 3-8h4',
        'archive' => 'M3 4h18v4H3zM5 8v12h14V8M10 12h4', 'plus' => 'M12 5v14M5 12h14', 'chev' => 'M9 6l6 6-6 6', 'x' => 'M6 6l12 12M18 6L6 18',
        'ext' => 'M14 4h6v6M20 4l-9 9M18 14v6H4V6h6', 'trash' => 'M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3', 'copy' => 'M8 8h12v12H8zM16 8V4H4v12h4',
        'eye' => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z', 'drag' => 'M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01',
        'star' => 'M12 3l2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z', 'undo' => 'M9 14L4 9l5-5M4 9h11a5 5 0 0 1 0 10h-3', 'logout' => 'M15 4h4v16h-4M10 17l5-5-5-5M15 12H3',
        'user' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0', 'side' => 'M4 4h16v16H4zM9 4v16',
    ];
    return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="' . ($p[$k] ?? $p['file']) . '"/></svg>';
}

function page_head(string $title, string $bodyClass = ''): void { ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · CCT Admin</title><link rel="icon" type="image/png" href="../assets/favicon.png"><link rel="stylesheet" href="admin.css?v=<?= ADM_VER ?>"></head><body class="<?= e($bodyClass) ?>"><?php }
function page_foot(): void { ?><div class="toasts" id="toasts" aria-live="polite"></div>
<dialog class="modal" id="confirm"><form method="dialog"><h3 data-title>Are you sure?</h3><p data-msg class="muted"></p><div class="modal-acts"><button value="no" class="btn-ghost">Cancel</button><button value="yes" class="btn-danger" data-yes>Confirm</button></div></form></dialog>
<script src="admin.js?v=<?= ADM_VER ?>" defer></script></body></html><?php }

/** full signed-in layout: sidebar + top bar. $crumbs = [[label, url|null], …] */
function layout_start(string $title, string $active, array $crumbs = []): void
{
    $cfg = admin_cfg(); $user = Auth::user();
    $unread = Auth::can('enquiries.view') ? (int)Database::value('SELECT COUNT(*) FROM `enquiries` WHERE `is_read` = 0 AND `deleted_at` IS NULL') : 0;
    $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
    page_head($title, 'app'); ?>
<div class="shell" id="shell">
  <aside class="side" id="side">
    <div class="side-top"><a class="brand" href="?"><img src="../assets/logo-dark.png" alt="CoreCreationTech"></a><button class="icon-btn only-m" data-close-side aria-label="Close menu"><?= ico('x') ?></button></div>
    <nav class="side-nav"><?php foreach ($cfg['nav'] as $group => $items):
        $items = array_filter($items, fn($i) => Auth::can($i[2])); if (!$items) continue;
        $open = isset($items[$active]); ?>
      <div class="grp<?= $open ? ' open' : '' ?>" data-grp="<?= e($group) ?>"><button type="button" class="grp-h" data-grp-toggle><?= e($group) ?><?= ico('chev') ?></button>
        <div class="grp-b"><?php foreach ($items as $k => [$label, $icon]): ?>
          <a href="?p=<?= e($k) ?>" class="<?= $active === $k ? 'on' : '' ?>" title="<?= e($label) ?>"><?= ico($icon) ?><span><?= e($label) ?></span><?php if ($k === 'enquiries' && $unread): ?><b class="pill"><?= $unread ?></b><?php endif; ?></a>
        <?php endforeach; ?></div></div>
    <?php endforeach; ?></nav>
    <button class="side-collapse only-d" data-collapse title="Collapse sidebar"><?= ico('side') ?><span>Collapse</span></button>
  </aside>
  <div class="side-shade" data-close-side></div>
  <div class="main-wrap">
    <header class="topbar">
      <button class="icon-btn only-m" data-open-side aria-label="Open menu"><?= ico('menu') ?></button>
      <form class="gsearch" method="get" role="search" data-gsearch><?= ico('search') ?><input type="search" name="gq" placeholder="Search pages, services, projects, blogs, enquiries…" autocomplete="off" aria-label="Global search"><div class="gs-res" data-gs-res hidden></div></form>
      <div class="top-right">
        <a class="btn-ghost sm" href="../" target="_blank" rel="noopener"><?= ico('ext') ?><span class="hide-s">View Website</span></a>
        <div class="dd" data-dd><button class="avatar" data-dd-btn aria-haspopup="true"><span><?= e(mb_strtoupper(mb_substr($user['name'] ?: $user['username'], 0, 1))) ?></span><span class="hide-s who"><b><?= e($user['name']) ?></b><small><?= e($user['role_name']) ?></small></span></button>
          <div class="dd-menu" hidden><a href="?p=account"><?= ico('user') ?>My account</a><?php if (Auth::can('settings.view')): ?><a href="?p=settings"><?= ico('settings') ?>Settings</a><?php endif; ?>
            <?= btn_post('logout', [], ico('logout') . 'Sign out', 'dd-item') ?></div></div>
      </div>
    </header>
    <main class="main" id="main">
      <?php if ($crumbs): ?><nav class="crumbs" aria-label="Breadcrumb"><a href="?">Dashboard</a><?php foreach ($crumbs as [$l, $u]): ?><span>/</span><?= $u ? '<a href="' . e($u) . '">' . e($l) . '</a>' : '<b>' . e($l) . '</b>' ?><?php endforeach; ?></nav><?php endif; ?>
      <?php if ($flash && $flash[1] !== ''): ?><div class="flash <?= e($flash[0]) ?>" data-flash><?= e($flash[1]) ?></div><?php endif; ?>
<?php }
function layout_end(): void { ?>
    </main>
  </div>
</div>
<?php page_foot(); }

function page_title(string $h1, string $sub = '', string $actions = ''): void
{
    echo '<header class="ph"><div><h1>' . e($h1) . '</h1>' . ($sub ? '<p class="muted">' . $sub . '</p>' : '') . '</div>' . ($actions ? '<div class="ph-acts">' . $actions . '</div>' : '') . '</header>';
}
function empty_state(string $title, string $text = '', string $action = ''): string
{
    return '<div class="empty"><div class="empty-ico">' . ico('inbox') . '</div><h3>' . e($title) . '</h3>' . ($text ? '<p class="muted">' . e($text) . '</p>' : '') . $action . '</div>';
}
function admin_cfg(): array { static $c = null; return $c ??= require CCT_APP . '/config/admin.php'; }
