<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/helpers.php';

function adminPermissions(): array {
    return [
        'owner' => ['*'],
        'manager' => [
            'dashboard.view',
            'catalog.manage',
            'orders.manage',
            'customers.view',
            'customers.manage',
            'messages.manage',
            'messages.redact',
            'account.manage',
        ],
        'support' => [
            'dashboard.view',
            'orders.manage',
            'customers.view',
            'messages.manage',
            'account.manage',
        ],
        'viewer' => [
            'dashboard.view',
            'customers.view',
            'account.manage',
        ],
    ];
}

function adminRole(): string {
    return normalizeAdminRole($_SESSION['admin_role'] ?? 'viewer');
}

function normalizeAdminRole(?string $role): string {
    $role = strtolower(trim((string)$role));
    return array_key_exists($role, adminPermissions()) ? $role : 'viewer';
}

function adminHasPermission(string $permission): bool {
    $rolePermissions = adminPermissions()[adminRole()] ?? [];
    return in_array('*', $rolePermissions, true) || in_array($permission, $rolePermissions, true);
}

function maskEmail(?string $email): string {
    $email = trim((string)$email);
    if ($email === '' || !str_contains($email, '@')) {
        return 'No email';
    }

    [$name, $domain] = explode('@', $email, 2);
    return substr($name, 0, 1) . str_repeat('*', max(2, strlen($name) - 1)) . '@' . $domain;
}

function maskPhone(?string $phone): string {
    $digits = preg_replace('/\D+/', '', (string)$phone);
    if ($digits === '') {
        return 'No phone';
    }

    return str_repeat('*', max(0, strlen($digits) - 4)) . substr($digits, -4);
}

