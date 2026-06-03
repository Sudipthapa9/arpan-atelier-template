<?php
require_once 'auth.php';
requireAdmin('catalog.manage');

$csrfToken = generateCSRFToken();
$error = '';
$editingCategory = null;

function categorySlug($name) {
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
    return $slug !== '' ? $slug : 'category';
}

function uniqueCategorySlug(PDO $pdo, string $baseSlug, int $ignoreId = 0): string {
    $slug = $baseSlug;
    $suffix = 2;

    while (true) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE slug = ? AND category_id != ?");
        $stmt->execute([$slug, $ignoreId]);

        if ((int)$stmt->fetchColumn() === 0) {
            return $slug;
        }

        $slug = $baseSlug . '-' . $suffix;
        $suffix++;
    }
}

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE category_id = ?");
    $stmt->execute([$editId]);
    $editingCategory = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_category'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token';
    } else {
        $toggleId = (int)$_POST['toggle_category'];
        $stmt = $pdo->prepare("UPDATE categories SET is_active = 1 - is_active WHERE category_id = ?");
        $stmt->execute([$toggleId]);
        logAdminActivity('toggle_category', 'category', $toggleId, 'Category active state changed.');
        header('Location: categories.php?updated=1');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token';
    } else {
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $sortOrder = max(0, (int)($_POST['sort_order'] ?? 0));
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '') {
            $error = 'Category name is required.';
        } else {
            try {
                $baseSlug = categorySlug($name);
                $slug = uniqueCategorySlug($pdo, $baseSlug, $categoryId);

                if ($categoryId > 0) {
                    $stmt = $pdo->prepare("
                        UPDATE categories
                        SET name = ?, slug = ?, description = ?, sort_order = ?, is_active = ?
                        WHERE category_id = ?
                    ");
                    $stmt->execute([$name, $slug, $description, $sortOrder, $isActive, $categoryId]);
                    logAdminActivity('update_category', 'category', $categoryId, 'Category updated: ' . $name);
                    header('Location: categories.php?updated=1');
                    exit;
                }

                $stmt = $pdo->prepare("
                    INSERT INTO categories (name, slug, description, sort_order, is_active)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$name, $slug, $description, $sortOrder, $isActive]);
                logAdminActivity('create_category', 'category', (int)$pdo->lastInsertId(), 'Category created: ' . $name);
                header('Location: categories.php?created=1');
                exit;
            } catch (PDOException $e) {
                error_log('Category save failed: ' . $e->getMessage());
                $error = 'Failed to save category. Please try again.';
            }
        }
    }
}

