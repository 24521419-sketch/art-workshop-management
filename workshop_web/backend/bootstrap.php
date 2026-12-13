<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}
require_once __DIR__ . '/db.php';
function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    if (!hash_equals(token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403); exit('Phien bieu mau khong hop le. Tai lai trang.');
    }
}
function require_customer(): int {
    global $pdo;
    if (empty($_SESSION['MaTK'])) { header('Location: login.php'); exit; }
    $stmt = $pdo->prepare("SELECT kh.MaKH FROM taikhoan tk JOIN khachhang kh ON kh.MaTK=tk.MaTK WHERE tk.MaTK=? AND tk.VaiTro='KHACH_HANG' AND tk.TrangThai='HOAT_DONG'");
    $stmt->execute([(int)$_SESSION['MaTK']]);
    $maKH = $stmt->fetchColumn();
    if ($maKH === false) { http_response_code(403); exit('Khong co quyen khach hang'); }
    $_SESSION['MaKH'] = (int)$maKH;
    return (int)$maKH;
}

