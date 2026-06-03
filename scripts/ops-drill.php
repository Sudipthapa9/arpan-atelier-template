<?php

$root = dirname(__DIR__);
$failures = [];

function opsDrillCommand(array $parts): string {
    return implode(' ', array_map('escapeshellarg', $parts));
}

function opsDrillRun(string $label, array $parts, array &$failures): void {
    echo "== {$label} ==\n";
    passthru(opsDrillCommand($parts), $exitCode);
    if ($exitCode !== 0) {
        $failures[] = $label;
    }
    echo "\n";
}

$requiredFiles = [
    'DEPLOYMENT_CHECKLIST.md',
    'docs/LAUNCH_RUNBOOK.md',
    'docs/OPERATIONS_RUNBOOK.md',
    'scripts/backup-database.ps1',
    'scripts/restore-database.ps1',
    'scripts/monitor-health.php',
    'scripts/expire-pending-orders.php',
    'scripts/privacy-retention.php',
];

foreach ($requiredFiles as $file) {
    if (!is_file($root . '/' . $file)) {
        $failures[] = "Missing operations file: {$file}";
    }
}

echo "Arpan Atelier operations drill\n";
echo "Generated: " . date('c') . "\n\n";

foreach ([
    'APP_ENV',
    'APP_BASE_URL',
    'SITE_URL',
    'APP_TRUSTED_HOSTS',
    'HEALTH_CHECK_TOKEN',
    'MFA_SECRET_KEY',
    'ALERT_WEBHOOK_URL',
    'ORDER_RESERVATION_TTL_SECONDS',
] as $envName) {
    if ((getenv($envName) ?: '') === '') {
        echo "Warning: {$envName} is not set for this drill.\n";
    }
}
echo "\n";

$checks = [
    'Production static checks' => [PHP_BINARY, $root . '/scripts/production-check.php'],
    'Database validation' => [PHP_BINARY, $root . '/scripts/validate-database.php'],
    'Stock consistency' => [PHP_BINARY, $root . '/scripts/check-stock-consistency.php'],
    'Pending order expiry dry run' => [PHP_BINARY, $root . '/scripts/expire-pending-orders.php', '--dry-run'],
    'Privacy retention dry run' => [PHP_BINARY, $root . '/scripts/privacy-retention.php', '--dry-run'],
];

foreach ($checks as $label => $parts) {
    opsDrillRun($label, $parts, $failures);
}

if ($failures) {
    fwrite(STDERR, "Operations drill failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, "- {$failure}\n");
    }
    exit(1);
}

echo "Operations drill passed.\n";
