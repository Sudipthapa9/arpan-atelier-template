<?php

$root = dirname(__DIR__);
$commands = [
    ['PHP lint', PHP_BINARY . ' ' . escapeshellarg($root . '/scripts/lint-php.php')],
    ['Secret scan', PHP_BINARY . ' ' . escapeshellarg($root . '/scripts/secret-scan.php')],
    ['Unit tests', PHP_BINARY . ' ' . escapeshellarg($root . '/tests/unit.php')],
    ['Integration tests', PHP_BINARY . ' ' . escapeshellarg($root . '/scripts/test-integration.php')],
    ['Production readiness static checks', PHP_BINARY . ' ' . escapeshellarg($root . '/scripts/production-check.php')],
];

foreach ($commands as [$label, $command]) {
    echo "\n== {$label} ==\n";
    passthru($command, $exitCode);

    if ($exitCode !== 0) {
        exit($exitCode);
    }
}

echo "\nAll local checks passed.\n";
