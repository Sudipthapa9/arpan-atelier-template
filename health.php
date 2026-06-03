<?php
define('APP_HEALTH_CHECK', true);
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

$token = getenv('HEALTH_CHECK_TOKEN') ?: '';
$requestToken = $_SERVER['HTTP_X_HEALTH_CHECK_TOKEN'] ?? ($_GET['token'] ?? '');
$showDetails = APP_ENV !== 'production' || ($token !== '' && hash_equals($token, (string)$requestToken));

$checks = [
    'app' => 'ok',
    'database' => 'unknown',
];

try {
    if ($pdo instanceof PDO) {
        $pdo->query('SELECT 1');
        $checks['database'] = 'ok';
    } else {
        throw new RuntimeException('Database unavailable.');
    }
} catch (Throwable $e) {
    http_response_code(503);
    $checks['database'] = 'error';
}

$payload = [
    'status' => in_array('error', $checks, true) ? 'error' : 'ok',
];

if ($showDetails) {
    $payload['checks'] = $checks;
    $payload['time'] = gmdate('c');
}

echo json_encode($payload);
