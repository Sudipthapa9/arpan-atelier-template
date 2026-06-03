    </main>
    <footer class="aa-footer py-14 px-6">
      <div class="max-w-7xl mx-auto">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-10 mb-12">
          <div>
            <h4 class="font-display text-2xl tracking-[0.16em] mb-5">Arpan Atelier</h4>
            <p class="text-sm font-light leading-relaxed">Premium clothing shaped around clean silhouettes, careful details, and everyday confidence.</p>
            <p class="aa-footer-contact">hello@arpanatelier.com</p>
          </div>

          <div>
            <h5 class="aa-footer-heading">Shop</h5>
            <ul class="space-y-3">
              <li><a href="/products.php">All Products</a></li>
              <li><a href="/products.php?category=outerwear">Outerwear</a></li>
              <li><a href="/products.php?category=essentials">Essentials</a></li>
              <li><a href="/products.php?category=accessories">Accessories</a></li>
            </ul>
          </div>

          <div>
            <h5 class="aa-footer-heading">Company</h5>
            <ul class="space-y-3">
              <li><a href="/#about">About Us</a></li>
              <li><a href="/#contact">Contact</a></li>
            </ul>
          </div>

          <div>
            <h5 class="aa-footer-heading">Connect</h5>
            <div class="flex space-x-3">
              <a href="https://www.instagram.com/arpanatelier.store?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==" class="aa-social-link" target="_blank" rel="noopener" aria-label="Instagram">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z" />
                </svg>
              </a>

              <a href="https://www.facebook.com/profile.php?id=61587626483602" class="aa-social-link" target="_blank" rel="noopener" aria-label="Facebook">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M22 12.07C22 6.48 17.52 2 12 2S2 6.48 2 12.07c0 5.02 3.66 9.18 8.44 9.93v-7.02H7.9v-2.91h2.54V9.8c0-2.5 1.49-3.89 3.77-3.89 1.09 0 2.23.19 2.23.19v2.45h-1.26c-1.24 0-1.63.77-1.63 1.56v1.87h2.78l-.44 2.91h-2.34V22c4.78-.75 8.44-4.91 8.44-9.93z"/>
                </svg>
              </a>

            </div>
          </div>
        </div>

        <div class="aa-footer-bottom pt-7 flex flex-col md:flex-row justify-between items-center gap-4">
          <p class="text-xs tracking-wide">&copy; <?php echo date('Y'); ?> Arpan Atelier. All rights reserved.</p>
          <div class="flex flex-wrap justify-center gap-5">
            <a href="https://github.com/Sudipthapa9" target="_blank" rel="noopener">Developed By</a>
            <a href="/privacy.php">Privacy Policy</a>
            <a href="/terms.php">Terms of Service</a>
          </div>
        </div>
      </div>
    </footer>
  </div>

  <script src="<?php echo clean(assetUrl('/assets/vendor/jquery-3.7.1.min.js')); ?>"></script>
  <script src="<?php echo clean(assetUrl('/assets/js/main.js')); ?>"></script>
  <?php if (isset($additionalScripts)): ?>
    <?php foreach ($additionalScripts as $script): ?>
      <script src="<?php echo clean(assetUrl($script)); ?>"></script>
    <?php endforeach; ?>
  <?php endif; ?>
</body>
</html>
