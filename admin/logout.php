<?php
require_once 'auth.php';

if (isAdmin()) {
    logAdminActivity('logout', 'admin', (int)($_SESSION['admin_id'] ?? 0), 'Admin logged out.');
}

destroyAdminSession();

header('Location: login.php');
exit;
