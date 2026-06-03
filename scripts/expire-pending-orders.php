<?php

$root = dirname(__DIR__);
require_once $root . '/config/database.php';
require_once $root . '/includes/functions.php';

$ttlSeconds = (int)(function_exists('appConfigValue') ? appConfigValue('ORDER_RESERVATION_TTL_SECONDS', '86400') : (getenv('ORDER_RESERVATION_TTL_SECONDS') ?: 86400));
$ttlSeconds = max(3600, $ttlSeconds);
$dryRun = in_array('--dry-run', $argv ?? [], true);
$cutoff = date('Y-m-d H:i:s', time() - $ttlSeconds);

$hasStockRestoredAt = false;
try {
    $columnStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'orders'
          AND COLUMN_NAME = 'stock_restored_at'
    ");
    $columnStmt->execute();
    $hasStockRestoredAt = (int)$columnStmt->fetchColumn() > 0;
} catch (Throwable $exception) {
    fwrite(STDERR, "Could not inspect order schema: {$exception->getMessage()}\n");
    exit(1);
}

if (!$hasStockRestoredAt) {
    fwrite(STDERR, "orders.stock_restored_at is required before expiring reservations.\n");
    exit(1);
}

$orderStmt = $pdo->prepare("
    SELECT order_id, order_number
    FROM orders
    WHERE status = 'pending_whatsapp'
      AND stock_restored_at IS NULL
      AND order_date < ?
    ORDER BY order_date ASC
    LIMIT 200
");
$orderStmt->execute([$cutoff]);
$orders = $orderStmt->fetchAll();

if ($dryRun) {
    echo "Would expire " . count($orders) . " pending WhatsApp orders older than {$cutoff}.\n";
    foreach ($orders as $order) {
        echo "- {$order['order_number']} (#{$order['order_id']})\n";
    }
    exit(0);
}

$expired = 0;

foreach ($orders as $order) {
    try {
        $pdo->beginTransaction();

        $lockStmt = $pdo->prepare("
            SELECT order_id
            FROM orders
            WHERE order_id = ?
              AND status = 'pending_whatsapp'
              AND stock_restored_at IS NULL
            FOR UPDATE
        ");
        $lockStmt->execute([(int)$order['order_id']]);
        if (!$lockStmt->fetch()) {
            $pdo->rollBack();
            continue;
        }

        $itemsStmt = $pdo->prepare("SELECT product_id, size, quantity FROM order_items WHERE order_id = ?");
        $itemsStmt->execute([(int)$order['order_id']]);

        foreach ($itemsStmt->fetchAll() as $item) {
            if (empty($item['product_id']) || empty($item['size'])) {
                continue;
            }

            $restoreStmt = $pdo->prepare("
                UPDATE product_sizes
                SET stock_quantity = stock_quantity + ?
                WHERE product_id = ? AND size = ?
            ");
            $restoreStmt->execute([(int)$item['quantity'], (int)$item['product_id'], $item['size']]);
            syncProductStock((int)$item['product_id']);
        }

        $updateStmt = $pdo->prepare("
            UPDATE orders
            SET status = 'cancelled',
                admin_notes = CONCAT(COALESCE(admin_notes, ''), ?),
                stock_restored_at = NOW()
            WHERE order_id = ?
        ");
        $updateStmt->execute([
            "\nExpired automatically after unconfirmed WhatsApp reservation.",
            (int)$order['order_id'],
        ]);

        $historyStmt = $pdo->prepare("
            INSERT INTO order_status_history (order_id, old_status, new_status, note)
            VALUES (?, 'pending_whatsapp', 'cancelled', ?)
        ");
        $historyStmt->execute([
            (int)$order['order_id'],
            'Expired automatically after unconfirmed WhatsApp reservation.',
        ]);

        $pdo->commit();
        $expired++;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        fwrite(STDERR, "Failed to expire order {$order['order_number']}: {$exception->getMessage()}\n");
    }
}

echo "Expired {$expired} pending WhatsApp orders older than {$cutoff}.\n";
