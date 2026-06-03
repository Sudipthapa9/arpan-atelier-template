<?php
$root = dirname(__DIR__);
require_once $root . '/config/database.php';
require_once $root . '/includes/functions.php';

$ids = $pdo->query("SELECT product_id FROM products WHERE deleted_at IS NULL")->fetchAll(PDO::FETCH_COLUMN);

foreach ($ids as $id) {
    syncProductStock((int)$id);
}

echo "Synced stock for " . count($ids) . " products.\n";
