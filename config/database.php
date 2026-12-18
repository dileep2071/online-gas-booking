<?php
declare(strict_types=1);

/*
 * Local MySQL settings (XAMPP defaults are root with an empty password).
 * Environment variables can be used instead of editing this file:
 * DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS.
 */
return [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => getenv('DB_PORT') ?: '3306',
    'name' => getenv('DB_NAME') ?: 'gas_booking',
    'user' => getenv('DB_USER') ?: 'root',
    'pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    'charset' => 'utf8mb4',
];
