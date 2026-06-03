<?php
require_once 'auth.php';
requireAdmin('messages.manage');

$csrfToken = generateCSRFToken();
$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : '';
$allowedStatuses = ['new', 'read', 'replied', 'archived'];
$canRedactMessages = adminHasPermission('messages.redact');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['redact_message'])) {
    if (!$canRedactMessages) {
        denyAdminAccess();
    }

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token';
    } else {
        $messageId = (int)$_POST['redact_message'];
        redactContactMessage($pdo, $messageId);
        logAdminActivity('redact_contact_message', 'contact_message', $messageId, 'Contact message redacted.');
        header('Location: contact-messages.php?redacted=1');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark'], $_POST['id'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token';
    } else {
        $messageId = (int)$_POST['id'];
        $newStatus = trim($_POST['mark']);

        if ($messageId > 0 && in_array($newStatus, $allowedStatuses, true)) {
            $updateStmt = $pdo->prepare("UPDATE contact_messages SET status = ? WHERE message_id = ?");
            $updateStmt->execute([$newStatus, $messageId]);
            logAdminActivity('update_contact_message', 'contact_message', $messageId, 'Message marked ' . $newStatus . '.');
        }

        header('Location: contact-messages.php');
        exit;
    }
}

$where = '';
$params = [];

if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $where = 'WHERE status = ?';
    $params[] = $statusFilter;
}