try {
    $stmt = $pdo->query("
        SELECT
            c.*,
            COUNT(p.product_id) AS product_count
        FROM categories c
        LEFT JOIN products p ON c.category_id = p.category_id AND p.deleted_at IS NULL
        GROUP BY c.category_id
        ORDER BY c.sort_order ASC, c.name ASC
    ");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
    error_log('Category load failed: ' . $e->getMessage());
    $error = 'Failed to load categories.';
}

$formValues = [
    'category_id' => $editingCategory['category_id'] ?? 0,
    'name' => $_POST['name'] ?? ($editingCategory['name'] ?? ''),
    'description' => $_POST['description'] ?? ($editingCategory['description'] ?? ''),
    'sort_order' => $_POST['sort_order'] ?? ($editingCategory['sort_order'] ?? 0),
    'is_active' => isset($_POST['name'])
        ? isset($_POST['is_active'])
        : (empty($editingCategory) || (int)$editingCategory['is_active'] === 1)
];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Categories</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .header { background: #2c3e50; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .nav { background: #34495e; padding: 10px 30px; display: flex; gap: 20px; }
        .nav a { color: white; text-decoration: none; padding: 8px 16px; border-radius: 4px; }
        .container { padding: 30px; max-width: 1400px; margin: 0 auto; }
        .category-grid { display: grid; grid-template-columns: minmax(300px, 420px) minmax(0, 1fr); gap: 22px; align-items: start; }
        .card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,.1); }
        .form-group { margin-bottom: 18px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #2c3e50; }
        input[type="text"], input[type="number"], textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        textarea { min-height: 120px; resize: vertical; }
        .checkbox-group { display: flex; align-items: center; gap: 10px; }
        .form-actions { display: flex; gap: 12px; margin-top: 24px; }
        .btn { padding: 10px 18px; background: #27ae60; color: white; border: 0; border-radius: 4px; text-decoration: none; cursor: pointer; display: inline-block; }
        .btn-secondary { background: #95a5a6; }
        .table-container { background: white; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,.1); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #34495e; color: white; padding: 15px; text-align: left; }
        td { padding: 15px; border-bottom: 1px solid #eee; vertical-align: top; }
        .badge { padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .badge-active { background: #d4edda; color: #155724; }
        .badge-inactive { background: #f8d7da; color: #721c24; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .muted-small { color: #777; font-size: 13px; margin-top: 4px; }
        @media (max-width: 900px) { .category-grid { grid-template-columns: 1fr; } }
    </style>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(assetUrl('/admin/assets/admin.css')); ?>">
</head>
<body class="admin-shell">
    <div class="header">
        <div class="admin-brand">
            <span>Arpan Atelier</span>
            <h1>Categories</h1>
        </div>
        <div class="admin-user">
            <a href="../index.php" target="_blank" rel="noopener">View Store</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <nav class="nav">
        <a href="index.php">Dashboard</a>
        <a href="products.php">Products</a>
        <a href="categories.php" class="active">Categories</a>
        <a href="orders.php">Orders</a>
        <a href="customers.php">Customers</a>
        <a href="contact-messages.php">Messages</a>
    </nav>

    <div class="container">
        <div class="admin-page-head">
            <div>
                <span class="admin-kicker">Catalog</span>
                <h2>Categories</h2>
                <p>Manage storefront product groups and shop filters.</p>
            </div>
        </div>

        <?php if (isset($_GET['created'])): ?>
            <div class="success">Category created successfully.</div>
        <?php endif; ?>
        <?php if (isset($_GET['updated'])): ?>
            <div class="success">Category updated successfully.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="category-grid">
            <div class="card">
                <h3><?php echo $editingCategory ? 'Edit Category' : 'Add Category'; ?></h3>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="category_id" value="<?php echo (int)$formValues['category_id']; ?>">

                    <div class="form-group">
                        <label>Name *</label>
                        <input type="text" name="name" required value="<?php echo htmlspecialchars($formValues['name']); ?>" placeholder="Example: Summer Linen">
                    </div>

                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" placeholder="Short note for internal context or future storefront use."><?php echo htmlspecialchars($formValues['description']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" min="0" value="<?php echo htmlspecialchars($formValues['sort_order']); ?>">
                        <div class="muted-small">Lower numbers appear first in admin filters.</div>
                    </div>

                    <div class="form-group checkbox-group">
                        <input type="checkbox" name="is_active" id="is_active" value="1" <?php echo $formValues['is_active'] ? 'checked' : ''; ?>>
                        <label for="is_active" style="margin:0">Active in product forms and storefront filters</label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn"><?php echo $editingCategory ? 'Update Category' : 'Create Category'; ?></button>
                        <?php if ($editingCategory): ?>
                            <a href="categories.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Slug</th>
                            <th>Products</th>
                            <th>Sort</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($categories)): ?>
                            <tr><td colspan="6" class="empty">No categories yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($categories as $category): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($category['name']); ?></strong>
                                        <?php if (!empty($category['description'])): ?>
                                            <div class="muted-small"><?php echo htmlspecialchars($category['description']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($category['slug']); ?></td>
                                    <td><?php echo number_format($category['product_count']); ?></td>
                                    <td><?php echo number_format($category['sort_order']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $category['is_active'] ? 'badge-active' : 'badge-inactive'; ?>">
                                            <?php echo $category['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td class="actions">
                                        <a href="categories.php?edit=<?php echo (int)$category['category_id']; ?>">Edit</a>
                                        <form method="POST" style="display:inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                            <input type="hidden" name="toggle_category" value="<?php echo (int)$category['category_id']; ?>">
                                            <button type="submit" class="link-button">
                                                <?php echo $category['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
