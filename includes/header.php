<?php
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0;
$currentPage = basename($_SERVER['PHP_SELF']);
$pageMeta = appPageMeta([
    'title' => $pageTitle ?? null,
    'description' => $pageDescription ?? null,
    'type' => $pageType ?? null,
    'canonical' => $canonicalUrl ?? null,
    'image' => $pageImage ?? null,
]);
$isShopPage = in_array($currentPage, ['products.php', 'product-detail.php'], true);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo clean($pageMeta['title']); ?></title>
  <meta name="description" content="<?php echo clean($pageMeta['description']); ?>">
  <meta name="theme-color" content="#f8f5ef">
  <meta name="format-detection" content="telephone=no">
  <link rel="canonical" href="<?php echo clean($pageMeta['canonical']); ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <meta property="og:site_name" content="Arpan Atelier">
  <meta property="og:type" content="<?php echo clean($pageMeta['type']); ?>">
  <meta property="og:title" content="<?php echo clean($pageMeta['title']); ?>">
  <meta property="og:description" content="<?php echo clean($pageMeta['description']); ?>">
  <meta property="og:url" content="<?php echo clean($pageMeta['canonical']); ?>">
  <meta property="og:image" content="<?php echo clean($pageMeta['image']); ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?php echo clean($pageMeta['title']); ?>">
  <meta name="twitter:description" content="<?php echo clean($pageMeta['description']); ?>">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500;600;700&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?php echo clean(assetUrl('/assets/css/utilities.css')); ?>">
  <link rel="stylesheet" href="<?php echo clean(assetUrl('/assets/css/accessibility.css')); ?>">
  <link rel="stylesheet" href="<?php echo clean(assetUrl('/assets/css/style.css')); ?>">
  <?php if (!empty($structuredData)): ?>
    <script nonce="<?php echo clean(cspNonce()); ?>" type="application/ld+json"><?php echo json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
  <?php endif; ?>
</head>
<body class="font-body ivory">
  <a href="#main-content" class="aa-skip-link">Skip to content</a>
  <div id="app-wrapper" class="w-full">
    <nav class="aa-site-header fixed top-0 left-0 right-0 z-50 glass-effect" aria-label="Primary navigation">
      <div class="aa-site-header-inner max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
        <div class="aa-logo-wrap animate-slide-in">
          <a href="/" class="aa-logo-link">
            <img src="/assets/image/logo.png" alt="Arpan Atelier" class="aa-logo h-12 w-auto" width="96" height="64" decoding="async">
            <span class="aa-wordmark">
              <span>Arpan</span>
              <span>Atelier</span>
            </span>
          </a>
        </div>

        <div class="aa-desktop-nav hidden md:flex items-center space-x-10 animate-slide-in delay-100">
          <a href="/" class="<?php echo $currentPage === 'index.php' ? 'active' : ''; ?>" <?php echo $currentPage === 'index.php' ? 'aria-current="page"' : ''; ?>>Home</a>
          <a href="/products.php" class="<?php echo $isShopPage ? 'active' : ''; ?>" <?php echo $isShopPage ? 'aria-current="page"' : ''; ?>>Shop</a>
          <a href="/#about">About</a>
          <a href="/#contact">Contact</a>
        </div>

        <div class="aa-header-actions flex items-center space-x-4 animate-slide-in delay-200">
          <button id="mobileMenuButton" class="aa-icon-button md:hidden w-9 h-9 rounded-full border flex items-center justify-center hover:opacity-70" aria-label="Open menu" type="button" aria-expanded="false">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 7h16M4 12h16M4 17h16" />
            </svg>
          </button>
          <a href="/cart.php" id="cartButton" class="aa-cart-link relative transition-opacity duration-300 hover:opacity-90" aria-label="Shopping bag with <?php echo (int)$cartCount; ?> item<?php echo (int)$cartCount === 1 ? '' : 's'; ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
            </svg>
            <span class="aa-cart-count absolute -top-2 -right-2 w-4 h-4 text-xs flex items-center justify-center rounded-full" id="cartCount" aria-hidden="true"><?php echo $cartCount; ?></span>
          </a>
        </div>
      </div>

      <div id="mobileMenu" class="aa-mobile-menu md:hidden border-t px-6 pb-5" hidden>
        <div class="flex flex-col gap-4 pt-4">
          <a href="/" class="text-sm tracking-widest uppercase text-gray-700 <?php echo $currentPage === 'index.php' ? 'active' : ''; ?>" <?php echo $currentPage === 'index.php' ? 'aria-current="page"' : ''; ?>>Home</a>
          <a href="/products.php" class="text-sm tracking-widest uppercase text-gray-700 <?php echo $isShopPage ? 'active' : ''; ?>" <?php echo $isShopPage ? 'aria-current="page"' : ''; ?>>Shop</a>
          <a href="/#about" class="text-sm tracking-widest uppercase text-gray-700">About</a>
          <a href="/#contact" class="text-sm tracking-widest uppercase text-gray-700">Contact</a>
        </div>
      </div>
    </nav>
    <div class="aa-trust-strip" aria-label="Store promises">
      <span>WhatsApp confirmation</span>
      <span>Stock checked before delivery</span>
      <span>Nepal-wide delivery</span>
    </div>
    <main id="main-content">
