<?php
// JSON: trang thai thanh toan cua 1 hoa don (chi chu hoa don moi xem duoc). Trang thanh toan QR goi moi 2 giay.
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/payment_gateway.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$u = current_actor();
$maHD = filter_input(INPUT_GET, 'mahd', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$hd = $maHD ? pg_invoice($pdo, $maHD) : null;
if (!$hd || ($u['VaiTro'] === 'KHACH_HANG' && (int)$hd['MaKH'] !== (int)$u['MaKH'])) {
    http_response_code(404);
    echo json_encode(['status' => 'NOT_FOUND']);
    exit;
}

$out = [
    'status'  => $hd['TrangThai'],
    'amount'  => (int)$hd['SoTienPhaiTra'],
    'con_lai' => $hd['ConLaiGiay'] === null ? null : (int)$hd['ConLaiGiay'],
    'mismatch' => null,
];
if ($hd['TrangThai'] === 'PENDING') {
    pg_ensure_tables($pdo);
    $q = $pdo->prepare("SELECT SoTien,KetQua,GhiChu FROM giaodich_nganhang WHERE MaHD=? AND KetQua='SAI_SO_TIEN' ORDER BY MaGDNH DESC LIMIT 1");
    $q->execute([$maHD]);
    if ($m = $q->fetch()) $out['mismatch'] = ['so_tien' => (int)$m['SoTien'], 'ghi_chu' => $m['GhiChu']];
}
echo json_encode($out);
