<?php
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

requireAjaxCSRFToken();

if (
    !rateLimitAction('newsletter_submit', 5, 600)
    || !rateLimitPersistentAction($pdo, 'newsletter_submit', clientIp(), 20, 600)
) {
    jsonResponse(['success' => false, 'message' => 'Too many signup attempts. Please wait and try again.'], 429);
}

$email = limitText(trim($_POST['email'] ?? ''), 255);

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Enter a valid email address.'], 422);
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO newsletter_subscribers (email, is_active)
        VALUES (?, 1)
        ON DUPLICATE KEY UPDATE is_active = 1, unsubscribed_at = NULL
    ");
    $stmt->execute([$email]);

    echo json_encode(['success' => true, 'message' => 'Subscribed.']);
} catch (PDOException $e) {
    error_log('Newsletter subscribe error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not subscribe right now.']);
}
?>
