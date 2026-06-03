<?php
require_once 'auth.php';
requireAdmin('catalog.manage');

$admin = getAdminUser();

$csrfToken = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    if (verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $deleteId = (int)$_POST['delete_product'];
        try {
            $stmt = $pdo->prepare("UPDATE products SET deleted_at = NOW() WHERE product_id = ?");
            $stmt->execute([$deleteId]);
            logAdminActivity('delete_product', 'product', $deleteId, 'Product soft deleted.');
            header('Location: products.php?deleted=1');
            exit;
        } catch (PDOException $e) {
            error_log('Product delete failed: ' . $e->getMessage());
            $error = 'Failed to delete product.';
        }
    } else {
        $error = "Invalid security token. Please try again.";
    }
}

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$categoryFilter = isset($_GET['category']) ? (int)$_GET['category'] : 0;

// Build WHERE clause and parameters
$where = "WHERE p.deleted_at IS NULL";
$params = [];

if (!empty($search)) {
    $where .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($categoryFilter > 0) {
    $where .= " AND p.category_id = ?";
    $params[] = $categoryFilter;
}

try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p $where");
    $countStmt->execute($params);
    $totalProducts = $countStmt->fetchColumn();
    $totalPages = ceil($totalProducts / $perPage);

    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.category_id 
            $where 
            ORDER BY p.created_at DESC 
            LIMIT $perPage OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
    $sizeSummaries = [];

    if (!empty($products)) {
        $productIds = array_column($products, 'product_id');
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $sizesStmt = $pdo->prepare("
            SELECT product_id, size, stock_quantity
            FROM product_sizes
            WHERE product_id IN ($placeholders)
            ORDER BY product_id, size_id
        ");
        $sizesStmt->execute($productIds);

        foreach ($sizesStmt->fetchAll() as $sizeRow) {
            $sizeSummaries[$sizeRow['product_id']][] = $sizeRow;
        }
    }

    // Active categories for filter dropdown
    $categoriesStmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC");
    $categories = $categoriesStmt->fetchAll();
} catch (PDOException $e) {
    error_log('Product list load failed: ' . $e->getMessage());
    $error = 'Failed to load products.';
    $products = [];
    $categories = [];
    $sizeSummaries = [];
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Manage Products</title>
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
            flex-wrap: wrap;
            gap: 15px;
        }
        .search-box {
            display: flex;
            gap: 10px;
            flex: 1;
            min-width: 300px;
        }
        .search-box input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .search-box select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .search-box button {
            padding: 10px 20px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn {
            padding: 10px 20px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn:hover {
            background: #229954;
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
        .product-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 4px;
        }
        .badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-active {
            background: #d4edda;
            color: #155724;
        }
        .badge-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        .actions {
            display: flex;
            gap: 10px;
        }
        .actions a {
            color: #3498db;
            text-decoration: none;
        }
        .actions a:hover {
            text-decoration: underline;
        }
        .actions a.delete {
            color: #e74c3c;
        }
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
        }
        .pagination a {
            padding: 8px 12px;
            background: white;
            border-radius: 4px;
            text-decoration: none;
            color: #2c3e50;
        }
        .pagination a:hover {
            background: #3498db;
            color: white;
        }
        .pagination .active {
            background: #2c3e50;
            color: white;
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .empty {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
    </style>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(assetUrl('/admin/assets/admin.css')); ?>">
</head>
<body class="admin-shell">
    <div class="header">
        <div class="admin-brand">
            <span>Arpan Atelier</span>
            <h1>Products</h1>
        </div>
        <div class="admin-user">
            <a href="../index.php" target="_blank" rel="noopener">View Store</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <nav class="nav">
        <a href="index.php">Dashboard</a>
        <a href="products.php" class="active">Products</a>
        <a href="categories.php">Categories</a>
        <a href="orders.php">Orders</a>
        <a href="customers.php">Customers</a>
        <a href="contact-messages.php">Messages</a>
    </nav>

    <div class="container">
        <div class="admin-page-head">
            <div>
                <span class="admin-kicker">Catalog</span>
                <h2>Manage Products</h2>
                <p>Search, edit, and keep your visible collection in shape.</p>
            </div>
            <a href="product-add.php" class="btn">+ Add Product</a>
        </div>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="success">Product deleted successfully</div>
        <?php endif; ?>

        <?php if (isset($_GET['saved'])): ?>
            <div class="success">Product saved successfully</div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="toolbar">
            <form method="GET" class="search-box">
                <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                <select name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['category_id']; ?>" <?php echo $categoryFilter == $cat['category_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Search</button>
            </form>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="8" class="empty">
                                No products found. <a href="product-add.php">Add your first product</a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><?php echo $product['product_id']; ?></td>
                                <td>
                                    <?php if ($product['image']): ?>
                                        <img src="../uploads/products/<?php echo htmlspecialchars($product['image']); ?>" alt="" class="product-image">
                                    <?php else: ?>
                                        <div style="width:60px;height:60px;background:#ddd;border-radius:4px"></div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo htmlspecialchars($product['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                                <td>Rs <?php echo number_format($product['price'], 2); ?></td>
                                <td>
                                    <?php
                                        $isLowStock = (int)$product['stock_quantity'] <= (int)($product['low_stock_threshold'] ?? 5);
                                        $productSizes = $sizeSummaries[$product['product_id']] ?? [];
                                    ?>
                                    <div class="inventory-stack">
                                        <span class="inventory-total <?php echo $isLowStock ? 'low' : ''; ?>">
                                            <?php echo number_format($product['stock_quantity']); ?> total
                                        </span>
                                        <?php if (!empty($productSizes)): ?>
                                            <div class="size-chip-list">
                                                <?php foreach ($productSizes as $sizeRow): ?>
                                                    <?php $sizeIsLow = (int)$sizeRow['stock_quantity'] <= (int)($product['low_stock_threshold'] ?? 5); ?>
                                                    <span class="size-chip <?php echo $sizeIsLow ? 'low' : ''; ?>">
                                                        <?php echo htmlspecialchars($sizeRow['size']); ?>:
                                                        <?php echo number_format($sizeRow['stock_quantity']); ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="status-stack">
                                        <span class="badge <?php echo $product['is_active'] ? 'badge-active' : 'badge-inactive'; ?>">
                                            <?php echo $product['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                        <?php if (!empty($product['is_featured'])): ?>
                                            <span class="badge badge-featured">Featured</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="actions">
                                    <a href="product-edit.php?id=<?php echo $product['product_id']; ?>">Edit</a>
                                    <form method="POST" style="display:inline" data-confirm="Delete this product?">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                        <input type="hidden" name="delete_product" value="<?php echo (int)$product['product_id']; ?>">
                                        <button type="submit" class="delete link-button">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $categoryFilter; ?>">← Previous</a>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $categoryFilter; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $categoryFilter; ?>">Next →</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
<script src="<?php echo htmlspecialchars(assetUrl('/admin/assets/admin.js')); ?>"></script>
</body>
</html>
