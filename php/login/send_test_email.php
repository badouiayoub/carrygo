<?php
header('Content-Type: application/json; charset=utf-8');

$cfgPath = __DIR__ . '/config.php';
if (!file_exists($cfgPath)) {
    echo json_encode(['ok' => false, 'error' => 'Missing config.php in php/login']);
    exit();
}
$config = include $cfgPath;
require_once __DIR__ . '/../../Mailer.php';

$to = $_GET['to'] ?? ($config['from_email'] ?? null);
$subject = $_GET['subject'] ?? 'Test email from TransWorld';
$body = $_GET['body'] ?? ('This is a test email sent at ' . date('c'));

if (empty($to)) {
    echo json_encode(['ok' => false, 'error' => 'No recipient specified']);
    exit();
}

try {
    $result = sendEmailDetailed($to, '', $subject, nl2br($body), $body);
    if (!$result['success']) {
        throw new RuntimeException($result['error'] ?: 'Email sending failed.');
    }

    echo json_encode(['ok' => true, 'message' => 'Email sent', 'to' => $to]);
} catch (Throwable $e) {
    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage(),
    ]);
}
