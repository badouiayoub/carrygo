<?php
// Quick test to verify token lookup
header('Content-Type: text/plain; charset=utf-8');

$token_raw = $_GET['token'] ?? null;
if (!$token_raw) {
    echo "No token provided. Use: ?token=XXXXX\n";
    exit();
}

// Sanitize
$token_raw = preg_replace('/[^a-f0-9]/', '', $token_raw);
$token_hash = hash('sha256', $token_raw);

echo "Token (raw): " . $token_raw . "\n";
echo "Token length: " . strlen($token_raw) . "\n";
echo "Token hash: " . $token_hash . "\n\n";

// Connect DB
$mysqli = new mysqli('localhost', 'root', '', 'trans_world');
if ($mysqli->connect_errno) {
    echo "DB connection failed: " . $mysqli->connect_error . "\n";
    exit();
}

// Check if this exact hash exists
$stmt = $mysqli->prepare('SELECT id, user_id, expires_at, used_at FROM password_resets WHERE token_hash = ?');
$stmt->bind_param('s', $token_hash);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$stmt->close();

if ($row) {
    echo "✓ Token found in DB!\n";
    echo "  ID: " . $row['id'] . "\n";
    echo "  User: " . $row['user_id'] . "\n";
    echo "  Expires: " . $row['expires_at'] . "\n";
    echo "  Used: " . ($row['used_at'] ?? 'NULL') . "\n";
    echo "  Valid now? " . (strtotime($row['expires_at']) > time() ? 'YES' : 'NO (EXPIRED)') . "\n";
} else {
    echo "✗ Token NOT found in DB\n";
    echo "\nLast 3 tokens in DB:\n";
    $stmt = $mysqli->prepare('SELECT id, token_hash, expires_at, used_at FROM password_resets ORDER BY created_at DESC LIMIT 3');
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        echo "  Hash: " . substr($r['token_hash'], 0, 16) . "..., Expires: " . $r['expires_at'] . ", Used: " . ($r['used_at'] ?? 'NULL') . "\n";
    }
    $stmt->close();
}

$mysqli->close();
?>
