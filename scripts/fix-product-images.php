<?php

$root = dirname(__DIR__);
require_once $root . '/config/database.php';

$imageMap = [
    'midnight-blazer' => 'arpan-black-cropped-blazer.jpg',
    'classic-tee' => 'arpan-cream-ribbed-tank.jpg',
    'tailored-trousers' => 'arpan-taupe-tailored-trousers.jpg',
    'leather-weekender' => 'arpan-black-mini-shoulder-bag.jpg',
    'diamond-cufflinks' => 'arpan-espresso-leather-belt.jpg',
    'wool-overcoat' => 'arpan-charcoal-long-coat.jpg',
    'swiss-timepiece' => 'arpan-black-silk-slip-dress.jpg',
    'designer-sunglasses' => 'arpan-ivory-tie-neck-blouse.jpg',
];

$uploadDir = $root . '/uploads/products/';
$updateStmt = $pdo->prepare('UPDATE products SET image = ?, image_width = ?, image_height = ? WHERE slug = ?');
$updated = 0;
$missing = [];

foreach ($imageMap as $slug => $imageName) {
    $path = $uploadDir . $imageName;
    if (!is_file($path)) {
        $missing[] = $imageName;
        continue;
    }

    $size = @getimagesize($path);
    $width = is_array($size) ? (int)$size[0] : null;
    $height = is_array($size) ? (int)$size[1] : null;
    $updateStmt->execute([$imageName, $width, $height, $slug]);
    $updated += $updateStmt->rowCount();
}

if ($missing) {
    fwrite(STDERR, "Missing product image files:\n");
    foreach ($missing as $imageName) {
        fwrite(STDERR, "- {$imageName}\n");
    }
    exit(1);
}

echo "Product image repair complete. Updated rows: {$updated}.\n";
