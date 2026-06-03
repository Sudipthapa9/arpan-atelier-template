<?php
require_once 'auth.php';
requireAdmin('catalog.manage');

$error = '';
$csrfToken = generateCSRFToken();
$sizeOptions = adminSizeOptions();

// Load active categories for dropdown
try {
    $categoriesStmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC");
    $categories = $categoriesStmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token';
    } else {
        // Get and sanitize input
        $name           = trim($_POST['name'] ?? '');
        $description    = trim($_POST['description'] ?? '');
        $price          = trim($_POST['price'] ?? '');
        $category_id    = (int)($_POST['category_id'] ?? 0);
        $sizeStocks     = parseSizeStockInput($_POST['size_stock'] ?? [], $_POST['stock_quantity'] ?? 0);
        $stock_quantity = array_sum($sizeStocks);
        $lowStockThreshold = max(1, (int)($_POST['low_stock_threshold'] ?? 5));
        $is_active      = isset($_POST['is_active']) ? 1 : 0;
        $is_featured    = isset($_POST['is_featured']) ? 1 : 0;

        // Validation
        if (empty($name)) {
            $error = 'Product name required';
        } elseif (empty($price) || !is_numeric($price) || $price < 0) {
            $error = 'Valid price required';
        } else {
            // Generate slug from name
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));

            // Handle image upload
            $imageMeta = null;
            if (isset($_FILES['image'])) {
                $imageMeta = saveProductImageUpload($_FILES['image'], $error);
            }

            // Save to database if no errors
            if (empty($error)) {
                try {
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE slug = ?");
                    $stmt->execute([$slug]);
                    if ($stmt->fetchColumn() > 0) {
                        $slug .= '-' . time();
                    }

                    $pdo->beginTransaction();

                    $stmt = $pdo->prepare("
                        INSERT INTO products
                            (name, slug, description, price, category_id, stock_quantity, low_stock_threshold, image, image_width, image_height, is_active, is_featured)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $name,
                        $slug,
                        $description,
                        $price,
                        $category_id > 0 ? $category_id : null,
                        $stock_quantity,
                        $lowStockThreshold,
                        $imageMeta['name'] ?? null,
                        $imageMeta['width'] ?? null,
                        $imageMeta['height'] ?? null,
                        $is_active,
                        $is_featured
                    ]);

                    $productId = (int)$pdo->lastInsertId();
                    $sizeStmt = $pdo->prepare("
                        INSERT INTO product_sizes (product_id, size, stock_quantity)
                        VALUES (?, ?, ?)
                    ");

                    foreach ($sizeStocks as $size => $stock) {
                        $sizeStmt->execute([$productId, $size, $stock]);
                    }

                    $pdo->commit();
                    logAdminActivity('create_product', 'product', $productId, 'Product created: ' . $name);

                    header('Location: products.php?saved=1');
                    exit;
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('Product save failed: ' . $e->getMessage());
                    $error = 'Save failed. Please try again.';
                    // Delete uploaded image if database insert fails
                    $uploadDir = __DIR__ . '/../uploads/products/';
                    if (!empty($imageMeta['name']) && file_exists($uploadDir . $imageMeta['name'])) {
                        @unlink($uploadDir . $imageMeta['name']);
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Add Product</title>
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
        .nav a:hover {
            background: #2c3e50;
        }
        .container {
            padding: 30px;
            max-width: 800px;
            margin: 0 auto;
        }
        .card {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }
        input[type="text"],
        input[type="number"],
        textarea,
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            font-family: Arial;
        }
        textarea {
            min-height: 120px;
            resize: vertical;
        }
        input[type="file"] {
            border: 1px solid #ddd;
            padding: 10px;
            border-radius: 4px;
            width: 100%;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .checkbox-group input[type="checkbox"] {
            width: auto;
        }
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background: #27ae60;
            color: white;
        }
        .btn-primary:hover {
            background: #229954;
        }
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .hint {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 5px;
        }
    </style>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(assetUrl('/admin/assets/admin.css')); ?>">
</head>
<body class="admin-shell">
    <div class="header">
        <div class="admin-brand">
            <span>Arpan Atelier</span>
            <h1>Add Product</h1>
        </div>
    </div>

    <nav class="nav">
        <a href="index.php">Dashboard</a>
        <a href="products.php">Products</a>
        <a href="categories.php">Categories</a>
        <a href="orders.php">Orders</a>
        <a href="customers.php">Customers</a>
        <a href="contact-messages.php">Messages</a>
    </nav>

    <div class="container">
        <div class="admin-page-head">
            <div>
                <span class="admin-kicker">Catalog</span>
                <h2>Add New Product</h2>
                <p>Create a product listing with image, price, category, and starting stock.</p>
            </div>
        </div>

        <div class="card">
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="admin-product-form">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

                <div class="admin-form-grid">
                    <div>
                        <div class="form-group">
                            <label>Product Name *</label>
                            <input type="text" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" placeholder="Example: Linen Wrap Shirt">
                        </div>

                        <div class="form-group">
                            <label>Category</label>
                            <select name="category_id">
                                <option value="">Uncategorized</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['category_id']; ?>" <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $cat['category_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" placeholder="Describe the material, fit, and styling notes."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="admin-form-side">
                        <div class="form-group">
                            <label>Product Image</label>
                            <label class="admin-image-drop" for="productImageInput">
                                <img id="productImagePreview" alt="" hidden>
                                <span id="productImagePlaceholder">Upload product photo</span>
                            </label>
                            <input id="productImageInput" type="file" name="image" accept="image/jpeg,image/png,image/jpg,image/webp">
                            <div class="hint">Max 5MB. JPG, PNG, or WebP only.</div>
                        </div>
                    </div>
                </div>

                <div class="admin-field-row">
                    <div class="form-group">
                        <label>Price (Rs) *</label>
                        <input type="number" name="price" step="0.01" min="0" required value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label>Low Stock Alert</label>
                        <input type="number" name="low_stock_threshold" min="1" value="<?php echo htmlspecialchars($_POST['low_stock_threshold'] ?? '5'); ?>">
                        <div class="hint">Sizes at or below this number appear as low stock.</div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Size Inventory</label>
                    <div class="size-stock-grid">
                        <?php foreach ($sizeOptions as $size): ?>
                            <div class="size-stock-field">
                                <label for="size_<?php echo htmlspecialchars(str_replace(' ', '_', $size)); ?>"><?php echo htmlspecialchars($size); ?></label>
                                <input
                                    type="number"
                                    id="size_<?php echo htmlspecialchars(str_replace(' ', '_', $size)); ?>"
                                    name="size_stock[<?php echo htmlspecialchars($size); ?>]"
                                    min="0"
                                    value="<?php echo htmlspecialchars($_POST['size_stock'][$size] ?? '0'); ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="stock_quantity" value="0">
                    <div class="hint">Enter stock only for sizes you sell. Total stock is calculated automatically.</div>
                </div>

                <div class="admin-toggle-grid">
                    <div class="checkbox-group admin-toggle-card">
                        <input type="checkbox" name="is_active" id="is_active" value="1" <?php echo (!isset($_POST['name']) || isset($_POST['is_active'])) ? 'checked' : ''; ?>>
                        <label for="is_active" style="margin:0">
                            <strong>Active</strong>
                            <span>Visible to customers</span>
                        </label>
                    </div>

                    <div class="checkbox-group admin-toggle-card">
                        <input type="checkbox" name="is_featured" id="is_featured" value="1" <?php echo isset($_POST['is_featured']) ? 'checked' : ''; ?>>
                        <label for="is_featured" style="margin:0">
                            <strong>Featured</strong>
                            <span>Prioritize on homepage</span>
                        </label>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Product</button>
                    <a href="products.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    <script src="<?php echo htmlspecialchars(assetUrl('/admin/assets/product-form.js')); ?>"></script>
</body>
</html>
