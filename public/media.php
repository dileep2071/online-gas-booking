<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once APP_PATH . '/Core/Database.php';
require_once APP_PATH . '/Core/helpers.php';

// Serve uploaded files through a basename/realpath check instead of exposing storage/.
$type = $_GET['type'] ?? '';
$file = basename((string) ($_GET['file'] ?? ''));
$allowedTypes = ['avatars', 'documents'];
if (!in_array($type, $allowedTypes, true) || $file === '') {
    http_response_code(404);
    exit('File not found.');
}

$root = realpath(STORAGE_PATH . '/uploads/' . $type);
$path = realpath(STORAGE_PATH . '/uploads/' . $type . '/' . $file);
if ($root === false || $path === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
    http_response_code(404);
    exit('File not found.');
}

$mime = mime_content_type($path) ?: 'application/octet-stream';
$allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
if (!in_array($mime, $allowedMimes, true)) {
    http_response_code(415);
    exit('Unsupported file type.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="' . $file . '"');
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