try {
    $stmt = $pdo->prepare("
        SELECT *
        FROM contact_messages
        $where
        ORDER BY created_at DESC
        LIMIT 100
    ");
    $stmt->execute($params);
    $messages = $stmt->fetchAll();

    $stats = $pdo->query("
        SELECT
            COUNT(*) AS total_messages,
            SUM(status = 'new') AS new_messages,
            SUM(status = 'replied') AS replied_messages
        FROM contact_messages
    ")->fetch();
} catch (PDOException $e) {
    $messages = [];
    $stats = ['total_messages' => 0, 'new_messages' => 0, 'replied_messages' => 0];
    error_log('Contact messages load failed: ' . $e->getMessage());
    $error = 'Failed to load contact messages.';
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Contact Messages</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(assetUrl('/admin/assets/admin.css')); ?>">
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; }
        .header { background: #2c3e50; color: white; padding: 15px 30px; display: flex; justify-content: space-between; }
        .nav { background: #34495e; padding: 10px 30px; display: flex; gap: 20px; flex-wrap: wrap; }
        .nav a { color: white; text-decoration: none; padding: 8px 16px; border-radius: 4px; }
        .nav a:hover, .nav a.active { background: #2c3e50; }
        .container { max-width: 1400px; margin: 0 auto; padding: 30px; }
        .page-head { display: flex; justify-content: space-between; gap: 20px; flex-wrap: wrap; margin-bottom: 24px; }
        .page-head h1 { color: #111; margin-bottom: 6px; }
        .stats { display: grid; grid-template-columns: repeat(3, minmax(160px, 1fr)); gap: 14px; margin-bottom: 24px; }
        .stat { background: white; border-radius: 8px; padding: 18px; box-shadow: 0 2px 4px rgba(0,0,0,.08); }
        .stat span { display: block; color: #666; font-size: 12px; text-transform: uppercase; margin-bottom: 8px; }
        .stat strong { color: #2c3e50; font-size: 28px; }
        .filters { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 18px; }
        .filters a { background: white; border: 1px solid #ddd; color: #333; padding: 10px 14px; border-radius: 4px; text-decoration: none; }
        .filters a.active { background: #2c3e50; color: white; border-color: #2c3e50; }
        .message-list { display: grid; gap: 16px; }
        .message-card { background: white; border-radius: 8px; padding: 22px; box-shadow: 0 2px 4px rgba(0,0,0,.08); border-left: 4px solid #d8c197; }
        .message-card.new { border-left-color: #e67e22; }
        .message-top { display: flex; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 14px; }
        .message-top h3 { color: #111; margin-bottom: 6px; }
        .meta { color: #666; font-size: 13px; line-height: 1.7; }
        .badge { display: inline-block; padding: 5px 10px; border-radius: 999px; background: #eee; color: #333; font-size: 12px; text-transform: uppercase; }
        .badge.new { background: #fff2df; color: #a05a00; }
        .message-body { color: #333; line-height: 1.7; white-space: pre-wrap; margin: 14px 0; }
        .actions { display: flex; flex-wrap: wrap; gap: 8px; padding-top: 14px; border-top: 1px solid #eee; }
        .actions a { color: #2c3e50; font-weight: 700; text-decoration: none; font-size: 13px; }
        .empty { background: white; padding: 40px; border-radius: 8px; text-align: center; color: #666; }
        .error { background: #ffe5e5; color: #a92727; padding: 14px; border-radius: 6px; margin-bottom: 18px; }
        .success { background: #e9f6e7; color: #2d6b2d; padding: 14px; border-radius: 6px; margin-bottom: 18px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Arpan Atelier Admin</h2>
        <a href="logout.php" style="color:white;">Logout</a>
    </div>
    <div class="nav">
        <a href="index.php">Dashboard</a>
        <a href="products.php">Products</a>
        <a href="categories.php">Categories</a>
        <a href="orders.php">Orders</a>
        <a href="customers.php">Customers</a>
        <a href="contact-messages.php" class="active">Messages</a>
    </div>

    <div class="container">
        <div class="page-head">
            <div>
                <h1>Contact Messages</h1>
                <p class="meta">Customer questions from the storefront contact form.</p>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="error"><?php echo h($error); ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['redacted'])): ?>
            <div class="success">Contact message personal data redacted.</div>
        <?php endif; ?>

        <div class="stats">
            <div class="stat"><span>Total</span><strong><?php echo (int)$stats['total_messages']; ?></strong></div>
            <div class="stat"><span>New</span><strong><?php echo (int)$stats['new_messages']; ?></strong></div>
            <div class="stat"><span>Replied</span><strong><?php echo (int)$stats['replied_messages']; ?></strong></div>
        </div>

        <div class="filters">
            <a href="contact-messages.php" class="<?php echo $statusFilter === '' ? 'active' : ''; ?>">All</a>
            <?php foreach ($allowedStatuses as $status): ?>
                <a href="contact-messages.php?status=<?php echo urlencode($status); ?>" class="<?php echo $statusFilter === $status ? 'active' : ''; ?>"><?php echo ucfirst($status); ?></a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($messages)): ?>
            <div class="empty">No contact messages yet.</div>
        <?php else: ?>
            <div class="message-list">
                <?php foreach ($messages as $message): ?>
                    <div class="message-card <?php echo h($message['status']); ?>">
                        <div class="message-top">
                            <div>
                                <h3><?php echo h($message['subject']); ?></h3>
                                <div class="meta">
                                    <?php echo h($message['full_name']); ?> |
                                    <?php echo h($message['email'] ?: 'No email'); ?> |
                                    <?php echo h($message['phone'] ?: 'No phone'); ?><br>
                                    <?php echo h($message['created_at']); ?>
                                </div>
                            </div>
                            <span class="badge <?php echo h($message['status']); ?>"><?php echo h($message['status']); ?></span>
                        </div>
                        <div class="message-body"><?php echo h($message['message']); ?></div>
                        <div class="actions">
                            <?php if (!empty($message['phone'])): ?>
                                <a href="https://wa.me/<?php echo preg_replace('/\D+/', '', $message['phone']); ?>" target="_blank" rel="noopener">Reply on WhatsApp</a>
                            <?php endif; ?>
                            <?php if (!empty($message['email'])): ?>
                                <a href="mailto:<?php echo h($message['email']); ?>?subject=Re:%20<?php echo rawurlencode($message['subject']); ?>">Reply by Email</a>
                            <?php endif; ?>
                            <?php foreach (['read' => 'Mark Read', 'replied' => 'Mark Replied', 'archived' => 'Archive'] as $mark => $label): ?>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="csrf_token" value="<?php echo h($csrfToken); ?>">
                                    <input type="hidden" name="id" value="<?php echo (int)$message['message_id']; ?>">
                                    <input type="hidden" name="mark" value="<?php echo h($mark); ?>">
                                    <button type="submit" class="link-button"><?php echo h($label); ?></button>
                                </form>
                            <?php endforeach; ?>
                            <?php if ($canRedactMessages && empty($message['redacted_at'])): ?>
                                <form method="POST" style="display:inline" data-confirm="Redact this contact message permanently?">
                                    <input type="hidden" name="csrf_token" value="<?php echo h($csrfToken); ?>">
                                    <input type="hidden" name="redact_message" value="<?php echo (int)$message['message_id']; ?>">
                                    <button type="submit" class="link-button">Redact</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <script src="<?php echo htmlspecialchars(assetUrl('/admin/assets/admin.js')); ?>"></script>
</body>
</html>
