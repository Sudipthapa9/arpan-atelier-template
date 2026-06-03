<?php

function updateOrderStatus(
    PDO $pdo,
    int $orderId,
    string $status,
    ?string $paymentStatus,
    string $adminNotes,
    ?int $adminId = null
): void {
    $statuses = ['pending_whatsapp', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
    $paymentStatuses = ['pending', 'paid', 'failed', 'refunded'];
    $hasPaymentStatus = adminColumnExists($pdo, 'orders', 'payment_status');
    $hasStockRestoredAt = adminColumnExists($pdo, 'orders', 'stock_restored_at');

    if (!in_array($status, $statuses, true)) {
        throw new InvalidArgumentException('Invalid order status.');
    }

    $paymentStatus = $hasPaymentStatus ? (string)$paymentStatus : 'pending';
    if ($hasPaymentStatus && !in_array($paymentStatus, $paymentStatuses, true)) {
        throw new InvalidArgumentException('Invalid payment status.');
    }

    $pdo->beginTransaction();

    try {
        $currentSelectParts = ['status'];
        if ($hasPaymentStatus) {
            $currentSelectParts[] = 'payment_status';
        }
        if ($hasStockRestoredAt) {
            $currentSelectParts[] = 'stock_restored_at';
        }

        $currentSelect = implode(', ', $currentSelectParts);
        $currentStmt = $pdo->prepare("SELECT {$currentSelect} FROM orders WHERE order_id = ? FOR UPDATE");
        $currentStmt->execute([$orderId]);
        $currentOrderState = $currentStmt->fetch();
        if (!$currentOrderState) {
            throw new RuntimeException('Order not found.');
        }

        $currentStatus = $currentOrderState['status'] ?? null;
        $currentPaymentStatus = $currentOrderState['payment_status'] ?? null;
        $stockRestoredAt = $currentOrderState['stock_restored_at'] ?? null;

        $itemsStmt = $pdo->prepare("SELECT product_id, size, quantity FROM order_items WHERE order_id = ?");
        $itemsStmt->execute([$orderId]);
        $orderItems = $itemsStmt->fetchAll();

        if ($currentStatus !== 'cancelled' && $status === 'cancelled' && $stockRestoredAt === null) {
            foreach ($orderItems as $item) {
                restoreOrderItemStock($pdo, $item);
            }
            $stockRestoredAt = date('Y-m-d H:i:s');
        }

        if ($currentStatus === 'cancelled' && $status !== 'cancelled' && $stockRestoredAt !== null) {
            foreach ($orderItems as $item) {
                reserveOrderItemStock($pdo, $item);
            }
            $stockRestoredAt = null;
        }

        if ($hasPaymentStatus && $hasStockRestoredAt) {
            $stmt = $pdo->prepare("
                UPDATE orders
                SET status = ?, payment_status = ?, admin_notes = ?, stock_restored_at = ?
                WHERE order_id = ?
            ");
            $stmt->execute([$status, $paymentStatus, $adminNotes, $stockRestoredAt, $orderId]);
        } elseif ($hasPaymentStatus) {
            $stmt = $pdo->prepare("
                UPDATE orders
                SET status = ?, payment_status = ?, admin_notes = ?
                WHERE order_id = ?
            ");
            $stmt->execute([$status, $paymentStatus, $adminNotes, $orderId]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE orders
                SET status = ?, admin_notes = ?
                WHERE order_id = ?
            ");
            $stmt->execute([$status, $adminNotes, $orderId]);
        }

        if ($currentStatus !== $status || ($hasPaymentStatus && $currentPaymentStatus !== $paymentStatus)) {
            $historyStmt = $pdo->prepare("
                INSERT INTO order_status_history (
                    order_id, admin_id, old_status, new_status,
                    old_payment_status, new_payment_status, note
                ) VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $historyStmt->execute([
                $orderId,
                $adminId,
                $currentStatus,
                $status,
                $currentPaymentStatus,
                $hasPaymentStatus ? $paymentStatus : null,
                $adminNotes !== '' ? $adminNotes : null
            ]);
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function restoreOrderItemStock(PDO $pdo, array $item): void {
    if (empty($item['product_id']) || empty($item['size'])) {
        return;
    }

    $restoreSizeStmt = $pdo->prepare("
        UPDATE product_sizes
        SET stock_quantity = stock_quantity + ?
        WHERE product_id = ? AND size = ?
    ");
    $restoreSizeStmt->execute([(int)$item['quantity'], (int)$item['product_id'], $item['size']]);

    syncProductStock((int)$item['product_id']);
}

function reserveOrderItemStock(PDO $pdo, array $item): void {
    if (empty($item['product_id']) || empty($item['size'])) {
        return;
    }

    $stockStmt = $pdo->prepare("
        SELECT stock_quantity
        FROM product_sizes
        WHERE product_id = ? AND size = ?
        FOR UPDATE
    ");
    $stockStmt->execute([(int)$item['product_id'], $item['size']]);
    $availableStock = $stockStmt->fetchColumn();

    if ($availableStock === false || (int)$availableStock < (int)$item['quantity']) {
        throw new RuntimeException('Not enough stock to reactivate this order.');
    }

    $reserveSizeStmt = $pdo->prepare("
        UPDATE product_sizes
        SET stock_quantity = stock_quantity - ?
        WHERE product_id = ? AND size = ?
    ");
    $reserveSizeStmt->execute([(int)$item['quantity'], (int)$item['product_id'], $item['size']]);

    syncProductStock((int)$item['product_id']);
}
