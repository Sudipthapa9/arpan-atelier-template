<?php
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

requireAjaxCSRFToken();

if (
    !rateLimitAction('cart_add', 60, 300)
    || !rateLimitPersistentAction($pdo, 'cart_add', clientIp(), 180, 300)
) {
    jsonResponse(['success' => false, 'message' => 'Too many cart requests. Please wait a moment.'], 429);
}

$productId = (int)($_POST['product_id'] ?? 0);
$size = clean($_POST['size'] ?? '');
$quantity = (int)($_POST['quantity'] ?? 1);

if (!$productId || !$size) {
    jsonResponse(['success' => false, 'message' => 'Missing required parameters'], 422);
}

if ($quantity < 1 || $quantity > 20) {
    jsonResponse(['success' => false, 'message' => 'Choose a quantity between 1 and 20.'], 422);
}

$result = addToCart($productId, $size, $quantity);
echo json_encode($result);
