<?php
// Hoa don xem va tai PDF: hoadon_in.php?mahd=123
require_once __DIR__ . '/auth.php';
$u = current_actor();
$laNhanVien = in_array($u['VaiTro'], ['NHAN_VIEN', 'ADMIN'], true);
if (!$laNhanVien && empty($u['MaKH'])) { http_response_code(403); exit('Khong co quyen xem hoa don'); }

$maHD = filter_input(INPUT_GET, 'mahd', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$maHD) { http_response_code(400); exit('Thieu hoac sai ma hoa don'); }

$st = $pdo->prepare(
    "SELECT hd.*, tk.HoTen, tk.Email, tk.SDT
       FROM hoadon hd
       JOIN khachhang kh ON kh.MaKH = hd.MaKH
       JOIN taikhoan tk ON tk.MaTK = kh.MaTK
      WHERE hd.MaHD = ?");
$st->execute([$maHD]);
$hd = $st->fetch();
if (!$hd || (!$laNhanVien && (int)$hd['MaKH'] !== (int)$u['MaKH'])) {
    http_response_code(404); exit('Khong tim thay hoa don');
}

$st = $pdo->prepare('SELECT TenHang, SoLuong, DonGia, ThanhTien FROM ct_hoadon WHERE MaHD = ? ORDER BY MaCTHD');
$st->execute([$maHD]);
$dong = $st->fetchAll();

$st = $pdo->prepare(
    "SELECT NgayTT, LoaiGiaoDich, PhuongThuc, SoTien, MaYeuCau
       FROM lsthanhtoan WHERE MaHD = ? AND TrangThai = 'THANH_CONG' ORDER BY NgayTT, MaTT");
$st->execute([$maHD]);
$thanhToan = $st->fetchAll();
$daTra = 0.0;
foreach ($thanhToan as $t) { $daTra += $t['LoaiGiaoDich'] === 'THANH_TOAN' ? (float)$t['SoTien'] : -(float)$t['SoTien']; }
$conThieu = max(0.0, (float)$hd['SoTienPhaiTra'] - $daTra);

$cuaHang = $pdo->query('SELECT TenCH, DiaChi, SDT, Email FROM cuahang ORDER BY MaCH LIMIT 1')->fetch() ?: [];

function vnd($n): string { return number_format((float)$n, 0, ',', '.') . 'đ'; }
$nhanTT = ['CHUA_THANH_TOAN' => 'Chưa thanh toán', 'DA_THANH_TOAN' => 'Đã thanh toán', 'DA_HOAN_TIEN' => 'Đã hoàn tiền'];
$maHDStr = 'HD' . str_pad((string)(int)$hd['MaHD'], 6, '0', STR_PAD_LEFT);
?>
<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hóa đơn <?= h($maHDStr) ?></title>
<style>
body{font-family:Arial,Helvetica,sans-serif;color:#222;margin:0;background:#f2f2f2}
.paper{max-width:780px;margin:20px auto;background:#fff;padding:32px 36px;box-shadow:0 1px 6px rgba(0,0,0,.15)}
h1{margin:0 0 4px;font-size:1.5rem}.top{display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap}
table{border-collapse:collapse;width:100%;margin:14px 0}th,td{padding:8px;border-bottom:1px solid #ddd;text-align:left}th{background:#f3f6f5}
.num{text-align:right}.tot td{font-weight:bold;border-top:2px solid #333}.stamp{display:inline-block;padding:4px 12px;border:2px solid;border-radius:6px;font-weight:bold}
.ok{color:#1b7a3d}.no{color:#b3261e}.muted{color:#666;font-size:.9rem}
.tools{max-width:780px;margin:14px auto;padding:0 8px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.tools a{color:#8a1538;text-decoration:none;font-weight:600}
.btn-pdf{background:#8a1538;color:#fff;border:0;border-radius:999px;padding:9px 18px;font:inherit;font-size:14px;font-weight:600;cursor:pointer}
.btn-pdf:hover{opacity:.92}
.btn-pdf:disabled{opacity:.65;cursor:wait}
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
</head><body>
<div class="tools">
  <a href="<?= $laNhanVien ? 'quanly_nghiepvu.php' : 'hoadoncuatoi.php' ?>">← Quay lại</a>
  <button type="button" class="btn-pdf" id="btn-download-pdf">Tải hóa đơn PDF</button>
</div>
<div class="paper" id="invoice-paper">
  <div class="top">
    <div><h1><?= h($cuaHang['TenCH'] ?? 'Art Workshop') ?></h1>
      <div class="muted"><?= h($cuaHang['DiaChi'] ?? '') ?><br>
      <?= h($cuaHang['SDT'] ?? '') ?><?= !empty($cuaHang['Email']) ? ' · ' . h($cuaHang['Email']) : '' ?></div></div>
    <div style="text-align:right"><h1>HÓA ĐƠN</h1>
      Số: <strong><?= h($maHDStr) ?></strong><br>
      Ngày lập: <?= h(date('d/m/Y H:i', strtotime($hd['NgayLap']))) ?><br>
      <?php if ($hd['HanThanhToan'] && $hd['TrangThaiThanhToan'] === 'CHUA_THANH_TOAN'): ?>Hạn thanh toán: <?= h(date('d/m/Y H:i', strtotime($hd['HanThanhToan']))) ?><?php endif; ?></div>
  </div>
  <hr>
  <p><strong>Khách hàng:</strong> <?= h($hd['HoTen']) ?><br>
     <?= h($hd['Email']) ?><?= $hd['SDT'] ? ' · ' . h($hd['SDT']) : '' ?></p>

  <table><thead><tr><th>Nội dung</th><th class="num">SL</th><th class="num">Đơn giá</th><th class="num">Thành tiền</th></tr></thead><tbody>
  <?php foreach ($dong as $d): ?>
    <tr><td><?= h($d['TenHang']) ?></td><td class="num"><?= (int)$d['SoLuong'] ?></td><td class="num"><?= vnd($d['DonGia']) ?></td><td class="num"><?= vnd($d['ThanhTien']) ?></td></tr>
  <?php endforeach; ?>
  <tr><td colspan="3" class="num">Tạm tính</td><td class="num"><?= vnd($hd['TongTien']) ?></td></tr>
  <?php if ((float)$hd['GiamGia'] > 0): ?><tr><td colspan="3" class="num">Giảm giá</td><td class="num">-<?= vnd($hd['GiamGia']) ?></td></tr><?php endif; ?>
  <tr class="tot"><td colspan="3" class="num">Số tiền phải trả</td><td class="num"><?= vnd($hd['SoTienPhaiTra']) ?></td></tr>
  </tbody></table>

  <p>Trạng thái: <span class="stamp <?= $hd['TrangThaiThanhToan'] === 'DA_THANH_TOAN' ? 'ok' : 'no' ?>"><?= h($nhanTT[$hd['TrangThaiThanhToan']] ?? $hd['TrangThaiThanhToan']) ?></span>
     <?php if ($hd['TrangThaiThanhToan'] === 'CHUA_THANH_TOAN'): ?> Còn thiếu: <strong><?= vnd($conThieu) ?></strong><?php endif; ?></p>

  <?php if ($thanhToan): ?>
  <h3>Lịch sử thanh toán</h3>
  <table><thead><tr><th>Thời gian</th><th>Loại</th><th>Phương thức</th><th class="num">Số tiền</th></tr></thead><tbody>
  <?php foreach ($thanhToan as $t): ?>
    <tr><td><?= h(date('d/m/Y H:i', strtotime($t['NgayTT']))) ?></td><td><?= $t['LoaiGiaoDich'] === 'THANH_TOAN' ? 'Thanh toán' : 'Hoàn tiền' ?></td><td><?= h($t['PhuongThuc']) ?></td><td class="num"><?= vnd($t['SoTien']) ?></td></tr>
  <?php endforeach; ?></tbody></table>
  <?php endif; ?>
  <p class="muted">Hóa đơn được tạo tự động từ hệ thống. Cảm ơn bạn đã sử dụng dịch vụ.</p>
</div>

<script>
document.getElementById('btn-download-pdf').addEventListener('click', function () {
  const btn = this;
  const el = document.getElementById('invoice-paper');
  btn.disabled = true;
  btn.textContent = 'Đang tạo PDF...';
  html2pdf().set({
    margin: [10, 10, 10, 10],
    filename: 'HoaDon_<?= h($maHDStr) ?>.pdf',
    image: { type: 'jpeg', quality: 0.98 },
    html2canvas: { scale: 2, useCORS: true },
    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
  }).from(el).save().finally(function () {
    btn.disabled = false;
    btn.textContent = 'Tải hóa đơn PDF';
  });
});
</script>
</body></html>
