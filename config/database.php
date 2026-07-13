<?php
// ============================================================
// ملف إعدادات قاعدة البيانات - FitArabia
// ============================================================

// إعدادات الاتصال
$host = 'db';
$dbname = "fitarabia";
$user = "fitarabia";
$password = "password";

// إنشاء اتصال PDO
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("❌ فشل الاتصال بقاعدة البيانات: " . $e->getMessage());
}
?>