<?php
$root = dirname(__DIR__);
require_once $root . '/config/database.php';

$uploadDir = $root . '/uploads/products/';
$stmt = $pdo->query("
    SELECT product_id, image
    FROM products
    WHERE image IS NOT NULL
      AND image <> ''
      AND (image_width IS NULL OR image_height IS NULL)
");

$updateStmt = $pdo->prepare("
    UPDATE products
    SET image_width = ?, image_height = ?
    WHERE product_id = ?
");

$updated = 0;
$skipped = 0;

foreach ($stmt->fetchAll() as $product) {
    $imageName = basename((string)$product['image']);
    $path = $uploadDir . $imageName;

    if ($imageName === '' || !is_file($path)) {
        $skipped++;
        continue;
    }

    $size = @getimagesize($path);
    if ($size === false) {
        $skipped++;
        continue;
    }

    $updateStmt->execute([(int)$size[0], (int)$size[1], (int)$product['product_id']]);
    $updated++;
}

echo "Product image metadata backfill complete. Updated: {$updated}. Skipped: {$skipped}.\n";
