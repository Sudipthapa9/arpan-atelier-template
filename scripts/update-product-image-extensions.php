<?php
$root = dirname(__DIR__);
require_once $root . '/config/database.php';

$stmt = $pdo->query("SELECT product_id, image FROM products WHERE image LIKE 'arpan-%.png'");
$products = $stmt->fetchAll();
$updateStmt = $pdo->prepare("UPDATE products SET image = ? WHERE product_id = ?");

foreach ($products as $product) {
    $newImage = preg_replace('/\.png$/i', '.jpg', $product['image']);
    $path = $root . '/uploads/products/' . $newImage;

    if (!is_file($path)) {
        throw new RuntimeException("Optimized image missing: {$newImage}");
    }

    $updateStmt->execute([$newImage, $product['product_id']]);
}

echo "Updated " . count($products) . " product image references.\n";
