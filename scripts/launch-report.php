<?php

$root = dirname(__DIR__);
$baseUrl = getenv('APP_BASE_URL') ?: 'http://localhost:8000';

$checks = [
    'Local code checks' => PHP_BINARY . ' ' . escapeshellarg($root . '/scripts/test.php'),
    'Database validation' => PHP_BINARY . ' ' . escapeshellarg($root . '/scripts/validate-database.php'),
    'Stock consistency' => PHP_BINARY . ' ' . escapeshellarg($root . '/scripts/check-stock-consistency.php'),
    'Pending order expiry dry run' => PHP_BINARY . ' ' . escapeshellarg($root . '/scripts/expire-pending-orders.php') . ' --dry-run',
    'Privacy retention dry run' => PHP_BINARY . ' ' . escapeshellarg($root . '/scripts/privacy-retention.php') . ' --dry-run',
    'Smoke test' => 'APP_BASE_URL=' . escapeshellarg($baseUrl) . ' ' . PHP_BINARY . ' ' . escapeshellarg($root . '/scripts/smoke-test.php'),
    'E2E checkout test' => 'APP_BASE_URL=' . escapeshellarg($baseUrl) . ' ' . PHP_BINARY . ' ' . escapeshellarg($root . '/scripts/e2e-test.php'),
];

$isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
$failures = [];

echo "Arpan Atelier launch report\n";
echo "Base URL: {$baseUrl}\n";
echo "Generated: " . date('c') . "\n\n";

foreach ($checks as $label => $command) {
    echo "== {$label} ==\n";

    if ($isWindows && in_array($label, ['Smoke test', 'E2E checkout test'], true)) {
        $safeBaseUrl = str_replace('"', '', $baseUrl);
        $script = $label === 'Smoke test' ? 'smoke-test.php' : 'e2e-test.php';
        $command = 'set "APP_BASE_URL=' . $safeBaseUrl . '" && ' . PHP_BINARY . ' ' . escapeshellarg($root . '/scripts/' . $script);
    }

    passthru($command, $exitCode);

    if ($exitCode !== 0) {
        $failures[] = $label;
    }

    echo "\n";
}

if ($failures) {
    fwrite(STDERR, "Launch report failed: " . implode(', ', $failures) . "\n");
    exit(1);
}

echo "Launch report passed.\n";
