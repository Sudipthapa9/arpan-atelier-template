<?php

$appLocalConfig = [];
$appLocalConfigFile = __DIR__ . '/local.php';
if (is_file($appLocalConfigFile)) {
    $loadedConfig = require $appLocalConfigFile;
    if (is_array($loadedConfig)) {
        $appLocalConfig = $loadedConfig;
    }
}

function appConfigValue(string $key, string $default = ''): string {
    global $appLocalConfig;

    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return (string)$value;
    }
    if (array_key_exists($key, $_ENV) && $_ENV[$key] !== '') {
        return (string)$_ENV[$key];
    }
    if (array_key_exists($key, $_SERVER) && $_SERVER[$key] !== '') {
        return (string)$_SERVER[$key];
    }
    if (array_key_exists($key, $appLocalConfig) && $appLocalConfig[$key] !== '') {
        return (string)$appLocalConfig[$key];
    }

    return $default;
}

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/logging.php';

appRegisterErrorHandlers();

define('APP_ENV', appConfigValue('APP_ENV', 'local'));
define('SITE_URL', rtrim(appConfigValue('SITE_URL'), '/'));
define('APP_TRUSTED_HOSTS', appConfigValue('APP_TRUSTED_HOSTS'));

if (APP_ENV === 'production') {
    foreach (['SITE_URL', 'DB_HOST', 'DB_USER', 'DB_PASS', 'DB_NAME', 'MFA_SECRET_KEY'] as $requiredEnv) {
            if (appConfigValue($requiredEnv) === '') {
            http_response_code(500);
            error_log("Missing required production environment variable: {$requiredEnv}");
            exit('Application configuration error.');
        }
    }

    if (!str_starts_with(SITE_URL, 'https://')) {
        http_response_code(500);
        error_log('SITE_URL must use HTTPS in production.');
        exit('Application configuration error.');
    }

    if (strlen(appConfigValue('MFA_SECRET_KEY')) < 32) {
        http_response_code(500);
        error_log('MFA_SECRET_KEY must be at least 32 characters in production.');
        exit('Application configuration error.');
    }
}

$GLOBALS['csp_nonce'] = bin2hex(random_bytes(16));

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$GLOBALS['csp_nonce']}'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self' https://wa.me");

    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

define('DB_HOST', appConfigValue('DB_HOST', 'localhost'));
define('DB_USER', appConfigValue('DB_USER', 'root'));
define('DB_PASS', appConfigValue('DB_PASS'));
define('DB_NAME', appConfigValue('DB_NAME', 'clothing_ecommerce'));

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    if (defined('APP_HEALTH_CHECK') && APP_HEALTH_CHECK) {
        $pdo = null;
    } elseif (APP_ENV === 'production') {
        http_response_code(503);
        error_log('Database connection failed: ' . $e->getMessage());
        exit('Service temporarily unavailable.');
    } elseif (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Database connection failed. Check DB_HOST, DB_NAME, DB_USER, DB_PASS, and ensure MySQL is running.\n");
        exit(1);
    } else {
        ?>
        <!DOCTYPE html>
        <html><head><title>Database Error</title><style>
        body{font-family:Arial;margin:40px;background:#f5f5f5}
        .box{max-width:700px;margin:0 auto;background:white;padding:30px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1)}
        h1{color:#d32f2f;border-bottom:3px solid #d32f2f;padding-bottom:15px}
        .error{background:#ffebee;padding:15px;border-left:4px solid #d32f2f;margin:20px 0}
        .fix{background:#e3f2fd;padding:20px;margin:20px 0}
        code{background:#f5f5f5;padding:2px 8px;border-radius:3px}
        a{color:#1976d2;text-decoration:none}
        </style></head><body>
        <div class="box">
            <h1>Database Connection Failed</h1>
            <div class="error"><strong>Error:</strong> The store could not connect to the database.</div>
            <div class="fix">
                <h3>Fix This:</h3>
                <ol>
                    <li>Start MySQL in XAMPP (must be green)</li>
                    <li>Open <a href="http://localhost/phpmyadmin" target="_blank">phpMyAdmin</a></li>
                    <li>Create database: <code>clothing_ecommerce</code></li>
                    <li>Import <code>database.sql</code> file</li>
                    <li>Refresh this page</li>
                </ol>
            </div>
        </div>
        </body></html>
        <?php
        exit;
    }
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $sessionDir = appConfigValue('APP_SESSION_DIR', dirname(__DIR__) . '/var/sessions');
    if ($sessionDir !== '') {
        if (!is_dir($sessionDir)) {
            @mkdir($sessionDir, 0775, true);
        }
        if (is_dir($sessionDir) && is_writable($sessionDir)) {
            session_save_path($sessionDir);
        }
    }
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cookie_secure', $isHttps ? 1 : 0);
    session_start();
}
