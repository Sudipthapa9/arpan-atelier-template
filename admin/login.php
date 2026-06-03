<?php
require_once 'auth.php';

$error = '';
$csrfToken = generateCSRFToken();

// If already logged in, redirect
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: index.php');
    exit;
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $ipAddress = adminClientIp();
    
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token';
    } elseif (empty($username) || empty($password)) {
        $error = 'Username and password are required';
    } else {
        try {
            pruneAdminLoginAttempts($pdo);

            if (isAdminLoginLocked($pdo, $username, $ipAddress)) {
                $error = 'Too many login attempts. Please wait and try again.';
            } else {
                $hasMustChangePassword = adminColumnExists($pdo, 'admins', 'must_change_password');
                $hasRole = adminColumnExists($pdo, 'admins', 'role');
                $hasMfaColumns = adminColumnExists($pdo, 'admins', 'mfa_secret') && adminColumnExists($pdo, 'admins', 'mfa_enabled_at');
                $selectFields = 'admin_id, username, password, email, full_name, is_active';
                $selectFields .= $hasMustChangePassword ? ', must_change_password' : '';
                $selectFields .= $hasRole ? ', role' : '';
                $selectFields .= $hasMfaColumns ? ', mfa_secret, mfa_enabled_at' : '';

                $stmt = $pdo->prepare("
                    SELECT {$selectFields}
                    FROM admins
                    WHERE username = ? AND is_active = 1
                ");
                $stmt->execute([$username]);
                $admin = $stmt->fetch();
                
                if ($admin && password_verify($password, $admin['password'])) {
                    if (password_needs_rehash($admin['password'], PASSWORD_DEFAULT)) {
                        $rehashStmt = $pdo->prepare("UPDATE admins SET password = ? WHERE admin_id = ?");
                        $rehashStmt->execute([password_hash($password, PASSWORD_DEFAULT), $admin['admin_id']]);
                    }

                    $mfaEnabled = $hasMfaColumns && !empty($admin['mfa_secret']) && !empty($admin['mfa_enabled_at']);
                    if ($mfaEnabled) {
                        session_regenerate_id(true);
                        $_SESSION['pending_admin_id'] = (int)$admin['admin_id'];
                        $_SESSION['pending_admin_username'] = $admin['username'];
                        $_SESSION['pending_admin_user_agent_hash'] = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
                        $_SESSION['pending_admin_started_at'] = time();

                        header('Location: mfa.php');
                        exit;
                    }

                    recordAdminLoginAttempt($pdo, $username, $ipAddress, true);
                    session_regenerate_id(true);

                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_id'] = $admin['admin_id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['admin_email'] = $admin['email'];
                    $_SESSION['admin_full_name'] = $admin['full_name'];
                    $_SESSION['admin_role'] = $hasRole ? normalizeAdminRole($admin['role'] ?? 'viewer') : 'owner';
                    $_SESSION['admin_must_change_password'] = $hasMustChangePassword && !empty($admin['must_change_password']);
                    $_SESSION['admin_mfa_supported'] = $hasMfaColumns;
                    $_SESSION['admin_mfa_enabled'] = false;
                    $_SESSION['admin_user_agent_hash'] = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
                    $_SESSION['admin_validated_at'] = time();
                    $_SESSION['last_activity'] = time();

                    if ($hasMfaColumns) {
                        $updateStmt = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE admin_id = ?");
                        $updateStmt->execute([$admin['admin_id']]);
                    } else {
                        $updateStmt = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE admin_id = ?");
                        $updateStmt->execute([$admin['admin_id']]);
                    }
                    logAdminActivity('login', 'admin', (int)$admin['admin_id'], 'Admin logged in.');
                    
                    header('Location: index.php');
                    exit;
                }

                recordAdminLoginAttempt($pdo, $username, $ipAddress, false);
                $error = 'Invalid username or password';
            }
        } catch (PDOException $e) {
            $error = 'Login failed. Please try again.';
            error_log("Login error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .login-box { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
        h2 { margin-bottom: 30px; color: #333; text-align: center; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; color: #555; font-size: 14px; }
        input[type="text"], input[type="password"] { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        input[type="text"]:focus, input[type="password"]:focus { outline: 2px solid rgba(76, 175, 80, .35); outline-offset: 2px; border-color: #4CAF50; }
        button { width: 100%; padding: 12px; background: #4CAF50; color: white; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; }
        button:hover { background: #45a049; }
        .error { background: #ffebee; color: #c62828; padding: 12px; border-radius: 4px; margin-bottom: 20px; font-size: 14px; }
        .info { background: #e3f2fd; color: #1565c0; padding: 12px; border-radius: 4px; margin-top: 20px; font-size: 12px; }
    </style>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(assetUrl('/admin/assets/admin.css')); ?>">
</head>
<body class="admin-shell">
    <div class="login-box">
        <p class="admin-kicker" style="margin-bottom:12px">Arpan Atelier</p>
        <h2>Admin Login</h2>
        
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_GET['timeout'])): ?>
            <div class="error">Session expired. Please login again.</div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required autofocus>
            </div>
            
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            
            <button type="submit">Login</button>
        </form>
        
        <div class="info">
            Authorized team access only. Keep admin credentials private.
        </div>
    </div>
</body>
</html>
