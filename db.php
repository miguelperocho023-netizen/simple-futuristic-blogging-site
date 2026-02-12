<?php
$host = 'localhost';
$db   = 'neural_blog';
$user = 'root';
$pass = ''; // Leave empty for XAMPP

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("SYSTEM_FAILURE: Database connection lost.");
}
?>