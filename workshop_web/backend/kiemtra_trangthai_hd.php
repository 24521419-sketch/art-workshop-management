<?php
require_once __DIR__ . '/auth.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$u = require_role('KHACH_HANG');
$maHD = filter_input(INPUT_GET, 'mahd', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$maHD) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Mã hóa đơn không hợp lệ'], JSON_UNESCAPED_UNICODE);
    exit;
}

$s = $pdo->prepare("
    SELECT h.TrangThaiThanhToan, h.TrangThaiDonHang,
           (SELECT yc.TrangThai FROM yeucau_chuyenkhoan yc WHERE yc.MaHD = h.MaHD ORDER BY yc.MaYeuCau DESC LIMIT 1) AS TrangThaiYC
    FROM hoadon h
    WHERE h.MaHD = ? AND h.MaKH = ?
    LIMIT 1
");
$s->execute([$maHD, (int)$u['MaKH']]);
$row = $s->fetch();

if (!$row) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Không tìm thấy hóa đơn'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'ok' => true,
    'payment_status' => (string)$row['TrangThaiThanhToan'],
    'order_status' => (string)$row['TrangThaiDonHang'],
    'request_status' => (string)($row['TrangThaiYC'] ?? ''),
], JSON_UNESCAPED_UNICODE);
