<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/page-meta.php';
require_once __DIR__ . '/../includes/whatsapp-helper.php';
require_once __DIR__ . '/../admin/helpers.php';

$failures = [];

function assertSameValue($expected, $actual, $message): void {
    global $failures;

    if ($expected !== $actual) {
        $failures[] = $message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true);
    }
}

function assertTrueValue($condition, $message): void {
    global $failures;

    if (!$condition) {
        $failures[] = $message;
    }
}

$_SESSION = [];

assertSameValue('&lt;script&gt;', clean(' <script> '), 'clean() should trim and escape HTML.');
assertSameValue('Rs 1,234.50', formatPrice(1234.5), 'formatPrice() should format NPR display values.');
assertSameValue('1 piece is', formatStockPieces(1), 'formatStockPieces() should handle singular stock.');
assertSameValue('2 pieces are', formatStockPieces(2), 'formatStockPieces() should handle plural stock.');

$totals = calculateOrderTotals(1000);
assertSameValue(1000, $totals['subtotal'], 'calculateOrderTotals() should keep subtotal.');
assertSameValue(130.0, $totals['tax'], 'calculateOrderTotals() should calculate 13% tax.');
assertSameValue(100, $totals['shipping'], 'calculateOrderTotals() should apply flat shipping.');
assertSameValue(1230.0, $totals['total'], 'calculateOrderTotals() should add subtotal, tax, and shipping.');

$orderNumber = generateOrderNumber();
assertTrueValue((bool)preg_match('/^AA-\d{8}-[A-F0-9]{8}$/', $orderNumber), 'generateOrderNumber() should match the public order format.');

$token = generateCSRFToken();
assertTrueValue(strlen($token) === 64, 'generateCSRFToken() should create a 64-character token.');
assertTrueValue(verifyCSRFToken($token), 'verifyCSRFToken() should accept the current token.');
assertTrueValue(!verifyCSRFToken('wrong-token'), 'verifyCSRFToken() should reject invalid tokens.');

assertTrueValue(rateLimitAction('test_action', 2, 60), 'rateLimitAction() attempt 1 should pass.');
assertTrueValue(rateLimitAction('test_action', 2, 60), 'rateLimitAction() attempt 2 should pass.');
assertTrueValue(!rateLimitAction('test_action', 2, 60), 'rateLimitAction() attempt 3 should fail.');
assertTrueValue(function_exists('rateLimitPersistentAction'), 'rateLimitPersistentAction() must exist for checkout and MFA throttling.');
assertTrueValue(function_exists('assetUrl'), 'assetUrl() must exist for cache-busted CSS and JS includes.');
assertTrueValue(function_exists('getFeaturedProducts'), 'getFeaturedProducts() must exist for bounded homepage queries.');
assertTrueValue(function_exists('countProducts'), 'countProducts() must exist for product pagination.');

$sizes = parseSizeStockInput(['xs' => '2', 'M' => '0', ' bad ' => '-1'], 0);
assertSameValue(['XS' => 2], $sizes, 'parseSizeStockInput() should normalize sizes and ignore empty stock.');
assertSameValue(['ONE SIZE' => 3], parseSizeStockInput([], 3), 'parseSizeStockInput() should use fallback stock when no sizes are selected.');
assertSameValue(['XS', 'S', 'M', 'L', 'XL', '28', '30', '32', '34', '36', 'ONE SIZE'], adminSizeOptions(), 'adminSizeOptions() should return the canonical product sizes.');
assertTrueValue(strlen(generateTotpSecret()) === 32, 'generateTotpSecret() should create a 32-character base32 secret.');
assertTrueValue(str_starts_with(adminMfaProvisioningUri('admin', 'JBSWY3DPEHPK3PXP'), 'otpauth://totp/'), 'adminMfaProvisioningUri() should create an authenticator URI.');
$totpCode = generateTotpCode('JBSWY3DPEHPK3PXP', (int)floor(time() / 30));
assertTrueValue(verifyTotpCode('JBSWY3DPEHPK3PXP', $totpCode), 'verifyTotpCode() should accept a current valid TOTP code.');
$previousMfaKey = getenv('MFA_SECRET_KEY');
putenv('MFA_SECRET_KEY=unit-test-mfa-secret-key-32-characters-minimum');
$encryptedMfaSecret = adminEncryptMfaSecret('JBSWY3DPEHPK3PXP');
assertTrueValue(str_starts_with($encryptedMfaSecret, 'enc:v1:'), 'adminEncryptMfaSecret() should create a versioned encrypted payload.');
assertTrueValue(!str_contains($encryptedMfaSecret, 'JBSWY3DPEHPK3PXP'), 'adminEncryptMfaSecret() should not expose the raw TOTP secret.');
assertSameValue('JBSWY3DPEHPK3PXP', adminDecryptMfaSecret($encryptedMfaSecret), 'adminDecryptMfaSecret() should recover encrypted TOTP secrets.');
assertSameValue('JBSWY3DPEHPK3PXP', adminDecryptMfaSecret('JBSWY3DPEHPK3PXP'), 'adminDecryptMfaSecret() should still read legacy plain TOTP secrets.');
if ($previousMfaKey === false) {
    putenv('MFA_SECRET_KEY');
} else {
    putenv('MFA_SECRET_KEY=' . $previousMfaKey);
}
assertSameValue('https://wa.me/9779800000000?text=Hello%20Arpan', generateWhatsAppURL('Hello Arpan'), 'generateWhatsAppURL() should build a usable wa.me link.');
$fallbackImageMeta = productImageMeta(['image' => null]);
assertTrueValue(str_contains($fallbackImageMeta['src'], '/uploads/products/'), 'productImageMeta() should fall back to a real product image.');

$imageMeta = productImageMeta(['image' => 'piece.jpg', 'image_width' => 1200, 'image_height' => 1600]);
assertTrueValue(str_contains($imageMeta['src'], '/uploads/products/'), 'productImageMeta() should build public product image URLs.');
assertSameValue(1200, $imageMeta['width'], 'productImageMeta() should use stored image width.');
assertSameValue(1600, $imageMeta['height'], 'productImageMeta() should use stored image height.');

$_SERVER['HTTP_HOST'] = 'example.test';
$_SERVER['REQUEST_URI'] = '/products.php?sort=newest';
$_SERVER['HTTPS'] = 'off';
$meta = appPageMeta(['title' => 'Shop', 'image' => '/assets/image/logo.png']);
assertSameValue('Shop', $meta['title'], 'appPageMeta() should apply title overrides.');
assertSameValue('http://example.test/products.php', $meta['canonical'], 'appPageMeta() should strip query strings from canonical URLs.');
assertSameValue('http://example.test/assets/image/logo.png', $meta['image'], 'appPageMeta() should absolutize local image paths.');

if (!empty($failures)) {
    fwrite(STDERR, "Unit tests failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, '- ' . $failure . "\n");
    }
    exit(1);
}

echo "Unit tests passed.\n";
