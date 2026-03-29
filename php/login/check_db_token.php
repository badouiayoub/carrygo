<?php
// Direct DB check
header('Content-Type: text/plain; charset=utf-8');

$token_hash_search = $_GET['hash'] ?? 'ac63cd2c4dc81758869edd0060aa13aca44cdcbe20526ddc95c974b58d254723';

$mysqli = new mysqli('localhost', 'root', '', 'trans_world');
if ($mysqli->connect_errno) {
    echo "DB connection failed\n";
    exit();
}

echo "Searching for hash: " . $token_hash_search . "\n";
echo "Hash length: " . strlen($token_hash_search) . "\n\n";

// Query 1: Direct no-WHERE select
echo "=== All tokens for user_id=1 (last 3) ===\n";
$stmt = $mysqli->prepare('SELECT id, token_hash, LENGTH(token_hash) as hash_len, expires_at, used_at FROM password_resets WHERE user_id = 1 ORDER BY created_at DESC LIMIT 3');
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    echo "ID: " . $row['id'] . "\n";
    echo "  Hash: " . $row['token_hash'] . "\n";
    echo "  Hash length: " . $row['hash_len'] . "\n";
    echo "  Matches search? " . ($row['token_hash'] === $token_hash_search ? "YES" : "NO") . "\n";
    echo "  Expires: " . $row['expires_at'] . "\n";
    echo "  Used: " . ($row['used_at'] ?? 'NULL') . "\n";
    echo "  Expired now? " . (strtotime($row['expires_at']) > time() ? "NO" : "YES") . "\n";
    echo "\n";
}
$stmt->close();

// Query 2: Try with prepared statement like reset-password.php does
echo "=== Query with prepared statement ===\n";
$stmt = $mysqli->prepare('SELECT id, user_id FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1');
if (!$stmt) {
    echo "Prepare failed: " . $mysqli->error . "\n";
    exit();
}
$stmt->bind_param('s', $token_hash_search);
if (!$stmt->execute()) {
    echo "Execute failed: " . $stmt->error . "\n";
    exit();
}
$res = $stmt->get_result();
$row = $res->fetch_assoc();
if ($row) {
    echo "FOUND: ID=" . $row['id'] . "\n";
} else {
    echo "NOT FOUND (0 rows)\n";
}
$stmt->close();

// Query 3: Check the NEWEST token
echo "\n=== Check NEWEST token (ID 19) ===\n";
$stmt = $mysqli->prepare('SELECT id, token_hash, expires_at, NOW() as db_now FROM password_resets WHERE user_id = 1 ORDER BY created_at DESC LIMIT 1');
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    $newest_hash = $row['token_hash'];
    echo "Newest token ID, Hash: " . substr($newest_hash, 0, 16) . "...\n";
    echo "Expires: " . $row['expires_at'] . "\n";
    echo "DB NOW: " . $row['db_now'] . "\n";
    echo "Expired? " . (strtotime($row['expires_at']) > strtotime($row['db_now']) ? "NO (valid)" : "YES (expired)") . "\n";
    
    // Try query with this hash
    echo "\nTrying prepared statement with newest hash:\n";
    $stmt2 = $mysqli->prepare('SELECT id FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()');
    $stmt2->bind_param('s', $newest_hash);
    $stmt2->execute();
    $res2 = $stmt2->get_result();
    if ($res2->fetch_assoc()) {
        echo "✓ FOUND!\n";
    } else {
        echo "✗ NOT FOUND\n";
    }
    $stmt2->close();
} else {
    echo "No tokens found\n";
}
$stmt->close();

$mysqli->close();
?>
