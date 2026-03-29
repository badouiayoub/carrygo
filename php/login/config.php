<?php
$mailConfig = require __DIR__ . '/../../config/mail.php';

return [
    'use_smtp' => true,
    'smtp' => [
        'host' => $mailConfig['host'],
        'port' => $mailConfig['port'],
        'username' => $mailConfig['username'],
        'password' => $mailConfig['password'],
        'secure' => $mailConfig['secure'] ?? 'tls',
    ],
    'from_email' => $mailConfig['from_email'],
    'from_name' => $mailConfig['from_name'],
    'site_url' => 'http://localhost/senior',
];
