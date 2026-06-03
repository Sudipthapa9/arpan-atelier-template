<?php
require_once 'auth.php';
requireAdmin('customers.view');

$csrfToken = generateCSRFToken();
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;
$search = trim($_GET['search'] ?? '');
$canManageCustomers = adminHasPermission('customers.manage');

$where = "WHERE 1=1";
$params = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['redact_customer'])) {
    if (!$canManageCustomers) {
        denyAdminAccess();
    }

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $customerId = (int)$_POST['redact_customer'];

        try {
            redactCustomerData($pdo, $customerId);
            logAdminActivity('redact_customer', 'customer', $customerId, 'Customer personal data redacted.');
            header('Location: customers.php?redacted=1');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Customer redaction failed: ' . $e->getMessage());
            $error = 'Failed to redact customer data.';
        }
    }
}

if ($search !== '') {
    $where .= " AND (c.full_name LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

try {
    $hasCustomerAddress = adminColumnExists($pdo, 'customers', 'address');
    $addressSelect = $hasCustomerAddress ? 'c.address' : 'NULL AS address';
    $addressGroupBy = $hasCustomerAddress ? ', c.address' : '';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM customers c $where");
    $countStmt->execute($params);
    $totalCustomers = (int)$countStmt->fetchColumn();
    $totalPages = (int)ceil($totalCustomers / $perPage);

    $stmt = $pdo->prepare("
        SELECT
            c.customer_id,
            c.full_name,
            c.email,
            c.phone,
            $addressSelect,
            c.anonymized_at,
            c.created_at,
            COUNT(o.order_id) AS order_count,
            COALESCE(SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE 0 END), 0) AS total_spent,
            MAX(o.order_date) AS last_order_date
        FROM customers c
        LEFT JOIN orders o ON c.customer_id = o.customer_id
        $where
        GROUP BY c.customer_id, c.full_name, c.email, c.phone, c.anonymized_at $addressGroupBy, c.created_at
        ORDER BY last_order_date DESC, c.created_at DESC
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);
    $customers = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Customer load failed: ' . $e->getMessage());
    $error = 'Failed to load customers.';
    $customers = [];
    $totalPages = 0;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Customers</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .header { background: #2c3e50; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .nav { background: #34495e; padding: 10px 30px; display: flex; gap: 20px; }
        .nav a { color: white; text-decoration: none; padding: 8px 16px; border-radius: 4px; }
        .nav a:hover, .nav a.active { background: #2c3e50; }
        .container { padding: 30px; max-width: 1400px; margin: 0 auto; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; gap: 15px; flex-wrap: wrap; }
        .search-box { display: flex; gap: 10px; flex: 1; min-width: 280px; }
        .search-box input { flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        .search-box button { padding: 10px 20px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .table-container { background: white; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #34495e; color: white; padding: 15px; text-align: left; font-weight: 600; }
        td { padding: 15px; border-bottom: 1px solid #eee; vertical-align: top; }
        tr:hover { background: #f9f9f9; }
        .empty { text-align: center; padding: 60px 20px; color: #999; }
        .muted-small { color: #777; font-size: 13px; margin-top: 4px; }
        .actions a { color: #3498db; text-decoration: none; }
        .actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .pagination { display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 20px; }
        .pagination a { padding: 8px 12px; background: white; border-radius: 4px; text-decoration: none; color: #2c3e50; }
        .pagination .active { background: #2c3e50; color: white; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
    </style>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(assetUrl('/admin/assets/admin.css')); ?>">
</head>
<body class="admin-shell">
    <div class="header">
        <div class="admin-brand">
            <span>Arpan Atelier</span>
            <h1>Customers</h1>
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
        <a href="orders.php">Orders</a>
        <a href="customers.php" class="active">Customers</a>
        <a href="contact-messages.php">Messages</a>
    </nav>

    <div class="container">
        <div class="admin-page-head">
            <div>
                <span class="admin-kicker">Customers</span>
                <h2>Customer Directory</h2>
                <p>See who has ordered, how often, and how to contact them.</p>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['redacted'])): ?>
            <div class="success">Customer personal data redacted.</div>
        <?php endif; ?>

        <div class="toolbar">
            <form method="GET" class="search-box">
                <input type="text" name="search" placeholder="Search by name, email, or phone..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit">Search</button>
            </form>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Contact</th>
                        <th>Orders</th>
                        <th>Total Spent</th>
                        <th>Last Order</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                        <tr>
                            <td colspan="6" class="empty">No customers found yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($customer['full_name']); ?></strong>
                                    <?php if (!empty($customer['anonymized_at'])): ?>
                                        <div class="muted-small">Redacted <?php echo htmlspecialchars(date('M d, Y', strtotime($customer['anonymized_at']))); ?></div>
                                    <?php elseif ($canManageCustomers && !empty($customer['address'])): ?>
                                        <div class="muted-small"><?php echo htmlspecialchars($customer['address']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($canManageCustomers ? $customer['phone'] : maskPhone($customer['phone'])); ?>
                                    <?php if (!empty($customer['email'])): ?>
                                        <div class="muted-small"><?php echo htmlspecialchars($canManageCustomers ? $customer['email'] : maskEmail($customer['email'])); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo number_format($customer['order_count']); ?></td>
                                <td>Rs <?php echo number_format($customer['total_spent'], 2); ?></td>
                                <td>
                                    <?php echo $customer['last_order_date'] ? date('M d, Y H:i', strtotime($customer['last_order_date'])) : 'No orders'; ?>
                                </td>
                                <td class="actions">
                                    <?php if ($canManageCustomers && empty($customer['anonymized_at'])): ?>
                                        <a href="orders.php?customer=<?php echo urlencode($customer['phone']); ?>">Orders</a>
                                        <a href="https://wa.me/<?php echo preg_replace('/\D+/', '', $customer['phone']); ?>" target="_blank" rel="noopener">WhatsApp</a>
                                        <form method="POST" data-confirm="Redact this customer's personal data? This keeps order totals but removes contact details.">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                            <input type="hidden" name="redact_customer" value="<?php echo (int)$customer['customer_id']; ?>">
                                            <button type="submit" class="link-button">Redact</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="muted-small">Limited view</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" class="<?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
    <script src="<?php echo htmlspecialchars(assetUrl('/admin/assets/admin.js')); ?>"></script>
</body>
</html>
