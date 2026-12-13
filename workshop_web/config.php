<?php
// Kết nối MySQL (XAMPP mặc định: user root, mật khẩu rỗng)
// Dùng 127.0.0.1 và timeout 2 giây để trang không bị treo khi MySQL chưa bật
$pdo = null;
try {
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=workshop_db;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 2,
    ]);
    $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
} catch (Exception $e) { /* không có DB thì trang dùng dữ liệu mẫu */ }
