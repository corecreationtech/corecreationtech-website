<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Admin authentication, sessions, roles & permissions, password reset.
 * Sessions: HttpOnly + SameSite=Strict (+ Secure on HTTPS), id regenerated on login, idle timeout.
 * Login: 5 failed attempts per IP in 15 min → locked (login_attempts table).
 */
final class Auth
{
    private static ?array $user = null;
    private static ?array $perms = null;

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        session_name('cct_admin');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
        ini_set('session.use_strict_mode', '1');
        session_start();
        $idle = 60 * (int)Config::get('app.session_minutes', 120);
        if (!empty($_SESSION['uid']) && time() - (int)($_SESSION['seen'] ?? 0) > $idle) { self::destroy(); session_start(); }
        $_SESSION['seen'] = time();
    }

    /** true when no user exists yet → first-admin setup screen */
    public static function needsSetup(): bool
    {
        return (int)Database::value('SELECT COUNT(*) FROM `users`') === 0;
    }

    /** first Super Admin; requires the install key from app/config/config.php */
    public static function setupFirstAdmin(string $key, array $in): array
    {
        if (!self::needsSetup()) return ['_' => 'An admin already exists.'];
        $real = (string)Config::get('app.install_key', '');
        if ($real === '' || !hash_equals($real, $key)) return ['install_key' => 'Wrong install key (see app/config/config.php).'];
        $err = self::checkUserInput($in, true);
        if ($err) return $err;
        $role = (int)Database::value("SELECT `id` FROM `roles` WHERE `slug` = 'super-admin'");
        if (!$role) return ['_' => 'Roles are missing — import database/seed.sql first.'];
        $id = Database::insert('users', ['role_id' => $role, 'name' => clean_line($in['name'] ?? $in['username'], 100), 'username' => $in['username'],
            'email' => ($in['email'] ?? '') ?: null, 'password_hash' => password_hash($in['password'], PASSWORD_DEFAULT), 'password_changed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        Activity::log('setup', 'users', (string)$id, 'First Super Admin created', $id);
        self::loginAs($id);
        return [];
    }

    public static function checkUserInput(array $in, bool $needPassword): array
    {
        $e = [];
        if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', (string)($in['username'] ?? ''))) $e['username'] = 'Username: 3–40 letters, numbers, dot, dash or underscore.';
        if (($in['email'] ?? '') !== '' && !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) $e['email'] = 'Enter a valid email address.';
        if ($needPassword) { $pe = self::passwordProblem((string)($in['password'] ?? ''), (string)($in['password2'] ?? '')); if ($pe) $e['password'] = $pe; }
        return $e;
    }
    public static function passwordProblem(string $pw, string $pw2): ?string
    {
        if (strlen($pw) < 8) return 'Password must be at least 8 characters.';
        if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/[^A-Za-z]/', $pw)) return 'Use letters and at least one number or symbol.';
        if ($pw !== $pw2) return 'Passwords do not match.';
        return null;
    }

    /** returns null on success, or an error message */
    public static function attempt(string $username, string $password): ?string
    {
        $ip = ip_hash();
        $fails = (int)Database::value('SELECT COUNT(*) FROM `login_attempts` WHERE `ip_hash` = ? AND `success` = 0 AND `attempted_at` > ?', [$ip, date('Y-m-d H:i:s', time() - 900)]);
        if ($fails >= 5) return 'Too many wrong attempts. Try again in 15 minutes.';
        $u = Database::one("SELECT * FROM `users` WHERE (`username` = ? OR `email` = ?) AND `deleted_at` IS NULL LIMIT 1", [$username, $username]);
        $ok = $u && $u['status'] === 'active' && password_verify($password, (string)$u['password_hash']);
        Database::insert('login_attempts', ['ip_hash' => $ip, 'username' => str_cut($username, 60), 'success' => $ok ? 1 : 0, 'attempted_at' => now()]);
        if (!$ok) { usleep(400000); return 'Wrong username or password.'; }
        if (password_needs_rehash((string)$u['password_hash'], PASSWORD_DEFAULT)) Database::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], '`id` = ?', [(int)$u['id']]);
        Database::update('users', ['last_login_at' => now()], '`id` = ?', [(int)$u['id']]);
        Database::run('DELETE FROM `login_attempts` WHERE `attempted_at` < ?', [date('Y-m-d H:i:s', time() - 86400 * 30)]);
        self::loginAs((int)$u['id']);
        Activity::log('login', 'users', (string)$u['id'], 'Signed in');
        return null;
    }

    private static function loginAs(int $id): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = $id; $_SESSION['seen'] = time();
        self::$user = null; self::$perms = null;
    }

    public static function logout(): void
    {
        if (self::id()) Activity::log('logout', 'users', (string)self::id(), 'Signed out');
        self::destroy();
    }
    private static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) { session_regenerate_id(true); session_destroy(); }
        self::$user = null; self::$perms = null;
    }

    public static function id(): ?int { return isset($_SESSION['uid']) ? (int)$_SESSION['uid'] : null; }

    public static function user(): ?array
    {
        if (self::$user || !self::id()) return self::$user;
        self::$user = Database::one('SELECT u.`id`, u.`name`, u.`username`, u.`email`, u.`status`, u.`role_id`, r.`slug` AS role, r.`name` AS role_name
                                     FROM `users` u JOIN `roles` r ON r.`id` = u.`role_id` WHERE u.`id` = ? AND u.`deleted_at` IS NULL', [self::id()]);
        if (!self::$user || self::$user['status'] !== 'active') { self::destroy(); return null; }
        return self::$user;
    }
    public static function check(): bool { return self::user() !== null; }

    public static function can(string $perm): bool
    {
        $u = self::user(); if (!$u) return false;
        if ($u['role'] === 'super-admin') return true;
        if (self::$perms === null) {
            self::$perms = array_column(Database::all('SELECT p.`slug` FROM `role_permissions` rp JOIN `permissions` p ON p.`id` = rp.`permission_id` WHERE rp.`role_id` = ?', [(int)$u['role_id']]), 'slug');
        }
        return in_array($perm, self::$perms, true);
    }

    public static function changePassword(string $current, string $new, string $new2): ?string
    {
        $u = Database::one('SELECT `id`, `password_hash` FROM `users` WHERE `id` = ?', [self::id()]);
        if (!$u || !password_verify($current, (string)$u['password_hash'])) return 'Current password is wrong.';
        if ($p = self::passwordProblem($new, $new2)) return $p;
        Database::update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT), 'password_changed_at' => now()], '`id` = ?', [(int)$u['id']]);
        session_regenerate_id(true);
        Activity::log('password', 'users', (string)$u['id'], 'Password changed');
        return null;
    }

    /**
     * Step 1 of reset: returns [userEmail, token] (caller emails the link) or null.
     * Always answer the visitor with the same neutral message, so accounts can't be probed.
     */
    public static function createResetToken(string $email): ?array
    {
        $u = Database::one("SELECT `id`, `email` FROM `users` WHERE `email` = ? AND `status` = 'active' AND `deleted_at` IS NULL", [$email]);
        if (!$u) return null;
        $recent = (int)Database::value('SELECT COUNT(*) FROM `password_resets` WHERE `user_id` = ? AND `created_at` > ?', [(int)$u['id'], date('Y-m-d H:i:s', time() - 900)]);
        if ($recent >= 3) return null;
        $token = bin2hex(random_bytes(32));
        Database::insert('password_resets', ['user_id' => (int)$u['id'], 'token_hash' => hash('sha256', $token), 'expires_at' => date('Y-m-d H:i:s', time() + 3600), 'ip_hash' => ip_hash(), 'created_at' => now()]);
        return [$u['email'], $token];
    }

    /** Step 2: token from the link + new password. Token works once, for 1 hour. */
    public static function resetPassword(string $token, string $pw, string $pw2): ?string
    {
        $r = Database::one('SELECT * FROM `password_resets` WHERE `token_hash` = ? AND `used_at` IS NULL AND `expires_at` > ?', [hash('sha256', $token), now()]);
        if (!$r) return 'This reset link is invalid or has expired.';
        if ($p = self::passwordProblem($pw, $pw2)) return $p;
        Database::transaction(function () use ($r, $pw) {
            Database::update('users', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'password_changed_at' => now()], '`id` = ?', [(int)$r['user_id']]);
            Database::update('password_resets', ['used_at' => now()], '`user_id` = ? AND `used_at` IS NULL', [(int)$r['user_id']]);
        });
        Activity::log('password_reset', 'users', (string)$r['user_id'], 'Password reset by email link', (int)$r['user_id']);
        return null;
    }

    /** Recreate/reset an admin password using the install key from app/config/config.php. */
    public static function resetWithInstallKey(string $key, string $userOrEmail, string $pw, string $pw2): ?string
    {
        $real = (string)Config::get('app.install_key', '');
        if ($real === '' || !hash_equals($real, trim($key))) return 'Wrong install key (check app/config/config.php).';
        $u = Database::one("SELECT `id`, `status` FROM `users` WHERE (`username` = ? OR `email` = ?) AND `deleted_at` IS NULL LIMIT 1", [trim($userOrEmail), trim($userOrEmail)]);
        if (!$u || $u['status'] !== 'active') return 'No active admin found with that username or email.';
        if ($p = self::passwordProblem($pw, $pw2)) return $p;
        Database::update('users', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'password_changed_at' => now(), 'updated_at' => now()], '`id` = ?', [(int)$u['id']]);
        Database::run('DELETE FROM `login_attempts` WHERE `ip_hash` = ?', [ip_hash()]);
        Activity::log('password_reset', 'users', (string)$u['id'], 'Password reset using install key', (int)$u['id']);
        return null;
    }
}
