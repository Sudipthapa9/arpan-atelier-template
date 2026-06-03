<?php
require_once 'includes/bootstrap.php';

$productIdentifier = $_GET['slug'] ?? ($_GET['id'] ?? '');
$productIdentifier = is_numeric($productIdentifier)
    ? (int)$productIdentifier
    : preg_replace('/[^A-Za-z0-9-]/', '', (string)$productIdentifier);

if (!$productIdentifier) {
    header('Location: /products.php');
    exit;
}

$product = getProduct($productIdentifier);
if (!$product) {
    header('Location: /products.php');
    exit;
}

$productId = (int)$product['product_id'];
$sizes = getProductSizes($productId);
$stockQuantity = (int)$product['stock_quantity'];
$lowStockThreshold = (int)($product['low_stock_threshold'] ?? 5);
$stockLabel = $stockQuantity <= 0 ? 'Out of stock' : ($stockQuantity <= $lowStockThreshold ? 'Low stock' : 'In stock');
$csrfToken = generateCSRFToken();
$pageTitle = clean($product['name']) . ' - Arpan Atelier';
$plainDescription = trim(preg_replace('/\s+/', ' ', strip_tags((string)($product['description'] ?? ''))));
$pageDescription = $plainDescription !== ''
    ? substr($plainDescription, 0, 155)
    : clean($product['name']) . ' from Arpan Atelier, selected for clean styling and everyday polish.';
$pageType = 'product';
$imageMeta = productImageMeta($product);
$pageImage = $imageMeta['src'] ?: '/assets/image/logo.png';
$publicBaseUrl = defined('SITE_URL') ? rtrim(SITE_URL, '/') : '';
$productUrl = '/product-detail.php?slug=' . urlencode($product['slug'] ?? '');
$structuredData = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => clean($product['name']),
    'description' => $pageDescription,
    'image' => $publicBaseUrl && substr($pageImage, 0, 1) === '/' ? $publicBaseUrl . $pageImage : $pageImage,
    'brand' => [
        '@type' => 'Brand',
        'name' => 'Arpan Atelier'
    ],
    'offers' => [
        '@type' => 'Offer',
        'priceCurrency' => 'NPR',
        'price' => number_format((float)$product['price'], 2, '.', ''),
        'availability' => $stockQuantity > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'url' => $publicBaseUrl ? $publicBaseUrl . $productUrl : $productUrl
    ]
];

include 'includes/header.php';
?>

