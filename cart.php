<?php
require_once 'includes/bootstrap.php';

$pageTitle = 'Shopping Cart - Arpan Atelier';
$pageDescription = 'Review your selected Arpan Atelier pieces, update quantities, and prepare your order for WhatsApp confirmation.';
$cart = getCart();
$subtotal = getCartSubtotal();
$totals = calculateOrderTotals($subtotal);
$csrfToken = generateCSRFToken();
$cartProducts = [];

if (!empty($cart)) {
    $productIds = array_values(array_unique(array_map(fn($item) => (int)$item['product_id'], $cart)));
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $stmt = $pdo->prepare("
        SELECT product_id, slug, image, image_width, image_height, svg_icon
        FROM products
        WHERE product_id IN ($placeholders)
    ");
    $stmt->execute($productIds);

    foreach ($stmt->fetchAll() as $productRow) {
        $cartProducts[(int)$productRow['product_id']] = $productRow;
    }
}

include 'includes/header.php';
?>

<section class="pt-32 pb-24 px-6 min-h-screen">
  <div class="max-w-6xl mx-auto">
    <div class="aa-shop-head text-center mb-10">
      <p class="aa-section-kicker">Review Pieces</p>
      <h1 class="aa-shop-title">Shopping Bag</h1>
      <p>Adjust your selected pieces before sending the order request on WhatsApp.</p>
      <div class="aa-trust-row">
        <span class="aa-trust-chip">WhatsApp confirmation</span>
        <span class="aa-trust-chip">Stock checked again</span>
        <span class="aa-trust-chip">Nepal delivery</span>
      </div>
    </div>

    <?php if (empty($cart)): ?>
      <div class="aa-cart-empty aa-panel text-center py-20 px-6 rounded-lg">
        <svg class="w-20 h-20 mx-auto mb-8 text-[#d8c197]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
        </svg>
        <h2>Your bag is waiting for its first piece.</h2>
        <p>Start with the collection and add the pieces you want to reserve.</p>
        <a href="/products.php" class="inline-block btn-primary px-10 py-3 text-sm tracking-[0.2em] uppercase">
          Explore Collection
        </a>
      </div>
    <?php else: ?>
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 lg:gap-12">
        <div class="lg:col-span-2">
          <div class="space-y-5">
            <?php foreach ($cart as $key => $item): ?>
              <?php $productMeta = $cartProducts[(int)$item['product_id']] ?? null; ?>
              <div class="aa-cart-item rounded-lg p-4 md:p-6" data-cart-key="<?php echo clean($key); ?>" data-csrf-token="<?php echo $csrfToken; ?>">
                <div class="flex flex-col sm:flex-row gap-5">
                  <a href="/product-detail.php?slug=<?php echo urlencode($productMeta['slug'] ?? (string)$item['product_id']); ?>" class="aa-cart-image w-full sm:w-32 aspect-square flex-shrink-0 rounded-lg overflow-hidden flex items-center justify-center">
                    <?php if (!empty($productMeta['image'])): ?>
                      <?php $imageMeta = productImageMeta($productMeta); ?>
                      <img src="<?php echo clean($imageMeta['src']); ?>"
                           alt="<?php echo clean($item['name']); ?>"
                           class="w-full h-full object-cover"
                           loading="lazy"
                           decoding="async"
                           <?php echo $imageMeta['width'] ? 'width="' . (int)$imageMeta['width'] . '"' : ''; ?>
                           <?php echo $imageMeta['height'] ? 'height="' . (int)$imageMeta['height'] . '"' : ''; ?>>
                    <?php else: ?>
                      <svg class="w-14 h-14 opacity-70 text-[#d8c197]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="<?php echo clean($productMeta['svg_icon'] ?? 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z'); ?>" />
                      </svg>
                    <?php endif; ?>
                  </a>

                  <div class="flex-grow min-w-0">
                    <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                      <div>
                        <a href="/product-detail.php?slug=<?php echo urlencode($productMeta['slug'] ?? (string)$item['product_id']); ?>" class="aa-cart-product-name font-display text-2xl transition-colors">
                          <?php echo clean($item['name']); ?>
                        </a>
                        <p class="aa-cart-meta">Size <?php echo clean($item['size']); ?></p>
                        <p class="aa-cart-price"><?php echo formatPrice($item['price']); ?></p>
                      </div>

                      <button class="self-start text-gray-500 hover:text-red-400 transition-colors remove-item" data-cart-key="<?php echo clean($key); ?>" aria-label="Remove <?php echo clean($item['name']); ?> from bag">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                      </button>
                    </div>

                    <div class="aa-cart-line-actions flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mt-6 pt-5">
                      <div class="flex items-center gap-3">
                        <button class="aa-qty-button w-9 h-9 update-qty" data-action="decrease" data-cart-key="<?php echo clean($key); ?>" aria-label="Decrease <?php echo clean($item['name']); ?> quantity">-</button>
                        <span class="w-10 text-center qty-display" aria-live="polite" aria-label="Quantity"><?php echo (int)$item['quantity']; ?></span>
                        <button class="aa-qty-button w-9 h-9 update-qty" data-action="increase" data-cart-key="<?php echo clean($key); ?>" aria-label="Increase <?php echo clean($item['name']); ?> quantity">+</button>
                      </div>
                      <div class="text-right">
                        <p class="aa-cart-meta">Line Total</p>
                        <p class="aa-cart-price large line-total" data-unit-price="<?php echo (float)$item['price']; ?>"><?php echo formatPrice($item['price'] * $item['quantity']); ?></p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="lg:col-span-1">
          <div class="aa-summary-card aa-panel p-6 md:p-8 rounded-lg sticky top-24">
            <h2>Order Summary</h2>

            <div class="aa-summary-lines space-y-3 mb-6 pb-6">
              <div class="flex justify-between">
                <span>Subtotal</span>
                <span id="cartSubtotal"><?php echo formatPrice($totals['subtotal']); ?></span>
              </div>
              <div class="flex justify-between">
                <span>Tax (13%)</span>
                <span id="cartTax"><?php echo formatPrice($totals['tax']); ?></span>
              </div>
              <div class="flex justify-between">
                <span>Shipping</span>
                <span id="cartShipping"><?php echo formatPrice($totals['shipping']); ?></span>
              </div>
            </div>

            <div class="aa-summary-total flex justify-between mb-8">
              <span>Total</span>
              <span id="cartTotal"><?php echo formatPrice($totals['total']); ?></span>
            </div>

            <a href="/checkout.php" class="block w-full btn-primary text-center py-4 text-sm tracking-[0.2em] uppercase font-medium mb-4">
              Continue to Checkout
            </a>

            <a href="/products.php" class="aa-secondary-action block w-full text-center py-3 text-sm tracking-widest uppercase transition-colors">
              Continue Shopping
            </a>

            <p class="aa-summary-note">Stock is checked again before checkout creates your WhatsApp order.</p>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<script src="/assets/js/cart-ajax.js?v=9"></script>

<?php include 'includes/footer.php'; ?>
