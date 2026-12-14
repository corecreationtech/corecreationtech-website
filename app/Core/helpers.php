<?php
/* Small global helpers used by templates and handlers. */
declare(strict_types=1);

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function now(): string { return date('Y-m-d H:i:s'); }
/** true unless app.env = 'production' — development / staging copies must never be indexed */
function is_dev(): bool { return App\Core\Config::get('app.env', 'production') !== 'production'; }
function str_len(string $s): int { return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s); }
function str_cut(string $s, int $max): string { return function_exists('mb_substr') ? mb_substr($s, 0, $max, 'UTF-8') : substr($s, 0, $max); }
function client_ip(): string { return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'); }
function ip_hash(): string { return hash('sha256', client_ip() . '|' . (string)App\Core\Config::get('app.install_key', 'cct')); }
function user_agent(): string { return str_cut((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 255); }

/** one line of plain text: no control chars, collapsed spaces, cut to $max */
function clean_line($s, int $max = 200): string {
    $s = is_string($s) ? $s : (is_numeric($s) ? (string)$s : '');
    $s = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $s) ?? '';
    return str_cut(trim(preg_replace('/\s+/u', ' ', $s) ?? ''), $max);
}
/** multi-line plain text */
function clean_text($s, int $max = 5000): string {
    $s = is_string($s) ? str_replace("\r", '', $s) : '';
    $s = preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/u', '', $s) ?? '';
    return str_cut(trim(preg_replace('/\n{3,}/u', "\n\n", $s) ?? ''), $max);
}
function slugify(string $s, int $max = 150): string {
    if (function_exists('iconv')) { $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s); if ($t !== false) $s = $t; }
    $s = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $s) ?? '');
    return substr(trim($s, '-'), 0, $max) ?: 'item';
}
function icon_svg(string $key): string {
    static $icons = null; $icons ??= require CCT_APP . '/config/icons.php';
    $p = $icons[$key][1] ?? $icons['web'][1];
    return '<svg viewBox="0 0 32 32" aria-hidden="true">' . $p . '</svg>';
}
