<?php
/* ==========================================================
   CoreCreationTech — Admin CMS (front controller)
   Screens live in admin/lib/*.php, screen config in app/config/admin.php
   ========================================================== */
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/lib/ui.php';
require __DIR__ . '/lib/crud.php';
require __DIR__ . '/lib/dashboard.php';
require dirname(__DIR__) . '/app/includes/schema.php';
require __DIR__ . '/lib/screens.php';
foreach (['system', 'content', 'seo'] as $f) if (is_file(__DIR__ . "/lib/$f.php")) require __DIR__ . "/lib/$f.php";

use App\Core\{Auth, Csrf, Database};
use App\Services\Mailer;

const ADM_VER = '4';
function site_cache_clear(): void { $d = CCT_ROOT . '/storage/cache'; if (is_dir($d) || @mkdir($d, 0750, true)) { @file_put_contents($d . '/.version', uniqid('', true)); foreach (glob($d . '/*.html') ?: [] as $f) if (filemtime($f) < time() - 3600) @unlink($f); } }
App\Services\Site::$base = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php'))), '/');
define('ADM_SELF', strtok($_SERVER['REQUEST_URI'] ?? 'index.php', '?') ?: 'index.php');

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob: https:; media-src 'self' blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");

if (!Database::configured()) {
    page_head('Setup needed', 'auth-body');
    echo '<main class="auth"><div class="auth-card"><h1>Database not connected</h1><p class="muted">Import <b>database/schema.sql</b> and <b>database/seed.sql</b>, then fill in <b>db</b> in <b>app/config/config.php</b>. See database/README.md.</p></div></main>';
    page_foot(); exit;
}

Auth::start();
$p = preg_replace('/[^a-z_]/', '', (string)($_GET['p'] ?? 'dashboard')) ?: 'dashboard';
$act = (string)($_POST['act'] ?? '');

/* ================= first run ================= */
if (Auth::needsSetup()) {
    $err = [];
    if ($act === 'setup') {
        $err = Csrf::valid() ? Auth::setupFirstAdmin((string)($_POST['install_key'] ?? ''), $_POST) : ['_' => 'Session expired, please try again.'];
        if (!$err) go('', 'Super Admin created. Welcome!');
    }
    auth_page('Create the first admin', 'One-time setup. You need the install key from app/config/config.php.', 'setup', $err ? implode(' ', $err) : '');
}

