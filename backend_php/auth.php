<?php
require_once __DIR__ . '/bootstrap.php';
function current_actor(): array {
    global $pdo;
    if (empty($_SESSION['MaTK'])) {
        // Session của bản demo đăng ký trước chỉ có MaKH: bắt buộc đăng nhập lại.
        header('Location: login.php'); exit;
    }
    $stmt=$pdo->prepare('SELECT MaTK,VaiTro,TrangThai FROM taikhoan WHERE MaTK=?');
    $stmt->execute([(int)$_SESSION['MaTK']]);
    $user=$stmt->fetch();
    if (!$user || $user['TrangThai']!=='HOAT_DONG') { session_unset(); header('Location: login.php'); exit; }
    $user['MaKH']=null; $user['MaNV']=null;
    if ($user['VaiTro']==='KHACH_HANG') {
        $stmt=$pdo->prepare('SELECT MaKH FROM khachhang WHERE MaTK=?');
        $stmt->execute([$user['MaTK']]); $user['MaKH']=$stmt->fetchColumn();
    } else {
        $stmt=$pdo->prepare('SELECT MaNV FROM nhanvien WHERE MaTK=? AND TrangThaiLamViec=?');
        $stmt->execute([$user['MaTK'],'DANG_LAM']); $user['MaNV']=$stmt->fetchColumn();
    }
    return $user;
}
function require_role(string $role): array {
    $u=current_actor();
    if ($role==='KHACH_HANG' && ($u['VaiTro']!=='KHACH_HANG' || !$u['MaKH'])) { http_response_code(403); exit('Khong co quyen khach hang'); }
    if ($role==='NHAN_VIEN' && (!in_array($u['VaiTro'],['NHAN_VIEN','ADMIN'],true) || !$u['MaNV'])) { http_response_code(403); exit('Khong co quyen nhan vien'); }
    return $u;
}
