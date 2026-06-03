<?php
require_once 'includes/bootstrap.php';

$pageTitle = 'Arpan Atelier - Premium Fashion';
$pageDescription = 'Explore Arpan Atelier, a quiet luxury clothing store focused on clean silhouettes, polished fits, and thoughtful everyday details.';
$structuredData = [
    '@context' => 'https://schema.org',
    '@type' => 'ClothingStore',
    'name' => 'Arpan Atelier',
    'description' => $pageDescription,
    'url' => defined('SITE_URL') ? SITE_URL : '/',
    'email' => 'hello@arpanatelier.com',
    'sameAs' => [
        'https://www.instagram.com/arpanatelier.store',
        'https://www.facebook.com/profile.php?id=61587626483602'
    ]
];
$csrfToken = generateCSRFToken();

$featuredProducts = getFeaturedProducts(4);
include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="aa-hero aa-atelier-entrance relative flex items-center px-6">
  <div class="relative z-10 max-w-7xl mx-auto w-full">
    <div class="aa-hero-editorial-grid">
      <div class="aa-entrance-copy">
        <div class="aa-entrance-rule"></div>
        <h1 class="aa-entrance-title font-display">Arpan Atelier</h1>
        <p class="aa-entrance-subtitle">Clothing with quiet presence.</p>
        <p class="aa-entrance-text">
          Minimal pieces, polished fits, and thoughtful details for people who notice the difference.
        </p>

        <div class="aa-entrance-actions">
        <a href="/products.php" class="inline-block btn-primary px-10 py-4 text-sm tracking-[0.2em] uppercase font-medium text-center">
          Enter Collection
        </a>
        <a href="#about" class="aa-quiet-button inline-block px-10 py-4 text-sm tracking-[0.2em] uppercase font-medium text-center">
          Brand Story
        </a>
      </div>
      </div>

      <div class="aa-signature-panel" aria-hidden="true">
        <div class="aa-signature-card">
          <span class="aa-signature-line aa-signature-line-top"></span>
          <img src="/assets/image/logo.png" alt="">
          <div class="aa-signature-copy">
            <span>First Edit</span>
            <strong>Quiet Luxury</strong>
          </div>
          <span class="aa-signature-line aa-signature-line-bottom"></span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Featured Products -->
<section id="collections" class="aa-featured-section py-24 px-6">
  <div class="max-w-7xl mx-auto">
    <div class="aa-section-head text-center mb-16">
      <h2>Featured Collection</h2>
      <span>Selected pieces for the first Arpan Atelier edit.</span>
    </div>

    <?php if (empty($featuredProducts)): ?>
      <div class="aa-panel aa-empty-state text-center py-16 px-6 rounded-lg">
        <p class="aa-section-kicker">First Edit</p>
        <h3 class="font-display text-3xl md:text-4xl font-light mb-4">A fresh collection is being prepared.</h3>
        <p class="text-lg text-gray-500 max-w-2xl mx-auto">The first live pieces will appear here soon, curated for clean lines and everyday polish.</p>
      </div>
    <?php else: ?>

      <div class="aa-product-grid">
        <?php foreach ($featuredProducts as $product): 
          $productId = $product['product_id'] ?? $product['id'] ?? '';
          $categoryName = $product['category_name'] ?? $product['category'] ?? 'Uncategorized';
          $imageMeta = productImageMeta($product);
        ?>
          <a href="/product-detail.php?slug=<?php echo urlencode($product['slug'] ?? $productId); ?>" class="aa-product-card product-card group cursor-pointer" aria-label="View <?php echo clean($product['name'] ?? 'product'); ?> details">
            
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
                       alt="<?php echo clean($product['name'] ?? ''); ?>" 
                       class="w-full h-full object-cover"
                       loading="lazy"
                       decoding="async"
                       <?php echo $imageMeta['width'] ? 'width="' . (int)$imageMeta['width'] . '"' : ''; ?>
                       <?php echo $imageMeta['height'] ? 'height="' . (int)$imageMeta['height'] . '"' : ''; ?>>
                <?php elseif (!empty($product['svg_icon'])): ?>
                  <svg class="w-32 h-32 opacity-40 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path 
                      stroke-linecap="round" 
                      stroke-linejoin="round" 
                      stroke-width="0.5" 
                      d="<?php echo clean($product['svg_icon']); ?>" 
                    />
                  </svg>
                <?php endif; ?>
              </div>
              <span class="aa-card-hover">View Details</span>
            </div>

            <div class="aa-product-info">
              <p class="aa-product-category"><?php echo clean($categoryName); ?></p>
              <h3 class="aa-product-name"><?php echo clean($product['name'] ?? ''); ?></h3>
              <p class="aa-product-price"><?php echo formatPrice($product['price'] ?? 0); ?></p>
            </div>

          </a>
        <?php endforeach; ?>
      </div>

    <?php endif; ?>

    <?php if (!empty($featuredProducts)): ?>
      <div class="text-center mt-12">
        <a href="/products.php" class="inline-block btn-primary px-10 py-3 text-sm tracking-[0.2em] uppercase font-medium">
          View All Products
        </a>
      </div>
    <?php endif; ?>
  </div>
