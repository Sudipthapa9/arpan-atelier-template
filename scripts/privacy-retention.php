<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../admin/auth.php';

$dryRun = in_array('--dry-run', $argv, true);
$contactDays = 180;
$orderDays = 730;

foreach ($argv as $arg) {
    if (str_starts_with($arg, '--contact-days=')) {
        $contactDays = max(30, (int)substr($arg, 15));
    }
    if (str_starts_with($arg, '--order-days=')) {
        $orderDays = max(90, (int)substr($arg, 13));
    }
}

$contactCutoff = date('Y-m-d H:i:s', time() - ($contactDays * 86400));
$orderCutoff = date('Y-m-d H:i:s', time() - ($orderDays * 86400));

$contactStmt = $pdo->prepare("
    SELECT message_id
    FROM contact_messages
    WHERE status = 'archived'
      AND redacted_at IS NULL
      AND updated_at < ?
");
$contactStmt->execute([$contactCutoff]);
$contactIds = array_map('intval', $contactStmt->fetchAll(PDO::FETCH_COLUMN));

$customerStmt = $pdo->prepare("
    SELECT DISTINCT c.customer_id
    FROM customers c
    INNER JOIN orders o ON c.customer_id = o.customer_id
    WHERE c.anonymized_at IS NULL
    GROUP BY c.customer_id
    HAVING MAX(o.order_date) < ?
");
$customerStmt->execute([$orderCutoff]);
$customerIds = array_map('intval', $customerStmt->fetchAll(PDO::FETCH_COLUMN));

echo "Privacy retention " . ($dryRun ? 'dry run' : 'apply') . "\n";
echo "Archived contact messages to redact: " . count($contactIds) . "\n";
echo "Inactive customers to redact: " . count($customerIds) . "\n";

if ($dryRun) {
    exit(0);
}

foreach ($contactIds as $messageId) {
    redactContactMessage($pdo, $messageId);
}

foreach ($customerIds as $customerId) {
    redactCustomerData($pdo, $customerId);
}

echo "Privacy retention completed.\n";
