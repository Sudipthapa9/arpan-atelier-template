<?php

$appRoot = dirname(__DIR__);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = '/' . ltrim(rawurldecode($path), '/');

function publicFail(int $statusCode): void {
    http_response_code($statusCode);
    exit($statusCode === 404 ? 'Not found.' : 'Forbidden.');
}

function publicMimeType(string $file): string {
    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    return [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
        'woff2' => 'font/woff2',
        'txt' => 'text/plain; charset=UTF-8',
    ][$extension] ?? 'application/octet-stream';
}

function streamPublicFile(string $appRoot, string $path): void {
    $allowedPrefixes = ['/assets/', '/uploads/products/', '/admin/assets/'];
    $allowed = false;

    foreach ($allowedPrefixes as $prefix) {
        if (str_starts_with($path, $prefix)) {
            $allowed = true;
            break;
        }
    }

    if (!$allowed || preg_match('/\.(php|phtml|phar|php[0-9]|html?|sql|env|log|bak|old)$/i', $path)) {
        publicFail(403);
    }

    $fullPath = realpath($appRoot . $path);
    $realRoot = realpath($appRoot);

    if ($fullPath === false || $realRoot === false || !str_starts_with($fullPath, $realRoot) || !is_file($fullPath)) {
        publicFail(404);
    }

    header('Content-Type: ' . publicMimeType($fullPath));
    header('Cache-Control: public, max-age=2592000');
    readfile($fullPath);
    exit;
}

$allowedPhpRoutes = [
    '/' => 'index.php',
    '/index.php' => 'index.php',
    '/products.php' => 'products.php',
    '/product-detail.php' => 'product-detail.php',
    '/cart.php' => 'cart.php',
    '/checkout.php' => 'checkout.php',
    '/privacy.php' => 'privacy.php',
    '/terms.php' => 'terms.php',
    '/sitemap.php' => 'sitemap.php',
    '/health.php' => 'health.php',
    '/ajax/add-to-cart.php' => 'ajax/add-to-cart.php',
    '/ajax/update-cart.php' => 'ajax/update-cart.php',
    '/ajax/remove-from-cart.php' => 'ajax/remove-from-cart.php',
    '/ajax/newsletter.php' => 'ajax/newsletter.php',
    '/ajax/contact.php' => 'ajax/contact.php',
    '/admin/' => 'admin/index.php',
    '/admin/index.php' => 'admin/index.php',
    '/admin/login.php' => 'admin/login.php',
    '/admin/logout.php' => 'admin/logout.php',
    '/admin/mfa.php' => 'admin/mfa.php',
    '/admin/change-password.php' => 'admin/change-password.php',
    '/admin/products.php' => 'admin/products.php',
    '/admin/product-add.php' => 'admin/product-add.php',
    '/admin/product-edit.php' => 'admin/product-edit.php',
    '/admin/categories.php' => 'admin/categories.php',
    '/admin/orders.php' => 'admin/orders.php',
    '/admin/order-view.php' => 'admin/order-view.php',
    '/admin/customers.php' => 'admin/customers.php',
    '/admin/contact-messages.php' => 'admin/contact-messages.php',
];

if (preg_match('/^\/(?:assets|uploads\/products|admin\/assets)\//', $path)) {
    streamPublicFile($appRoot, $path);
}

if ($path === '/robots.txt') {
    $robotsPath = realpath($appRoot . '/robots.txt');
    if ($robotsPath === false || !is_file($robotsPath)) {
        publicFail(404);
    }
    header('Content-Type: text/plain; charset=UTF-8');
    readfile($robotsPath);
    exit;
}

$routePath = $path;

if ($path === '/shop' || $path === '/shop/') {
    $routePath = '/products.php';
} elseif (preg_match('#^/shop/([A-Za-z0-9-]+)/?$#', $path, $match)) {
    $_GET['category'] = $match[1];
    $_REQUEST['category'] = $match[1];
    $routePath = '/products.php';
} elseif (preg_match('#^/product/([A-Za-z0-9-]+)/?$#', $path, $match)) {
    $_GET['slug'] = $match[1];
    $_REQUEST['slug'] = $match[1];
    $routePath = '/product-detail.php';
} elseif ($path === '/bag' || $path === '/bag/') {
    $routePath = '/cart.php';
} elseif ($path === '/checkout/') {
    $routePath = '/checkout.php';
} elseif ($path === '/privacy/' || $path === '/terms/' || $path === '/admin') {
    $routePath = rtrim($path, '/') . ($path === '/admin' ? '/' : '.php');
}

if (!isset($allowedPhpRoutes[$routePath])) {
    publicFail(404);
}

chdir($appRoot);
$_SERVER['SCRIPT_NAME'] = $routePath;
$_SERVER['PHP_SELF'] = $routePath;

require $appRoot . '/' . $allowedPhpRoutes[$routePath];
