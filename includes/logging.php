<?php

function appRequestId(): string {
    static $requestId = null;

    if ($requestId !== null) {
        return $requestId;
    }

    $incoming = $_SERVER['HTTP_X_REQUEST_ID'] ?? '';
    if (is_string($incoming) && preg_match('/^[A-Za-z0-9._:-]{8,128}$/', $incoming)) {
        $requestId = $incoming;
    } else {
        $requestId = bin2hex(random_bytes(16));
    }

    if (!headers_sent() && PHP_SAPI !== 'cli') {
        header('X-Request-ID: ' . $requestId);
    }

    return $requestId;
}

function appLog(string $level, string $message, array $context = []): void {
    $level = strtoupper($level);
    $record = [
        'timestamp' => gmdate('c'),
        'level' => $level,
        'message' => $message,
        'request_id' => appRequestId(),
        'env' => defined('APP_ENV') ? APP_ENV : (function_exists('appConfigValue') ? appConfigValue('APP_ENV', 'local') : (getenv('APP_ENV') ?: 'local')),
        'route' => $_SERVER['REQUEST_URI'] ?? null,
        'method' => $_SERVER['REQUEST_METHOD'] ?? null,
        'context' => appSanitizeLogContext($context),
    ];

    $line = json_encode($record, JSON_UNESCAPED_SLASHES) ?: '{"level":"ERROR","message":"Failed to encode log record"}';
    $logDir = function_exists('appConfigValue') ? appConfigValue('APP_LOG_DIR', dirname(__DIR__) . '/logs') : (getenv('APP_LOG_DIR') ?: dirname(__DIR__) . '/logs');
    $logFile = rtrim($logDir, "\\/") . '/app-' . gmdate('Y-m-d') . '.log';

    if (is_dir($logDir) || @mkdir($logDir, 0775, true)) {
        @file_put_contents($logFile, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    error_log($line);
}

function appSanitizeLogContext(array $context): array {
    $redactedKeys = ['password', 'pass', 'token', 'secret', 'csrf', 'mfa', 'authorization', 'cookie'];
    $clean = [];

    foreach ($context as $key => $value) {
        $keyText = strtolower((string)$key);
        $shouldRedact = false;
        foreach ($redactedKeys as $redactedKey) {
            if (strpos($keyText, $redactedKey) !== false) {
                $shouldRedact = true;
                break;
            }
        }

        if ($shouldRedact) {
            $clean[$key] = '[redacted]';
        } elseif (is_array($value)) {
            $clean[$key] = appSanitizeLogContext($value);
        } elseif (is_scalar($value) || $value === null) {
            $clean[$key] = $value;
        } else {
            $clean[$key] = get_debug_type($value);
        }
    }

    return $clean;
}

function appRegisterErrorHandlers(): void {
    static $registered = false;

    if ($registered) {
        return;
    }

    $registered = true;

    set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        appLog('error', 'PHP runtime error', [
            'severity' => $severity,
            'message' => $message,
            'file' => $file,
            'line' => $line,
        ]);

        return false;
    });

    set_exception_handler(static function (Throwable $exception): void {
        appLog('critical', 'Unhandled exception', [
            'type' => get_class($exception),
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ]);

        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            http_response_code(500);
        }

        $appEnv = defined('APP_ENV') ? APP_ENV : (function_exists('appConfigValue') ? appConfigValue('APP_ENV', 'local') : getenv('APP_ENV'));
        if ($appEnv === 'production') {
            echo PHP_SAPI === 'cli' ? "Unhandled application error.\n" : 'Service temporarily unavailable.';
        } else {
            echo 'Unhandled application error: ' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    });

    register_shutdown_function(static function (): void {
        $error = error_get_last();
        if ($error === null) {
            return;
        }

        if (in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            appLog('critical', 'Fatal PHP shutdown error', [
                'severity' => $error['type'],
                'message' => $error['message'],
                'file' => $error['file'],
                'line' => $error['line'],
            ]);
        }
    });
}
