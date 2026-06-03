<?php

$root = dirname(__DIR__);
require_once $root . '/config/database.php';

$baseUrl = rtrim(getenv('APP_BASE_URL') ?: 'http://localhost:8000', '/');
$failures = [];
$cookies = [];
$created = [
    'order_id' => null,
    'customer_email' => null,
    'product_id' => null,
    'category_id' => null,
];

function e2eFail(string $message): void {
    global $failures;
    $failures[] = $message;
}

function e2eRequest(string $method, string $url, array $data = [], array $headers = []): array {
    global $cookies;

    $headerLines = array_merge(['User-Agent: ArpanE2E/1.0'], $headers);
    if ($cookies) {
        $cookieParts = [];
        foreach ($cookies as $name => $value) {
            $cookieParts[] = $name . '=' . $value;
        }
        $headerLines[] = 'Cookie: ' . implode('; ', $cookieParts);
    }

    $content = null;
    if ($method === 'POST') {
        $content = http_build_query($data);
        $headerLines[] = 'Content-Type: application/x-www-form-urlencoded';
        $headerLines[] = 'Content-Length: ' . strlen($content);
    }

    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headerLines),
            'content' => $content,
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 15,
        ],
    ]);

    $body = @file_get_contents($url, false, $context);
    $responseHeaders = $http_response_header ?? [];

    foreach ($responseHeaders as $responseHeader) {
        if (stripos($responseHeader, 'Set-Cookie:') === 0 && preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $responseHeader, $match)) {
            $cookies[$match[1]] = $match[2];
        }
    }

    $statusLine = $responseHeaders[0] ?? '';
    preg_match('/\s(\d{3})\s/', $statusLine, $statusMatch);

    return [
        'status' => isset($statusMatch[1]) ? (int)$statusMatch[1] : 0,
        'headers' => $responseHeaders,
        'body' => (string)$body,
    ];
}

function e2eExpectStatus(array $response, array $allowed, string $label): void {
    if (!in_array($response['status'], $allowed, true)) {
        e2eFail($label . ' returned HTTP ' . $response['status']);
    }
}

