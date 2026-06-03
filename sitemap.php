<?php
require_once 'includes/bootstrap.php';

header('Content-Type: application/xml; charset=UTF-8');

$baseUrl = appSiteUrl();

$urls = [
    ['loc' => '/', 'priority' => '1.0', 'changefreq' => 'weekly'],
    ['loc' => '/products.php', 'priority' => '0.9', 'changefreq' => 'daily'],
    ['loc' => '/privacy.php', 'priority' => '0.2', 'changefreq' => 'yearly'],
    ['loc' => '/terms.php', 'priority' => '0.2', 'changefreq' => 'yearly'],
];

try {
    $categoryStmt = $pdo->query("SELECT slug FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC");
    foreach ($categoryStmt->fetchAll() as $category) {
        $urls[] = [
            'loc' => '/products.php?category=' . rawurlencode($category['slug']),
            'priority' => '0.7',
            'changefreq' => 'weekly'
        ];
    }

    $productStmt = $pdo->query("SELECT slug, updated_at FROM products WHERE is_active = 1 ORDER BY product_id DESC");
    foreach ($productStmt->fetchAll() as $product) {
        $urls[] = [
            'loc' => '/product-detail.php?slug=' . rawurlencode($product['slug']),
            'priority' => '0.8',
            'changefreq' => 'weekly',
            'lastmod' => !empty($product['updated_at']) ? date('Y-m-d', strtotime($product['updated_at'])) : null
        ];
    }
} catch (Exception $e) {
    // Keep the sitemap valid even when the database is temporarily unavailable.
}

echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $url): ?>
  <url>
    <loc><?php echo htmlspecialchars($baseUrl . $url['loc'], ENT_XML1, 'UTF-8'); ?></loc>
    <?php if (!empty($url['lastmod'])): ?>
      <lastmod><?php echo htmlspecialchars($url['lastmod'], ENT_XML1, 'UTF-8'); ?></lastmod>
    <?php endif; ?>
    <changefreq><?php echo htmlspecialchars($url['changefreq'], ENT_XML1, 'UTF-8'); ?></changefreq>
    <priority><?php echo htmlspecialchars($url['priority'], ENT_XML1, 'UTF-8'); ?></priority>
  </url>
<?php endforeach; ?>
</urlset>