</section>
    <!-- About Section -->
    <section id="about" class="aa-story-section py-24 px-6">
      <div class="max-w-7xl mx-auto">
        <div class="aa-story-grid">
          <div class="aa-story-copy">
            <p class="aa-section-kicker">Our Philosophy</p>
            <h2 class="aa-story-title">Designed for people who notice the details.</h2>
            <p>
              Arpan Atelier is built around pieces that feel calm, polished, and easy to return to. The focus is not loud fashion. It is the quiet confidence of clean lines, considered fits, and everyday refinement.
            </p>
            <p>
              Each piece should make dressing feel simpler, sharper, and more intentional.
            </p>
            <a href="#contact" class="aa-story-link">
              Stay Connected
              <span aria-hidden="true">-></span>
            </a>
          </div>

          <div class="aa-values-panel">
            <img src="/assets/image/logo.png" alt="" aria-hidden="true">
            <div class="aa-values-list">
              <div>
                <span>01</span>
                <strong>Minimal</strong>
                <p>Clean silhouettes with nothing unnecessary.</p>
              </div>
              <div>
                <span>02</span>
                <strong>Polished</strong>
                <p>Details that make everyday outfits feel finished.</p>
              </div>
              <div>
                <span>03</span>
                <strong>Present</strong>
                <p>Clothing that supports confidence without shouting.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="aa-contact-section py-16 px-6">
      <div class="max-w-7xl mx-auto">
        <div class="aa-contact-grid">
          <div class="aa-contact-copy">
            <p class="aa-section-kicker">Stay Connected</p>
            <h2>Talk to Arpan Atelier.</h2>
            <p>
              Ask about sizing, availability, custom requests, delivery timing, or anything you want confirmed before ordering.
            </p>

            <p class="aa-contact-email">
              Email <a href="mailto:hello@arpanatelier.com">hello@arpanatelier.com</a>
            </p>

            <form id="newsletterForm" class="aa-newsletter-mini">
              <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
              <label for="emailInput">Private list for new edits</label>
              <div>
                <input type="email" id="emailInput" name="email" required autocomplete="email" aria-describedby="newsletterFormStatus">
                <button type="submit">Join</button>
              </div>
              <p id="newsletterFormStatus" class="aa-form-status" aria-live="polite"></p>
            </form>
          </div>

          <form id="contactForm" class="aa-contact-form aa-panel">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label for="contactName">Name *</label>
                <input id="contactName" name="full_name" type="text" required autocomplete="name">
              </div>
              <div>
                <label for="contactEmail">Email *</label>
                <input id="contactEmail" name="email" type="email" required autocomplete="email">
              </div>
            </div>
            <div>
              <label for="contactSubject">Subject *</label>
              <input id="contactSubject" name="subject" type="text" required>
            </div>
            <div>
              <label for="contactMessage">Message *</label>
              <textarea id="contactMessage" name="message" rows="5" required></textarea>
            </div>
            <button type="submit" class="btn-primary">Send Message</button>
            <p id="contactFormStatus" class="aa-form-status" aria-live="polite"></p>
          </form>
        </div>
      </div>
    </section>

<?php include 'includes/footer.php'; ?>
