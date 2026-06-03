<?php

$root = dirname(__DIR__);
$failures = [];
$warnings = [];

function checkFail(array &$failures, string $message): void {
    $failures[] = $message;
}

function checkWarn(array &$warnings, string $message): void {
    $warnings[] = $message;
}

function commandExists(string $command): bool {
    $where = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' ? 'where' : 'command -v';
    $result = [];
    $exitCode = 1;
    @exec($where . ' ' . escapeshellarg($command), $result, $exitCode);
    return $exitCode === 0;
}

$appEnv = getenv('APP_ENV') ?: 'local';
$requiredExtensions = ['pdo', 'pdo_mysql', 'json', 'fileinfo', 'openssl'];
foreach ($requiredExtensions as $extension) {
    if (!extension_loaded($extension)) {
        checkFail($failures, "Missing required PHP extension: {$extension}");
    }
}

if (!extension_loaded('gd')) {
    if ($appEnv === 'production') {
        checkFail($failures, 'Missing required PHP extension in production: gd');
    } else {
        checkWarn($warnings, 'GD is not enabled locally. Product image uploads need GD in production.');
    }
}

if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    checkFail($failures, 'PHP 8.0 or newer is required.');
}

$requiredFiles = [
    '.htaccess',
    '.gitignore',
    '.dockerignore',
    '.env.example',
    'config/local.example.php',
    'Dockerfile',
    'docker-compose.yml',
    'docker/apache-site.conf',
    'docker/php.ini',
    'database/migrations/202606020001_phase5_mfa_secret_encryption.sql',
    'public/index.php',
    'public/.htaccess',
    'uploads/.htaccess',
    'uploads/products/.htaccess',
    'DEPLOYMENT_CHECKLIST.md',
    'SECURITY.md',
    'README.md',
    'docs/OPERATIONS_RUNBOOK.md',
    'docs/PHASE_3_ACCESSIBILITY_UI.md',
    'docs/PHASE_4_OPERATIONS_READY.md',
    'docs/PHASE_5_SECURITY_FINAL_GATE.md',
    'docs/PRABHU_HOST_DEPLOYMENT.md',
];

foreach ($requiredFiles as $file) {
    if (!is_file($root . '/' . $file)) {
        checkFail($failures, "Missing required file: {$file}");
    }
}

$forbiddenPublicFiles = [
    '.env',
    'php-server.out.log',
    'php-server.err.log',
    'database-local.sql',
];

foreach ($forbiddenPublicFiles as $file) {
    if (file_exists($root . '/' . $file)) {
        checkFail($failures, "Remove sensitive/local file before deployment: {$file}");
    }
}

if (is_dir($root . '/backups')) {
    $backupFiles = glob($root . '/backups/*');
    if (!empty($backupFiles)) {
        checkWarn($warnings, 'Local backups/ contains files. Keep database dumps outside the public web root.');
    }
}

$gitignore = is_file($root . '/.gitignore') ? file_get_contents($root . '/.gitignore') : '';
foreach (['.env', '*.log', 'backups/', 'release/', 'vendor/', 'node_modules/'] as $needle) {
    if (strpos((string)$gitignore, $needle) === false) {
        checkFail($failures, ".gitignore should include {$needle}");
    }
}
foreach (['logs/', 'var/'] as $needle) {
    if (strpos((string)$gitignore, $needle) === false) {
        checkFail($failures, ".gitignore should include {$needle}");
    }
}
if (strpos((string)$gitignore, 'config/local.php') === false) {
    checkFail($failures, '.gitignore should include config/local.php');
}

$dockerignore = is_file($root . '/.dockerignore') ? file_get_contents($root . '/.dockerignore') : '';
foreach (['.git', '.env', 'config/local.php', 'backups/', 'docs/', 'logs/', 'release/', 'tests/', 'var/'] as $needle) {
    if (strpos((string)$dockerignore, $needle) === false) {
        checkFail($failures, ".dockerignore should exclude {$needle}");
    }
}

