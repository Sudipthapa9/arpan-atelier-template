<?php
$root = dirname(__DIR__);
require_once $root . '/config/database.php';

$generatedDir = getenv('USERPROFILE') . '\\.codex\\generated_images\\019e6f95-e9ec-78b2-8613-a29815b656f2';
$uploadDir = $root . '/uploads/products';

$products = [
    ['Black Cropped Blazer', 'black-cropped-blazer', 1, 485, 'A structured cropped blazer with sharp shoulders and a polished evening profile.', 'arpan-black-cropped-blazer.jpg', 1],
    ['Cream Ribbed Tank', 'cream-ribbed-tank', 2, 125, 'A close-fitting ribbed tank designed as a soft everyday base layer.', 'arpan-cream-ribbed-tank.jpg', 1],
    ['Taupe Tailored Trousers', 'taupe-tailored-trousers', 3, 315, 'High-waist trousers with refined pleats and an easy straight-leg fall.', 'arpan-taupe-tailored-trousers.jpg', 1],
    ['Chocolate Satin Midi Skirt', 'chocolate-satin-midi-skirt', 3, 295, 'A fluid satin midi skirt with subtle shine and quiet movement.', 'arpan-chocolate-satin-midi-skirt.jpg', 0],
    ['Beige Oversized Shirt', 'beige-oversized-shirt', 2, 185, 'A relaxed cotton shirt with a clean collar and generous drape.', 'arpan-beige-oversized-shirt.jpg', 1],
    ['Charcoal Long Coat', 'charcoal-long-coat', 1, 695, 'A minimal wool-blend coat made for structured layering.', 'arpan-charcoal-long-coat.jpg', 1],
    ['Ivory Tie-Neck Blouse', 'ivory-tie-neck-blouse', 2, 245, 'A soft ivory blouse with a subtle tie neck and elegant drape.', 'arpan-ivory-tie-neck-blouse.jpg', 0],
    ['Black Wide-Leg Trouser', 'black-wide-leg-trouser', 3, 335, 'A flowing wide-leg trouser with a clean high waist.', 'arpan-black-wide-leg-trouser.jpg', 1],
    ['Oatmeal Cashmere Cardigan', 'oatmeal-cashmere-cardigan', 2, 385, 'A soft cardigan with delicate buttons and a refined knit texture.', 'arpan-oatmeal-cashmere-cardigan.jpg', 1],
    ['Sage Linen Blazer', 'sage-linen-blazer', 1, 425, 'A breathable linen blazer for warm days and polished layers.', 'arpan-sage-linen-blazer.jpg', 0],
    ['Off-White Straight Denim', 'off-white-straight-denim', 3, 265, 'Minimal straight-leg denim in a soft off-white wash.', 'arpan-off-white-straight-denim.jpg', 1],
    ['Espresso Leather Belt', 'espresso-leather-belt', 4, 95, 'A smooth leather belt finished with brushed gold hardware.', 'arpan-espresso-leather-belt.jpg', 0],
    ['Camel Trench Vest', 'camel-trench-vest', 1, 455, 'A sleeveless trench layer with long lines and quiet structure.', 'arpan-camel-trench-vest.jpg', 1],
    ['Black Silk Slip Dress', 'black-silk-slip-dress', 2, 395, 'A minimal slip dress with satin texture and a clean neckline.', 'arpan-black-silk-slip-dress.jpg', 1],
    ['Cream Knit Sweater', 'cream-knit-sweater', 2, 345, 'A soft oversized knit for calm, comfortable layering.', 'arpan-cream-knit-sweater.jpg', 0],
    ['Stone Tailored Waistcoat', 'stone-tailored-waistcoat', 1, 275, 'A buttoned waistcoat with a clean minimal cut.', 'arpan-stone-tailored-waistcoat.jpg', 1],
    ['Olive Cargo Midi Skirt', 'olive-cargo-midi-skirt', 3, 285, 'A refined cargo skirt with minimal pockets and a modern midi length.', 'arpan-olive-cargo-midi-skirt.jpg', 0],
    ['Navy Merino Turtleneck', 'navy-merino-turtleneck', 2, 255, 'A fine merino turtleneck with a slim elegant fit.', 'arpan-navy-merino-turtleneck.jpg', 1],
    ['Warm Grey Pleated Dress', 'warm-grey-pleated-dress', 2, 415, 'A softly pleated midi dress with quiet movement.', 'arpan-warm-grey-pleated-dress.jpg', 1],
    ['Cream Linen Shorts', 'cream-linen-shorts', 3, 175, 'Tailored linen shorts with a clean waistband and summer ease.', 'arpan-cream-linen-shorts.jpg', 0],
    ['Mocha Cotton Overshirt', 'mocha-cotton-overshirt', 1, 295, 'A refined utility overshirt cut from structured cotton.', 'arpan-mocha-cotton-overshirt.jpg', 1],
    ['Ivory Pleated Culottes', 'ivory-pleated-culottes', 3, 305, 'Wide-leg culottes with gentle pleats and a fluid silhouette.', 'arpan-ivory-pleated-culottes.jpg', 0],
    ['Black Mini Shoulder Bag', 'black-mini-shoulder-bag', 4, 225, 'A compact leather shoulder bag with simple gold hardware.', 'arpan-black-mini-shoulder-bag.jpg', 1],
    ['Sand Shirt Dress', 'sand-shirt-dress', 2, 365, 'A cotton poplin shirt dress with a waist tie and soft structure.', 'arpan-sand-shirt-dress.jpg', 1],
];

