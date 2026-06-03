<?php
require_once 'includes/bootstrap.php';

$pageTitle = 'Shop All Products - Arpan Atelier';
$pageDescription = 'Shop Arpan Atelier clothing and accessories selected for clean silhouettes, repeat wear, and polished everyday styling.';

// Get category filter
$category = isset($_GET['category']) ? clean($_GET['category']) : null;
$sort = clean($_GET['sort'] ?? 'featured');
$allowedSorts = ['featured', 'newest', 'price-low', 'price-high'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'featured';
}

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 24;
$totalProducts = countProducts($category);
$totalPages = max(1, (int)ceil($totalProducts / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;
$products = getAllProducts($category, $sort, $perPage, $offset);
$categories = [];
$categoryTitle = 'All Products';

function productsPageUrl(?string $category, string $sort, int $page): string {
    $params = [];
    if ($category) {
        $params['category'] = $category;
    }
    if ($sort !== 'featured') {
        $params['sort'] = $sort;
    }
    if ($page > 1) {
        $params['page'] = $page;
    }

    return '/products.php' . ($params ? '?' . http_build_query($params) : '');
}

try {
    $categoryStmt = $pdo->query("
        SELECT name, slug
        FROM categories
        WHERE is_active = 1
        ORDER BY sort_order ASC, name ASC
    ");
    $categories = $categoryStmt->fetchAll();

    foreach ($categories as $categoryRow) {
        if ($category && $categoryRow['slug'] === $category) {
            $categoryTitle = $categoryRow['name'];
            $pageTitle = clean($categoryTitle) . ' - Arpan Atelier';
            $pageDescription = 'Shop Arpan Atelier ' . strtolower($categoryTitle) . ' pieces selected for polished fits, clean details, and everyday confidence.';
            break;
        }
    }
} catch (Exception $e) {
    $categories = [];
}

include 'includes/header.php';
?>

<!-- All Products Section -->
<section class="pt-32 pb-24 px-6">
  <div class="max-w-7xl mx-auto">
    <div class="aa-shop-head text-center mb-14">
      <p class="aa-section-kicker">Arpan Atelier</p>
      <h1 class="aa-shop-title">
        <?php echo clean($categoryTitle); ?>
      </h1>
      <p>
        Built around clean silhouettes, repeat wear, and the pieces that finish an outfit without shouting.
      </p>
    </div>

    <?php if (!empty($categories)): ?>
      <div class="aa-shop-tools">
        <div class="aa-category-filter" aria-label="Product categories">
        <a href="/products.php<?php echo $sort !== 'featured' ? '?sort=' . urlencode($sort) : ''; ?>" class="aa-category-chip <?php echo !$category ? 'active' : ''; ?>">All</a>
        <?php foreach ($categories as $categoryRow): ?>
            <a href="/products.php?category=<?php echo urlencode($categoryRow['slug']); ?><?php echo $sort !== 'featured' ? '&sort=' . urlencode($sort) : ''; ?>" class="aa-category-chip <?php echo $category === $categoryRow['slug'] ? 'active' : ''; ?>">
              <?php echo clean($categoryRow['name']); ?>
            </a>
          <?php endforeach; ?>
        </div>

        <div class="aa-shop-sort">
          <span><?php echo number_format($totalProducts); ?> piece<?php echo $totalProducts === 1 ? '' : 's'; ?></span>
          <form method="GET" action="/products.php">
            <?php if ($category): ?>
              <input type="hidden" name="category" value="<?php echo clean($category); ?>">
            <?php endif; ?>
            <label for="sortProducts">Sort</label>
            <select id="sortProducts" name="sort" data-autosubmit>
              <option value="featured" <?php echo $sort === 'featured' ? 'selected' : ''; ?>>Featured</option>
              <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
              <option value="price-low" <?php echo $sort === 'price-low' ? 'selected' : ''; ?>>Price Low</option>
              <option value="price-high" <?php echo $sort === 'price-high' ? 'selected' : ''; ?>>Price High</option>
            </select>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <?php if (empty($products)): ?>
      <div class="aa-panel aa-empty-state text-center py-20 px-6 rounded-lg">
        <p class="aa-section-kicker">First Edit</p>
        <h2 class="font-display text-4xl md:text-5xl font-light mb-5">This edit is being prepared.</h2>
        <p class="text-lg text-gray-500 max-w-2xl mx-auto">A quieter, sharper collection is on the way. Check back soon for the first live pieces.</p>
        <?php if ($category): ?>
          <a href="/products.php" class="inline-block mt-8 btn-primary px-8 py-3 text-sm tracking-[0.2em] uppercase">
            View All Products
          </a>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <!-- Products Grid -->
      <div class="aa-product-grid">
        <?php foreach ($products as $product): ?>
        <?php $imageMeta = productImageMeta($product); ?>
        <a href="/product-detail.php?slug=<?php echo urlencode($product['slug']); ?>" class="aa-product-card product-card group" aria-label="View <?php echo clean($product['name']); ?> details">
          <div class="aa-product-media aa-product-frame">
            <div class="aa-product-badges">
              <?php if (!empty($product['is_featured'])): ?>
                <span class="aa-product-badge">Featured</span>
              <?php endif; ?>
              <?php if ((int)$product['stock_quantity'] <= 0): ?>
                <span class="aa-product-badge danger">Out of Stock</span>
              <?php elseif ((int)$product['stock_quantity'] <= (int)($product['low_stock_threshold'] ?? 5)): ?>
                <span class="aa-product-badge warning">Low Stock</span>
              <?php endif; ?>
            </div>
            <div class="product-image w-full h-full flex items-center justify-center transition-transform duration-500">
              <?php if (!empty($imageMeta['src'])): ?>
                <img src="<?php echo clean($imageMeta['src']); ?>" 
                     alt="<?php echo clean($product['name']); ?>" 
                     class="w-full h-full object-cover"
                     loading="lazy"
                     decoding="async"
                     <?php echo $imageMeta['width'] ? 'width="' . (int)$imageMeta['width'] . '"' : ''; ?>
                     <?php echo $imageMeta['height'] ? 'height="' . (int)$imageMeta['height'] . '"' : ''; ?>>
              <?php elseif (!empty($product['svg_icon'])): ?>
                <svg class="w-32 h-32 opacity-40 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="0.5" d="<?php echo clean($product['svg_icon']); ?>" />
                </svg>
              <?php endif; ?>
            </div>
            <span class="aa-card-hover">View Details</span>
          </div>
          <div class="aa-product-info">
            <p class="aa-product-category"><?php echo clean($product['category_name'] ?? 'Uncategorized'); ?></p>
            <h3 class="aa-product-name"><?php echo clean($product['name']); ?></h3>
            <p class="aa-product-price"><?php echo formatPrice($product['price']); ?></p>
          </div>
        </a>
        <?php endforeach; ?>
      </div>

      <?php if ($totalPages > 1): ?>
        <nav class="aa-pagination" aria-label="Product pages">
          <?php if ($page > 1): ?>
            <a href="<?php echo clean(productsPageUrl($category, $sort, $page - 1)); ?>" rel="prev">Previous</a>
          <?php endif; ?>

          <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
            <a href="<?php echo clean(productsPageUrl($category, $sort, $i)); ?>" class="<?php echo $i === $page ? 'active' : ''; ?>" <?php echo $i === $page ? 'aria-current="page"' : ''; ?>>
              <?php echo $i; ?>
            </a>
          <?php endfor; ?>

          <?php if ($page < $totalPages): ?>
            <a href="<?php echo clean(productsPageUrl($category, $sort, $page + 1)); ?>" rel="next">Next</a>
          <?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
