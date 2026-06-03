<?php

$root = dirname(__DIR__);
$failures = [];
$warnings = [];

function preflightFail(array &$failures, string $message): void {
    $failures[] = $message;
}

function preflightWarn(array &$warnings, string $message): void {
    $warnings[] = $message;
}

require_once $root . '/config/database.php';

echo "Prabhu Host production preflight\n";
echo "Generated: " . date('c') . "\n";
echo "PHP: " . PHP_VERSION . "\n";
echo "APP_ENV: " . APP_ENV . "\n";
echo "SITE_URL: " . (SITE_URL !== '' ? SITE_URL : '(missing)') . "\n\n";

foreach (['pdo', 'pdo_mysql', 'json', 'fileinfo', 'gd', 'openssl'] as $extension) {
    if (!extension_loaded($extension)) {
        preflightFail($failures, "Missing PHP extension: {$extension}");
    }
}

if (APP_ENV !== 'production') {
    preflightFail($failures, 'APP_ENV must be production on Prabhu Host.');
}
if (SITE_URL === '' || !str_starts_with(SITE_URL, 'https://')) {
    preflightFail($failures, 'SITE_URL must be the final HTTPS domain.');
}
if (APP_TRUSTED_HOSTS === '') {
    preflightFail($failures, 'APP_TRUSTED_HOSTS must include the final domain and approved aliases.');
}
if (strlen(appConfigValue('MFA_SECRET_KEY')) < 32) {
    preflightFail($failures, 'MFA_SECRET_KEY must be at least 32 private characters.');
}
if (!preg_match('/^\d{7,15}$/', preg_replace('/\D+/', '', appConfigValue('WHATSAPP_NUMBER', '')))) {
    preflightFail($failures, 'WHATSAPP_NUMBER must be the store WhatsApp number in international format.');
}
if (appConfigValue('HEALTH_CHECK_TOKEN') === '') {
    preflightWarn($warnings, 'HEALTH_CHECK_TOKEN is not set; detailed health checks will be unavailable.');
}

foreach ([
    'public/index.php',
    'public/.htaccess',
    'uploads/products/.htaccess',
    'database/migrations/202606020001_phase5_mfa_secret_encryption.sql',
] as $file) {
    if (!is_file($root . '/' . $file)) {
        preflightFail($failures, "Missing required deploy file: {$file}");
    }
}

foreach ([
    'Product uploads' => $root . '/uploads/products',
    'Application logs' => appConfigValue('APP_LOG_DIR', $root . '/logs'),
    'Application sessions' => appConfigValue('APP_SESSION_DIR', $root . '/var/sessions'),
] as $label => $path) {
    if (!is_dir($path)) {
        @mkdir($path, 0775, true);
    }
    if (!is_dir($path) || !is_writable($path)) {
        preflightFail($failures, "{$label} path is not writable: {$path}");
    }
}

try {
    $version = $pdo->query('SELECT VERSION()')->fetchColumn();
    echo "Database: " . ($version ?: 'connected') . "\n";

    $mfaColumn = $pdo->query("SHOW COLUMNS FROM admins LIKE 'mfa_secret'")->fetch();
    if (!$mfaColumn || stripos((string)$mfaColumn['Type'], 'text') === false) {
        preflightFail($failures, 'admins.mfa_secret must be TEXT. Run php scripts/migrate.php.');
    }

    $migrationStmt = $pdo->prepare('SELECT migration FROM schema_migrations WHERE migration = ?');
    $migrationStmt->execute(['202606020001_phase5_mfa_secret_encryption.sql']);
    if (!$migrationStmt->fetchColumn()) {
        preflightFail($failures, 'Phase 5 MFA encryption migration has not been recorded. Run php scripts/migrate.php.');
    }
} catch (Throwable $exception) {
    preflightFail($failures, 'Database preflight failed: ' . $exception->getMessage());
}

if ($warnings) {
    echo "\nWarnings:\n";
    foreach ($warnings as $warning) {
        echo "- {$warning}\n";
    }
}

if ($failures) {
    fwrite(STDERR, "\nPreflight failures:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, "- {$failure}\n");
    }
    exit(1);
}

echo "\nPrabhu Host preflight passed.\n";
