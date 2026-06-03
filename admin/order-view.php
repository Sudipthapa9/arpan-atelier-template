<?php
require_once 'auth.php';
require_once __DIR__ . '/order-service.php';
requireAdmin('orders.manage');

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($orderId <= 0) {
    header('Location: orders.php');
    exit;
}

$statuses = ['pending_whatsapp', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
$paymentStatuses = ['pending', 'paid', 'failed', 'refunded'];
$csrfToken = generateCSRFToken();
$error = '';

$hasPaymentStatus = adminColumnExists($pdo, 'orders', 'payment_status');
$hasStockRestoredAt = adminColumnExists($pdo, 'orders', 'stock_restored_at');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token';
    } else {
        $status = $_POST['status'] ?? '';
        $paymentStatus = $hasPaymentStatus ? ($_POST['payment_status'] ?? '') : 'pending';
        $adminNotes = trim($_POST['admin_notes'] ?? '');

        if (!in_array($status, $statuses, true) || ($hasPaymentStatus && !in_array($paymentStatus, $paymentStatuses, true))) {
            $error = 'Invalid order status';
        } else {
            try {
                updateOrderStatus($pdo, $orderId, $status, $paymentStatus, $adminNotes, $_SESSION['admin_id'] ?? null);
                logAdminActivity('update_order', 'order', $orderId, 'Order status updated to ' . $status . '.');
                header('Location: order-view.php?id=' . $orderId . '&saved=1');
                exit;
            } catch (Exception $e) {
                error_log('Order update failed: ' . $e->getMessage());
                $error = 'Failed to update order. Please try again.';
            }
        }
    }
}

try {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        header('Location: orders.php');
        exit;
    }

    if (!isset($order['payment_status'])) {
        $order['payment_status'] = 'pending';
    }

    $itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY item_id");
    $itemsStmt->execute([$orderId]);
    $items = $itemsStmt->fetchAll();

    $historyStmt = $pdo->prepare("
        SELECT h.*, a.username
        FROM order_status_history h
        LEFT JOIN admins a ON h.admin_id = a.admin_id
        WHERE h.order_id = ?
        ORDER BY h.created_at DESC
        LIMIT 20
    ");
    $historyStmt->execute([$orderId]);
    $statusHistory = $historyStmt->fetchAll();
} catch (PDOException $e) {
    http_response_code(500);
    exit('Failed to load order.');
}

