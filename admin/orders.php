<?php
require_once 'auth.php';
requireAdmin('orders.manage');

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Status filter
$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : '';
$customerFilter = isset($_GET['customer']) ? trim($_GET['customer']) : '';

// Build query
$where = "WHERE 1=1";
$params = [];

if (!empty($statusFilter)) {
    $where .= " AND status = ?";
    $params[] = $statusFilter;
}

if (!empty($customerFilter)) {
    $where .= " AND customer_phone = ?";
    $params[] = $customerFilter;
}

// Fetch orders
try {
    // Total count for pagination
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM orders $where");
    $countStmt->execute($params);
    $totalOrders = $countStmt->fetchColumn();
    $totalPages = ceil($totalOrders / $perPage);

    // Orders for current page
    $stmt = $pdo->prepare("SELECT * FROM orders $where ORDER BY order_date DESC LIMIT $perPage OFFSET $offset");
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Order list load failed: ' . $e->getMessage());
    $error = 'Failed to load orders.';
    $orders = [];
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Orders</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }
        .header {
            background: #2c3e50;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .nav {
            background: #34495e;
            padding: 10px 30px;
            display: flex;
            gap: 20px;
        }
        .nav a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 4px;
        }
        .nav a:hover,
        .nav a.active {
            background: #2c3e50;
        }
        .container {
            padding: 30px;
            max-width: 1400px;
            margin: 0 auto;
        }
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            gap: 15px;
            flex-wrap: wrap;
        }
        select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .table-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #34495e;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        tr:hover {
            background: #f9f9f9;
        }
        .badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }
        .badge-confirmed {
            background: #d4edda;
            color: #155724;
        }
        .badge-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        .badge-delivered {
            background: #d1ecf1;
            color: #0c5460;
        }
        .actions a {
            color: #3498db;
            text-decoration: none;
        }
        .actions a:hover {
            text-decoration: underline;
        }
        .empty {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        .clear-filter {
            color: #3498db;
            text-decoration: none;
            font-size: 14px;
        }
    </style>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(assetUrl('/admin/assets/admin.css')); ?>">
</head>
<body class="admin-shell">
    <div class="header">
        <div class="admin-brand">
            <span>Arpan Atelier</span>
            <h1>Orders</h1>
        </div>
        <div class="admin-user">
            <a href="../index.php" target="_blank" rel="noopener">View Store</a>
            <a href="logout.php">Logout</a>
        </div>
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
        <div class="admin-page-head">
            <div>
                <span class="admin-kicker">Fulfillment</span>
                <h2>Orders</h2>
                <p>Review WhatsApp orders and open each order for status updates.</p>
                <?php if ($customerFilter): ?>
                    <p class="muted">Filtered by customer phone: <?php echo htmlspecialchars($customerFilter); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="toolbar">
            <form method="GET">
                <?php if ($customerFilter): ?>
                    <input type="hidden" name="customer" value="<?php echo htmlspecialchars($customerFilter); ?>">
                <?php endif; ?>
                <select name="status" data-autosubmit>
                    <option value="">All Statuses</option>
                    <option value="pending_whatsapp" <?php echo $statusFilter == 'pending_whatsapp' ? 'selected' : ''; ?>>Pending WhatsApp</option>
                    <option value="confirmed" <?php echo $statusFilter == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                    <option value="processing" <?php echo $statusFilter == 'processing' ? 'selected' : ''; ?>>Processing</option>
                    <option value="shipped" <?php echo $statusFilter == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                    <option value="delivered" <?php echo $statusFilter == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                    <option value="cancelled" <?php echo $statusFilter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </form>
            <?php if ($customerFilter || $statusFilter): ?>
                <a class="clear-filter" href="orders.php">Clear filters</a>
            <?php endif; ?>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="7" class="empty">No orders found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($order['customer_phone']); ?></td>
                                <td>Rs <?php echo number_format($order['total_amount'], 2); ?></td>
                                <td>
                                    <?php
                                    // Determine badge class based on status
                                    $badgeClass = match ($order['status']) {
                                        'confirmed', 'processing', 'shipped' => 'confirmed',
                                        'delivered' => 'delivered',
                                        'cancelled' => 'cancelled',
                                        default => 'pending'
                                    };
                                    ?>
                                    <span class="badge badge-<?php echo $badgeClass; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y H:i', strtotime($order['order_date'])); ?></td>
                                <td class="actions">
                                    <a href="order-view.php?id=<?php echo $order['order_id']; ?>">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
