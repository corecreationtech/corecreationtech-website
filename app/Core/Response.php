<?php
declare(strict_types=1);
namespace App\Core;

/** Consistent JSON API answers: {"ok":true,"data":…} / {"ok":false,"error":"…","errors":{field:msg}} */
final class Response
{
    public static function json(array $body, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    public static function ok($data = null, array $extra = []): never { self::json(['ok' => true] + ($data !== null ? ['data' => $data] : []) + $extra); }
    public static function error(string $msg, int $status = 400, array $errors = []): never
    {
        self::json(['ok' => false, 'error' => $msg] + ($errors ? ['errors' => $errors] : []), $status);
    }
}
