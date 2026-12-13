<?php
// Trang kiem tra READ-ONLY; chi nhan vien duoc truy cap
require_once __DIR__ . '/auth.php';
require_role('NHAN_VIEN');
$required = ['SP_DANG_KY_KHACH_HANG', 'SP_DAT_WORKSHOP', 'SP_HUY_DAT_LICH', 'SP_LAP_HOA_DON_WORKSHOP', 'SP_GHI_NHAN_THANH_TOAN'];
$stmt = $pdo->prepare("SELECT ROUTINE_NAME FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_TYPE = 'PROCEDURE'");
$stmt->execute();
$found = array_map('strtoupper', $stmt->fetchAll(PDO::FETCH_COLUMN));
$counts = [];
foreach (['taikhoan','khachhang','dat_lich','hoadon','ct_hoadon','lsthanhtoan'] as $table) {
    $counts[$table] = (int)$pdo->query('SELECT COUNT(*) FROM `' . $table . '`')->fetchColumn();
}
?>
<!doctype html><html lang="vi"><meta charset="utf-8"><link rel="stylesheet" href="style.css"><main><section class="panel"><p><a href="quanly_nghiepvu.php">← Quản lý nghiệp vụ</a></p><h1>Kiểm tra tích hợp Backend</h1><p>Chỉ kiểm tra sự tồn tại của Procedure và dữ liệu; không tự tạo giao dịch.</p><h2>5 Stored Procedure trong phạm vi công việc</h2><ul><?php foreach($required as $name): ?><li><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>: <strong><?= in_array($name, $found, true) ? 'ĐÃ CÓ' : 'THIẾU' ?></strong></li><?php endforeach ?></ul><h2>Số bản ghi trong CSDL</h2><ul><?php foreach ($counts as $name => $count): ?><li><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>: <?= $count ?></li><?php endforeach ?></ul><p><strong>Lưu ý:</strong> Có Procedure và có dữ liệu chưa chứng minh mọi trường hợp nghiệp vụ đều đúng. Dùng bảng kiểm thử trong README để nghiệm thu.</p></section></main></html>
