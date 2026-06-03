<?php

function adminSizeOptions(): array {
    return ['XS', 'S', 'M', 'L', 'XL', '28', '30', '32', '34', '36', 'ONE SIZE'];
}

function parseSizeStockInput($rawSizes, $fallbackStock): array {
    $sizes = [];

    foreach ((array)$rawSizes as $size => $stock) {
        $size = strtoupper(trim((string)$size));
        $stock = max(0, (int)$stock);

        if ($size !== '' && $stock > 0) {
            $sizes[$size] = $stock;
        }
    }

    if (empty($sizes)) {
        $sizes['ONE SIZE'] = max(0, (int)$fallbackStock);
    }

    return $sizes;
}

function generateTotpSecret(int $length = 32): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret = '';
    for ($i = 0; $i < $length; $i++) {
        $secret .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $secret;
}

function adminMfaProvisioningUri(string $username, string $secret): string {
    $issuer = 'Arpan Atelier';
    $label = rawurlencode($issuer . ':' . $username);
    $query = http_build_query([
        'secret' => $secret,
        'issuer' => $issuer,
        'algorithm' => 'SHA1',
        'digits' => 6,
        'period' => 30,
    ]);

    return 'otpauth://totp/' . $label . '?' . $query;
}

function adminMfaSecretIsEncrypted(?string $storedSecret): bool {
    return str_starts_with((string)$storedSecret, 'enc:v1:');
}

function adminMfaEncryptionKey(): ?string {
    $key = function_exists('appConfigValue') ? appConfigValue('MFA_SECRET_KEY') : (getenv('MFA_SECRET_KEY') ?: '');

    if ($key === '') {
        if (defined('APP_ENV') && APP_ENV === 'production') {
            throw new RuntimeException('MFA_SECRET_KEY is required in production.');
        }
        return null;
    }

    if (strlen($key) < 32) {
        throw new RuntimeException('MFA_SECRET_KEY must be at least 32 characters.');
    }

    return hash('sha256', $key, true);
}

function adminEncryptMfaSecret(string $secret): string {
    $key = adminMfaEncryptionKey();
    if ($key === null) {
        return $secret;
    }
    if (!extension_loaded('openssl')) {
        throw new RuntimeException('OpenSSL is required to encrypt MFA secrets.');
    }

    $iv = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt($secret, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);

    if ($ciphertext === false || $tag === '') {
        throw new RuntimeException('Unable to encrypt MFA secret.');
    }

    return 'enc:v1:' . base64_encode($iv) . ':' . base64_encode($tag) . ':' . base64_encode($ciphertext);
}

function adminDecryptMfaSecret(?string $storedSecret): string {
    $storedSecret = trim((string)$storedSecret);
    if ($storedSecret === '') {
        return '';
    }
    if (!adminMfaSecretIsEncrypted($storedSecret)) {
        return strtoupper(preg_replace('/[^A-Z2-7]/i', '', $storedSecret) ?? '');
    }
    if (!extension_loaded('openssl')) {
        throw new RuntimeException('OpenSSL is required to decrypt MFA secrets.');
    }

    $parts = explode(':', $storedSecret, 5);
    if (count($parts) !== 5 || $parts[0] !== 'enc' || $parts[1] !== 'v1') {
        throw new RuntimeException('Invalid encrypted MFA secret payload.');
    }

    $key = adminMfaEncryptionKey();
    if ($key === null) {
        throw new RuntimeException('MFA_SECRET_KEY is required to decrypt MFA secrets.');
    }

    $iv = base64_decode($parts[2], true);
    $tag = base64_decode($parts[3], true);
    $ciphertext = base64_decode($parts[4], true);

    if ($iv === false || $tag === false || $ciphertext === false) {
        throw new RuntimeException('Invalid encrypted MFA secret encoding.');
    }

    $secret = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    if ($secret === false) {
        throw new RuntimeException('Unable to decrypt MFA secret.');
    }

    return strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret) ?? '');
}

function adminPersistMfaSecret(PDO $pdo, int $adminId, string $secret): string {
    $storedSecret = adminEncryptMfaSecret($secret);
    $stmt = $pdo->prepare("UPDATE admins SET mfa_secret = ? WHERE admin_id = ?");
    $stmt->execute([$storedSecret, $adminId]);
    return $storedSecret;
}

function adminUpgradeMfaSecretIfNeeded(PDO $pdo, int $adminId, ?string $storedSecret, string $plainSecret): void {
    if (!adminMfaSecretIsEncrypted($storedSecret) && adminMfaEncryptionKey() !== null) {
        adminPersistMfaSecret($pdo, $adminId, $plainSecret);
    }
}

function verifyTotpCode(string $secret, string $code, int $window = 1): bool {
    $code = preg_replace('/\D+/', '', $code);
    if ($code === null || strlen($code) !== 6) {
        return false;
    }

    $timeStep = (int)floor(time() / 30);
    for ($offset = -$window; $offset <= $window; $offset++) {
        if (hash_equals(generateTotpCode($secret, $timeStep + $offset), $code)) {
            return true;
        }
    }

    return false;
}

function generateTotpCode(string $secret, int $timeStep): string {
    $key = base32Decode($secret);
    $counter = pack('N*', 0) . pack('N*', $timeStep);
    $hash = hash_hmac('sha1', $counter, $key, true);
    $offset = ord(substr($hash, -1)) & 0x0F;
    $binary = (
        ((ord($hash[$offset]) & 0x7F) << 24)
        | ((ord($hash[$offset + 1]) & 0xFF) << 16)
        | ((ord($hash[$offset + 2]) & 0xFF) << 8)
        | (ord($hash[$offset + 3]) & 0xFF)
    );

    return str_pad((string)($binary % 1000000), 6, '0', STR_PAD_LEFT);
}

function base32Decode(string $value): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $value = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $value) ?? '');
    $bits = '';
    $output = '';

    foreach (str_split($value) as $char) {
        $index = strpos($alphabet, $char);
        if ($index === false) {
            continue;
        }
        $bits .= str_pad(decbin($index), 5, '0', STR_PAD_LEFT);
    }

    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) {
            $output .= chr(bindec($byte));
        }
    }

    return $output;
}
