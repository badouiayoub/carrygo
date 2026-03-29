<?php

require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

function getMailConfig(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $fileConfig = require __DIR__ . '/config/mail.php';
    $config = [
        'host' => getenv('MAIL_HOST') ?: ($fileConfig['host'] ?? 'smtp.gmail.com'),
        'port' => (int) (getenv('MAIL_PORT') ?: ($fileConfig['port'] ?? 587)),
        'username' => getenv('MAIL_USERNAME') ?: ($fileConfig['username'] ?? ''),
        'password' => getenv('MAIL_PASSWORD') ?: ($fileConfig['password'] ?? ''),
        'secure' => getenv('MAIL_SECURE') ?: ($fileConfig['secure'] ?? 'tls'),
        'from_email' => getenv('MAIL_FROM_EMAIL') ?: ($fileConfig['from_email'] ?? ''),
        'from_name' => getenv('MAIL_FROM_NAME') ?: ($fileConfig['from_name'] ?? 'CarryGo'),
    ];

    return $config;
}

function buildMailer(): PHPMailer
{
    $config = getMailConfig();
    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host = $config['host'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['username'];
    $mail->Password = $config['password'];
    $mail->SMTPSecure = $config['secure'] === 'ssl'
        ? PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $config['port'];
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($config['from_email'] ?: $config['username'], $config['from_name']);

    return $mail;
}

function sendEmailDetailed(
    string $toEmail,
    string $toName,
    string $subject,
    string $htmlBody,
    ?string $altBody = null
): array {
    $config = getMailConfig();

    if ($config['username'] === '' || $config['password'] === '') {
        $error = 'Mailer is not configured. Update config/mail.php or the MAIL_* environment variables.';
        error_log('Mailer Error: ' . $error);
        return ['success' => false, 'error' => $error];
    }

    $mail = buildMailer();

    try {
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;

        if ($altBody === null) {
            $altBody = trim(preg_replace('/\s+/', ' ', strip_tags($htmlBody)));
            $altBody = preg_replace('/\s*\n\s*/', "\n", $altBody);
        }
        $mail->AltBody = $altBody;

        $mail->send();
        return ['success' => true, 'error' => null];
    } catch (Exception $e) {
        $error = $mail->ErrorInfo ?: $e->getMessage();
        error_log('Mailer Error: ' . $error);
        return ['success' => false, 'error' => $error];
    }
}

function sendEmail(string $toEmail, string $toName, string $subject, string $htmlBody): bool
{
    return sendEmailDetailed($toEmail, $toName, $subject, $htmlBody)['success'];
}
