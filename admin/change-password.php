<?php
require_once 'auth.php';
requireAdmin('account.manage');

$csrfToken = generateCSRFToken();
$error = '';
$success = '';
$hasMustChangePassword = adminColumnExists($pdo, 'admins', 'must_change_password');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } elseif (strlen($newPassword) < 12) {
        $error = 'New password must be at least 12 characters.';
    } elseif (!preg_match('/[A-Z]/', $newPassword) || !preg_match('/[a-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
        $error = 'Use uppercase, lowercase, and numbers in the new password.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New passwords do not match.';
    } else {
        $stmt = $pdo->prepare("SELECT password FROM admins WHERE admin_id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $currentHash = $stmt->fetchColumn();

        if (!$currentHash || !password_verify($currentPassword, $currentHash)) {
            $error = 'Current password is incorrect.';
        } else {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

            if ($hasMustChangePassword) {
                $updateStmt = $pdo->prepare("UPDATE admins SET password = ?, must_change_password = 0 WHERE admin_id = ?");
            } else {
                $updateStmt = $pdo->prepare("UPDATE admins SET password = ? WHERE admin_id = ?");
            }

            $updateStmt->execute([$newHash, $_SESSION['admin_id']]);
            $_SESSION['admin_must_change_password'] = false;
            session_regenerate_id(true);
            logAdminActivity('change_password', 'admin', (int)$_SESSION['admin_id'], 'Admin changed their password.');
            $success = 'Password updated. You can continue to the dashboard.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Admin Password</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(assetUrl('/admin/assets/admin.css')); ?>">
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .box { background: white; padding: 34px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,.1); width: 100%; max-width: 430px; }
        h1 { font-size: 26px; margin-bottom: 10px; color: #111; }
        p { color: #666; line-height: 1.5; }
        label { display: block; margin: 16px 0 6px; font-size: 14px; color: #444; }
        input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button, .btn { display: inline-block; width: 100%; margin-top: 20px; padding: 12px; border: 0; border-radius: 4px; background: #211b15; color: #fff; text-align: center; text-decoration: none; cursor: pointer; }
        .error { background: #ffe5e5; color: #9f2f2f; padding: 12px; border-radius: 4px; margin: 14px 0; }
        .success { background: #e9f6e7; color: #2d6b2d; padding: 12px; border-radius: 4px; margin: 14px 0; }
    </style>
</head>
<body>
    <div class="box">
        <h1>Change Password</h1>
        <p>Before using the admin dashboard, replace the setup password with a strong private password.</p>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
            <a class="btn" href="index.php">Go to Dashboard</a>
        <?php else: ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                <label for="current_password">Current Password</label>
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password">

                <label for="new_password">New Password</label>
                <input id="new_password" type="password" name="new_password" required autocomplete="new-password">

                <label for="confirm_password">Confirm New Password</label>
                <input id="confirm_password" type="password" name="confirm_password" required autocomplete="new-password">

                <button type="submit">Update Password</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
