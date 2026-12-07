<?php
// Trang nhan vien: xem MaDatLich va MaHD, thuc hien lap hoa don / xac nhan da thu tien.
require_once __DIR__ . '/auth.php';
$u = require_role('NHAN_VIEN');
$bookings = $pdo->query("SELECT dl.MaDatLich, dl.MaKH, dl.SoNguoi, dl.TongTien, dl.TrangThai AS TrangThaiDatLich, dl.HanThanhToan AS HanDatLich, lw.NgayToChuc, lw.GioBatDau, w.TenWS, hd.MaHD, hd.SoTienPhaiTra, hd.TrangThaiThanhToan FROM dat_lich dl JOIN lich_workshop lw ON lw.MaLich = dl.MaLich JOIN workshop w ON w.MaWS = lw.MaWS LEFT JOIN ct_hoadon ct ON ct.MaDatLich = dl.MaDatLich LEFT JOIN hoadon hd ON hd.MaHD = ct.MaHD ORDER BY dl.MaDatLich DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
$esc = static fn($x) => htmlspecialchars((string)($x ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Quản lý đặt lịch và hóa đơn</title><link rel="stylesheet" href="style.css">
<style>body{margin:0}main{max-width:1150px;margin:30px auto;padding:0 16px}.panel{margin-bottom:20px}table{width:100%;border-collapse:collapse}th,td{padding:10px;border-bottom:1px solid #ddd;text-align:left}th{background:#f3f6f5}.scroll{overflow-x:auto}.muted{color:#666;font-size:.92rem}.actions{display:flex;gap:16px;flex-wrap:wrap}.actions section{flex:1;min-width:260px}input{width:100%;max-width:420px;box-sizing:border-box}button{cursor:pointer}.hint{background:#fff5dc;padding:10px;border-radius:8px}</style></head><body>
<main>
<p><a href="bangdieukhien.php">← Bảng điều khiển</a></p><h1>Quản lý đặt lịch, hóa đơn & thanh toán</h1>
<?php foreach (['flash_success'=>'success','flash_error'=>'error'] as $k=>$cls): if(isset($_SESSION[$k])): ?>
<p class="<?= $esc($cls) ?>"><?= $esc($_SESSION[$k]) ?></p>
<?php unset($_SESSION[$k]); endif; endforeach; ?>
<p class="hint"><strong>Phân biệt mã:</strong> MaDatLich dùng để <strong>lập hóa đơn</strong>; MaHD dùng để <strong>ghi nhận thanh toán</strong>. Ghi nhận thanh toán chỉ sau khi đã nhận hoặc xác minh tiền thực tế.</p>
<section class="panel"><h2>100 lượt đặt mới nhất</h2><div class="scroll"><table>
<thead><tr><th>MaDatLich</th><th>Khách</th><th>Workshop / Ngày</th><th>Số người</th><th>Trạng thái đặt</th><th>Hạn giữ chỗ</th><th>MaHD</th><th>Cần trả</th><th>Thanh toán</th></tr></thead><tbody>
<?php foreach ($bookings as $b): ?><tr>
<td><strong><?= $esc($b['MaDatLich']) ?></strong></td><td><?= $esc($b['MaKH']) ?></td><td><?= $esc($b['TenWS']) ?><div class="muted"><?= $esc($b['NgayToChuc']) ?> <?= $esc($b['GioBatDau']) ?></div></td><td><?= $esc($b['SoNguoi']) ?></td><td><?= $esc($b['TrangThaiDatLich']) ?></td><td><?= $esc($b['HanDatLich']) ?></td><td><strong><?php if ($b['MaHD']): ?><a href="hoadon_in.php?mahd=<?= (int)$b['MaHD'] ?>"><?= $esc($b['MaHD']) ?></a><?php else: ?>Chưa có<?php endif; ?></strong></td><td><?= $b['SoTienPhaiTra'] !== null ? number_format((float)$b['SoTienPhaiTra'], 0, ',', '.') . 'đ' : '-' ?></td><td><?= $esc($b['TrangThaiThanhToan'] ?? '-') ?></td></tr>
<?php endforeach; ?>
<?php if (!$bookings): ?><tr><td colspan="9">Chưa có lượt đặt.</td></tr><?php endif; ?>
</tbody></table></div></section>
<div class="actions"><section class="panel"><h2>1. Lập hóa đơn</h2><p class="muted">Nhập <strong>MaDatLich</strong> chưa có hóa đơn.</p><form method="post" action="actions.php"><input type="hidden" name="csrf" value="<?= $esc(token()) ?>"><input type="hidden" name="action" value="laphoadon"><label>MaDatLich <input type="number" name="madatlich" min="1" required></label><button type="submit">Lập hóa đơn</button></form></section>
<section class="panel"><h2>2. Ghi nhận tiền đã thu</h2><p class="muted">Nhập <strong>MaHD</strong>, KHÔNG nhập MaDatLich. Chỉ bấm sau khi đã nhận tiền.</p><form method="post" action="actions.php"><input type="hidden" name="csrf" value="<?= $esc(token()) ?>"><input type="hidden" name="action" value="thanhtoan"><label>MaHD <input type="number" name="mahd" min="1" required></label><label>Mã yêu cầu duy nhất <input type="text" name="mayeucau" maxlength="100" required placeholder="VD: THU-TIEN-2026-0001"></label><label>Số tiền thực nhận (VND) <input type="number" name="sotien" min="1" step="1" required></label><label>Phương thức <select name="phuongthuc" required><option value="TIEN_MAT">TIEN_MAT</option><option value="CHUYEN_KHOAN">CHUYEN_KHOAN</option><option value="VI_DIEN_TU">VI_DIEN_TU</option><option value="THE">THE</option></select></label><button type="submit" onclick="return confirm('Xác nhận bạn ĐÃ thực nhận hoặc xác minh khoản tiền này?')">Ghi nhận tiền đã thu</button></form></section></div>
<p><a href="backend_kiemtra.php">Xem trạng thái tích hợp Backend</a></p></main></body></html>
