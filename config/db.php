<?php
$host = "localhost";
$dbname = "trans_world";
$user = "root";
$pass = ""; // XAMPP default password is empty

try {
  $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
  ]);
} catch (Exception $e) {
  die("DB connection failed: " . $e->getMessage());
}

