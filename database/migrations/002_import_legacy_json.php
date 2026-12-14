<?php
/* ==========================================================
   002 — import the old JSON data (data/*.json) into MySQL.
   Run once after schema.sql + seed.sql:
     SSH:      php database/migrations/002_import_legacy_json.php
     Browser:  sign in to /admin as Super Admin, then open
               /database/migrations/002_import_legacy_json.php?run=1
   Safe to repeat: rows that already exist are skipped.
   ========================================================== */
declare(strict_types=1);
require dirname(__DIR__, 2) . '/app/bootstrap.php';
use App\Core\{Activity, Auth, Database, Repository};

$cli = PHP_SAPI === 'cli';
if (!$cli) {
    Auth::start();
    header('Content-Type: text/plain; charset=utf-8');
    if (!Auth::check() || Auth::user()['role'] !== 'super-admin' || ($_GET['run'] ?? '') !== '1') { http_response_code(403); exit("Sign in to /admin as Super Admin, then open this URL with ?run=1\n"); }
}
$read = fn(string $n) => is_file(CCT_ROOT . "/data/$n.json") ? (json_decode((string)file_get_contents(CCT_ROOT . "/data/$n.json"), true) ?: []) : [];
$log = []; $say = function (string $m) use (&$log) { $log[] = $m; };

Database::transaction(function () use ($read, $say) {
    // 1. admin login (keeps the existing password)
    $a = $read('admin');
    if (!empty($a['user']) && !Database::value('SELECT 1 FROM `users` WHERE `username` = ?', [$a['user']])) {
        $role = (int)Database::value("SELECT `id` FROM `roles` WHERE `slug` = 'super-admin'");
        Database::insert('users', ['role_id' => $role, 'name' => $a['user'], 'username' => $a['user'], 'password_hash' => $a['hash'], 'password_changed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $say("admin user '{$a['user']}' imported as Super Admin");
    }
    // 2. enquiries
    $n = 0;
    foreach (array_reverse($read('enquiries')) as $q) {
        $pid = substr(preg_replace('/[^a-z0-9]/i', '', (string)($q['id'] ?? '')), 0, 24);
        if ($pid === '' || Database::value('SELECT 1 FROM `enquiries` WHERE `public_id` = ?', [$pid])) continue;
        $ts = date('Y-m-d H:i:s', (int)($q['created'] ?? time()));
        $status = in_array($q['status'] ?? '', ['new', 'contacted', 'won', 'closed'], true) ? $q['status'] : 'new';
        $id = Database::insert('enquiries', ['public_id' => $pid, 'name' => str_cut((string)$q['name'], 80), 'business' => ($q['business'] ?? '') ?: null, 'phone' => (string)$q['phone'],
            'budget' => $q['budget'] ?? null, 'brief' => ($q['brief'] ?? '') ?: null, 'status' => $status, 'is_read' => empty($q['read']) ? 0 : 1, 'mailed' => empty($q['mailed']) ? 0 : 1,
            'source' => 'website', 'ip_hash' => $q['ip'] ?? null, 'created_at' => $ts, 'updated_at' => $ts]);
        foreach ((array)($q['services'] ?? []) as $l) {
            $sid = Database::value('SELECT `id` FROM `services` WHERE `title` = ? LIMIT 1', [$l]);
            Database::insert('enquiry_services', ['enquiry_id' => $id, 'service_id' => $sid ? (int)$sid : null, 'label' => str_cut((string)$l, 160)]);
        }
        if (!empty($q['note'])) Database::insert('enquiry_notes', ['enquiry_id' => $id, 'note' => (string)$q['note'], 'created_at' => $ts]);
        $n++;
    }
    $say("$n enquiries imported");
    // 3. services added in the old admin
    $n = 0; $repo = Repository::for('services');
    foreach ($read('services') as $s) {
        if (Database::value('SELECT 1 FROM `services` WHERE `title` = ? OR `slug` = ?', [$s['title'], slugify($s['title'])])) continue;
        [$id] = $repo->create(['title' => $s['title'], 'short_description' => $s['desc'] ?? '', 'icon' => $s['icon'] ?? 'web', 'status' => !empty($s['visible']) ? 'published' : 'draft']);
        foreach (array_values((array)($s['chips'] ?? [])) as $i => $c) Database::insert('service_items', ['service_id' => $id, 'type' => 'tag', 'title' => $c, 'sort_order' => $i]);
        $n++;
    }
    $say("$n extra services imported");
    // 4. projects added in the old admin (with their uploaded image)
    $n = 0; $repo = Repository::for('projects');
    foreach ($read('work') as $w) {
        if (Database::value('SELECT 1 FROM `projects` WHERE `title` = ? OR `slug` = ?', [$w['title'], slugify($w['title'])])) continue;
        $cover = null;
        if (!empty($w['image']) && is_file(CCT_UPLOADS . '/work/' . basename($w['image']))) {
            $f = CCT_UPLOADS . '/work/' . basename($w['image']); $info = @getimagesize($f);
            $cover = Database::insert('media', ['folder' => 'work', 'file_name' => basename($w['image']), 'original_name' => basename($w['image']), 'mime_type' => $info['mime'] ?? 'image/jpeg',
                'size_bytes' => (int)filesize($f), 'width' => $info[0] ?? null, 'height' => $info[1] ?? null, 'created_at' => now(), 'updated_at' => now()]);
        }
        [$id] = $repo->create(['title' => $w['title'], 'subtitle' => $w['subtitle'] ?? '', 'external_url' => ($w['link'] ?? '') ?: null, 'cover_media_id' => $cover, 'status' => !empty($w['visible']) ? 'published' : 'draft']);
        if (!empty($w['mock'])) Database::update('projects', ['mock_html' => $w['mock']], '`id` = ?', [$id]);
        $n++;
    }
    $say("$n extra projects imported");
    if (!Database::value("SELECT 1 FROM `schema_migrations` WHERE `version` = '002_import_legacy_json'")) Database::insert('schema_migrations', ['version' => '002_import_legacy_json', 'applied_at' => now()]);
});
Activity::log('migrate', 'database', null, '002_import_legacy_json: ' . implode('; ', $log));
echo implode("\n", $log), "\nDone.\n";
