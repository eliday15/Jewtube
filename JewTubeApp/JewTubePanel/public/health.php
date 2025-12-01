<?php
/**
 * Simple health check endpoint that doesn't bootstrap Laravel
 * This avoids gRPC/Firebase initialization issues
 */

header('Content-Type: application/json');

// Check if basic PHP is working
$checks = [
    'status' => 'healthy',
    'timestamp' => date('Y-m-d H:i:s'),
    'php_version' => PHP_VERSION,
];

// Check if required directories exist and are writable
$requiredDirs = [
    '../storage/logs',
    '../storage/framework/cache',
    '../storage/framework/sessions',
    '../storage/framework/views',
    '../bootstrap/cache',
];

$allWritable = true;
foreach ($requiredDirs as $dir) {
    if (!is_writable(__DIR__ . '/' . $dir)) {
        $allWritable = false;
        break;
    }
}

$checks['storage_writable'] = $allWritable;

// Check if .env file exists
$checks['env_exists'] = file_exists(__DIR__ . '/../.env');

// Overall health
$checks['healthy'] = $allWritable && $checks['env_exists'];

http_response_code($checks['healthy'] ? 200 : 503);
echo json_encode($checks, JSON_PRETTY_PRINT);