if ($appEnv === 'production') {
    foreach (['SITE_URL', 'DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'MFA_SECRET_KEY'] as $envName) {
        if (getenv($envName) === false || getenv($envName) === '') {
            checkFail($failures, "Production environment variable is required: {$envName}");
        }
    }

    $siteUrl = getenv('SITE_URL') ?: '';
    if (!str_starts_with($siteUrl, 'https://')) {
        checkFail($failures, 'SITE_URL must use HTTPS in production.');
    }

    if (strlen((string)(getenv('MFA_SECRET_KEY') ?: '')) < 32) {
        checkFail($failures, 'MFA_SECRET_KEY must be at least 32 characters in production.');
    }

    if ((getenv('HEALTH_CHECK_TOKEN') ?: '') === '') {
        checkWarn($warnings, 'HEALTH_CHECK_TOKEN is not set. Detailed production health checks will be unavailable.');
    }

    if ((getenv('APP_TRUSTED_HOSTS') ?: '') === '') {
        checkWarn($warnings, 'APP_TRUSTED_HOSTS is not set. Set it to the production domain and any approved aliases.');
    }

    if ((int)(getenv('ORDER_RESERVATION_TTL_SECONDS') ?: 0) < 3600) {
        checkWarn($warnings, 'ORDER_RESERVATION_TTL_SECONDS is not set. Default is 86400 seconds.');
    }
} else {
    checkWarn($warnings, 'APP_ENV is not production. Run this check with production env vars before launch.');
}

$htaccess = is_file($root . '/.htaccess') ? file_get_contents($root . '/.htaccess') : '';
foreach (['Options -Indexes', 'X-Content-Type-Options', 'RewriteRule ^product/'] as $needle) {
    if (strpos((string)$htaccess, $needle) === false) {
        checkFail($failures, ".htaccess is missing expected rule/header: {$needle}");
    }
}

foreach ([
    'RewriteRule ^(\\.git|\\.github)(/|$) - [F,L]',
    'RewriteRule ^(scripts|tests|database|docs|release|backups)(/|$) - [F,L]',
    'Cache-Control "public, max-age=2592000"',
] as $needle) {
    if (strpos((string)$htaccess, $needle) === false) {
        checkFail($failures, ".htaccess is missing expected hardening/cache rule: {$needle}");
    }
}

$uploadHtaccess = is_file($root . '/uploads/products/.htaccess') ? file_get_contents($root . '/uploads/products/.htaccess') : '';
if (strpos((string)$uploadHtaccess, 'Require all denied') === false) {
    checkFail($failures, 'uploads/products/.htaccess must block PHP execution.');
}

$publicRouter = is_file($root . '/public/index.php') ? file_get_contents($root . '/public/index.php') : '';
foreach (['$allowedPhpRoutes', 'streamPublicFile', '/admin/mfa.php', "preg_match('#^/product/", "preg_match('#^/shop/"] as $needle) {
    if (strpos((string)$publicRouter, $needle) === false) {
        checkFail($failures, "public/index.php is missing expected router control: {$needle}");
    }
}

$adminLogin = is_file($root . '/admin/login.php') ? file_get_contents($root . '/admin/login.php') : '';
foreach (['pending_admin_id', 'pending_admin_user_agent_hash', "header('Location: mfa.php')"] as $needle) {
    if (strpos((string)$adminLogin, $needle) === false) {
        checkFail($failures, "admin/login.php is missing expected MFA enforcement control: {$needle}");
    }
}

$adminAuth = is_file($root . '/admin/auth.php') ? file_get_contents($root . '/admin/auth.php') : '';
foreach (['admin_mfa_supported', 'admin_mfa_enabled', "mfa.php?setup=1"] as $needle) {
    if (strpos((string)$adminAuth, $needle) === false) {
        checkFail($failures, "admin/auth.php is missing expected MFA gate control: {$needle}");
    }
}

$databaseConfig = is_file($root . '/config/database.php') ? file_get_contents($root . '/config/database.php') : '';
foreach (['/local.php', 'function appConfigValue', 'MFA_SECRET_KEY'] as $needle) {
    if (strpos((string)$databaseConfig, $needle) === false) {
        checkFail($failures, "config/database.php is missing expected Prabhu Host config support: {$needle}");
    }
}

$launchReport = is_file($root . '/scripts/launch-report.php') ? file_get_contents($root . '/scripts/launch-report.php') : '';
if (strpos((string)$launchReport, 'Privacy retention dry run') === false) {
    checkFail($failures, 'scripts/launch-report.php should include the privacy retention dry run.');
}

$publicHtaccess = is_file($root . '/public/.htaccess') ? file_get_contents($root . '/public/.htaccess') : '';
if (strpos((string)$publicHtaccess, 'Cache-Control "public, max-age=2592000"') === false) {
    checkFail($failures, 'public/.htaccess is missing static asset cache headers.');
}

$functions = is_file($root . '/includes/functions.php') ? file_get_contents($root . '/includes/functions.php') : '';
foreach ([
    'function rateLimitPersistentAction',
    'function assetUrl',
    'function clientIp',
    'function countProducts',
    'function getFeaturedProducts',
    'image_width',
] as $needle) {
    if (strpos((string)$functions, $needle) === false) {
        checkFail($failures, "includes/functions.php is missing expected Phase 2/3 helper: {$needle}");
    }
}

$adminHelpers = is_file($root . '/admin/helpers.php') ? file_get_contents($root . '/admin/helpers.php') : '';
foreach ([
    'function generateTotpSecret',
    'function verifyTotpCode',
    'function adminMfaProvisioningUri',
    'function adminEncryptMfaSecret',
    'function adminDecryptMfaSecret',
    'function adminUpgradeMfaSecretIfNeeded',
] as $needle) {
    if (strpos((string)$adminHelpers, $needle) === false) {
        checkFail($failures, "admin/helpers.php is missing expected MFA helper: {$needle}");
    }
}

$logging = is_file($root . '/includes/logging.php') ? file_get_contents($root . '/includes/logging.php') : '';
foreach (['function appLog', 'function appRegisterErrorHandlers', 'function appRequestId'] as $needle) {
    if (strpos((string)$logging, $needle) === false) {
        checkFail($failures, "includes/logging.php is missing expected Phase 4 logging helper: {$needle}");
    }
}

$storefrontProducts = is_file($root . '/products.php') ? file_get_contents($root . '/products.php') : '';
foreach (['countProducts($category)', 'getAllProducts($category, $sort, $perPage, $offset)', 'aria-current="page"'] as $needle) {
    if (strpos((string)$storefrontProducts, $needle) === false) {
        checkFail($failures, "products.php is missing expected Phase 3 pagination/accessibility control: {$needle}");
    }
}

$productDetail = is_file($root . '/product-detail.php') ? file_get_contents($root . '/product-detail.php') : '';
foreach (['class="aa-size-radio sr-only"', 'type="radio"', "name=\"selected_size\"", "$('.aa-size-radio').on('change'"] as $needle) {
    if (strpos((string)$productDetail, $needle) === false) {
        checkFail($failures, "product-detail.php is missing expected native size selector control: {$needle}");
    }
}
if (strpos((string)$productDetail, 'role="radio"') !== false) {
    checkFail($failures, 'product-detail.php should use native size radio inputs instead of custom ARIA radios.');
}

$css = is_file($root . '/assets/css/style.css') ? file_get_contents($root . '/assets/css/style.css') : '';
foreach (['#7a5d22', '.aa-size-option:focus-within'] as $needle) {
    if (strpos((string)$css, $needle) === false) {
        checkFail($failures, "assets/css/style.css is missing expected Phase 3 accessibility style: {$needle}");
    }
}
if (strpos((string)$css, '#a98a48') !== false) {
    checkFail($failures, 'assets/css/style.css still contains the low-contrast #a98a48 color token.');
}

foreach (glob($root . '/admin/*.php') ?: [] as $adminFile) {
    $adminSource = file_get_contents($adminFile);
    preg_match_all('/<a\b[^>]*target="_blank"[^>]*>/i', (string)$adminSource, $links);
    foreach ($links[0] as $linkTag) {
        if (!preg_match('/rel="[^"]*\bnoopener\b[^"]*"/i', $linkTag)) {
            checkFail($failures, basename($adminFile) . ' has a target="_blank" link without rel="noopener".');
        }
    }
}

$envExample = is_file($root . '/.env.example') ? file_get_contents($root . '/.env.example') : '';
if (strpos((string)$envExample, 'MFA_SECRET_KEY=') === false) {
    checkFail($failures, '.env.example should document MFA_SECRET_KEY.');
}
if (strpos((string)$envExample, 'WHATSAPP_NUMBER=') === false) {
    checkFail($failures, '.env.example should document WHATSAPP_NUMBER.');
}

$schema = is_file($root . '/database.sql') ? file_get_contents($root . '/database.sql') : '';
foreach (['image_width INT UNSIGNED NULL', 'image_height INT UNSIGNED NULL', 'CREATE TABLE rate_limit_events', 'mfa_secret TEXT NULL'] as $needle) {
    if (strpos((string)$schema, $needle) === false) {
        checkFail($failures, "database.sql is missing expected schema element: {$needle}");
    }
}

$scripts = [
    'scripts/test.php',
    'scripts/test-integration.php',
    'scripts/e2e-test.php',
    'scripts/ops-drill.php',
    'scripts/expire-pending-orders.php',
    'scripts/migrate.php',
    'scripts/monitor-health.php',
    'scripts/prabhu-host-preflight.php',
    'scripts/fix-product-images.php',
    'scripts/validate-database.php',
    'scripts/privacy-retention.php',
    'scripts/backfill-product-image-metadata.php',
    'scripts/backup-database.ps1',
    'scripts/restore-database.ps1',
    'tests/integration_catalog.php',
    'tests/integration_inventory.php',
];

foreach ($scripts as $script) {
    if (!is_file($root . '/' . $script)) {
        checkFail($failures, "Missing operational script: {$script}");
    }
}

if (!commandExists('git')) {
    checkWarn($warnings, 'git command was not found in PATH; CI/deploy scripts may need it.');
}

echo "Production readiness check\n";
echo "PHP: " . PHP_VERSION . "\n";
echo "APP_ENV: {$appEnv}\n\n";

if ($warnings) {
    echo "Warnings:\n";
    foreach ($warnings as $warning) {
        echo "- {$warning}\n";
    }
    echo "\n";
}

if ($failures) {
    fwrite(STDERR, "Failures:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, "- {$failure}\n");
    }
    exit(1);
}

echo "Production readiness check passed.\n";
