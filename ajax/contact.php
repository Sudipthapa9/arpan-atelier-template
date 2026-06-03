<?php
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

requireAjaxCSRFToken();

if (
    !rateLimitAction('contact_submit', 5, 600)
    || !rateLimitPersistentAction($pdo, 'contact_submit', clientIp(), 10, 600)
) {
    jsonResponse(['success' => false, 'message' => 'Too many messages. Please wait and try again.'], 429);
}

$fullName = limitText(clean($_POST['full_name'] ?? ''), 120);
$email = limitText(trim($_POST['email'] ?? ''), 255);
$subject = limitText(clean($_POST['subject'] ?? ''), 160);
$message = limitText(clean($_POST['message'] ?? ''), 2000);

if ($fullName === '' || $email === '' || $subject === '' || $message === '') {
    jsonResponse(['success' => false, 'message' => 'Please fill in your name, email, subject, and message.'], 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Enter a valid email address.'], 422);
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO contact_messages (
            full_name, email, phone, subject, message, ip_address, user_agent
        ) VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $fullName,
        $email,
        null,
        $subject,
        $message,
        $_SERVER['REMOTE_ADDR'] ?? null,
        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)
    ]);

    echo json_encode(['success' => true, 'message' => 'Message sent. We will reply soon.']);
} catch (PDOException $e) {
    error_log('Contact message error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not send your message right now.']);
}
?>
