<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed. Use POST.']);
    exit;
}

require_once __DIR__ . '/Db.php';
require_once __DIR__ . '/Mailer.php';

error_log("===== REGISTRATION REQUEST RECEIVED =====");
error_log("POST data: " . json_encode($_POST, JSON_PRETTY_PRINT | JSON_PARTIAL_OUTPUT_ON_ERROR));
error_log("FILES: " . json_encode(array_map(function($file) { 
    return ['name' => $file['name'] ?? null, 'tmp_name' => $file['tmp_name'] ?? null, 'size' => $file['size'] ?? null, 'error' => $file['error'] ?? null]; 
}, $_FILES), JSON_PRETTY_PRINT));

$fullName = trim($_POST['fullName'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$country = trim($_POST['country'] ?? '');
$city = trim($_POST['city'] ?? '');
$idNumber = trim($_POST['idNumber'] ?? '');

$errors = [];

if ($fullName === '') $errors[] = 'Full name is required.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
if ($phone === '') $errors[] = 'Phone number is required.';
if ($city === '') $errors[] = 'City is required.';
if ($idNumber === '') $errors[] = 'ID number is required.';

$hasSelfieUpload = !empty($_FILES['selfie']['tmp_name']);
$hasSelfieCamera = !empty($_POST['selfieBase64']);
if (!$hasSelfieUpload && !$hasSelfieCamera) $errors[] = 'Selfie photo is required.';

$hasIdUpload = !empty($_FILES['idImage']['tmp_name']);
$hasIdCamera = !empty($_POST['idBase64']);
if (!$hasIdUpload && !$hasIdCamera) $errors[] = 'ID image is required.';

if (!empty($errors)) {
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

$stmt = $pdo->prepare('SELECT UserID FROM users WHERE Email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'errors' => ['This email is already registered.']]);
    exit;
}

$uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'pics' . DIRECTORY_SEPARATOR;
error_log('register.php uploadDir=' . $uploadDir);
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
    error_log('register.php failed to create uploadDir=' . $uploadDir);
    echo json_encode(['success' => false, 'errors' => ['Unable to create upload directory.']]);
    exit;
}

function saveUpload(array $file, string $dir, string $prefix)
{
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowed, true)) {
        error_log("saveUpload: Invalid extension: $ext");
        return false;
    }

    $filename = $prefix . '_' . uniqid('', true) . '.' . $ext;
    $fullPath = $dir . $filename;

    error_log("saveUpload: Attempting to save to: $fullPath from temp: " . $file['tmp_name']);
    
    // Strategy 1: Try move_uploaded_file (preferred)
    if (@move_uploaded_file($file['tmp_name'], $fullPath)) {
        error_log("saveUpload: Successfully saved via move_uploaded_file");
        return $filename;
    }
    
    error_log("saveUpload: move_uploaded_file failed, trying copy+unlink");
    
    // Strategy 2: Try copy + unlink
    if (@copy($file['tmp_name'], $fullPath)) {
        error_log("saveUpload: Successfully saved via copy");
        @unlink($file['tmp_name']);
        return $filename;
    }
    
    error_log("saveUpload: copy failed, trying file_get_contents + file_put_contents");
    
    // Strategy 3: Try reading and writing file content
    $content = @file_get_contents($file['tmp_name']);
    if ($content !== false) {
        if (@file_put_contents($fullPath, $content) !== false) {
            error_log("saveUpload: Successfully saved via file_get_contents");
            @unlink($file['tmp_name']);
            return $filename;
        }
    }
    
    error_log("saveUpload: All strategies failed!");
    return false;
}

function saveBase64Image(string $input, string $dir, string $prefix)
{
    if (!preg_match('/^data:image\/(jpe?g|png|webp|gif);base64,/', $input)) {
        error_log("saveBase64Image: Invalid data URL format");
        return false;
    }

    $base64Data = preg_replace('/^data:image\/\w+;base64,/', '', $input);
    $binary = base64_decode($base64Data, true);
    if ($binary === false) {
        error_log("saveBase64Image: base64_decode failed");
        return false;
    }

    $filename = $prefix . '_' . uniqid('', true) . '.jpg';
    $fullPath = $dir . $filename;

    error_log("saveBase64Image: Attempting to save to: $fullPath");
    if (file_put_contents($fullPath, $binary) === false) {
        error_log("saveBase64Image: file_put_contents failed for: $fullPath");
        return false;
    }
    error_log("saveBase64Image: Successfully saved: $fullPath");
    return $filename;
}

$selfieFilename = null;
if ($hasSelfieCamera) {
    $selfieFilename = saveBase64Image($_POST['selfieBase64'], $uploadDir, 'selfie');
    error_log("Registration: selfie camera result: " . ($selfieFilename ?: 'failed'));
} elseif ($hasSelfieUpload) {
    $selfieFilename = saveUpload($_FILES['selfie'], $uploadDir, 'selfie');
    error_log("Registration: selfie upload result: " . ($selfieFilename ?: 'failed'));
}

$idFilename = null;
if ($hasIdCamera) {
    $idFilename = saveBase64Image($_POST['idBase64'], $uploadDir, 'id');
    error_log("Registration: id camera result: " . ($idFilename ?: 'failed'));
} elseif ($hasIdUpload) {
    $idFilename = saveUpload($_FILES['idImage'], $uploadDir, 'id');
    error_log("Registration: id upload result: " . ($idFilename ?: 'failed'));
}

