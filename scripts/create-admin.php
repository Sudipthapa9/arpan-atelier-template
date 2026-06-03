<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';

function promptRequired(string $label): string {
    $value = '';
    while ($value === '') {
        $value = trim((string)readline($label . ': '));
    }
    return $value;
}

function normalizeAdminRoleInput(string $role): string {
    $role = strtolower(trim($role));
    return in_array($role, ['owner', 'manager', 'support', 'viewer'], true) ? $role : 'owner';
}

echo "Create Arpan Atelier admin\n";
echo "Password must be at least 12 characters.\n\n";

$username = promptRequired('Username');
$email = promptRequired('Email');
$fullName = promptRequired('Full name');
$password = promptRequired('Password');
$role = normalizeAdminRoleInput(trim((string)readline('Role [owner]: ')) ?: 'owner');

if (strlen($password) < 12) {
    fwrite(STDERR, "Password must be at least 12 characters.\n");
    exit(1);
}

try {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM admins WHERE username = ? OR email = ?');
    $stmt->execute([$username, $email]);

    if ((int)$stmt->fetchColumn() > 0) {
        fwrite(STDERR, "An admin with that username or email already exists.\n");
        exit(1);
    }

    $insert = $pdo->prepare("
        INSERT INTO admins (username, email, password, full_name, role, is_active, must_change_password)
        VALUES (?, ?, ?, ?, ?, 1, 0)
    ");
    $insert->execute([
        $username,
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        $fullName,
        $role
    ]);

    echo "Admin created successfully.\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Admin creation failed: " . $e->getMessage() . "\n");
    exit(1);
}
