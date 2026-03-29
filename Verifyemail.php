<?php

require_once __DIR__ . '/Db.php';

$token = $_GET['token'] ?? '';
$uid = (int) ($_GET['uid'] ?? 0);

if ($token === '' || $uid <= 0) {
    showResult('error', 'Invalid verification link.');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE UserID = ? AND VerifyToken = ?');
$stmt->execute([$uid, $token]);
$user = $stmt->fetch();

if (!$user) {
    showResult('error', 'Verification link is invalid or has already been used.');
    exit;
}

if (($user['verified'] ?? 'no') === 'yes') {
    showResult('success', 'Your email has already been verified. Our team will now review your ID and activate your account.');
    exit;
}

if (new DateTime() > new DateTime($user['TokenExpiry'])) {
    showResult('expired', 'This verification link has expired. Please contact support.');
    exit;
}

$stmt = $pdo->prepare("UPDATE users SET verified = 'yes', VerifyToken = NULL, TokenExpiry = NULL WHERE UserID = ?");
$stmt->execute([$uid]);

showResult('success', 'Your email has been verified! Our team will now review your ID and activate your account.');

function showResult(string $type, string $message): void
{
    $colors = [
        'success' => ['#c9a84c', 'OK', 'Email Verified'],
        'already' => ['#4caf50', 'OK', 'Already Verified'],
        'expired' => ['#e57373', '!', 'Link Expired'],
        'error' => ['#e57373', 'X', 'Invalid Link'],
    ];

    [$accent, $icon, $title] = $colors[$type] ?? $colors['error'];

    echo "<!DOCTYPE html>
<html lang='en'>
<head>
  <meta charset='UTF-8'>
  <meta name='viewport' content='width=device-width,initial-scale=1'>
  <title>{$title} - CarryGo</title>
  <link rel='preconnect' href='https://fonts.googleapis.com'>
  <link href='https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600&family=Montserrat:wght@300;400;600&display=swap' rel='stylesheet'>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #0a0a0a;
      font-family: 'Montserrat', sans-serif;
      padding: 20px;
    }
    .card {
      max-width: 480px;
      width: 100%;
      background: #111;
      border: 1px solid #222;
      border-radius: 8px;
      padding: 60px 48px;
      text-align: center;
    }
    .icon {
      font-size: 56px;
      color: {$accent};
      margin-bottom: 24px;
      display: block;
    }
    h1 {
      font-family: 'Cormorant Garamond', serif;
      font-size: 28px;
      color: #e8dcc8;
      letter-spacing: 2px;
      margin-bottom: 16px;
    }
    p {
      color: #888;
      line-height: 1.7;
      font-size: 14px;
      margin-bottom: 36px;
    }
    .brand {
      font-size: 11px;
      letter-spacing: 4px;
      color: {$accent};
      margin-bottom: 32px;
    }
    a.btn {
      display: inline-block;
      background: {$accent};
      color: #0a0a0a;
      text-decoration: none;
      padding: 12px 32px;
      border-radius: 4px;
      font-weight: 600;
      letter-spacing: 2px;
      font-size: 12px;
    }
  </style>
</head>
<body>
  <div class='card'>
    <p class='brand'>CARRYGO</p>
    <span class='icon'>{$icon}</span>
    <h1>{$title}</h1>
    <p>{$message}</p>
    <a href='register.html' class='btn'>BACK TO HOME</a>
  </div>
</body>
</html>";
}
