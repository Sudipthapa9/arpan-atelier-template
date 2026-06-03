<?php
$root = dirname(__DIR__);
require_once $root . '/config/database.php';

$stmt = $pdo->query("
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
    ORDER BY p.product_id ASC
");

$mismatches = $stmt->fetchAll();

if (empty($mismatches)) {
    echo "Stock consistency OK.\n";
    exit(0);
}

$fix = in_array('--fix', $argv, true);

foreach ($mismatches as $row) {
    echo sprintf(
        "Mismatch #%d %s: product=%d sizes=%d\n",
        $row['product_id'],
        $row['name'],
        $row['product_stock'],
        $row['size_stock']
    );
}

if ($fix) {
    foreach ($mismatches as $row) {
        $syncStmt = $pdo->prepare("
            UPDATE products
            SET stock_quantity = (
                SELECT COALESCE(SUM(stock_quantity), 0)
                FROM product_sizes
                WHERE product_id = ?
            )
            WHERE product_id = ?
        ");
        $syncStmt->execute([(int)$row['product_id'], (int)$row['product_id']]);
    }

    echo "Fixed " . count($mismatches) . " stock mismatch(es).\n";
    exit(0);
}

exit(1);