if (!is_dir($generatedDir)) {
    throw new RuntimeException('Generated image directory not found: ' . $generatedDir);
}

if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
    throw new RuntimeException('Could not create upload directory: ' . $uploadDir);
}

$generatedFiles = glob($generatedDir . '/*.jpg');
usort($generatedFiles, fn($a, $b) => filemtime($b) <=> filemtime($a));
$generatedFiles = array_reverse(array_slice($generatedFiles, 0, count($products)));

if (count($generatedFiles) < count($products)) {
    throw new RuntimeException('Need ' . count($products) . ' generated images, found ' . count($generatedFiles));
}

foreach ($products as $index => $product) {
    $targetPath = $uploadDir . '/' . $product[5];

    if (is_file($targetPath)) {
        continue;
    }

    $fallbackImage = preg_replace('/\.jpg$/i', '.png', $product[5]);
    copy($generatedFiles[$index], $uploadDir . '/' . $fallbackImage);
    $products[$index][5] = $fallbackImage;
}

try {
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    $pdo->exec('TRUNCATE TABLE payment_logs');
    $pdo->exec('TRUNCATE TABLE order_items');
    $pdo->exec('TRUNCATE TABLE orders');
    $pdo->exec('TRUNCATE TABLE product_sizes');
    $pdo->exec('TRUNCATE TABLE products');
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');

    $pdo->beginTransaction();
    $insertProduct = $pdo->prepare(
        'INSERT INTO products (category_id, name, slug, description, price, stock_quantity, low_stock_threshold, image, svg_icon, is_active, is_featured)
         VALUES (?, ?, ?, ?, ?, ?, 5, ?, NULL, 1, ?)'
    );
    $insertSize = $pdo->prepare(
        'INSERT INTO product_sizes (product_id, size, stock_quantity) VALUES (?, ?, ?)'
    );

    foreach ($products as $index => $product) {
        $stock = 8 + (($index * 3) % 18);
        $insertProduct->execute([
            $product[2],
            $product[0],
            $product[1],
            $product[4],
            $product[3],
            $stock,
            $product[5],
            $product[6],
        ]);
        $productId = (int)$pdo->lastInsertId();

        foreach (['XS', 'S', 'M', 'L'] as $sizeIndex => $size) {
            $sizeStock = max(1, (int)floor($stock / 4) + (($index + $sizeIndex) % 3));
            $insertSize->execute([$productId, $size, $sizeStock]);
        }

        $syncStmt = $pdo->prepare("
            UPDATE products
            SET stock_quantity = (
                SELECT COALESCE(SUM(stock_quantity), 0)
                FROM product_sizes
                WHERE product_id = ?
            )
            WHERE product_id = ?
        ");
        $syncStmt->execute([$productId, $productId]);
    }

    $pdo->commit();
    echo 'Seeded ' . count($products) . " products.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    throw $e;
}
