<?php
header('Content-Type: application/json; charset=utf-8');

$configPath = __DIR__ . '/config.php';
if (!file_exists($configPath)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing config.php']);
    exit();
}
$config = include $configPath;
require_once __DIR__ . '/../../Mailer.php';

$input = json_decode(file_get_contents('php://input'), true);
$email = $input['email'] ?? $_POST['email'] ?? null;
$email = trim($email ?? '');

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'A valid email is required']);
    exit();
}

$mysqli = new mysqli('localhost', 'root', '', 'trans_world');
if ($mysqli->connect_errno) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit();
}

$stmt = $mysqli->prepare('SELECT UserID FROM users WHERE Email = ? LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$stmt->close();

if (!$user) {
    echo json_encode(['status' => 'ok', 'message' => 'If an account exists, a reset link has been sent.']);
    $mysqli->close();
    exit();
}
$userId = $user['UserID'];

$createSql = "CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent VARCHAR(255) DEFAULT NULL,
    INDEX(user_id),
    INDEX(token_hash),
    CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(UserID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$mysqli->query($createSql);

try {
    $tokenRaw = bin2hex(random_bytes(32));
} catch (Exception $e) {
    $tokenRaw = bin2hex(openssl_random_pseudo_bytes(32));
}
$tokenHash = hash('sha256', $tokenRaw);
$ip = $_SERVER['REMOTE_ADDR'] ?? null;
$ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);

$insert = $mysqli->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at, created_at, ip_address, user_agent) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR), NOW(), ?, ?)');
$insert->bind_param('isss', $userId, $tokenHash, $ip, $ua);
$insert->execute();
$insert->close();

$siteUrl = rtrim($config['site_url'], '/');
$resetLink = $siteUrl . '/reset-password.php?token=' . $tokenRaw;

$htmlBody = "
<h2>Password Reset Request</h2>
<p>Hello,</p>
<p>We received a request to reset your password.</p>
<p>
    <a href='$resetLink' style='background:#007bff;color:white;padding:10px 15px;
    text-decoration:none;border-radius:5px;'>
    Reset Password
    </a>
</p>
<p>This link expires in 1 hour.</p>
<br>
<p>TransWorld Team</p>
";

$mailResult = sendEmailDetailed($email, '', 'TransWorld Password Reset', $htmlBody);

if ($mailResult['success']) {
    $htmlContent = "
    <div style='background-color: #d4edda; border: 1px solid #c3e6cb; border-radius: 8px; padding: 20px; color: #155724; font-family: Arial, sans-serif; max-width: 500px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);'>
        <h3 style='margin-top: 0; color: #155724; display: flex; align-items: center;'>
            <span style='font-size: 24px; margin-right: 10px;'>Sent</span> Email Sent Successfully
        </h3>
        <p style='margin: 15px 0; font-size: 16px;'>Password reset link has been sent to your email address.</p>
        <div style='background-color: rgba(255,255,255,0.5); padding: 12px; border-left: 4px solid #28a745; border-radius: 4px; margin: 15px 0;'>
            <p style='margin: 5px 0;'><strong>Email:</strong> " . htmlspecialchars($email) . "</p>
            <p style='margin: 5px 0;'><strong>Sent:</strong> " . date('M d, Y - h:i A') . "</p>
            <p style='margin: 5px 0;'><strong>Expires In:</strong> 1 hour</p>
        </div>
        <p style='margin: 10px 0; font-size: 14px; color: #155724;'>Please check your email inbox and click the reset link to proceed.</p>
    </div>";

    echo json_encode([
        'status' => 'ok',
        'message' => 'Password reset link has been sent to your email address.',
        'html' => $htmlContent,
        'details' => [
            'email' => htmlspecialchars($email),
            'sent_at' => date('Y-m-d H:i:s'),
            'expires_in' => '1 hour',
        ],
        'title' => 'Email Sent Successfully',
    ]);
} else {
    $errorMessage = $mailResult['error'] ?: 'An unexpected error occurred while sending the email.';

    $htmlContent = "
    <div style='background-color: #f8d7da; border: 1px solid #f5c6cb; border-radius: 8px; padding: 20px; color: #721c24; font-family: Arial, sans-serif; max-width: 500px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);'>
        <h3 style='margin-top: 0; color: #721c24; display: flex; align-items: center;'>
            <span style='font-size: 24px; margin-right: 10px;'>Error</span> Email Failed to Send
        </h3>
        <p style='margin: 15px 0; font-size: 16px;'>We encountered a problem sending your reset link.</p>
        <div style='background-color: rgba(255,255,255,0.5); padding: 12px; border-left: 4px solid #dc3545; border-radius: 4px; margin: 15px 0;'>
            <p style='margin: 5px 0;'><strong>Error:</strong> " . htmlspecialchars($errorMessage) . "</p>
            <p style='margin: 5px 0;'><strong>Email:</strong> " . htmlspecialchars($email) . "</p>
            <p style='margin: 5px 0;'><strong>Time:</strong> " . date('M d, Y - h:i A') . "</p>
        </div>
        <div style='background-color: #e2e3e5; padding: 12px; border-radius: 4px; margin: 15px 0;'>
            <p style='margin: 5px 0; color: #383d41;'><strong>What you can do:</strong></p>
            <ul style='margin: 5px 0; padding-left: 20px; color: #383d41;'>
                <li>Try requesting a password reset again</li>
                <li>Check your email address is correct</li>
                <li>Contact support if the problem persists</li>
            </ul>
        </div>
    </div>";

    echo json_encode([
        'status' => 'error',
        'title' => 'Email Failed to Send',
        'message' => 'We encountered a problem sending your reset link.',
        'html' => $htmlContent,
        'details' => [
            'error' => $errorMessage,
            'timestamp' => date('Y-m-d H:i:s'),
            'email' => htmlspecialchars($email),
        ],
        'suggestion' => 'Please try again or contact support if the issue persists.',
    ]);
}

$mysqli->close();
?>