<section class="aa-product-detail-page pt-24 pb-12 px-6">
  <div class="aa-product-detail-shell mx-auto">
    <div class="aa-detail-layout aa-product-showcase">
      <div>
        <div class="aa-detail-image aa-product-frame">
          <div class="w-full h-full flex items-center justify-center">
            <?php if (!empty($imageMeta['src'])): ?>
              <img src="<?php echo clean($imageMeta['src']); ?>"
                   alt="<?php echo clean($product['name']); ?>"
                   class="w-full h-full object-cover"
                   loading="eager"
                   fetchpriority="high"
                   decoding="async"
                   <?php echo $imageMeta['width'] ? 'width="' . (int)$imageMeta['width'] . '"' : ''; ?>
                   <?php echo $imageMeta['height'] ? 'height="' . (int)$imageMeta['height'] . '"' : ''; ?>>
            <?php else: ?>
              <svg class="w-48 h-48 opacity-40 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="0.5" d="<?php echo clean($product['svg_icon'] ?? ''); ?>" />
              </svg>
            <?php endif; ?>
          </div>
        </div>
        <a href="/products.php" class="aa-product-return-link" aria-label="Explore more Arpan Atelier products">&rarr; Explore more pieces</a>
        <div class="aa-product-side-logo" aria-label="Arpan Atelier">
          <img src="/assets/image/logo.png" alt="Arpan Atelier logo" width="150" height="100" loading="lazy" decoding="async">
        </div>
      </div>

      <div class="aa-detail-panel p-4 md:p-5">
        <p class="aa-product-kicker"><?php echo clean($product['category_name'] ?? 'Uncategorized'); ?></p>
        <h1><?php echo clean($product['name']); ?></h1>
        <div class="aa-detail-price-row">
          <p><?php echo formatPrice($product['price']); ?></p>
          <span class="aa-stock-badge <?php echo $stockQuantity <= 0 ? 'danger' : ($stockQuantity <= $lowStockThreshold ? 'warning' : ''); ?>">
            <?php echo $stockLabel; ?>
          </span>
        </div>

        <div class="aa-detail-description">
          <p><?php echo nl2br(clean($product['description'])); ?></p>
        </div>

        <div class="aa-meta-grid mb-5">
          <div class="aa-meta-item">
            <span class="aa-meta-label">Delivery:</span>
            <span class="aa-meta-value">Nepal-wide</span>
          </div>
          <div class="aa-meta-item">
            <span class="aa-meta-label">Order:</span>
            <span class="aa-meta-value">WhatsApp confirmation</span>
          </div>
          <div class="aa-meta-item">
            <span class="aa-meta-label">Stock:</span>
            <span class="aa-meta-value"><?php echo number_format($stockQuantity); ?> available</span>
          </div>
        </div>

        <?php if ($stockQuantity > 0 && !empty($sizes)): ?>
          <fieldset class="mb-5 aa-size-fieldset">
            <div class="aa-size-head">
              <legend class="aa-field-label">Select Size</legend>
              <button type="button" class="aa-size-guide-toggle" aria-expanded="false" aria-controls="sizeGuidePanel">Size Guide</button>
            </div>
            <div class="flex gap-3 flex-wrap" aria-label="Available sizes">
              <?php foreach ($sizes as $size): ?>
                <?php
                  $sizeValue = (string)$size['size'];
                  $sizeInputId = 'size_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $sizeValue);
                  $sizeAvailable = (int)$size['stock_quantity'] > 0;
                ?>
                <label class="size-btn aa-size-option w-auto px-4 h-12 transition-all duration-300 <?php echo !$sizeAvailable ? 'is-disabled' : ''; ?>" for="<?php echo clean($sizeInputId); ?>" data-size="<?php echo clean($sizeValue); ?>" <?php echo !$sizeAvailable ? 'aria-disabled="true"' : ''; ?>>
                  <input class="aa-size-radio sr-only" type="radio" id="<?php echo clean($sizeInputId); ?>" name="selected_size" value="<?php echo clean($sizeValue); ?>" <?php echo !$sizeAvailable ? 'disabled' : ''; ?>>
                  <span><?php echo clean($sizeValue); ?></span>
                  <span class="block text-[10px] opacity-60"><?php echo number_format($size['stock_quantity']); ?></span>
                </label>
              <?php endforeach; ?>
            </div>
            <div id="sizeGuidePanel" class="aa-size-guide-panel hidden">
              <p><strong>Quick guide:</strong> Choose your usual size for a clean fit. If you prefer a relaxed look, move one size up.</p>
            </div>
            <input type="hidden" id="selectedSize" value="">
          </fieldset>
        <?php endif; ?>

        <button id="addToCartBtn" class="btn-primary w-full py-3 text-xs tracking-[0.2em] uppercase font-medium transition-all duration-300 mb-3 <?php echo $stockQuantity <= 0 ? 'opacity-50 cursor-not-allowed' : ''; ?>" data-product-id="<?php echo $product['product_id']; ?>" aria-describedby="addToBagStatus" <?php echo $stockQuantity <= 0 ? 'disabled' : ''; ?>>
          <?php echo $stockQuantity > 0 ? 'Add to Bag' : 'Out of Stock'; ?>
        </button>
        <p id="addToBagStatus" class="sr-only" aria-live="polite"></p>

        <div class="aa-detail-benefits">
          <div>
            <span>Finish:</span>
            <p>Premium materials with careful everyday finishing.</p>
          </div>
          <div>
            <span>Availability:</span>
            <p><?php echo formatStockPieces($stockQuantity); ?> currently in stock.</p>
          </div>
          <div>
            <span>Confirmation:</span>
            <p>Delivery & payment details are confirmed on WhatsApp.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if ($stockQuantity > 0): ?>
  <div class="aa-mobile-buy-bar">
    <div>
      <span><?php echo clean($product['name']); ?></span>
      <strong><?php echo formatPrice($product['price']); ?></strong>
    </div>
    <button type="button" id="mobileAddToBagBtn" aria-label="Add <?php echo clean($product['name']); ?> to bag">Add</button>
  </div>
