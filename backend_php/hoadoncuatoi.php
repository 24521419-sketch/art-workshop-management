<?php
require_once __DIR__ . '/auth.php';
$u = require_role('KHACH_HANG');
$maKH = (int)($u['MaKH'] ?? 0);
if ($maKH <= 0) { http_response_code(403); exit('Khong tim thay ho so khach hang'); }
$stmt = $pdo->prepare("SELECT hd.MaHD, ct.MaDatLich, hd.NgayLap, hd.SoTienPhaiTra, hd.TrangThaiThanhToan, hd.HanThanhToan FROM hoadon hd JOIN ct_hoadon ct ON ct.MaHD = hd.MaHD JOIN dat_lich dl ON dl.MaDatLich = ct.MaDatLich WHERE dl.MaKH = ? ORDER BY hd.MaHD DESC");
$stmt->execute([$maKH]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$esc = static fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Hóa đơn của tôi</title><link rel="stylesheet" href="style.css"><style>main{max-width:950px;margin:35px auto;padding:0 16px}table{border-collapse:collapse;width:100%}td,th{border-bottom:1px solid #ddd;padding:12px;text-align:left}.scroll{overflow:auto}</style></head><body><main><p><a href="lichcuatoi.php">← Lịch đặt của tôi</a></p><section class="panel"><h1>Hóa đơn của tôi</h1><p>Đây là thông tin hóa đơn. Trạng thái thanh toán do hệ thống cập nhật sau khi nhân viên xác nhận tiền đã thu; đây không phải trang thanh toán trực tuyến.</p><div class="scroll"><table><thead><tr><th>MaHD</th><th>MaDatLich</th><th>Ngày lập</th><th>Số tiền</th><th>Hạn</th><th>Trạng thái</th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><a href="hoadon_in.php?mahd=<?= (int)$r['MaHD'] ?>"><?= $esc($r['MaHD']) ?></a></td><td><?= $esc($r['MaDatLich']) ?></td><td><?= $esc($r['NgayLap']) ?></td><td><?= number_format((float)$r['SoTienPhaiTra'],0,',','.') ?>đ</td><td><?= $esc($r['HanThanhToan']) ?></td><td><strong><?= $esc($r['TrangThaiThanhToan']) ?></strong></td></tr><?php endforeach; ?><?php if (!$rows): ?><tr><td colspan="6">Chưa có hóa đơn.</td></tr><?php endif; ?></tbody></table></div></section></main></body></html>