function redactCustomerData(PDO $pdo, int $customerId): void {
    $pdo->beginTransaction();

    $customerStmt = $pdo->prepare("SELECT customer_id FROM customers WHERE customer_id = ? FOR UPDATE");
    $customerStmt->execute([$customerId]);

    if (!$customerStmt->fetch()) {
        $pdo->rollBack();
        throw new RuntimeException('Customer not found.');
    }

    $redactedPhone = 'redacted-' . $customerId;
    $redactedName = 'Redacted Customer';

    $pdo->prepare("
        UPDATE customers
        SET full_name = ?, email = NULL, phone = ?, address = 'Redacted by privacy request', anonymized_at = NOW()
        WHERE customer_id = ?
    ")->execute([$redactedName, $redactedPhone, $customerId]);

    $pdo->prepare("
        UPDATE orders
        SET customer_name = ?, customer_phone = ?, customer_email = NULL,
            shipping_address = 'Redacted by privacy request',
            customer_notes = NULL,
            pii_redacted_at = NOW()
        WHERE customer_id = ?
    ")->execute([$redactedName, $redactedPhone, $customerId]);

    $pdo->commit();
}

function redactContactMessage(PDO $pdo, int $messageId): void {
    $stmt = $pdo->prepare("
        UPDATE contact_messages
        SET full_name = 'Redacted Contact',
            email = NULL,
            phone = NULL,
            subject = 'Redacted',
            message = 'Redacted by privacy request',
            ip_address = NULL,
            user_agent = NULL,
            status = 'archived',
            redacted_at = NOW()
        WHERE message_id = ?
    ");
    $stmt->execute([$messageId]);
}

function denyAdminAccess(): void {
    http_response_code(403);
    exit('Forbidden.');
}

function destroyAdminSession(): void {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

function validateAdminSession(PDO $pdo): void {
    $expectedUserAgent = $_SESSION['admin_user_agent_hash'] ?? '';
    $currentUserAgent = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');

    if (!hash_equals((string)$expectedUserAgent, $currentUserAgent)) {
        destroyAdminSession();
        header('Location: login.php?timeout=1');
        exit;
    }

    $lastValidation = (int)($_SESSION['admin_validated_at'] ?? 0);
    if (time() - $lastValidation < 300) {
        return;
    }

    $hasMustChangePassword = adminColumnExists($pdo, 'admins', 'must_change_password');
    $hasRole = adminColumnExists($pdo, 'admins', 'role');
    $hasMfaColumns = adminColumnExists($pdo, 'admins', 'mfa_secret') && adminColumnExists($pdo, 'admins', 'mfa_enabled_at');
    $selectFields = 'admin_id, username, email, full_name, is_active';
    $selectFields .= $hasMustChangePassword ? ', must_change_password' : '';
    $selectFields .= $hasRole ? ', role' : '';
    $selectFields .= $hasMfaColumns ? ', mfa_secret, mfa_enabled_at' : '';

    $stmt = $pdo->prepare("SELECT {$selectFields} FROM admins WHERE admin_id = ?");
    $stmt->execute([$_SESSION['admin_id'] ?? 0]);
    $admin = $stmt->fetch();

    if (!$admin || (int)$admin['is_active'] !== 1) {
        destroyAdminSession();
        header('Location: login.php?timeout=1');
        exit;
    }

    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['admin_email'] = $admin['email'];
    $_SESSION['admin_full_name'] = $admin['full_name'];
    $_SESSION['admin_role'] = $hasRole ? normalizeAdminRole($admin['role'] ?? 'viewer') : 'owner';
    $_SESSION['admin_must_change_password'] = $hasMustChangePassword && !empty($admin['must_change_password']);
    $_SESSION['admin_mfa_supported'] = $hasMfaColumns;
    $_SESSION['admin_mfa_enabled'] = $hasMfaColumns && !empty($admin['mfa_secret']) && !empty($admin['mfa_enabled_at']);
    $_SESSION['admin_validated_at'] = time();
}

function requireAdmin(?string $permission = null) {
    global $pdo;

    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }

    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: login.php');
        exit;
    }

    validateAdminSession($pdo);

    $currentPage = basename($_SERVER['PHP_SELF']);
    if (!empty($_SESSION['admin_must_change_password']) && $currentPage !== 'change-password.php' && $currentPage !== 'logout.php') {
        header('Location: change-password.php');
        exit;
    }

    if (
        !empty($_SESSION['admin_mfa_supported'])
        && empty($_SESSION['admin_mfa_enabled'])
        && $currentPage !== 'mfa.php'
        && $currentPage !== 'logout.php'
    ) {
        header('Location: mfa.php?setup=1');
        exit;
    }
    
    // Session regeneration for security
    if (!isset($_SESSION['last_activity'])) {
        $_SESSION['last_activity'] = time();
    } else if (time() - $_SESSION['last_activity'] > 1800) {
        session_unset();
        session_destroy();
        header('Location: login.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();

    if ($permission !== null && !adminHasPermission($permission)) {
        denyAdminAccess();
    }
}

function isAdmin() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function getAdminUser() {
    if (!isAdmin()) {
        return null;
    }
    return [
        'admin_id' => $_SESSION['admin_id'] ?? null,
        'username' => $_SESSION['admin_username'] ?? null,
        'email' => $_SESSION['admin_email'] ?? null,
        'full_name' => $_SESSION['admin_full_name'] ?? null,
        'role' => $_SESSION['admin_role'] ?? 'viewer'
    ];
}

function adminClientIp(): string {
    return clientIp();
}

function isAdminLoginLocked(PDO $pdo, string $username, string $ipAddress, int $maxAttempts = 5, int $windowSeconds = 900): bool {
    $cutoff = date('Y-m-d H:i:s', time() - $windowSeconds);
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM admin_login_attempts
        WHERE username = ?
          AND ip_address = ?
          AND was_successful = 0
          AND attempted_at >= ?
    ");
    $stmt->execute([$username, $ipAddress, $cutoff]);
    return (int)$stmt->fetchColumn() >= $maxAttempts;
}

function recordAdminLoginAttempt(PDO $pdo, string $username, string $ipAddress, bool $wasSuccessful): void {
    $stmt = $pdo->prepare("
        INSERT INTO admin_login_attempts (username, ip_address, was_successful)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$username, $ipAddress, $wasSuccessful ? 1 : 0]);

    if ($wasSuccessful) {
        $deleteStmt = $pdo->prepare("
            DELETE FROM admin_login_attempts
            WHERE username = ? AND ip_address = ? AND was_successful = 0
        ");
        $deleteStmt->execute([$username, $ipAddress]);
    }
}

function pruneAdminLoginAttempts(PDO $pdo, int $retentionSeconds = 604800): void {
    $cutoff = date('Y-m-d H:i:s', time() - $retentionSeconds);
    $stmt = $pdo->prepare("DELETE FROM admin_login_attempts WHERE attempted_at < ?");
    $stmt->execute([$cutoff]);
}

function logAdminActivity(string $action, ?string $entityType = null, ?int $entityId = null, ?string $description = null): void {
    global $pdo;

    $adminId = $_SESSION['admin_id'] ?? null;
    if (!$adminId) {
        return;
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO admin_activity_log (admin_id, action, entity_type, entity_id, description, ip_address)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            (int)$adminId,
            $action,
            $entityType,
            $entityId,
            $description,
            adminClientIp()
        ]);
    } catch (Throwable $e) {
        error_log('Admin activity log failed: ' . $e->getMessage());
    }
}

function adminColumnExists(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
    ");
    $stmt->execute([$table, $column]);
    return (int)$stmt->fetchColumn() > 0;
}

function saveProductImageUpload($file, &$error): ?array {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Image upload failed.';
        return null;
    }

    $maxSize = 5 * 1024 * 1024;
    if ((int)$file['size'] > $maxSize) {
        $error = 'Image must be less than 5MB.';
        return null;
    }

    if (!extension_loaded('gd')) {
        $error = 'Image processing is not available on this server.';
        return null;
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        $error = 'Invalid upload request.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

    if (!in_array($mime, $allowedTypes, true)) {
        $error = 'Only JPG, PNG, or WebP images are allowed.';
        return null;
    }

    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        $error = 'Uploaded file is not a valid image.';
        return null;
    }

    [$sourceWidth, $sourceHeight] = $imageInfo;
    if ($sourceWidth < 1 || $sourceHeight < 1 || $sourceWidth > 6000 || $sourceHeight > 6000) {
        $error = 'Image dimensions are too large.';
        return null;
    }

    switch ($mime) {
        case 'image/jpeg':
            if (!function_exists('imagecreatefromjpeg')) {
                $error = 'JPG processing is not available on this server.';
                return null;
            }
            $sourceImage = @imagecreatefromjpeg($file['tmp_name']);
            break;
        case 'image/png':
            if (!function_exists('imagecreatefrompng')) {
                $error = 'PNG processing is not available on this server.';
                return null;
            }
            $sourceImage = @imagecreatefrompng($file['tmp_name']);
            break;
        case 'image/webp':
            if (!function_exists('imagecreatefromwebp')) {
                $error = 'WebP processing is not available on this server.';
                return null;
            }
            $sourceImage = @imagecreatefromwebp($file['tmp_name']);
            break;
        default:
            $sourceImage = false;
    }

    if (!$sourceImage) {
        $error = 'Image could not be processed.';
        return null;
    }

    $uploadDir = __DIR__ . '/../uploads/products/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        imagedestroy($sourceImage);
        $error = 'Upload directory is not writable.';
        return null;
    }

    $imageName = bin2hex(random_bytes(16)) . '.jpg';
    $uploadPath = $uploadDir . $imageName;
    $maxDimension = 1800;
    $scale = min(1, $maxDimension / max($sourceWidth, $sourceHeight));
    $width = (int)max(1, round($sourceWidth * $scale));
    $height = (int)max(1, round($sourceHeight * $scale));

    $canvas = imagecreatetruecolor($width, $height);
    $background = imagecolorallocate($canvas, 255, 253, 248);
    imagefilledrectangle($canvas, 0, 0, $width, $height, $background);
    imagecopyresampled($canvas, $sourceImage, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight);

    $saved = imagejpeg($canvas, $uploadPath, 86);
    imagedestroy($sourceImage);
    imagedestroy($canvas);

    if (!$saved) {
        $error = 'Upload failed.';
        return null;
    }

    @chmod($uploadPath, 0644);
    return [
        'name' => $imageName,
        'width' => $width,
        'height' => $height,
    ];
}
