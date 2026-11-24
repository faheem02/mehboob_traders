<?php
$host = 'localhost';
$username = 'root';
$password = '';

$dbname = 'mehboob_live';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET time_zone = '+05:00'");
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>