<?php
require_once 'includes/bootstrap.php';
require_once 'includes/whatsapp-helper.php';

$cart = getCart();
if (empty($cart)) {
    header('Location: /cart.php');
    exit;
}

$subtotal = getCartSubtotal();
$totals = calculateOrderTotals($subtotal);
$csrfToken = generateCSRFToken();
$pageTitle = 'Checkout - Arpan Atelier';
$pageDescription = 'Complete your Arpan Atelier order request with delivery details before final WhatsApp confirmation.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Your checkout session expired. Please refresh and try again.';
    }

    if (!isset($error)) {
        $addressParts = array_filter([
            limitText(clean($_POST['address'] ?? ''), 160),
            limitText(clean($_POST['city'] ?? ''), 80),
            trim(limitText(clean($_POST['state'] ?? ''), 80) . ' ' . limitText(clean($_POST['zip'] ?? ''), 20))
        ]);

        $customerData = [
            'name' => limitText(clean($_POST['full_name'] ?? ''), 120),
            'email' => limitText(trim($_POST['email'] ?? ''), 255),
            'phone' => normalizePhoneNumber($_POST['phone'] ?? ''),
            'address' => implode(', ', $addressParts),
            'notes' => limitText(clean($_POST['notes'] ?? ''), 500)
        ];

        if (empty($customerData['name']) || empty($customerData['phone']) || empty($customerData['address'])) {
            $error = 'Please fill in your name, phone, and delivery address.';
        } elseif (!preg_match('/^\+?\d{7,15}$/', $customerData['phone'])) {
            $error = 'Enter a valid phone number for WhatsApp confirmation.';
        } elseif ($customerData['email'] !== '' && !filter_var($customerData['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address or leave it blank.';
        } elseif (!rateLimitPersistentAction($pdo, 'checkout_order', clientIp() . '|' . $customerData['phone'], 5, 900)) {
            $error = 'Too many checkout attempts. Please wait a few minutes and try again.';
        } else {
            $orderResult = createOrder($customerData, $cart, $totals);

            if ($orderResult['success']) {
                $orderItems = $orderResult['items'] ?? $cart;
                $orderTotals = $orderResult['totals'] ?? $totals;
                $message = "New Arpan Atelier Order\n\n";
                $message .= "Order Number: " . $orderResult['order_number'] . "\n";
                $message .= "Name: " . $customerData['name'] . "\n";
                $message .= "Phone: " . $customerData['phone'] . "\n";
                $message .= "Address: " . $customerData['address'] . "\n\n";
                $message .= "Order Details:\n";

                foreach ($orderItems as $item) {
                    $message .= "- " . $item['name'] . " (" . $item['size'] . ") x" . $item['quantity'] . " = Rs " . number_format($item['subtotal'], 2) . "\n";
                }

                $message .= "\nSubtotal: Rs " . number_format($orderTotals['subtotal'], 2);
                $message .= "\nTax: Rs " . number_format($orderTotals['tax'], 2);
                $message .= "\nShipping: Rs " . number_format($orderTotals['shipping'], 2);
                $message .= "\nTotal: Rs " . number_format($orderTotals['total'], 2) . "\n\n";

                if (!empty($customerData['notes'])) {
                    $message .= "Notes: " . $customerData['notes'];
                }

                clearCart();
                header('Location: ' . generateWhatsAppURL($message));
                exit;
            }

            $error = $orderResult['error'] ?? 'Failed to create order';
        }
    }
}

include 'includes/header.php';
?>

<section class="pt-32 pb-24 px-6">
  <div class="max-w-6xl mx-auto">
    <div class="aa-shop-head text-center mb-10">
      <p class="aa-section-kicker">Secure Request</p>
      <h1 class="aa-shop-title">Checkout</h1>
      <p>Place your order here, then confirm payment and delivery directly with Arpan Atelier on WhatsApp.</p>
      <div class="aa-trust-row">
        <span class="aa-trust-chip">No online payment yet</span>
        <span class="aa-trust-chip">WhatsApp confirmation</span>
        <span class="aa-trust-chip">Human checked order</span>
      </div>
    </div>

    <?php if (isset($error)): ?>
      <div class="mb-8 p-4 bg-red-500 bg-opacity-10 border border-red-500 rounded text-red-400 text-center" role="alert">
        <?php echo htmlspecialchars($error); ?>
      </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 lg:gap-12">
      <div class="lg:col-span-2">
        <form method="POST" action="" class="space-y-6">
          <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

          <div class="aa-panel p-6 md:p-8 rounded-lg">
            <div class="aa-checkout-title flex items-center gap-4 mb-7">
              <span class="aa-checkout-step">1</span>
              <h2>Contact</h2>
            </div>
            <div class="space-y-6">
              <div>
                <label for="checkoutFullName" class="block text-sm tracking-widest uppercase mb-2 text-gray-400">Full Name *</label>
                <input id="checkoutFullName" type="text" name="full_name" required autocomplete="name" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" class="aa-form-field px-6 py-4 text-sm">
              </div>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                  <label for="checkoutEmail" class="block text-sm tracking-widest uppercase mb-2 text-gray-400">Email</label>
                  <input id="checkoutEmail" type="email" name="email" autocomplete="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" class="aa-form-field px-6 py-4 text-sm">
                </div>
                <div>
                  <label for="checkoutPhone" class="block text-sm tracking-widest uppercase mb-2 text-gray-400">Phone *</label>
                  <input id="checkoutPhone" type="tel" name="phone" required autocomplete="tel" aria-describedby="checkoutPhoneHint" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" class="aa-form-field px-6 py-4 text-sm">
                  <p id="checkoutPhoneHint" class="aa-field-hint">Use the phone number you want us to confirm on WhatsApp.</p>
                </div>
              </div>
            </div>
          </div>

          <div class="aa-panel p-6 md:p-8 rounded-lg">
            <div class="aa-checkout-title flex items-center gap-4 mb-7">
              <span class="aa-checkout-step">2</span>
              <h2>Delivery</h2>
            </div>
            <div class="space-y-6">
              <div>
                <label for="checkoutAddress" class="block text-sm tracking-widest uppercase mb-2 text-gray-400">Street Address *</label>
                <input id="checkoutAddress" type="text" name="address" required autocomplete="street-address" value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>" class="aa-form-field px-6 py-4 text-sm">
              </div>
              <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                  <label for="checkoutCity" class="block text-sm tracking-widest uppercase mb-2 text-gray-400">City *</label>
                  <input id="checkoutCity" type="text" name="city" required autocomplete="address-level2" value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>" class="aa-form-field px-6 py-4 text-sm">
                </div>
                <div>
                  <label for="checkoutProvince" class="block text-sm tracking-widest uppercase mb-2 text-gray-400">Province</label>
                  <input id="checkoutProvince" type="text" name="state" autocomplete="address-level1" value="<?php echo htmlspecialchars($_POST['state'] ?? ''); ?>" class="aa-form-field px-6 py-4 text-sm">
                </div>
                <div>
                  <label for="checkoutZip" class="block text-sm tracking-widest uppercase mb-2 text-gray-400">Postal Code</label>
                  <input id="checkoutZip" type="text" name="zip" autocomplete="postal-code" value="<?php echo htmlspecialchars($_POST['zip'] ?? ''); ?>" class="aa-form-field px-6 py-4 text-sm">
                </div>
              </div>
            </div>
          </div>

          <div class="aa-panel p-6 md:p-8 rounded-lg">
            <div class="aa-checkout-title flex items-center gap-4 mb-7">
              <span class="aa-checkout-step">3</span>
              <h2>Notes</h2>
            </div>
            <label for="checkoutNotes" class="sr-only">Order notes</label>
            <textarea id="checkoutNotes" name="notes" rows="4" class="aa-form-field px-6 py-4 text-sm" placeholder="Sizing, delivery timing, or other notes"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
          </div>

          <button type="submit" class="w-full btn-primary py-5 text-sm tracking-[0.2em] uppercase font-medium">
            Create WhatsApp Order
          </button>
          <p class="aa-checkout-note">You are not paying online now. We confirm payment and delivery with you on WhatsApp.</p>
        </form>
      </div>

      <div class="lg:col-span-1">
        <div class="aa-summary-card aa-panel p-6 md:p-8 rounded-lg sticky top-24">
          <h2>Order Summary</h2>

          <div class="aa-summary-products space-y-5 mb-6 pb-6">
            <?php foreach ($cart as $item): ?>
              <div class="flex justify-between gap-4 text-sm">
                <div>
                  <p><?php echo clean($item['name']); ?></p>
                  <span>Size <?php echo clean($item['size']); ?> &middot; Qty <?php echo (int)$item['quantity']; ?></span>
                </div>
                <strong><?php echo formatPrice($item['price'] * $item['quantity']); ?></strong>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="aa-summary-lines space-y-3 mb-6 pb-6">
            <div class="flex justify-between">
              <span>Subtotal</span>
              <span><?php echo formatPrice($totals['subtotal']); ?></span>
            </div>
            <div class="flex justify-between">
              <span>Tax (13%)</span>
              <span><?php echo formatPrice($totals['tax']); ?></span>
            </div>
            <div class="flex justify-between">
              <span>Shipping</span>
              <span><?php echo formatPrice($totals['shipping']); ?></span>
            </div>
          </div>

          <div class="aa-summary-total flex justify-between">
            <span>Total</span>
            <span><?php echo formatPrice($totals['total']); ?></span>
          </div>

          <p class="aa-summary-note">Inventory is reserved when your order is created. Payment method and delivery details are confirmed on WhatsApp.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
