<?php
/* Contact form endpoint (kept at /send.php so the existing form keeps working).
   Logic lives in app/Services/EnquiryService.php. */
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
use App\Core\Response;
use App\Services\EnquiryService;

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') Response::error('Method not allowed.', 405);
$r = EnquiryService::submit($_POST, static function (): void {
    ignore_user_abort(true);
    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    echo '{"ok":true}';
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
});
if (!empty($r['flushed'])) exit;
$r['ok'] ? Response::json(['ok' => true]) : Response::json(['ok' => false, 'error' => $r['error']] + (isset($r['field']) ? ['field' => $r['field']] : []), $r['status'] ?? 400);
