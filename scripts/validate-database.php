<?php

$root = dirname(__DIR__);
require_once $root . '/config/database.php';

$failures = [];

$stockStmt = $pdo->query("
    SELECT
        p.product_id,
        p.name,
        p.stock_quantity AS product_stock,
        COALESCE(SUM(ps.stock_quantity), 0) AS size_stock
    FROM products p
    LEFT JOIN product_sizes ps ON p.product_id = ps.product_id
    WHERE p.deleted_at IS NULL
    GROUP BY p.product_id, p.name, p.stock_quantity
    HAVING product_stock <> size_stock
");

foreach ($stockStmt->fetchAll() as $row) {
    $failures[] = sprintf(
        'Stock mismatch for product #%d %s: product=%d sizes=%d',
        $row['product_id'],
        $row['name'],
        $row['product_stock'],
        $row['size_stock']
    );
}

$totalStmt = $pdo->query("
    SELECT
        o.order_id,
        o.order_number,
        o.subtotal,
        o.tax,
        o.shipping_cost,
        o.total_amount,
        COALESCE(SUM(oi.subtotal), 0) AS item_subtotal
    FROM orders o
    LEFT JOIN order_items oi ON o.order_id = oi.order_id
    GROUP BY o.order_id, o.order_number, o.subtotal, o.tax, o.shipping_cost, o.total_amount
    HAVING ABS(o.subtotal - item_subtotal) > 0.01
        OR ABS(o.total_amount - (o.subtotal + o.tax + o.shipping_cost)) > 0.01
");

foreach ($totalStmt->fetchAll() as $row) {
    $failures[] = sprintf(
        'Order total mismatch for %s: subtotal=%0.2f items=%0.2f total=%0.2f',
        $row['order_number'],
        $row['subtotal'],
        $row['item_subtotal'],
        $row['total_amount']
    );
}

$emptyOrderStmt = $pdo->query("
    SELECT o.order_number
    FROM orders o
    LEFT JOIN order_items oi ON o.order_id = oi.order_id
    GROUP BY o.order_id, o.order_number
    HAVING COUNT(oi.item_id) = 0
");

foreach ($emptyOrderStmt->fetchAll(PDO::FETCH_COLUMN) as $orderNumber) {
    $failures[] = 'Order has no line items: ' . $orderNumber;
}

$duplicateSizeStmt = $pdo->query("
    SELECT product_id, size, COUNT(*) AS size_count
    FROM product_sizes
    GROUP BY product_id, size
    HAVING size_count > 1
");

foreach ($duplicateSizeStmt->fetchAll() as $row) {
    $failures[] = sprintf(
        'Duplicate size rows for product #%d size %s',
        $row['product_id'],
        $row['size']
    );
}

$imageStmt = $pdo->query("
    SELECT product_id, name, image
    FROM products
    WHERE is_active = 1
      AND deleted_at IS NULL
");
$uploadDir = $root . '/uploads/products/';

foreach ($imageStmt->fetchAll() as $row) {
    $image = basename((string)($row['image'] ?? ''));
    if ($image === '') {
        $failures[] = sprintf('Active product #%d %s has no image assigned.', $row['product_id'], $row['name']);
        continue;
    }
    if (!is_file($uploadDir . $image)) {
        $failures[] = sprintf('Active product #%d %s references missing image: %s', $row['product_id'], $row['name'], $image);
    }
}

if ($failures) {
    fwrite(STDERR, "Database validation failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, '- ' . $failure . "\n");
    }
    exit(1);
}

echo "Database validation passed.\n";
