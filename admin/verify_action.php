<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../Mailer.php';

$userId = (int) ($_POST['user_id'] ?? 0);
$status = $_POST['status'] ?? '';
$reason = trim($_POST['reason'] ?? '');

if ($userId <= 0) {
    die('Bad request');
}

$stmt = $pdo->prepare('SELECT FullName, Email FROM users WHERE UserID = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    die('User not found');
}

if ($status === 'accepted') {
    $stmt = $pdo->prepare("UPDATE users SET verified = 'yes', Status = 'Active' WHERE UserID = ?");
    $stmt->execute([$userId]);
    $subject = 'Your verification was accepted';
    $body = '<p>Hello ' . htmlspecialchars($user['FullName']) . ",</p>\n"
        . '<p>Your account verification is <b>ACCEPTED</b>. You can now use all features.</p>';
} else {
    $stmt = $pdo->prepare("UPDATE users SET verified = 'no', Status = 'Suspended' WHERE UserID = ?");
    $stmt->execute([$userId]);
    $safeReason = htmlspecialchars($reason ?: 'No reason provided');
    $subject = 'Your verification was rejected';
    $body = '<p>Hello ' . htmlspecialchars($user['FullName']) . ",</p>\n"
        . '<p>Your account verification is <b>REJECTED</b>.</p>'
        . "<p><b>Reason:</b> {$safeReason}</p>";
}

$mailResult = sendEmailDetailed($user['Email'], $user['FullName'], $subject, $body);
if (!$mailResult['success']) {
    die('Email failed: ' . $mailResult['error']);
}

header('Location: pending_users.php');
exit;
