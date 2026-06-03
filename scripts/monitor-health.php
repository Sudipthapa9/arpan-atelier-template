<?php

require_once __DIR__ . '/../includes/logging.php';

$baseUrl = rtrim(getenv('APP_BASE_URL') ?: getenv('SITE_URL') ?: 'http://localhost:8000', '/');
$token = getenv('HEALTH_CHECK_TOKEN') ?: '';
$alertWebhook = getenv('ALERT_WEBHOOK_URL') ?: '';
$url = $baseUrl . '/health.php';
if ($token !== '') {
    $url .= '?token=' . rawurlencode($token);
}

$context = stream_context_create([
    'http' => [
        'ignore_errors' => true,
        'timeout' => 10,
        'header' => $token !== '' ? 'X-Health-Check-Token: ' . $token : '',
    ],
]);

$body = @file_get_contents($url, false, $context);
$headers = $http_response_header ?? [];
$statusLine = $headers[0] ?? '';
preg_match('/\s(\d{3})\s/', $statusLine, $statusMatch);
$statusCode = isset($statusMatch[1]) ? (int)$statusMatch[1] : 0;
$payload = json_decode((string)$body, true);
$isHealthy = $statusCode >= 200 && $statusCode < 300 && is_array($payload) && ($payload['status'] ?? '') === 'ok';

if ($isHealthy) {
    appLog('info', 'Health monitor check passed', [
        'base_url' => $baseUrl,
        'status_code' => $statusCode,
    ]);
    echo "Health monitor passed for {$baseUrl}.\n";
    exit(0);
}

$message = 'Health monitor check failed';
$context = [
    'base_url' => $baseUrl,
    'status_code' => $statusCode,
    'response' => is_string($body) ? substr($body, 0, 500) : null,
];
appLog('critical', $message, $context);

if ($alertWebhook !== '') {
    $alertPayload = json_encode([
        'text' => $message,
        'base_url' => $baseUrl,
        'status_code' => $statusCode,
        'request_id' => appRequestId(),
    ], JSON_UNESCAPED_SLASHES);

    $alertContext = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\nContent-Length: " . strlen((string)$alertPayload),
            'content' => $alertPayload,
            'timeout' => 5,
            'ignore_errors' => true,
        ],
    ]);
    @file_get_contents($alertWebhook, false, $alertContext);
}

fwrite(STDERR, "{$message} for {$baseUrl}.\n");
exit(1);
