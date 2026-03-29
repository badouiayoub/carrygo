<?php
// Simple reset-password handler: GET shows form, POST validates token and updates password
// Note: In production, serve this over HTTPS and add CSRF protections.

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $token = $_GET['token'] ?? '';
    $token = preg_replace('/[^a-f0-9]/', '', $token); // sanitize to hex only
    ?><!doctype html>
    <html lang="en">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width,initial-scale=1">
      <title>Reset Password</title>
      <style>
        body{font-family:Arial,Helvetica,sans-serif;background:#f6f8fb;padding:20px}
        .card{max-width:420px;margin:40px auto;padding:20px;background:#fff;border-radius:8px;box-shadow:0 8px 24px rgba(16,24,40,0.06)}
        input{width:100%;padding:10px;margin:8px 0;border:1px solid #dfe7f2;border-radius:6px}
        button{width:100%;padding:10px;background:#2563eb;color:#fff;border:none;border-radius:6px}
        .note{font-size:13px;color:#556}
      </style>
    </head>
    <body>
      <div class="card">
        <h2>Reset Password</h2>
        <p class="note">Enter a new password for your account.</p>
        <form method="post" action="reset-password.php">
          <input type="hidden" name="token" value="<?php echo $token; ?>">
          <label>New password</label>
          <input type="password" name="password" required minlength="8">
          <label>Confirm password</label>
          <input type="password" name="password_confirm" required minlength="8">
          <button type="submit">Change password</button>
        </form>
      </div>
    </body>
    </html>
    <?php
    exit();
}

// POST: process password change
$token = $_POST['token'] ?? null;
$password = $_POST['password'] ?? null;
$password_confirm = $_POST['password_confirm'] ?? null;

// DEBUG: Log what we received
$debugLog = date('Y-m-d H:i:s') . " POST received:\n";
$debugLog .= "  Token (raw): " . ($token ? substr($token, 0, 20) . "..." : "NULL") . " (len: " . strlen($token ?? '') . ")\n";
$debugLog .= "  Password: " . (strlen($password ?? '') > 0 ? "***" : "NULL") . "\n";
file_put_contents(__DIR__ . '/php/login/reset_debug.log', $debugLog, FILE_APPEND);

$isFormSubmit = true;

if (empty($token) || empty($password) || $password !== $password_confirm) {
  if ($isFormSubmit) {
    http_response_code(400);
    echo '<!doctype html><html><body><p>Invalid input or passwords do not match. <a href="javascript:history.back()">Go back</a></p></body></html>';
    exit();
  }
  http_response_code(400);
  echo json_encode(['status' => 'error', 'message' => 'Invalid input or passwords do not match']);
  exit();
}

if (strlen($password) < 8) {
  if ($isFormSubmit) {
    http_response_code(400);
    echo '<!doctype html><html><body><p>Password must be at least 8 characters. <a href="javascript:history.back()">Go back</a></p></body></html>';
    exit();
  }
  http_response_code(400);
  echo json_encode(['status' => 'error', 'message' => 'Password must be at least 8 characters']);
  exit();
}

// DB config
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'trans_world';

$mysqli = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($mysqli->connect_errno) {
  if ($isFormSubmit) {
    http_response_code(500);
    echo '<!doctype html><html><body><p>Database connection failed. Please try again later.</p></body></html>';
    exit();
  }
  http_response_code(500);
  echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
  exit();
}

$token_hash = hash('sha256', $token);

// DEBUG: Log hash computation
$debugLog = "  Token hash: " . $token_hash . "\n";
file_put_contents(__DIR__ . '/php/login/reset_debug.log', $debugLog, FILE_APPEND);

// Find valid token
$stmt = $mysqli->prepare('SELECT id, user_id FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1');
if (!$stmt) {
  $debugLog = "Query prepare FAILED: " . $mysqli->error . "\n";
  file_put_contents(__DIR__ . '/php/login/reset_debug.log', $debugLog, FILE_APPEND);
  if ($isFormSubmit) {
    http_response_code(500);
    echo '<!doctype html><html><body><p>Server error. Please try again later.</p></body></html>';
    $mysqli->close();
    exit();
  }
  http_response_code(500);
  echo json_encode(['status' => 'error', 'message' => 'Query prepare failed']);
  $mysqli->close();
  exit();
}
$stmt->bind_param('s', $token_hash);
$result_exec = $stmt->execute();
$debugLog = "Query execute: " . ($result_exec ? "SUCCESS" : "FAILED: " . $stmt->error) . "\n";
file_put_contents(__DIR__ . '/php/login/reset_debug.log', $debugLog, FILE_APPEND);

$res = $stmt->get_result();
$row = $res->fetch_assoc();
$debugLog = "Rows found: " . ($row ? "1 (id=" . $row['id'] . ")" : "0") . "\n";
file_put_contents(__DIR__ . '/php/login/reset_debug.log', $debugLog, FILE_APPEND);
$stmt->close();

if (!$row) {
  $debugLog = "ERROR: Token not found, showing error page\n";
  file_put_contents(__DIR__ . '/php/login/reset_debug.log', $debugLog, FILE_APPEND);
  if ($isFormSubmit) {
    http_response_code(400);
    echo '<!doctype html><html><body><p>Invalid or expired token. <a href="/senior/forgot-password.html">Request a new link</a></p></body></html>';
    $mysqli->close();
    exit();
  }
  http_response_code(400);
  echo json_encode(['status' => 'error', 'message' => 'Invalid or expired token']);
  $mysqli->close();
  exit();
}

$userId = $row['user_id'];

// Hash new password
$newHash = password_hash($password, PASSWORD_DEFAULT);

// Update user's password
$up = $mysqli->prepare('UPDATE users SET PasswordHash = ? WHERE UserID = ?');
if (!$up) {
  if ($isFormSubmit) {
    http_response_code(500);
    echo '<!doctype html><html><body><p>Failed to update password. Please try again later.</p></body></html>';
    $mysqli->close();
    exit();
  }
  http_response_code(500);
  echo json_encode(['status' => 'error', 'message' => 'Failed to prepare update']);
  $mysqli->close();
  exit();
}
$up->bind_param('si', $newHash, $userId);
$ok = $up->execute();
$up->close();

if (!$ok) {
  if ($isFormSubmit) {
    http_response_code(500);
    echo '<!doctype html><html><body><p>Failed to update password. Please try again later.</p></body></html>';
    $mysqli->close();
    exit();
  }
  http_response_code(500);
  echo json_encode(['status' => 'error', 'message' => 'Failed to update password']);
  $mysqli->close();
  exit();
}

// Mark token used
$mark = $mysqli->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');
if ($mark) {
  $mark->bind_param('i', $row['id']);
  $mark->execute();
  $mark->close();
}

// Optionally invalidate other tokens
$inv = $mysqli->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL');
if ($inv) {
  $inv->bind_param('i', $userId);
  $inv->execute();
  $inv->close();
}

$mysqli->close();

// If form submission, show friendly HTML success and redirect to login
if ($isFormSubmit) {
  $loginUrl = '/senior/index.html';
  echo '<!doctype html><html><head><meta http-equiv="refresh" content="4;url=' . htmlspecialchars($loginUrl) . '"><title>Password Changed</title><style>body{font-family:Arial,Helvetica,sans-serif;background:#f6f8fb;padding:30px} .card{max-width:520px;margin:40px auto;padding:24px;background:#fff;border-radius:10px;box-shadow:0 10px 30px rgba(16,24,40,0.06);text-align:center} a{color:#2563eb}</style></head><body><div class="card"><h2>Password updated</h2><p>Your password was updated successfully. You will be redirected to the login page shortly.</p><p><a href="' . htmlspecialchars($loginUrl) . '">Go to login now</a></p></div></body></html>';
  exit();
}

// otherwise (API) return JSON
echo json_encode(['status' => 'ok', 'message' => 'Password updated successfully']);
exit();
