<?php
/* ==========================================================
   CoreCreationTech — backend bootstrap
   require __DIR__ . '/app/bootstrap.php'; from any entry file.
   ========================================================== */
declare(strict_types=1);

define('CCT_ROOT', dirname(__DIR__));
define('CCT_APP', __DIR__);
define('CCT_UPLOADS', CCT_ROOT . '/uploads');

// PSR-4 style autoload: App\Core\Database → app/Core/Database.php
spl_autoload_register(function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) return;
    $file = CCT_APP . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) require $file;
});

require CCT_APP . '/Core/helpers.php';

$cfg = App\Core\Config::load();
date_default_timezone_set((string)App\Core\Config::get('app.timezone', 'Asia/Kolkata'));

// Errors: logged, never shown to visitors in production
$isProd = App\Core\Config::get('app.env', 'production') === 'production';
ini_set('display_errors', $isProd ? '0' : '1');
ini_set('log_errors', '1');
if (is_dir(CCT_ROOT . '/storage/logs') && is_writable(CCT_ROOT . '/storage/logs')) ini_set('error_log', CCT_ROOT . '/storage/logs/php-error.log');
error_reporting(E_ALL);
