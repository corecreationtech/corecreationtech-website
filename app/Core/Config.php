<?php
declare(strict_types=1);
namespace App\Core;

/** Reads .env + app/config/config.php once; Config::get('db.host'). */
final class Config
{
    private static array $c = [];
    private static array $env = [];

    public static function load(): array
    {
        if (!self::$c) {
            self::loadEnv(CCT_ROOT . '/.env');
            $f = CCT_APP . '/config/config.php';
            $t = getenv('CCT_CONFIG');                                   // automated tests only
            if ($t && is_file($t)) $f = $t;
            self::$c = is_file($f) ? (array)require $f : [];
            if (!$t) self::applyEnv();
        }
        return self::$c;
    }

    private static function loadEnv(string $path): void
    {
        if (!is_file($path)) return;
        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!$lines) return;
        foreach ($lines as $raw) {
            $line = trim($raw);
            if ($line === '' || str_starts_with($line, '#')) continue;
            if (str_starts_with($line, 'export ')) $line = trim(substr($line, 7));
            $eq = strpos($line, '=');
            if ($eq === false) continue;
            $key = trim(substr($line, 0, $eq));
            $val = trim(substr($line, $eq + 1));
            if ($key === '') continue;
            $len = strlen($val);
            if ($len >= 2 && (($val[0] === "'" && $val[$len - 1] === "'") || ($val[0] === '"' && $val[$len - 1] === '"'))) {
                $q = $val[0];
                $val = substr($val, 1, -1);
                if ($q === '"') $val = stripcslashes($val);
            } elseif (($hash = strpos($val, ' #')) !== false) {
                $val = rtrim(substr($val, 0, $hash));
            }
            self::$env[$key] = $val;
            $_ENV[$key] = $val;
        }
    }

    private static function applyEnv(): void
    {
        $map = [
            'APP_ENV'                 => ['app.env', 'string'],
            'APP_URL'                 => ['app.url', 'string'],
            'APP_TIMEZONE'            => ['app.timezone', 'string'],
            'APP_INSTALL_KEY'         => ['app.install_key', 'string'],
            'APP_INSTALL_KEY_PREVIOUS'=> ['app.install_key_previous', 'string'],
            'DB_HOST'                 => ['db.host', 'string'],
            'DB_PORT'                 => ['db.port', 'int'],
            'DB_NAME'                 => ['db.name', 'string'],
            'DB_USER'                 => ['db.user', 'string'],
            'DB_PASS'                 => ['db.pass', 'string'],
            'MAIL_TO'                 => ['mail.to', 'string'],
            'MAIL_NOTIFY_TO'          => ['mail.notify_to', 'string'],
            'MAIL_FROM_EMAIL'         => ['mail.from_email', 'string'],
            'MAIL_FROM_NAME'          => ['mail.from_name', 'string'],
            'SMTP_HOST'               => ['mail.smtp_host', 'string'],
            'SMTP_PORT'               => ['mail.smtp_port', 'int'],
            'SMTP_SECURE'             => ['mail.smtp_secure', 'string'],
            'SMTP_USER'               => ['mail.smtp_user', 'string'],
            'SMTP_PASS'               => ['mail.smtp_pass', 'string'],
            'MAIL_INFO_USER'          => ['mail.info_user', 'string'],
            'MAIL_INFO_PASS'          => ['mail.info_pass', 'string'],
        ];
        foreach ($map as $envKey => [$cfgPath, $cast]) {
            $raw = self::$env[$envKey] ?? $_ENV[$envKey] ?? getenv($envKey);
            if ($raw === false || $raw === null || $raw === '') continue;
            self::set($cfgPath, $cast === 'int' ? (int)$raw : (string)$raw);
        }
    }

    public static function get(string $path, $default = null)
    {
        $v = self::$c;
        foreach (explode('.', $path) as $k) {
            if (!is_array($v) || !array_key_exists($k, $v)) return $default;
            $v = $v[$k];
        }
        return $v;
    }

    /** for tests only */
    public static function set(string $path, $value): void
    {
        $ref = &self::$c;
        foreach (explode('.', $path) as $k) { if (!isset($ref[$k]) || !is_array($ref[$k])) $ref[$k] = []; $ref = &$ref[$k]; }
        $ref = $value;
    }
}
