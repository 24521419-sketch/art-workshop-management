<?php
// Hoa don mau de xem va in: hoadon_in.php?mahd=123
// Khach chi xem duoc hoa don cua chinh minh; nhan vien xem duoc moi hoa don.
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
// Hoa don cua nguoi khac: tra 404 de khong lo su ton tai cua ma hoa don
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
?>
<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hóa đơn HD<?= (int)$hd['MaHD'] ?></title>
<style>
body{font-family:Arial,Helvetica,sans-serif;color:#222;margin:0;background:#f2f2f2}
.paper{max-width:780px;margin:20px auto;background:#fff;padding:32px 36px;box-shadow:0 1px 6px rgba(0,0,0,.15)}
h1{margin:0 0 4px;font-size:1.5rem}.top{display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap}
table{border-collapse:collapse;width:100%;margin:14px 0}th,td{padding:8px;border-bottom:1px solid #ddd;text-align:left}th{background:#f3f6f5}
.num{text-align:right}.tot td{font-weight:bold;border-top:2px solid #333}.stamp{display:inline-block;padding:4px 12px;border:2px solid;border-radius:6px;font-weight:bold}
.ok{color:#1b7a3d}.no{color:#b3261e}.muted{color:#666;font-size:.9rem}.tools{max-width:780px;margin:12px auto;padding:0 8px}
.paidbanner{margin-top:10px;padding:10px 14px;border-radius:8px;background:#e6f4e9;color:#1b7a3d;font-weight:bold}#btnPdf{background:#8a1538;color:#fff;border:0;border-radius:6px;padding:6px 12px;cursor:pointer}
@media print{body{background:#fff}.paper{box-shadow:none;margin:0;max-width:none}.tools{display:none}}
</style></head><body>
<div class="tools"><a href="<?= $laNhanVien ? 'quanly_nghiepvu.php' : 'hoadoncuatoi.php' ?>">← Quay lại</a> · <button type="button" id="btnPdf" <?= $hd['TrangThaiThanhToan'] === 'DA_THANH_TOAN' ? '' : 'title="Hóa đơn chưa thanh toán"' ?>>⬇ Tải PDF</button> <button type="button" onclick="window.print()">In hóa đơn</button>
<?php if (isset($_GET['paid']) && $hd['TrangThaiThanhToan'] === 'DA_THANH_TOAN'): ?><div class="paidbanner">✅ Thanh toán thành công! Hệ thống đã đối soát số tiền khớp với hóa đơn.</div><?php endif; ?></div>
<div class="paper" id="invoicePaper">
  <div class="top">
    <div><h1><?= h($cuaHang['TenCH'] ?? 'Art Workshop') ?></h1>
      <div class="muted"><?= h($cuaHang['DiaChi'] ?? '') ?><br>
      <?= h($cuaHang['SDT'] ?? '') ?><?= !empty($cuaHang['Email']) ? ' · ' . h($cuaHang['Email']) : '' ?></div></div>
    <div style="text-align:right"><h1>HÓA ĐƠN</h1>
      Số: <strong>HD<?= str_pad((string)(int)$hd['MaHD'], 6, '0', STR_PAD_LEFT) ?></strong><br>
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
<script src="../assets/js/vendor/html2pdf.bundle.min.js"></script>
<script>
document.getElementById('btnPdf').addEventListener('click', function () {
  var el = document.getElementById('invoicePaper');
  if (typeof html2pdf === 'undefined') { window.print(); return; } // du phong: In -> Luu thanh PDF
  var btn = this; btn.disabled = true; btn.textContent = 'Đang tạo PDF…';
  html2pdf().set({
    margin: 10,
    filename: 'HoaDon_HD<?= str_pad((string)(int)$hd['MaHD'], 6, '0', STR_PAD_LEFT) ?>.pdf',
    image: { type: 'jpeg', quality: 0.98 },
    html2canvas: { scale: 2, useCORS: true, onclone: function (d) { var p = d.getElementById('invoicePaper'); p.style.boxShadow = 'none'; p.style.margin = '0'; } },
    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
  }).from(el).save().then(function () { btn.disabled = false; btn.textContent = '⬇ Tải PDF'; })
    .catch(function () { btn.disabled = false; btn.textContent = '⬇ Tải PDF'; alert('Không tạo được PDF, hãy dùng nút In hóa đơn → Lưu thành PDF.'); });
});
</script></body></html>
