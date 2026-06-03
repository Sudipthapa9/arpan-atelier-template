<?php

$root = dirname(__DIR__);
require_once $root . '/config/database.php';
require_once $root . '/includes/functions.php';
require_once $root . '/admin/helpers.php';
require_once $root . '/admin/auth.php';
require_once $root . '/admin/order-service.php';

$failures = [];
$created = [
    'order_id' => null,
    'customer_email' => null,
    'product_id' => null,
    'category_id' => null,
];

function integrationAssert($condition, string $message): void {
    global $failures;
    if (!$condition) {
        $failures[] = $message;
    }
}

function fetchSizeStock(PDO $pdo, int $productId, string $size): int {
    $stmt = $pdo->prepare('SELECT stock_quantity FROM product_sizes WHERE product_id = ? AND size = ?');
    $stmt->execute([$productId, $size]);
    return (int)$stmt->fetchColumn();
}

try {
    $suffix = bin2hex(random_bytes(4));
    $slug = 'phase4-inventory-' . $suffix;
    $email = 'phase4-' . $suffix . '@example.test';
    $created['customer_email'] = $email;

    $categoryStmt = $pdo->prepare('INSERT INTO categories (name, slug, is_active) VALUES (?, ?, 1)');
    $categoryStmt->execute(['Phase 4 Test', 'phase4-test-' . $suffix]);
    $categoryId = (int)$pdo->lastInsertId();
    $created['category_id'] = $categoryId;

    $productStmt = $pdo->prepare("
        INSERT INTO products (category_id, name, slug, description, price, stock_quantity, low_stock_threshold, is_active)
        VALUES (?, ?, ?, ?, 1000.00, 5, 1, 1)
    ");
    $productStmt->execute([$categoryId, 'Phase 4 Inventory Test', $slug, 'Temporary product for integration testing.']);
    $productId = (int)$pdo->lastInsertId();
    $created['product_id'] = $productId;

    $sizeStmt = $pdo->prepare('INSERT INTO product_sizes (product_id, size, stock_quantity) VALUES (?, ?, ?)');
    $sizeStmt->execute([$productId, 'M', 5]);

    $order = createOrder(
        [
            'name' => 'Phase Four Test',
            'email' => $email,
            'phone' => '+9779800000000',
            'address' => 'Test Street, Kathmandu',
            'notes' => 'Inventory integration test',
        ],
        [
            [
                'product_id' => $productId,
                'size' => 'M',
                'quantity' => 2,
            ],
        ],
        calculateOrderTotals(2000)
    );

    integrationAssert($order['success'] === true, 'createOrder() should succeed for a valid test product.');
    $orderId = (int)($order['order_id'] ?? 0);
    $created['order_id'] = $orderId;
    integrationAssert($orderId > 0, 'createOrder() should return an order id.');
    integrationAssert(fetchSizeStock($pdo, $productId, 'M') === 3, 'Order creation should reserve stock.');

    updateOrderStatus($pdo, $orderId, 'cancelled', 'pending', 'Integration cancel', null);
    integrationAssert(fetchSizeStock($pdo, $productId, 'M') === 5, 'Cancelling an order should restore stock once.');

    updateOrderStatus($pdo, $orderId, 'processing', 'pending', 'Integration reactivate', null);
    integrationAssert(fetchSizeStock($pdo, $productId, 'M') === 3, 'Reactivating a cancelled order should reserve stock again.');

    updateOrderStatus($pdo, $orderId, 'cancelled', 'pending', 'Integration cancel again', null);
    updateOrderStatus($pdo, $orderId, 'cancelled', 'pending', 'Idempotent cancel', null);
    integrationAssert(fetchSizeStock($pdo, $productId, 'M') === 5, 'Repeated cancellation should not double-restore stock.');

    $historyStmt = $pdo->prepare('SELECT COUNT(*) FROM order_status_history WHERE order_id = ?');
    $historyStmt->execute([$orderId]);
    integrationAssert((int)$historyStmt->fetchColumn() >= 3, 'Order status changes should write history rows.');
} catch (Throwable $exception) {
    $failures[] = $exception->getMessage();
} finally {
    if ($created['order_id']) {
        $deleteItemsStmt = $pdo->prepare('DELETE FROM order_items WHERE order_id = ?');
        $deleteItemsStmt->execute([$created['order_id']]);
        $deleteHistoryStmt = $pdo->prepare('DELETE FROM order_status_history WHERE order_id = ?');
        $deleteHistoryStmt->execute([$created['order_id']]);
        $deleteOrderStmt = $pdo->prepare('DELETE FROM orders WHERE order_id = ?');
        $deleteOrderStmt->execute([$created['order_id']]);
    }
    if ($created['customer_email']) {
        $deleteCustomerStmt = $pdo->prepare('DELETE FROM customers WHERE email = ?');
        $deleteCustomerStmt->execute([$created['customer_email']]);
    }
    if ($created['product_id']) {
        $deleteProductStmt = $pdo->prepare('DELETE FROM products WHERE product_id = ?');
        $deleteProductStmt->execute([$created['product_id']]);
    }
    if ($created['category_id']) {
        $deleteCategoryStmt = $pdo->prepare('DELETE FROM categories WHERE category_id = ?');
        $deleteCategoryStmt->execute([$created['category_id']]);
    }
}

if ($failures) {
    fwrite(STDERR, "Inventory integration tests failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, '- ' . $failure . "\n");
    }
    exit(1);
}

echo "Inventory integration tests passed.\n";
