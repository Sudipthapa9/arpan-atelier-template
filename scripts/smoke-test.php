<?php

$root = dirname(__DIR__);
require_once $root . '/config/database.php';

$baseUrl = rtrim(getenv('APP_BASE_URL') ?: 'http://localhost:8000', '/');
$productSlugStmt = $pdo->query("SELECT slug FROM products WHERE is_active = 1 AND deleted_at IS NULL ORDER BY product_id ASC LIMIT 1");
$productSlug = $productSlugStmt->fetchColumn() ?: 'midnight-blazer';
$paths = [
    '/' => ['Arpan Atelier', 'main-content'],
    '/products.php' => ['Shop All Products', 'aa-product-grid'],
    '/product-detail.php?slug=' . rawurlencode($productSlug) => ['og:type" content="product', 'Add to Bag'],
    '/cart.php' => ['Shopping Bag'],
    '/privacy.php' => ['Privacy Policy'],
    '/terms.php' => ['Terms of Service'],
    '/sitemap.php' => ['<urlset'],
    '/robots.txt' => ['User-agent'],
    '/health.php' => ['"status":"ok"'],
    '/admin/login.php' => ['Admin Login'],
];

$failures = [];

foreach ($paths as $path => $needles) {
    $url = $baseUrl . $path;
    $context = stream_context_create([
        'http' => [
            'ignore_errors' => true,
            'timeout' => 10,
        ],
    ]);
    $body = @file_get_contents($url, false, $context);
    $statusLine = $http_response_header[0] ?? '';

    if (!preg_match('/\s(2\d\d|3\d\d)\s/', $statusLine)) {
        $failures[] = "{$url} returned unexpected status: " . ($statusLine ?: 'no response');
        continue;
    }

    $headers = implode("\n", $http_response_header ?? []);
    if ($path !== '/robots.txt' && strpos($headers, 'X-Content-Type-Options: nosniff') === false) {
        $failures[] = "{$url} is missing X-Content-Type-Options header.";
    }

    foreach ($needles as $needle) {
        if (strpos((string)$body, $needle) === false) {
            $failures[] = "{$url} is missing expected content: {$needle}";
        }
    }
}

if (!empty($failures)) {
    fwrite(STDERR, "Smoke tests failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, '- ' . $failure . "\n");
    }
    exit(1);
}

echo "Smoke tests passed for {$baseUrl}.\n";
