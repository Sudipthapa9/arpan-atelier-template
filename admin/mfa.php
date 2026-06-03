<?php
require_once 'auth.php';

$csrfToken = generateCSRFToken();
$error = '';
$success = '';
$setupMode = isset($_GET['setup']);
$hasMfaColumns = adminColumnExists($pdo, 'admins', 'mfa_secret') && adminColumnExists($pdo, 'admins', 'mfa_enabled_at');

if (!$hasMfaColumns) {
    http_response_code(500);
    exit('MFA migration has not been applied.');
}

function completeAdminLogin(PDO $pdo, array $admin): void {
    $hasMustChangePassword = adminColumnExists($pdo, 'admins', 'must_change_password');
    $hasRole = adminColumnExists($pdo, 'admins', 'role');

    session_regenerate_id(true);
    unset(
        $_SESSION['pending_admin_id'],
        $_SESSION['pending_admin_username'],
        $_SESSION['pending_admin_user_agent_hash'],
        $_SESSION['pending_admin_started_at']
    );

    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_id'] = (int)$admin['admin_id'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['admin_email'] = $admin['email'];
    $_SESSION['admin_full_name'] = $admin['full_name'];
    $_SESSION['admin_role'] = $hasRole ? normalizeAdminRole($admin['role'] ?? 'viewer') : 'owner';
    $_SESSION['admin_must_change_password'] = $hasMustChangePassword && !empty($admin['must_change_password']);
    $_SESSION['admin_mfa_supported'] = true;
    $_SESSION['admin_mfa_enabled'] = true;
    $_SESSION['admin_user_agent_hash'] = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    $_SESSION['admin_validated_at'] = time();
    $_SESSION['last_activity'] = time();

    $stmt = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE admin_id = ?");
    $stmt->execute([(int)$admin['admin_id']]);
    recordAdminLoginAttempt($pdo, $admin['username'], adminClientIp(), true);
    logAdminActivity('mfa_login', 'admin', (int)$admin['admin_id'], 'Admin completed MFA login.');
}

function allowMfaAttempt(PDO $pdo, string $scope, int $adminId): bool {
    return rateLimitPersistentAction(
        $pdo,
        $scope,
        adminClientIp() . '|' . $adminId,
        5,
        900
    );
}

if ($setupMode) {
    requireAdmin('account.manage');

    $stmt = $pdo->prepare("SELECT admin_id, username, email, full_name, role, must_change_password, mfa_secret, mfa_enabled_at FROM admins WHERE admin_id = ?");
    $stmt->execute([$_SESSION['admin_id'] ?? 0]);
    $admin = $stmt->fetch();

    if (!$admin) {
        destroyAdminSession();
        header('Location: login.php?timeout=1');
        exit;
    }

    if (empty($admin['mfa_secret'])) {
        $mfaSecret = generateTotpSecret();
        $admin['mfa_secret'] = adminPersistMfaSecret($pdo, (int)$admin['admin_id'], $mfaSecret);
    } else {
        $mfaSecret = adminDecryptMfaSecret($admin['mfa_secret']);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $error = 'Invalid security token.';
        } elseif (!allowMfaAttempt($pdo, 'admin_mfa_setup', (int)$admin['admin_id'])) {
            $error = 'Too many authenticator attempts. Please wait and try again.';
        } elseif (!verifyTotpCode($mfaSecret, $_POST['code'] ?? '')) {
            $error = 'Invalid authenticator code.';
        } else {
            adminUpgradeMfaSecretIfNeeded($pdo, (int)$admin['admin_id'], $admin['mfa_secret'], $mfaSecret);
            $enableStmt = $pdo->prepare("UPDATE admins SET mfa_enabled_at = NOW() WHERE admin_id = ?");
            $enableStmt->execute([(int)$admin['admin_id']]);
            $_SESSION['admin_mfa_enabled'] = true;
            logAdminActivity('enable_mfa', 'admin', (int)$admin['admin_id'], 'Admin enabled MFA.');
            header('Location: index.php');
            exit;
        }
    }

    $provisioningUri = adminMfaProvisioningUri($admin['username'], $mfaSecret);
} else {
    $pendingAdminId = (int)($_SESSION['pending_admin_id'] ?? 0);
    $pendingUserAgent = $_SESSION['pending_admin_user_agent_hash'] ?? '';
    $pendingStartedAt = (int)($_SESSION['pending_admin_started_at'] ?? 0);

    if (
        $pendingAdminId <= 0
        || !hash_equals((string)$pendingUserAgent, hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? ''))
        || time() - $pendingStartedAt > 300
    ) {
        unset($_SESSION['pending_admin_id'], $_SESSION['pending_admin_username'], $_SESSION['pending_admin_user_agent_hash'], $_SESSION['pending_admin_started_at']);
        header('Location: login.php?timeout=1');
        exit;
    }

    $stmt = $pdo->prepare("SELECT admin_id, username, email, full_name, role, must_change_password, mfa_secret, mfa_enabled_at FROM admins WHERE admin_id = ? AND is_active = 1");
    $stmt->execute([$pendingAdminId]);
    $admin = $stmt->fetch();

    if (!$admin || empty($admin['mfa_secret']) || empty($admin['mfa_enabled_at'])) {
        header('Location: login.php');
        exit;
    }
    $mfaSecret = adminDecryptMfaSecret($admin['mfa_secret']);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $error = 'Invalid security token.';
        } elseif (!allowMfaAttempt($pdo, 'admin_mfa_verify', (int)$admin['admin_id'])) {
            $error = 'Too many authenticator attempts. Please wait and try again.';
        } elseif (!verifyTotpCode($mfaSecret, $_POST['code'] ?? '')) {
            $error = 'Invalid authenticator code.';
        } else {
            adminUpgradeMfaSecretIfNeeded($pdo, (int)$admin['admin_id'], $admin['mfa_secret'], $mfaSecret);
            completeAdminLogin($pdo, $admin);
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $setupMode ? 'Set Up MFA' : 'MFA Verification'; ?></title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(assetUrl('/admin/assets/admin.css')); ?>">
</head>
<body class="admin-shell admin-auth-page">
    <div class="admin-card admin-auth-box">
        <h1><?php echo $setupMode ? 'Set Up MFA' : 'Authenticator Code'; ?></h1>

        <?php if ($setupMode): ?>
            <p>Add a new time-based code in your authenticator app with this setup key, then enter the 6-digit code to protect your admin account.</p>
            <p class="mfa-secret"><?php echo htmlspecialchars($mfaSecret); ?></p>
            <p class="mfa-uri"><?php echo htmlspecialchars($provisioningUri); ?></p>
        <?php else: ?>
            <p>Enter the 6-digit code from your authenticator app.</p>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
            <label for="code">6-digit code</label>
            <input id="code" class="one-time-code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" autofocus>
            <button type="submit"><?php echo $setupMode ? 'Enable MFA' : 'Verify'; ?></button>
        </form>
        <a class="btn" href="logout.php">Cancel and log out</a>
    </div>
</body>
</html>
