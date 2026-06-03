<?php

$root = dirname(__DIR__);
$commands = [
    ['Catalog integration tests', PHP_BINARY . ' ' . escapeshellarg($root . '/tests/integration_catalog.php')],
    ['Inventory integration tests', PHP_BINARY . ' ' . escapeshellarg($root . '/tests/integration_inventory.php')],
];

foreach ($commands as [$label, $command]) {
    echo "\n== {$label} ==\n";
    passthru($command, $exitCode);

    if ($exitCode !== 0) {
        exit($exitCode);
    }
}

echo "\nIntegration checks passed.\n";
