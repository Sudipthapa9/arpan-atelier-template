<?php
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

requireAjaxCSRFToken();

if (
    !rateLimitAction('cart_remove', 80, 300)
    || !rateLimitPersistentAction($pdo, 'cart_remove', clientIp(), 240, 300)
) {
    jsonResponse(['success' => false, 'message' => 'Too many cart requests. Please wait a moment.'], 429);
}

$cartKey = clean($_POST['cart_key'] ?? '');

if (!$cartKey) {
    jsonResponse(['success' => false, 'message' => 'Missing cart key'], 422);
}

$result = removeFromCart($cartKey);
$result['cart_count'] = getCartCount();
$subtotal = getCartSubtotal();
$result['totals'] = calculateOrderTotals($subtotal);
echo json_encode($result);
