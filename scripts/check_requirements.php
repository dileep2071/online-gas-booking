<?php
declare(strict_types=1);

/* Run from the project folder: php scripts/check_requirements.php */
require_once dirname(__DIR__) . '/config/config.php';
require_once APP_PATH . '/Core/Database.php';
require_once APP_PATH . '/Core/helpers.php';

$checks = [];
$checks[] = ['PHP 8.1 or newer', PHP_VERSION_ID >= 80100, PHP_VERSION];
$checks[] = ['PDO extension', extension_loaded('pdo'), extension_loaded('pdo') ? 'Loaded' : 'Missing'];
$checks[] = ['PDO MySQL driver', extension_loaded('pdo_mysql'), extension_loaded('pdo_mysql') ? 'Loaded' : 'Missing'];
$checks[] = ['Fileinfo extension', extension_loaded('fileinfo'), extension_loaded('fileinfo') ? 'Loaded' : 'Missing'];
$checks[] = ['Storage is writable', is_writable(STORAGE_PATH), STORAGE_PATH];
$checks[] = ['Avatar upload folder is writable', is_writable(STORAGE_PATH . '/uploads/avatars'), STORAGE_PATH . '/uploads/avatars'];
$checks[] = ['Log folder is writable', is_writable(STORAGE_PATH . '/logs'), STORAGE_PATH . '/logs'];
$checks[] = ['Session folder is writable', is_writable(STORAGE_PATH . '/sessions'), STORAGE_PATH . '/sessions'];

try {
    Database::connection()->query('SELECT 1');
    $checks[] = ['MySQL database connection', true, 'Connected to ' . (require BASE_PATH . '/config/database.php')['name']];
} catch (Throwable $exception) {
    $checks[] = ['MySQL database connection', false, $exception->getMessage()];
}

$failed = 0;
echo "GasConnect requirement check\n";
foreach ($checks as [$label, $passed, $detail]) {
    echo ($passed ? '[OK]   ' : '[FAIL] ') . $label . ' - ' . $detail . "\n";
    if (!$passed) $failed++;
}
echo $failed === 0 ? "\nAll checks passed. Open public/index.php through Apache or PHP's local server.\n" : "\nPlease fix the failed checks before opening the project.\n";
exit($failed === 0 ? 0 : 1);
