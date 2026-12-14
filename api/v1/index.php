<?php
/* ==========================================================
   CoreCreationTech — JSON API v1  (/api/v1/...)
   Public:
     GET  content                     services, projects, public settings
     GET  pages/{slug}                page + sections + SEO
     POST enquiries                   contact form
   Admin (signed-in session; POST/PUT/PATCH/DELETE need X-CSRF-Token):
     GET  admin/me                    current user, permissions helper, csrf token
     GET  admin/{resource}            ?q=&filter[col]=&sort=&dir=&page=&per_page=&trashed=1
     GET  admin/{resource}/{id}
     POST admin/{resource}            create
     PUT|PATCH admin/{resource}/{id}  update (partial)
     DELETE admin/{resource}/{id}     delete (soft where supported)
     POST admin/{resource}/{id}/restore
     POST admin/{resource}/reorder    {"ids":[3,1,2]}
     POST admin/media                 multipart "file" (+ folder)
   ========================================================== */
declare(strict_types=1);
require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\{Activity, Auth, Csrf, Database, Repository, Response, Upload};
use App\Services\{ContentService, EnquiryService};

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$route = trim((string)($_GET['route'] ?? ''), '/');
if ($route === '' && isset($_SERVER['PATH_INFO'])) $route = trim((string)$_SERVER['PATH_INFO'], '/');
$seg = $route === '' ? [] : explode('/', $route);
$body = static function (): array {
    $ct = (string)($_SERVER['CONTENT_TYPE'] ?? '');
    if (str_contains($ct, 'application/json')) { $j = json_decode((string)file_get_contents('php://input'), true); return is_array($j) ? $j : []; }
    return $_POST;
};

try {
    if (!Database::configured()) Response::error('Database is not configured yet.', 503);

    /* ---------------- public ---------------- */
    if (($seg[0] ?? '') === 'content' && $method === 'GET') {
        header('Cache-Control: no-cache');
        Response::ok(ContentService::home());
    }
    if (($seg[0] ?? '') === 'pages' && isset($seg[1]) && $method === 'GET') {
        $p = ContentService::page(clean_line($seg[1], 160));
        $p ? Response::ok($p) : Response::error('Page not found.', 404);
    }
    if (($seg[0] ?? '') === 'enquiries' && $method === 'POST') {
        $r = EnquiryService::submit($body());
        $r['ok'] ? Response::ok() : Response::json(['ok' => false, 'error' => $r['error']] + (isset($r['field']) ? ['field' => $r['field']] : []), $r['status'] ?? 400);
    }

    /* ---------------- admin ---------------- */
    if (($seg[0] ?? '') !== 'admin') Response::error('Not found.', 404);
    Auth::start();
    if (!Auth::check()) Response::error('Please sign in.', 401);
    if ($method !== 'GET' && !Csrf::valid()) Response::error('Security token expired — reload the page.', 419);
    if ($method !== 'GET') { $cd = CCT_ROOT . '/storage/cache'; if (is_dir($cd)) @file_put_contents($cd . '/.version', uniqid('', true)); }   // public page cache refresh
    $res = $seg[1] ?? '';

    if ($res === 'me') Response::ok(['user' => Auth::user(), 'csrf' => Csrf::token()]);

    if ($res === 'media' && $method === 'POST' && !isset($seg[2])) {
        if (!Auth::can('media.create')) Response::error('You do not have permission for this.', 403);
        [$m, $err] = Upload::image($_FILES['file'] ?? [], (string)($_POST['folder'] ?? 'general'));
        $m ? Response::ok($m + ['url' => Upload::url($m)]) : Response::error($err, 422);
    }

    if (!in_array($res, Repository::names(), true)) Response::error('Unknown resource.', 404);
    $repo = Repository::for($res);
    $perm = $repo->def['perm'];
    $id = $seg[2] ?? null;
    $need = match (true) {
        $method === 'GET' => 'view',
        $method === 'POST' && $id === null => 'create',
        $method === 'DELETE' => 'delete',
        default => 'edit',
    };
    if (!Auth::can("$perm.$need")) Response::error('You do not have permission for this.', 403);

    if ($method === 'GET' && $id === null) Response::ok(null, $repo->paginate($_GET + ['trashed' => !empty($_GET['trashed'])]));
    if ($method === 'GET') { $row = $repo->find($id); $row ? Response::ok($row) : Response::error('Not found.', 404); }
    if ($method === 'POST' && $id === 'reorder') { $repo->reorder((array)($body()['ids'] ?? [])); Activity::log('reorder', $res); Response::ok(); }
    if ($method === 'POST' && $id === null) {
        [$newId, $err] = $repo->create($body());
        if ($err) Response::error('Please fix the highlighted fields.', 422, $err);
        Activity::log('create', $res, (string)$newId);
        Response::ok($repo->find($newId));
    }
    if ($method === 'POST' && ($seg[3] ?? '') === 'restore') { $repo->restore($id) ? Response::ok() : Response::error('Not found.', 404); }
    if (in_array($method, ['PUT', 'PATCH'], true)) {
        [$ok, $err] = $repo->update($id, $body());
        if ($ok === false) Response::error($err['_'] ?? 'Please fix the highlighted fields.', isset($err['_']) ? 404 : 422, isset($err['_']) ? [] : $err);
        Activity::log('update', $res, (string)$id);
        Response::ok($repo->find($id));
    }
    if ($method === 'DELETE') {
        if (!$repo->delete($id)) Response::error('Not found.', 404);
        Activity::log('delete', $res, (string)$id);
        Response::ok();
    }
    Response::error('Method not allowed.', 405);
} catch (\PDOException $e) {
    error_log('CCT API db error: ' . $e->getMessage());
    Response::error(str_contains($e->getMessage(), 'Duplicate') || str_contains($e->getMessage(), 'UNIQUE') ? 'That value is already used.' : 'Database error.', 500);
} catch (\InvalidArgumentException $e) {
    Response::error($e->getMessage(), 400);
} catch (\Throwable $e) {
    error_log('CCT API error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    Response::error('Server error.', 500);
}
