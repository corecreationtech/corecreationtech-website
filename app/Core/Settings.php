<?php
declare(strict_types=1);
namespace App\Core;

/** Website settings from the `settings` table, loaded once per request. Settings::get('contact.email') */
final class Settings
{
    private static ?array $all = null;

    private static function load(): array
    {
        if (self::$all === null) {
            self::$all = [];
            foreach (Database::all('SELECT `group_key`, `setting_key`, `value`, `type`, `is_public` FROM `settings`') as $r) {
                $v = $r['value'];
                $v = match ($r['type']) { 'int' => (int)$v, 'bool' => (bool)(int)$v, 'json' => json_decode((string)$v, true), default => $v };
                self::$all[$r['group_key'] . '.' . $r['setting_key']] = ['v' => $v, 'public' => (bool)$r['is_public']];
            }
        }
        return self::$all;
    }
    public static function get(string $key, $default = null) { return self::load()[$key]['v'] ?? $default; }

    /** only settings marked public — safe to send to the website */
    public static function public(): array
    {
        $o = [];
        foreach (self::load() as $k => $s) if ($s['public']) { [$g, $n] = explode('.', $k, 2); $o[$g][$n] = $s['v']; }
        return $o;
    }

    public static function set(string $key, $value): void
    {
        [$g, $n] = explode('.', $key, 2);
        $v = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (is_bool($value) ? (string)(int)$value : (string)$value);
        if (Database::update('settings', ['value' => $v, 'updated_at' => now()], '`group_key` = ? AND `setting_key` = ?', [$g, $n]) === 0
            && !Database::value('SELECT 1 FROM `settings` WHERE `group_key` = ? AND `setting_key` = ?', [$g, $n])) {
            Database::insert('settings', ['group_key' => $g, 'setting_key' => $n, 'value' => $v, 'created_at' => now(), 'updated_at' => now()]);
        }
        self::$all = null;
    }
}
