<?php
$host = 'localhost';
$db   = 'inventory_system';
$user = 'root';
$pass = 'Admin@123'; // change if needed
$dsn  = "mysql:host=$host;dbname=$db;charset=utf8mb4";

$options = [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
  $pdo = new PDO($dsn, $user, $pass, $options);
} catch (Exception $e) {
  die("DB connection failed: " . $e->getMessage());
}