/* ================= signed out ================= */
if ($act === 'logout' && Csrf::valid()) { Auth::logout(); Auth::start(); go('', 'Signed out.'); }
if (!Auth::check()) {
    if (is_ajax()) json_out(['ok' => false, 'error' => 'Your session has ended. Please sign in again.'], 401);
    $err = '';
    if ($p === 'forgot') {
        $msg = ''; $err = '';
        if ($act === 'forgot' && Csrf::valid()) {
            $email = clean_line($_POST['email'] ?? '', 190);
            if (filter_var($email, FILTER_VALIDATE_EMAIL) && ($r = Auth::createResetToken($email))) {
                $link = rtrim((string)App\Core\Config::get('app.url', ''), '/') . '/admin/?p=reset&token=' . $r[1];
                Mailer::send($r[0], 'Reset your CoreCreationTech admin password', '<p>Someone asked to reset your admin password.</p><p><a href="' . e($link) . '">Choose a new password</a> (link works once, for 1 hour).</p><p>If this wasn\'t you, ignore this email.</p>',
                    "Reset your admin password (link works once, for 1 hour):\n$link\n\nIf this wasn't you, ignore this email.");
            }
            $msg = 'If that email belongs to an admin, a reset link has been sent.';
        }
        if ($act === 'reset_key' && Csrf::valid()) {
            $err = Auth::resetWithInstallKey((string)($_POST['install_key'] ?? ''), (string)($_POST['user'] ?? ''), (string)($_POST['password'] ?? ''), (string)($_POST['password2'] ?? '')) ?? '';
            if ($err === '') go('', 'Password updated — please sign in.');
        }
        page_head('Forgot password', 'auth-body'); ?>
        <main class="auth"><div class="auth-card"><img src="../assets/logo-dark.png" alt="CoreCreationTech" class="auth-logo"><h1>Reset password</h1>
          <?php if ($msg): ?><p class="flash ok"><?= e($msg) ?></p><?php endif; ?>
          <?php if ($err): ?><p class="flash err"><?= e($err) ?></p><?php endif; ?>
          <form method="post" style="display:flex;flex-direction:column;gap:12px"><p class="muted">Option 1: Enter your admin email — we'll send a reset link.</p>
            <?= Csrf::field() ?><input type="hidden" name="act" value="forgot"><label>Email<input type="email" name="email" required autocomplete="email"></label>
            <button class="btn" type="submit">Send reset link</button></form>
          <hr style="border:0;border-top:1px solid var(--line);margin:6px 0">
          <form method="post" style="display:flex;flex-direction:column;gap:12px"><p class="muted">Option 2: Recreate password directly using the install key from <code>app/config/config.php</code>.</p>
            <?= Csrf::field() ?><input type="hidden" name="act" value="reset_key">
            <label>Install key<input name="install_key" required autocomplete="off"></label>
            <label>Username or email<input name="user" required maxlength="190" autocomplete="username"></label>
            <label>New password<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <label>Confirm password<input type="password" name="password2" required minlength="8" autocomplete="new-password"></label>
            <button class="btn" type="submit">Save new password</button></form>
          <a class="muted" style="display:inline-block;margin-top:14px" href="?">← Back to sign in</a></div></main>
        <?php page_foot(); exit;
    }
    if ($p === 'reset') {
        $token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
        if ($act === 'reset' && Csrf::valid()) {
            $err = Auth::resetPassword($token, (string)($_POST['password'] ?? ''), (string)($_POST['password2'] ?? '')) ?? '';
            if ($err === '') go('', 'Password changed — please sign in.');
        }
        page_head('Choose a new password', 'auth-body'); ?>
        <main class="auth"><form method="post" class="auth-card"><img src="../assets/logo-dark.png" alt="CoreCreationTech" class="auth-logo"><h1>Choose a new password</h1>
          <?php if ($err): ?><p class="flash err"><?= e($err) ?></p><?php endif; ?>
          <?= Csrf::field() ?><input type="hidden" name="act" value="reset"><input type="hidden" name="token" value="<?= e($token) ?>">
          <label>New password<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
          <label>Confirm<input type="password" name="password2" required minlength="8" autocomplete="new-password"></label>
          <button class="btn" type="submit">Save password</button></form></main>
        <?php page_foot(); exit;
    }
    if ($act === 'login') {
        $err = Csrf::valid() ? (Auth::attempt((string)($_POST['user'] ?? ''), (string)($_POST['pass'] ?? '')) ?? '') : 'Session expired, please try again.';
        if ($err === '') go();
    }
    auth_page('Admin sign in', 'CoreCreationTech website panel', 'login', $err);
}

/* ================= signed in: actions (POST) ================= */
if ($act !== '') {
    if (!Csrf::valid()) {
        if (is_ajax()) json_out(['ok' => false, 'error' => 'Session expired — reload the page.'], 419);
        go('p=' . $p, 'Session expired — please try again.', 'err');
    }
    site_cache_clear();
    if (str_starts_with($act, 'crud_')) {
        $mk = preg_replace('/[^a-z_]/', '', (string)($_POST['m'] ?? '')); $m = mod($mk) ?? go('', 'Unknown screen.', 'err');
        if ($act === 'crud_save') crud_save($mk, $m);
        crud_action($act, $mk, $m);
    }
    if ($act === 'media_upload') api_upload();
    screen_action($act);
    go('', 'Unknown action.', 'err');
}

/* ================= JSON helpers for the UI ================= */
if ($p === 'api') {
    $do = (string)($_GET['do'] ?? '');
    if ($do === 'search') api_search();
    if ($do === 'media') api_media();
    json_out(['ok' => false, 'error' => 'Unknown request'], 404);
}

/* ================= screens ================= */
if ($p === 'dashboard') { dashboard(); exit; }
if ($p === 'preview' && ($m = mod(preg_replace('/[^a-z_]/', '', (string)($_GET['m'] ?? ''))))) { crud_preview((string)$_GET['m'], $m); exit; }
if ($m = mod($p)) { isset($_GET['edit']) ? crud_form($p, $m, (string)$_GET['edit']) : crud_list($p, $m); exit; }
screen($p);
