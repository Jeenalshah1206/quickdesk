<?php
declare(strict_types=1);
ob_start();

define('ROOT_PATH', dirname(__DIR__));

/* Minimal .env reader for local use. Hosting environment variables take precedence. */
$envFile = ROOT_PATH . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim(trim($value), "\"'");
        if (getenv($key) === false) putenv("$key=$value");
    }
}

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Kolkata');

/* Work both at a domain root (document root = public/) and in a subfolder
   such as XAMPP's http://localhost/quickdesk-php/public/ . */
$scriptDir = (PHP_SAPI === 'cli') ? '/' : str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (in_array(basename($scriptDir), ['admin', 'api'], true)) {
    $scriptDir = dirname($scriptDir);
}
define('BASE_PATH', ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/'));

$appEnv = getenv('APP_ENV') ?: 'local';
if ($appEnv !== 'production') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $secure,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/includes/functions.php';