function badgeClass($status) {
    return match ($status) {
        'confirmed', 'processing', 'shipped', 'paid' => 'badge-success',
        'delivered' => 'badge-info',
        'cancelled', 'failed', 'refunded' => 'badge-danger',
        default => 'badge-warning',
    };
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order <?php echo htmlspecialchars($order['order_number']); ?></title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(assetUrl('/admin/assets/admin.css')); ?>">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f6f8; color: #1f2933; }
        .header { background: #111827; color: white; padding: 18px 30px; display: flex; justify-content: space-between; align-items: center; }
        .nav { background: #1f2937; padding: 10px 30px; display: flex; gap: 12px; flex-wrap: wrap; }
        .nav a { color: #d1d5db; text-decoration: none; padding: 8px 14px; border-radius: 4px; font-size: 14px; }
        .nav a:hover, .nav a.active { background: #374151; color: white; }
        .container { max-width: 1200px; margin: 0 auto; padding: 30px; }
        .page-head { display: flex; justify-content: space-between; gap: 16px; align-items: flex-start; margin-bottom: 22px; }
        .muted { color: #6b7280; font-size: 14px; margin-top: 6px; }
        .grid { display: grid; grid-template-columns: minmax(0, 2fr) minmax(320px, 1fr); gap: 22px; }
        .card { background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 22px; box-shadow: 0 1px 3px rgba(15,23,42,.06); }
        .card h2 { font-size: 18px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 12px; text-transform: uppercase; letter-spacing: .06em; color: #6b7280; padding: 12px; border-bottom: 1px solid #e5e7eb; }
        td { padding: 14px 12px; border-bottom: 1px solid #f0f2f5; vertical-align: top; }
        .summary-row { display: flex; justify-content: space-between; padding: 8px 0; color: #4b5563; }
        .summary-row.total { color: #111827; font-weight: 700; font-size: 18px; border-top: 1px solid #e5e7eb; margin-top: 8px; padding-top: 16px; }
        .badge { display: inline-flex; padding: 5px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; text-transform: capitalize; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-info { background: #dbeafe; color: #1e40af; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
        label { display: block; margin-bottom: 7px; font-weight: 700; font-size: 13px; color: #374151; }
        select, textarea { width: 100%; padding: 11px; border: 1px solid #d1d5db; border-radius: 6px; font: inherit; }
        textarea { min-height: 110px; resize: vertical; }
        .form-group { margin-bottom: 16px; }
        .btn { display: inline-flex; align-items: center; justify-content: center; border: 0; border-radius: 6px; padding: 11px 16px; cursor: pointer; text-decoration: none; font-weight: 700; }
        .btn-primary { background: #111827; color: white; }
        .btn-secondary { background: #e5e7eb; color: #111827; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 20px; }
        .success { background: #dcfce7; color: #166534; padding: 12px 14px; border-radius: 6px; margin-bottom: 18px; }
        .error { background: #fee2e2; color: #991b1b; padding: 12px 14px; border-radius: 6px; margin-bottom: 18px; }
        @media (max-width: 860px) { .grid { grid-template-columns: 1fr; } .page-head { flex-direction: column; } }
    </style>
</head>
<body class="admin-shell">
    <div class="header">
        <div>
            <h1>Order <?php echo htmlspecialchars($order['order_number']); ?></h1>
            <p class="muted"><?php echo date('M d, Y H:i', strtotime($order['order_date'])); ?></p>
        </div>
        <a href="logout.php" style="color:white;text-decoration:none">Logout</a>
    </div>

    <nav class="nav">
        <a href="index.php">Dashboard</a>
        <a href="products.php">Products</a>
        <a href="categories.php">Categories</a>
        <a href="orders.php" class="active">Orders</a>
        <a href="customers.php">Customers</a>
        <a href="contact-messages.php">Messages</a>
    </nav>

    <div class="container">
        <div class="page-head">
            <div>
                <a href="orders.php" class="btn btn-secondary">Back to Orders</a>
            </div>
            <div>
                <span class="badge <?php echo badgeClass($order['status']); ?>"><?php echo htmlspecialchars(str_replace('_', ' ', $order['status'])); ?></span>
                <span class="badge <?php echo badgeClass($order['payment_status']); ?>"><?php echo htmlspecialchars($order['payment_status']); ?></span>
            </div>
        </div>

        <?php if (isset($_GET['saved'])): ?>
            <div class="success">Order updated successfully</div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="grid">
            <div class="card">
                <h2>Items</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Size</th>
                            <th>Qty</th>
                            <th>Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($item['product_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($item['size'] ?? '-'); ?></td>
                                <td><?php echo (int)$item['quantity']; ?></td>
                                <td>Rs <?php echo number_format((float)$item['product_price'], 2); ?></td>
                                <td>Rs <?php echo number_format((float)$item['subtotal'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div>
                <div class="card" style="margin-bottom:22px">
                    <h2>Customer</h2>
                    <p><strong><?php echo htmlspecialchars($order['customer_name']); ?></strong></p>
                    <p class="muted"><?php echo htmlspecialchars($order['customer_phone']); ?></p>
                    <?php if (!empty($order['customer_email'])): ?>
                        <p class="muted"><?php echo htmlspecialchars($order['customer_email']); ?></p>
                    <?php endif; ?>
                    <p style="margin-top:14px"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                    <?php if (!empty($order['customer_notes'])): ?>
                        <p class="muted" style="margin-top:14px"><strong>Customer notes:</strong><br><?php echo nl2br(htmlspecialchars($order['customer_notes'])); ?></p>
                    <?php endif; ?>
                </div>

                <div class="card" style="margin-bottom:22px">
                    <h2>Total</h2>
                    <div class="summary-row"><span>Subtotal</span><span>Rs <?php echo number_format((float)$order['subtotal'], 2); ?></span></div>
                    <div class="summary-row"><span>Tax</span><span>Rs <?php echo number_format((float)$order['tax'], 2); ?></span></div>
                    <div class="summary-row"><span>Shipping</span><span>Rs <?php echo number_format((float)$order['shipping_cost'], 2); ?></span></div>
                    <div class="summary-row total"><span>Total</span><span>Rs <?php echo number_format((float)$order['total_amount'], 2); ?></span></div>
                </div>

                <div class="card" style="margin-bottom:22px">
                    <h2>Status History</h2>
                    <?php if (empty($statusHistory)): ?>
                        <p class="muted">No status changes recorded yet.</p>
                    <?php else: ?>
                        <?php foreach ($statusHistory as $history): ?>
                            <div class="summary-row" style="display:block">
                                <strong><?php echo htmlspecialchars(str_replace('_', ' ', $history['new_status'])); ?></strong>
                                <p class="muted">
                                    <?php echo htmlspecialchars($history['username'] ?? 'System'); ?> |
                                    <?php echo date('M d, Y H:i', strtotime($history['created_at'])); ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h2>Manage Order</h2>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

                        <div class="form-group">
                            <label>Order Status</label>
                            <select name="status">
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?php echo $status; ?>" <?php echo $order['status'] === $status ? 'selected' : ''; ?>>
                                        <?php echo ucwords(str_replace('_', ' ', $status)); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Payment Status</label>
                            <select name="payment_status">
                                <?php foreach ($paymentStatuses as $status): ?>
                                    <option value="<?php echo $status; ?>" <?php echo $order['payment_status'] === $status ? 'selected' : ''; ?>>
                                        <?php echo ucfirst($status); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Admin Notes</label>
                            <textarea name="admin_notes"><?php echo htmlspecialchars($order['admin_notes'] ?? ''); ?></textarea>
                        </div>

                        <div class="actions">
                            <button class="btn btn-primary" type="submit">Save Changes</button>
                            <a class="btn btn-secondary" href="https://wa.me/<?php echo preg_replace('/\D+/', '', $order['customer_phone']); ?>" target="_blank" rel="noopener">Open WhatsApp</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