if (!$selfieFilename || !$idFilename) {
    error_log("Registration FAILED: Image save failed. selfie=" . ($selfieFilename ?: 'NULL') . ", id=" . ($idFilename ?: 'NULL'));
    echo json_encode(['success' => false, 'errors' => ['Invalid image format. Use JPG, PNG, WebP, or GIF.']]);
    exit;
}

$passwordHash = password_hash($password, PASSWORD_BCRYPT);
$verifyToken = bin2hex(random_bytes(32));
$tokenExpiry = date('Y-m-d H:i:s', strtotime('+24 hours'));
$accountExpiry = date('Y-m-d H:i:s', strtotime('+7 days'));

$sql = "INSERT INTO users
        (FullName, Email, PasswordHash, PhoneNumber, Country, City, Role, Rating, Status,
         verified, card_id, selfie_image, card_image, expiry_date, VerifyToken, TokenExpiry)
        VALUES (?, ?, ?, ?, ?, ?, 'User', 0.0, 'Suspended',
                'no', ?, ?, ?, ?, ?, ?)";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $fullName,
        $email,
        $passwordHash,
        $phone,
        $country,
        $city,
        $idNumber,
        $selfieFilename,
        $idFilename,
        $accountExpiry,
        $verifyToken,
        $tokenExpiry,
    ]);
} catch (Throwable $e) {
    error_log('Registration DB error: ' . $e->getMessage());
    $dbMessage = 'Registration failed while saving your account.';
    if (stripos($e->getMessage(), "Unknown column 'IDNumber'") !== false) {
        $dbMessage = 'Database schema is outdated. Run Dbmigration.php/Dbmigration.sql to add registration columns.';
    }
    echo json_encode(['success' => false, 'errors' => [$dbMessage]]);
    exit;
}

$newUserID = $pdo->lastInsertId();
$siteUrl = 'http://localhost/senior';
$verifyUrl = $siteUrl . '/Verifyemail.php?token=' . urlencode($verifyToken) . '&uid=' . urlencode((string) $newUserID);

$userEmailBody = "
<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'></head>
<body style='font-family:Georgia,serif;background:#0a0a0a;color:#e8dcc8;margin:0;padding:40px 20px;'>
  <div style='max-width:560px;margin:0 auto;background:#111;border:1px solid #c9a84c;border-radius:8px;padding:48px 40px;'>
    <div style='text-align:center;margin-bottom:32px;'>
      <h1 style='color:#c9a84c;letter-spacing:4px;font-size:22px;margin:0;'>CARRYGO</h1>
      <p style='color:#666;font-size:12px;letter-spacing:2px;margin:4px 0 0;'>GLOBAL DELIVERY NETWORK</p>
    </div>
    <h2 style='color:#e8dcc8;font-size:20px;margin:0 0 16px;'>Welcome, {$fullName}</h2>
    <p style='color:#aaa;line-height:1.7;margin:0 0 32px;'>
      Thank you for registering. Please verify your email address by clicking the button below.
      This link expires in <strong style='color:#c9a84c;'>24 hours</strong>.
    </p>
    <div style='text-align:center;margin-bottom:32px;'>
      <a href='{$verifyUrl}'
         style='display:inline-block;background:#c9a84c;color:#0a0a0a;text-decoration:none;
                padding:14px 40px;border-radius:4px;font-weight:bold;letter-spacing:2px;font-size:13px;'>
        VERIFY MY EMAIL
      </a>
    </div>
    <p style='color:#555;font-size:12px;line-height:1.6;margin:0;'>
      After email verification, our team will review your submitted ID.
      Your account will be activated once approved by an administrator.
    </p>
  </div>
</body>
</html>";

$userMailSent = sendEmail($email, $fullName, 'Verify Your Email - CarryGo', $userEmailBody);

$adminPanelUrl = 'http://localhost/senior/admin/user_details.php?id=' . $newUserID;
$adminEmailBody = "
<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'></head>
<body style='font-family:Arial,sans-serif;background:#f4f4f4;color:#333;margin:0;padding:20px;'>
  <div style='max-width:500px;margin:0 auto;background:#fff;border:1px solid #ddd;border-radius:8px;padding:20px;'>
    <h1 style='color:#c9a84c;text-align:center;'>CarryGo Admin Notification</h1>
    <h2>New User Registration</h2>
    <p><strong>Name:</strong> {$fullName}</p>
    <p><strong>Email:</strong> {$email}</p>
    <p><strong>Phone:</strong> {$phone}</p>
    <p><strong>City:</strong> {$city}, {$country}</p>
    <p><strong>ID Number:</strong> {$idNumber}</p>
    <p><strong>User ID:</strong> #{$newUserID}</p>
    <p>The user has submitted a selfie and ID image for verification.</p>
    <p style='text-align:center;margin-top:20px;'>
      <a href='{$adminPanelUrl}' style='background:#c9a84c;color:#000;padding:10px 20px;text-decoration:none;border-radius:4px;font-weight:bold;'>Review in Admin Panel</a>
    </p>
  </div>
</body>
</html>";

$adminMailSent = sendEmail('Michaelmourani@gmail.com', 'Admin', 'New User Pending Approval - CarryGo', $adminEmailBody);

if (!$userMailSent) {
    error_log('Verification email failed for: ' . $email);
    echo json_encode([
        'success' => false,
        'errors' => ['Could not send verification email to ' . $email . '. Please check the email address and try again.']
    ]);
    exit;
}

if (!$adminMailSent) {
    error_log('Admin notification email failed.');
}

echo json_encode([
    'success' => true,
    'message' => 'Registration successful! Please check your email to verify your address.'
]);
