<?php
declare(strict_types=1);

/**
 * GasConnect - application configuration
 * Change APP_DEBUG to false before putting the project on a public server.
 */
define('APP_NAME', 'GasConnect');
define('APP_VERSION', '1.0.0');
define('APP_DEBUG', getenv('APP_DEBUG') !== 'false');
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('PUBLIC_PATH', BASE_PATH . '/public');
define('STORAGE_PATH', BASE_PATH . '/storage');

date_default_timezone_set('Asia/Kolkata');

// Keep session files in protected project storage when the folder is writable.
// This also makes XAMPP/portal migration self-contained.
$sessionPath = STORAGE_PATH . '/sessions';
if (!is_dir($sessionPath)) {
    @mkdir($sessionPath, 0775, true);
}
if (is_dir($sessionPath) && is_writable($sessionPath)) {
    session_save_path($sessionPath);
}

// Secure session cookie settings for a local/project deployment.
if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Basic headers. No external CDN or third-party service is required.
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; font-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'");
