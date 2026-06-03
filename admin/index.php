<?php
require_once 'auth.php';
requireAdmin('dashboard.view');
$admin = getAdminUser();

try {
    $statsQuery = $pdo->query("
        SELECT 
            (SELECT COUNT(*) FROM products WHERE deleted_at IS NULL) as total_products,
            (SELECT COUNT(*) FROM orders) as total_orders,
            (SELECT COUNT(*) FROM customers) as total_customers,
            (SELECT COUNT(*) FROM orders WHERE status='pending_whatsapp') as pending_orders,
            (SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status!='cancelled') as total_revenue
    ");
    $stats = $statsQuery->fetch();

    $recentOrders = $pdo->query("
        SELECT order_id, order_number, customer_name, total_amount, status, order_date
        FROM orders
        ORDER BY order_date DESC
        LIMIT 5
    ")->fetchAll();

    $lowStock = $pdo->query("
        SELECT p.product_id, p.name, ps.size, ps.stock_quantity, p.low_stock_threshold
        FROM products p
        INNER JOIN product_sizes ps ON p.product_id = ps.product_id
        WHERE p.deleted_at IS NULL
          AND p.is_active = 1
          AND ps.stock_quantity <= p.low_stock_threshold
        ORDER BY ps.stock_quantity ASC, p.name ASC
        LIMIT 6
    ")->fetchAll();
} catch (PDOException $e) {
    $stats = [
        'total_products' => 0,
        'total_orders' => 0,
        'total_customers' => 0,
        'pending_orders' => 0,
        'total_revenue' => 0
    ];
    $recentOrders = [];
    $lowStock = [];
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial;
            background: #f5f5f5;
        }

        .header {
            background: #2c3e50;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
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
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .stat-card .value {
            font-size: 32px;
            font-weight: bold;
            color: #2c3e50;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: minmax(0, 2fr) minmax(320px, 1fr);
            gap: 22px;
            margin-top: 24px;
        }

        .panel {
            padding: 24px;
        }

        .panel h3 {
            margin-bottom: 18px;
            color: #111;
        }

        .activity-list {
            display: grid;
            gap: 12px;
        }

        .activity-item {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 0;
            border-bottom: 1px solid #eee;
        }

        .activity-item:last-child {
            border-bottom: 0;
        }

        .activity-item a {
            color: #111;
            font-weight: 700;
            text-decoration: none;
        }

        .activity-meta {
            color: #666;
            font-size: 13px;
            margin-top: 4px;
        }

        .status-pill {
            align-self: flex-start;
            white-space: nowrap;
            border-radius: 999px;
            background: #fff3cd;
            color: #856404;
            font-size: 12px;
            font-weight: 700;
            padding: 5px 10px;
            text-transform: capitalize;
        }

        .stock-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 0;
            border-bottom: 1px solid #eee;
        }

        .stock-row:last-child {
            border-bottom: 0;
        }

        .stock-count {
            font-weight: 700;
            color: #a43b36;
        }

        @media (max-width: 900px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(assetUrl('/admin/assets/admin.css')); ?>">
</head>

<body class="admin-shell">

<div class="header">
    <div class="admin-brand">
        <span>Arpan Atelier</span>
        <h1>Dashboard</h1>
    </div>
    <div>
        <span>Welcome, <?php echo htmlspecialchars($admin['username']); ?></span> |
        <a href="logout.php" style="color:white">Logout</a>
    </div>
</div>

<nav class="nav">
    <a href="index.php" class="active">Dashboard</a>
    <a href="products.php">Products</a>
    <a href="categories.php">Categories</a>
    <a href="orders.php">Orders</a>
    <a href="customers.php">Customers</a>
    <a href="contact-messages.php">Messages</a>
</nav>

<div class="container">
    <div class="admin-page-head">
        <div>
            <span class="admin-kicker">Store Control</span>
            <h2>Overview</h2>
            <p>Track products, WhatsApp orders, and revenue at a glance.</p>
        </div>
    </div>

    <div class="stats">
        <div class="stat-card">
            <h3>Total Products</h3>
            <div class="value">
                <?php echo number_format($stats['total_products']); ?>
            </div>
        </div>

        <div class="stat-card">
            <h3>Total Orders</h3>
            <div class="value">
                <?php echo number_format($stats['total_orders']); ?>
            </div>
        </div>

        <div class="stat-card">
            <h3>Pending Orders</h3>
            <div class="value">
                <?php echo number_format($stats['pending_orders']); ?>
            </div>
        </div>

        <div class="stat-card">
            <h3>Customers</h3>
            <div class="value">
                <?php echo number_format($stats['total_customers']); ?>
            </div>
        </div>

        <div class="stat-card">
            <h3>Total Revenue</h3>
            <div class="value">
                Rs <?php echo number_format($stats['total_revenue'], 2); ?>
            </div>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="admin-card panel">
            <h3>Recent Orders</h3>
            <?php if (empty($recentOrders)): ?>
                <p class="muted">No orders yet.</p>
            <?php else: ?>
                <div class="activity-list">
                    <?php foreach ($recentOrders as $order): ?>
                        <div class="activity-item">
                            <div>
                                <a href="order-view.php?id=<?php echo $order['order_id']; ?>">
                                    <?php echo htmlspecialchars($order['order_number']); ?>
                                </a>
                                <div class="activity-meta">
                                    <?php echo htmlspecialchars($order['customer_name']); ?> &middot;
                                    Rs <?php echo number_format($order['total_amount'], 2); ?> &middot;
                                    <?php echo date('M d, H:i', strtotime($order['order_date'])); ?>
                                </div>
                            </div>
                            <span class="status-pill"><?php echo htmlspecialchars(str_replace('_', ' ', $order['status'])); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="admin-card panel">
            <h3>Low Stock</h3>
            <?php if (empty($lowStock)): ?>
                <p class="muted">Inventory looks healthy.</p>
            <?php else: ?>
                <?php foreach ($lowStock as $item): ?>
                    <div class="stock-row">
                        <div>
                            <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                            <div class="activity-meta">Size <?php echo htmlspecialchars($item['size']); ?></div>
                        </div>
                        <span class="stock-count"><?php echo number_format($item['stock_quantity']); ?> left</span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
