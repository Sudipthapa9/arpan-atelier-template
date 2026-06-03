<?php
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

requireAjaxCSRFToken();

if (
    !rateLimitAction('cart_update', 80, 300)
    || !rateLimitPersistentAction($pdo, 'cart_update', clientIp(), 240, 300)
) {
    jsonResponse(['success' => false, 'message' => 'Too many cart requests. Please wait a moment.'], 429);
}

$cartKey = clean($_POST['cart_key'] ?? '');
$quantity = (int)($_POST['quantity'] ?? 0);

if (!$cartKey) {
    jsonResponse(['success' => false, 'message' => 'Missing cart key'], 422);
}

$result = updateCartItem($cartKey, $quantity);
$result['cart_count'] = getCartCount();
$subtotal = getCartSubtotal();
$result['totals'] = calculateOrderTotals($subtotal);
echo json_encode($result);
