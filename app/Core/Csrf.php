<?php
declare(strict_types=1);
namespace App\Core;

/** One token per session; checked on every state-changing request (form field or X-CSRF-Token header). */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf'];
    }
    public static function field(): string { return '<input type="hidden" name="csrf" value="' . e(self::token()) . '">'; }
    public static function valid(?string $t = null): bool
    {
        $t ??= (string)($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        return $t !== '' && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
    }
}