<?php endif; ?>

<script nonce="<?php echo clean(cspNonce()); ?>">
(function() {
  function init($) {
    $(function() {
    var selectedSize = <?php echo !empty($sizes) ? 'null' : '"ONE SIZE"'; ?>;
    var $button = $('#addToCartBtn');

    $('.aa-size-radio').on('change', function() {
      var $radio = $(this);
      var $label = $radio.closest('.size-btn');

      if ($radio.prop('disabled')) {
        return;
      }

      $('.size-btn').removeClass('active');
      $label.addClass('active');
      selectedSize = $radio.val();
      $('#selectedSize').val(selectedSize);
    });

    $('.aa-size-guide-toggle').on('click', function() {
      var isOpen = $(this).attr('aria-expanded') === 'true';
      $(this).attr('aria-expanded', isOpen ? 'false' : 'true');
      $('.aa-size-guide-panel').toggleClass('hidden');
    });

    $button.on('click', function(e) {
      e.preventDefault();

      if ($button.prop('disabled')) {
        return;
      }

      if (!selectedSize) {
        $('#aaToast').remove();
        $('#addToBagStatus').text('Please select a size.');
        $('body').append('<div id="aaToast" class="aa-toast error show" role="alert">Please select a size.</div>');
        setTimeout(function() { $('#aaToast').removeClass('show'); }, 2200);
        return;
      }

      var originalText = $button.text();

      $button
        .prop('disabled', true)
        .attr('aria-busy', 'true')
        .html('<span class="aa-loading-text">Adding</span>');
      $('#mobileAddToBagBtn').prop('disabled', true).attr('aria-busy', 'true');
      $('#addToBagStatus').text('Adding to bag.');

      $.ajax({
        url: '/ajax/add-to-cart.php',
        method: 'POST',
        dataType: 'json',
        data: {
          csrf_token: <?php echo json_encode($csrfToken); ?>,
          product_id: $button.data('product-id'),
          size: selectedSize,
          quantity: 1
        }
      })
        .done(function(data) {
          var $toast;

          if (data.success) {
            if (window.updateCartCount) {
              window.updateCartCount(data.cart_count);
            }

            $button.text('Added to Bag');
            $('#addToBagStatus').text('Added to bag.');
            $toast = $('<div id="aaToast" class="aa-toast success show" role="status" aria-live="polite">Added to bag.</div>');
            $('#aaToast').remove();
            $('body').append($toast);
            setTimeout(function() { $toast.removeClass('show'); }, 2200);
          } else {
            $button.text(originalText).prop('disabled', false).removeAttr('aria-busy');
            $('#mobileAddToBagBtn').prop('disabled', false).removeAttr('aria-busy');
            $('#aaToast').remove();
            $('#addToBagStatus').text(data.message || 'Could not add item.');
            $toast = $('<div id="aaToast" class="aa-toast error show" role="alert"></div>').text(data.message || 'Could not add item.');
            $('body').append($toast);
            setTimeout(function() { $toast.removeClass('show'); }, 2200);
          }
        })
        .fail(function() {
          $button.text(originalText).prop('disabled', false).removeAttr('aria-busy');
          $('#mobileAddToBagBtn').prop('disabled', false).removeAttr('aria-busy');
          $('#aaToast').remove();
          $('#addToBagStatus').text('Could not add item right now.');
          var $toast = $('<div id="aaToast" class="aa-toast error show" role="alert"></div>').text('Could not add item right now.');
          $('body').append($toast);
          setTimeout(function() { $toast.removeClass('show'); }, 2200);
        })
        .always(function() {
          setTimeout(function() {
            $button.text(originalText).prop('disabled', false).removeAttr('aria-busy');
            $('#mobileAddToBagBtn').prop('disabled', false).removeAttr('aria-busy');
          }, 1700);
        });
    });

    $('#mobileAddToBagBtn').on('click', function() {
      $button.trigger('click');
    });
    });
  }

  if (window.jQuery) {
    init(window.jQuery);
    return;
  }

  document.addEventListener('DOMContentLoaded', function() {
    if (window.jQuery) {
      init(window.jQuery);
    }
  });
})();
</script>

<?php include 'includes/footer.php'; ?>