try {
    $suffix = bin2hex(random_bytes(4));
    $slug = 'phase4-e2e-' . $suffix;
    $email = 'phase4-e2e-' . $suffix . '@example.test';
    $phone = '+97798' . random_int(10000000, 99999999);
    $created['customer_email'] = $email;

    $categoryStmt = $pdo->prepare('INSERT INTO categories (name, slug, is_active) VALUES (?, ?, 1)');
    $categoryStmt->execute(['Phase 4 E2E', 'phase4-e2e-' . $suffix]);
    $categoryId = (int)$pdo->lastInsertId();
    $created['category_id'] = $categoryId;

    $productStmt = $pdo->prepare("
        INSERT INTO products (category_id, name, slug, description, price, stock_quantity, low_stock_threshold, is_active, is_featured)
        VALUES (?, ?, ?, ?, 1200.00, 6, 1, 1, 0)
    ");
    $productStmt->execute([$categoryId, 'Phase 4 E2E Dress', $slug, 'Temporary product for E2E checkout testing.']);
    $productId = (int)$pdo->lastInsertId();
    $created['product_id'] = $productId;

    $sizeStmt = $pdo->prepare('INSERT INTO product_sizes (product_id, size, stock_quantity) VALUES (?, ?, ?)');
    $sizeStmt->execute([$productId, 'M', 6]);

    $detail = e2eRequest('GET', $baseUrl . '/product-detail.php?slug=' . rawurlencode($slug));
    e2eExpectStatus($detail, [200], 'Product detail');
    if (strpos($detail['body'], 'Phase 4 E2E Dress') === false) {
        e2eFail('Product detail page did not render the test product.');
    }
    if (!preg_match('/csrf_token:\s*"([^"]+)"/', $detail['body'], $csrfMatch)) {
        throw new RuntimeException('Product detail page did not expose an AJAX CSRF token.');
    }
    $csrf = $csrfMatch[1] ?? '';

    $add = e2eRequest('POST', $baseUrl . '/ajax/add-to-cart.php', [
        'csrf_token' => $csrf,
        'product_id' => $productId,
        'size' => 'M',
        'quantity' => 2,
    ], ['X-Requested-With: XMLHttpRequest']);
    e2eExpectStatus($add, [200], 'Add to cart');
    $addJson = json_decode($add['body'], true);
    if (!($addJson['success'] ?? false)) {
        e2eFail('Add-to-cart AJAX did not succeed: ' . substr($add['body'], 0, 300));
    }

    $cart = e2eRequest('GET', $baseUrl . '/cart.php');
    e2eExpectStatus($cart, [200], 'Cart');
    if (!preg_match('/data-cart-key="([^"]+)"/', $cart['body'], $cartKeyMatch)) {
        throw new RuntimeException('Cart page did not render a cart key after add-to-cart.');
    }
    $cartKey = html_entity_decode($cartKeyMatch[1] ?? '', ENT_QUOTES, 'UTF-8');

    $update = e2eRequest('POST', $baseUrl . '/ajax/update-cart.php', [
        'csrf_token' => $csrf,
        'cart_key' => $cartKey,
        'quantity' => 1,
    ], ['X-Requested-With: XMLHttpRequest']);
    e2eExpectStatus($update, [200], 'Cart update');
    $updateJson = json_decode($update['body'], true);
    if (!($updateJson['success'] ?? false)) {
        e2eFail('Cart update AJAX did not succeed: ' . substr($update['body'], 0, 300));
    }

    $checkout = e2eRequest('GET', $baseUrl . '/checkout.php');
    e2eExpectStatus($checkout, [200], 'Checkout');
    if (!preg_match('/name="csrf_token" value="([^"]+)"/', $checkout['body'], $checkoutCsrfMatch)) {
        throw new RuntimeException('Checkout page did not render a CSRF token.');
    }
    $checkoutCsrf = $checkoutCsrfMatch[1] ?? '';

    $placeOrder = e2eRequest('POST', $baseUrl . '/checkout.php', [
        'csrf_token' => $checkoutCsrf,
        'full_name' => 'Phase Four E2E',
        'email' => $email,
        'phone' => $phone,
        'address' => 'E2E Test Street',
        'city' => 'Kathmandu',
        'state' => 'Bagmati',
        'zip' => '44600',
        'notes' => 'Automated E2E checkout test',
    ]);
    e2eExpectStatus($placeOrder, [302], 'Checkout submit');
    $location = '';
    foreach ($placeOrder['headers'] as $header) {
        if (stripos($header, 'Location:') === 0) {
            $location = trim(substr($header, 9));
            break;
        }
    }
    if (strpos($location, 'https://wa.me/') !== 0) {
        e2eFail('Checkout did not redirect to WhatsApp confirmation.');
    }

    $orderStmt = $pdo->prepare('SELECT order_id FROM orders WHERE customer_email = ? ORDER BY order_id DESC LIMIT 1');
    $orderStmt->execute([$email]);
    $created['order_id'] = (int)$orderStmt->fetchColumn();
    if (!$created['order_id']) {
        e2eFail('Checkout did not create an order record.');
    }

    $adminLogin = e2eRequest('GET', $baseUrl . '/admin/login.php');
    e2eExpectStatus($adminLogin, [200], 'Admin login page');
    if (strpos($adminLogin['body'], 'Admin Login') === false) {
        e2eFail('Admin login page did not render expected content.');
    }
} catch (Throwable $exception) {
    e2eFail($exception->getMessage());
} finally {
    if ($created['order_id']) {
        $deleteHistoryStmt = $pdo->prepare('DELETE FROM order_status_history WHERE order_id = ?');
        $deleteHistoryStmt->execute([$created['order_id']]);
        $deleteItemsStmt = $pdo->prepare('DELETE FROM order_items WHERE order_id = ?');
        $deleteItemsStmt->execute([$created['order_id']]);
        $deleteOrderStmt = $pdo->prepare('DELETE FROM orders WHERE order_id = ?');
        $deleteOrderStmt->execute([$created['order_id']]);
    }
    if ($created['customer_email']) {
        $deleteCustomerStmt = $pdo->prepare('DELETE FROM customers WHERE email = ?');
        $deleteCustomerStmt->execute([$created['customer_email']]);
    }
    if ($created['product_id']) {
        $deleteSizesStmt = $pdo->prepare('DELETE FROM product_sizes WHERE product_id = ?');
        $deleteSizesStmt->execute([$created['product_id']]);
        $deleteProductStmt = $pdo->prepare('DELETE FROM products WHERE product_id = ?');
        $deleteProductStmt->execute([$created['product_id']]);
    }
    if ($created['category_id']) {
        $deleteCategoryStmt = $pdo->prepare('DELETE FROM categories WHERE category_id = ?');
        $deleteCategoryStmt->execute([$created['category_id']]);
    }
}

if ($failures) {
    fwrite(STDERR, "E2E tests failed for {$baseUrl}:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, '- ' . $failure . "\n");
    }
    exit(1);
}

echo "E2E tests passed for {$baseUrl}.\n";
