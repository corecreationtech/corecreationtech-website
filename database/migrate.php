<?php
/* Apply pending database/migrations/*.sql files (CLI only):  php database/migrate.php */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Database;

$done = array_column(Database::all('SELECT `version` FROM `schema_migrations`'), 'version');
$files = glob(__DIR__ . '/migrations/*.sql'); sort($files);
foreach ($files as $f) {
    $v = basename($f, '.sql');
    if (in_array($v, $done, true)) continue;
    echo "Applying $v … ";
    Database::pdo()->exec((string)file_get_contents($f));
    if (!Database::value('SELECT 1 FROM `schema_migrations` WHERE `version` = ?', [$v])) Database::insert('schema_migrations', ['version' => $v, 'applied_at' => now()]);
    echo "done\n";
}
echo "Up to date.\n";
