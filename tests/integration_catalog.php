<?php

$root = dirname(__DIR__);
require_once $root . '/config/database.php';
require_once $root . '/includes/functions.php';
require_once $root . '/admin/helpers.php';

$failures = [];
$created = [
    'product_id' => null,
    'category_id' => null,
];

function catalogAssert($condition, string $message): void {
    global $failures;
    if (!$condition) {
        $failures[] = $message;
    }
}

try {
    $suffix = bin2hex(random_bytes(4));
    $categoryStmt = $pdo->prepare('INSERT INTO categories (name, slug, is_active) VALUES (?, ?, 1)');
    $categoryStmt->execute(['Phase 4 Catalog', 'phase4-catalog-' . $suffix]);
    $categoryId = (int)$pdo->lastInsertId();
    $created['category_id'] = $categoryId;

    $sizeStocks = parseSizeStockInput(['XS' => '2', 'M' => '3'], 0);
    $productStmt = $pdo->prepare("
        INSERT INTO products (category_id, name, slug, description, price, stock_quantity, low_stock_threshold, is_active, is_featured)
        VALUES (?, ?, ?, ?, ?, ?, ?, 1, 0)
    ");
    $productStmt->execute([
        $categoryId,
        'Phase 4 Catalog Test',
        'phase4-catalog-product-' . $suffix,
        'Temporary catalog integration product.',
        1500.00,
        array_sum($sizeStocks),
        1,
    ]);
    $productId = (int)$pdo->lastInsertId();
    $created['product_id'] = $productId;

    $sizeStmt = $pdo->prepare('INSERT INTO product_sizes (product_id, size, stock_quantity) VALUES (?, ?, ?)');
    foreach ($sizeStocks as $size => $stock) {
        $sizeStmt->execute([$productId, $size, $stock]);
    }

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM product_sizes WHERE product_id = ?');
    $countStmt->execute([$productId]);
    catalogAssert((int)$countStmt->fetchColumn() === 2, 'Product create should persist size stock rows.');

    $updatedSizeStocks = parseSizeStockInput(['M' => '4'], 0);
    $pdo->prepare('DELETE FROM product_sizes WHERE product_id = ?')->execute([$productId]);
    foreach ($updatedSizeStocks as $size => $stock) {
        $sizeStmt->execute([$productId, $size, $stock]);
    }
    $pdo->prepare('UPDATE products SET price = ?, stock_quantity = ?, low_stock_threshold = ? WHERE product_id = ?')
        ->execute([1750.00, array_sum($updatedSizeStocks), 2, $productId]);

    $productCheckStmt = $pdo->prepare('SELECT price, stock_quantity, low_stock_threshold FROM products WHERE product_id = ?');
    $productCheckStmt->execute([$productId]);
    $product = $productCheckStmt->fetch();
    catalogAssert((float)$product['price'] === 1750.0, 'Product update should persist price changes.');
    catalogAssert((int)$product['stock_quantity'] === 4, 'Product update should sync aggregate stock.');
    catalogAssert((int)$product['low_stock_threshold'] === 2, 'Product update should persist stock threshold.');

    $pdo->prepare('UPDATE products SET deleted_at = NOW(), is_active = 0 WHERE product_id = ?')->execute([$productId]);
    $activeCheckStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE product_id = ? AND deleted_at IS NULL AND is_active = 1');
    $activeCheckStmt->execute([$productId]);
    catalogAssert((int)$activeCheckStmt->fetchColumn() === 0, 'Product delete should remove the product from active catalog queries.');
} catch (Throwable $exception) {
    $failures[] = $exception->getMessage();
} finally {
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
    fwrite(STDERR, "Catalog integration tests failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, '- ' . $failure . "\n");
    }
    exit(1);
}

echo "Catalog integration tests passed.\n";
