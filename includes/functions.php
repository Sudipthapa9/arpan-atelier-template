<?php
/**
 * Core storefront helpers.
 */

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_start();
}

function clean($data) {
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

function cspNonce() {
    return $GLOBALS['csp_nonce'] ?? '';
}

function assetUrl(string $path): string {
    $path = '/' . ltrim($path, '/');
    $file = __DIR__ . '/..' . parse_url($path, PHP_URL_PATH);
    $version = is_file($file) ? (string)filemtime($file) : '1';

    return $path . '?v=' . rawurlencode($version);
}

function formatStockPieces($count) {
    $count = (int)$count;
    return $count === 1 ? '1 piece is' : number_format($count) . ' pieces are';
}

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function jsonResponse($payload, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

function requireAjaxCSRFToken() {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    if (!verifyCSRFToken($token)) {
        jsonResponse(['success' => false, 'message' => 'Invalid security token. Refresh and try again.'], 403);
    }
}

function clientIp(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    if (APP_ENV !== 'production') {
        return $ip;
    }

    $trustedProxyHeader = function_exists('appConfigValue')
        ? appConfigValue('TRUST_PROXY_HEADERS') === '1'
        : getenv('TRUST_PROXY_HEADERS') === '1';
    if (!$trustedProxyHeader) {
        return $ip;
    }

    $forwardedFor = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    if ($forwardedFor !== '') {
        $candidate = trim(explode(',', $forwardedFor)[0]);
        if (filter_var($candidate, FILTER_VALIDATE_IP)) {
            return $candidate;
        }
    }

    return $ip;
}

function rateLimitAction($action, $maxAttempts, $windowSeconds) {
    $now = time();
    $key = 'rate_limit_' . preg_replace('/[^A-Za-z0-9_:-]/', '_', $action);
    $bucket = $_SESSION[$key] ?? ['count' => 0, 'first_at' => $now];

    if ($now - (int)$bucket['first_at'] > $windowSeconds) {
        $bucket = ['count' => 0, 'first_at' => $now];
    }

    $bucket['count'] = (int)$bucket['count'] + 1;
    $_SESSION[$key] = $bucket;

    return $bucket['count'] <= $maxAttempts;
}

function rateLimitPersistentAction(PDO $pdo, string $action, string $identity, int $maxAttempts, int $windowSeconds): bool {
    $action = preg_replace('/[^A-Za-z0-9_:-]/', '_', $action);
    $identityHash = hash('sha256', $identity);
    $cutoff = date('Y-m-d H:i:s', time() - $windowSeconds);

    try {
        $deleteStmt = $pdo->prepare("DELETE FROM rate_limit_events WHERE created_at < ?");
        $deleteStmt->execute([$cutoff]);

        $countStmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM rate_limit_events
            WHERE action = ?
              AND identity_hash = ?
              AND created_at >= ?
        ");
        $countStmt->execute([$action, $identityHash, $cutoff]);

        if ((int)$countStmt->fetchColumn() >= $maxAttempts) {
            return false;
        }

        $insertStmt = $pdo->prepare("
            INSERT INTO rate_limit_events (action, identity_hash, created_at)
            VALUES (?, ?, NOW())
        ");
        $insertStmt->execute([$action, $identityHash]);

        return true;
    } catch (Throwable $e) {
        error_log('Persistent rate limit failed: ' . $e->getMessage());
        return rateLimitAction($action . ':' . $identityHash, $maxAttempts, $windowSeconds);
    }
}

function getCart() {
    return isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
}

function addToCart($productId, $size, $quantity = 1) {
    global $pdo;

    $productId = (int)$productId;
    $size = trim((string)$size);
    $quantity = (int)$quantity;

    if ($productId <= 0 || $size === '' || $quantity < 1 || $quantity > 20) {
        return ['success' => false, 'message' => 'Invalid cart quantity'];
    }
    
    $stmt = $pdo->prepare("
        SELECT p.product_id, p.name, p.slug, p.image, p.image_width, p.image_height, p.price, ps.stock_quantity
        FROM products p
        JOIN product_sizes ps ON p.product_id = ps.product_id
        WHERE p.product_id = ? AND ps.size = ? AND p.is_active = 1 AND p.deleted_at IS NULL
    ");
    $stmt->execute([$productId, $size]);
    $product = $stmt->fetch();
    
    if (!$product) {
        return ['success' => false, 'message' => 'Product not found'];
    }
    
    if ($product['stock_quantity'] < $quantity) {
        return ['success' => false, 'message' => 'Insufficient stock'];
    }
    
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    $cartKey = $productId . '_' . $size;
    
    if (isset($_SESSION['cart'][$cartKey])) {
        $newQuantity = $_SESSION['cart'][$cartKey]['quantity'] + $quantity;
        
        if ($newQuantity > $product['stock_quantity']) {
            return ['success' => false, 'message' => 'Stock limit reached'];
        }
        
        $_SESSION['cart'][$cartKey]['quantity'] = $newQuantity;
    } else {
        $_SESSION['cart'][$cartKey] = [
            'product_id' => $productId,
            'name' => $product['name'],
            'slug' => $product['slug'],
            'image' => $product['image'],
            'image_width' => $product['image_width'] ?? null,
            'image_height' => $product['image_height'] ?? null,
            'price' => $product['price'],
            'size' => $size,
            'quantity' => $quantity
        ];
    }
    
    return ['success' => true, 'message' => 'Added to cart', 'cart_count' => getCartCount()];
}

function updateCartItem($cartKey, $quantity) {
    global $pdo;

    if (!isset($_SESSION['cart'][$cartKey])) {
        return ['success' => false, 'message' => 'Item not found'];
    }
    
    if ($quantity <= 0) {
        unset($_SESSION['cart'][$cartKey]);
        return ['success' => true, 'message' => 'Item removed'];
    }

    $item = $_SESSION['cart'][$cartKey];
    $stmt = $pdo->prepare("
        SELECT ps.stock_quantity
        FROM product_sizes ps
        INNER JOIN products p ON ps.product_id = p.product_id
        WHERE ps.product_id = ?
          AND ps.size = ?
          AND p.is_active = 1
          AND p.deleted_at IS NULL
    ");
    $stmt->execute([$item['product_id'], $item['size']]);
    $stockQuantity = $stmt->fetchColumn();

    if ($stockQuantity === false) {
        return ['success' => false, 'message' => 'Product size is no longer available'];
    }

    if ($quantity > (int)$stockQuantity) {
        return ['success' => false, 'message' => 'Only ' . formatStockPieces($stockQuantity) . ' available'];
    }

    $_SESSION['cart'][$cartKey]['quantity'] = $quantity;
    return ['success' => true, 'message' => 'Cart updated'];
}

function removeFromCart($cartKey) {
    if (isset($_SESSION['cart'][$cartKey])) {
        unset($_SESSION['cart'][$cartKey]);
        return ['success' => true, 'message' => 'Removed from cart'];
    }
    return ['success' => false, 'message' => 'Item not found'];
}

function clearCart() {
    $_SESSION['cart'] = [];
}

function getCartCount() {
    if (!isset($_SESSION['cart'])) {
        return 0;
    }
    
    $count = 0;
    foreach ($_SESSION['cart'] as $item) {
        $count += $item['quantity'];
    }
    return $count;
}

function getCartSubtotal() {
    if (!isset($_SESSION['cart'])) {
        return 0;
    }
    
    $subtotal = 0;
    foreach ($_SESSION['cart'] as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
    return $subtotal;
}

function buildProductSortSql(string $sort): string {
    return match ($sort) {
        'price-low' => 'p.price ASC, p.created_at DESC',
        'price-high' => 'p.price DESC, p.created_at DESC',
        'newest' => 'p.created_at DESC',
        default => 'p.is_featured DESC, p.created_at DESC',
    };
}

function countProducts($category = null): int {
    global $pdo;

    $sql = "SELECT COUNT(*)
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            WHERE p.is_active = 1 AND p.deleted_at IS NULL";
    $params = [];

    if ($category) {
        $sql .= " AND c.slug = ?";
        $params[] = $category;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

function getAllProducts($category = null, $sort = 'featured', ?int $limit = null, int $offset = 0) {
    global $pdo;

    $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.category_id 
            WHERE p.is_active = 1 AND p.deleted_at IS NULL";
    $params = [];
    
    if ($category) {
        $sql .= " AND c.slug = ?";
        $params[] = $category;
    }

    $sql .= " ORDER BY " . buildProductSortSql((string)$sort);

    if ($limit !== null) {
        $limit = max(1, min(100, (int)$limit));
        $offset = max(0, (int)$offset);
        $sql .= " LIMIT {$limit} OFFSET {$offset}";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getFeaturedProducts(int $limit = 4): array {
    global $pdo;

    $limit = max(1, min(12, $limit));
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name, c.slug as category_slug
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.is_active = 1
          AND p.deleted_at IS NULL
        ORDER BY p.is_featured DESC, p.created_at DESC
        LIMIT {$limit}
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getProduct($identifier) {
    global $pdo;
    
    $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.category_id 
            WHERE (p.product_id = ? OR p.slug = ?) AND p.is_active = 1 AND p.deleted_at IS NULL 
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$identifier, $identifier]);
    return $stmt->fetch();
}

function getProductSizes($productId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT size, stock_quantity 
        FROM product_sizes 
        WHERE product_id = ?
        ORDER BY size_id
    ");
    $stmt->execute([$productId]);
    return $stmt->fetchAll();
}

function generateOrderNumber() {
    return 'AA-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
}

function createUniqueOrderNumber(PDO $pdo) {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $orderNumber = generateOrderNumber();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE order_number = ?");
        $stmt->execute([$orderNumber]);

        if ((int)$stmt->fetchColumn() === 0) {
            return $orderNumber;
        }
    }

    throw new Exception('Could not generate a unique order number.');
}

function syncProductStock($productId) {
    global $pdo;

    $stmt = $pdo->prepare("
        UPDATE products
        SET stock_quantity = (
            SELECT COALESCE(SUM(stock_quantity), 0)
            FROM product_sizes
            WHERE product_id = ?
        )
        WHERE product_id = ?
    ");
    $stmt->execute([(int)$productId, (int)$productId]);
}

function calculateOrderTotals($subtotal) {
    $tax = round($subtotal * 0.13, 2);
    $shipping = 100;
    $total = $subtotal + $tax + $shipping;
    
    return [
        'subtotal' => $subtotal,
        'tax' => $tax,
        'shipping' => $shipping,
        'total' => $total
    ];
}

function createOrder($customerData, $cart, $totals) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        $orderItems = [];
        $subtotal = 0.0;

        foreach ($cart as $item) {
            $quantity = max(1, (int)($item['quantity'] ?? 0));
            $productId = (int)($item['product_id'] ?? 0);
            $size = trim((string)($item['size'] ?? ''));

            if ($productId <= 0 || $size === '') {
                throw new Exception('Invalid cart item.');
            }

            $stockStmt = $pdo->prepare("
                SELECT
                    p.product_id,
                    p.name,
                    p.slug,
                    p.price,
                    p.image,
                    ps.size,
                    ps.stock_quantity
                FROM products p
                INNER JOIN product_sizes ps ON p.product_id = ps.product_id
                WHERE p.product_id = ?
                  AND ps.size = ?
                  AND p.is_active = 1
                  AND p.deleted_at IS NULL
                FOR UPDATE
            ");
            $stockStmt->execute([$productId, $size]);
            $productRow = $stockStmt->fetch();

            if (!$productRow) {
                throw new Exception('A selected product is no longer available.');
            }

            if ((int)$productRow['stock_quantity'] < $quantity) {
                throw new Exception('Insufficient stock for ' . $productRow['name'] . ' (' . $size . ')');
            }

            $lineSubtotal = round((float)$productRow['price'] * $quantity, 2);
            $subtotal += $lineSubtotal;
            $orderItems[] = [
                'product_id' => (int)$productRow['product_id'],
                'name' => $productRow['name'],
                'slug' => $productRow['slug'],
                'price' => (float)$productRow['price'],
                'image' => $productRow['image'],
                'size' => $productRow['size'],
                'quantity' => $quantity,
                'subtotal' => $lineSubtotal,
            ];
        }

        if (empty($orderItems)) {
            throw new Exception('Cart is empty.');
        }

        $verifiedTotals = calculateOrderTotals($subtotal);

        $customerId = null;
        $customerEmail = trim((string)($customerData['email'] ?? ''));
        $customerEmail = $customerEmail !== '' ? $customerEmail : null;

        if ($customerEmail !== null) {
            $customerLookupStmt = $pdo->prepare("
                SELECT customer_id
                FROM customers
                WHERE email = ?
                ORDER BY customer_id ASC
                LIMIT 1
            ");
            $customerLookupStmt->execute([$customerEmail]);
        } else {
            $customerLookupStmt = $pdo->prepare("
                SELECT customer_id
                FROM customers
                WHERE phone = ?
                ORDER BY customer_id ASC
                LIMIT 1
            ");
            $customerLookupStmt->execute([$customerData['phone']]);
        }

        $existingCustomerId = $customerLookupStmt->fetchColumn();

        if ($existingCustomerId) {
            $customerId = (int)$existingCustomerId;
            $updateCustomerStmt = $pdo->prepare("
                UPDATE customers
                SET full_name = ?, email = ?, phone = ?, address = ?
                WHERE customer_id = ?
            ");
            $updateCustomerStmt->execute([
                $customerData['name'],
                $customerEmail,
                $customerData['phone'],
                $customerData['address'],
                $customerId
            ]);
        } else {
            $insertCustomerStmt = $pdo->prepare("
                INSERT INTO customers (full_name, email, phone, address)
                VALUES (?, ?, ?, ?)
            ");
            $insertCustomerStmt->execute([
                $customerData['name'],
                $customerEmail,
                $customerData['phone'],
                $customerData['address']
            ]);
            $customerId = (int)$pdo->lastInsertId();
        }

        $orderNumber = createUniqueOrderNumber($pdo);
        
        $stmt = $pdo->prepare("
            INSERT INTO orders (
                order_number, customer_id, customer_name, customer_phone, customer_email,
                shipping_address, subtotal, tax, shipping_cost, total_amount, 
                status, customer_notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending_whatsapp', ?)
        ");
        
        $stmt->execute([
            $orderNumber,
            $customerId,
            $customerData['name'],
            $customerData['phone'],
            $customerEmail,
            $customerData['address'],
            $verifiedTotals['subtotal'],
            $verifiedTotals['tax'],
            $verifiedTotals['shipping'],
            $verifiedTotals['total'],
            $customerData['notes'] ?? null
        ]);
        
        $orderId = $pdo->lastInsertId();
        
        foreach ($orderItems as $item) {
            $stmt = $pdo->prepare("
                INSERT INTO order_items (
                    order_id, product_id, product_name, product_slug, product_price,
                    product_image, size, quantity, subtotal
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $orderId,
                $item['product_id'],
                $item['name'],
                $item['slug'] ?? null,
                $item['price'],
                $item['image'] ?? null,
                $item['size'],
                $item['quantity'],
                $item['subtotal']
            ]);

            $updateSizeStockStmt = $pdo->prepare("
                UPDATE product_sizes
                SET stock_quantity = stock_quantity - ?
                WHERE product_id = ? AND size = ?
            ");
            $updateSizeStockStmt->execute([
                $item['quantity'],
                $item['product_id'],
                $item['size']
            ]);

            syncProductStock($item['product_id']);
        }
        
        $pdo->commit();
        
        return [
            'success' => true, 
            'order_id' => $orderId, 
            'order_number' => $orderNumber,
            'totals' => $verifiedTotals,
            'items' => $orderItems
        ];
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Order Error: " . $e->getMessage());
        return ['success' => false, 'error' => 'Failed to create order. Please try again.'];
    }
}

function limitText(string $value, int $maxLength): string {
    $value = trim($value);
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength);
    }

    return substr($value, 0, $maxLength);
}

function normalizePhoneNumber(string $phone): string {
    $phone = preg_replace('/[^\d+]/', '', trim($phone));
    return limitText($phone, 30);
}

function formatPrice($amount) {
    return 'Rs ' . number_format($amount, 2);
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function productImageMeta($image): array {
    $imageName = is_array($image) ? ($image['image'] ?? '') : $image;
    $imageName = basename((string)$imageName);
    $uploadDir = dirname(__DIR__) . '/uploads/products/';
    $fallbackImage = 'arpan-black-cropped-blazer.jpg';

    if ($imageName === '' || !is_file($uploadDir . $imageName)) {
        $imageName = is_file($uploadDir . $fallbackImage) ? $fallbackImage : '';
    }

    if ($imageName === '') {
        return [
            'src' => '/assets/image/logo.png',
            'width' => null,
            'height' => null,
        ];
    }

    return [
        'src' => '/uploads/products/' . $imageName,
        'width' => is_array($image) && !empty($image['image_width']) ? (int)$image['image_width'] : null,
        'height' => is_array($image) && !empty($image['image_height']) ? (int)$image['image_height'] : null
    ];
}
?>
