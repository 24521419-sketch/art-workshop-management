<?php
// Bao cao danh cho nhan vien: doanh thu, so luot dang ky, workshop pho bien.
// Chi DOC du lieu (SELECT), khong thay doi CSDL.
require_once __DIR__ . '/auth.php';
$u = require_role('NHAN_VIEN');

// ---- Khoang ngay (mac dinh 30 ngay gan nhat) ----
function parse_date(?string $s, string $default): string {
    $d = $s ? DateTime::createFromFormat('Y-m-d', $s) : false;
    return ($d && $d->format('Y-m-d') === $s) ? $s : $default;
}
$den = parse_date($_GET['den'] ?? null, date('Y-m-d'));
$tu  = parse_date($_GET['tu']  ?? null, date('Y-m-d', strtotime($den . ' -29 days')));
if ($tu > $den) { [$tu, $den] = [$den, $tu]; }
// Khoang [tu 00:00:00, den+1 ngay 00:00:00) de lay tron ngay cuoi
$denTruoc = date('Y-m-d', strtotime($den . ' +1 day'));
$p = ['tu' => $tu, 'den' => $denTruoc];

function fetch_all(string $sql, array $p): array {
    global $pdo;
    $st = $pdo->prepare($sql);
    $st->execute($p);
    return $st->fetchAll();
}
function vnd($n): string { return number_format((float)$n, 0, ',', '.') . 'đ'; }

// ---- 1. Doanh thu (chi tinh giao dich THANH_CONG; hoan tien se tru di) ----
$tongQuan = fetch_all(
    "SELECT COALESCE(SUM(CASE WHEN LoaiGiaoDich='THANH_TOAN' THEN SoTien ELSE -SoTien END),0) AS DoanhThu,
            COUNT(DISTINCT MaHD) AS SoHoaDon
       FROM lsthanhtoan
      WHERE TrangThai='THANH_CONG' AND NgayTT >= :tu AND NgayTT < :den", $p)[0];

$theoNgay = fetch_all(
    "SELECT DATE(NgayTT) AS Ngay,
            SUM(CASE WHEN LoaiGiaoDich='THANH_TOAN' THEN SoTien ELSE -SoTien END) AS DoanhThu,
            COUNT(*) AS SoGiaoDich
       FROM lsthanhtoan
      WHERE TrangThai='THANH_CONG' AND NgayTT >= :tu AND NgayTT < :den
      GROUP BY DATE(NgayTT) ORDER BY Ngay", $p);

$theoPhuongThuc = fetch_all(
    "SELECT PhuongThuc,
            SUM(CASE WHEN LoaiGiaoDich='THANH_TOAN' THEN SoTien ELSE -SoTien END) AS DoanhThu,
            COUNT(*) AS SoGiaoDich
       FROM lsthanhtoan
      WHERE TrangThai='THANH_CONG' AND NgayTT >= :tu AND NgayTT < :den
      GROUP BY PhuongThuc ORDER BY DoanhThu DESC", $p);

// ---- 2. So luot dang ky (theo ngay dat) ----
$dangKy = fetch_all(
    "SELECT COUNT(*) AS SoLuotDat,
            COALESCE(SUM(CASE WHEN TrangThai <> 'DA_HUY' THEN SoNguoi END),0) AS SoNguoi,
            COALESCE(SUM(TrangThai = 'DA_HUY'),0) AS SoLuotHuy
       FROM dat_lich
      WHERE NgayDat >= :tu AND NgayDat < :den", $p)[0];

$dangKyTheoNgay = fetch_all(
    "SELECT DATE(NgayDat) AS Ngay, COUNT(*) AS SoLuotDat,
            COALESCE(SUM(CASE WHEN TrangThai <> 'DA_HUY' THEN SoNguoi END),0) AS SoNguoi
       FROM dat_lich
      WHERE NgayDat >= :tu AND NgayDat < :den
      GROUP BY DATE(NgayDat) ORDER BY Ngay", $p);

// ---- 3. Workshop pho bien (luot dat khong bi huy, trong khoang ngay dat) ----
$phoBien = fetch_all(
    "SELECT w.MaWS, w.TenWS, COUNT(*) AS SoLuotDat, SUM(d.SoNguoi) AS SoNguoi,
            SUM(d.TongTien) AS GiaTriDat
       FROM dat_lich d
       JOIN lich_workshop l ON l.MaLich = d.MaLich
       JOIN workshop w ON w.MaWS = l.MaWS
      WHERE d.TrangThai <> 'DA_HUY' AND d.NgayDat >= :tu AND d.NgayDat < :den
      GROUP BY w.MaWS, w.TenWS
      ORDER BY SoNguoi DESC, SoLuotDat DESC LIMIT 10", $p);

// Diem danh gia trung binh (bang danhgia_workshop co the chua duoc tao)
$diemTB = [];
try {
    foreach ($pdo->query("SELECT MaWS, ROUND(AVG(SoSao),1) AS Diem, COUNT(*) AS SoDanhGia
                            FROM danhgia_workshop GROUP BY MaWS") as $r) {
        $diemTB[(int)$r['MaWS']] = $r;
    }
} catch (PDOException $e) { /* chua chay phuong_bosung.sql: bo qua cot danh gia */ }
$coDanhGia = tableExists('danhgia_workshop');
function tableExists(string $t): bool {
    global $pdo;
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $st->execute([$t]);
    return (bool)$st->fetchColumn();
}
?>
<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Báo cáo</title><link rel="stylesheet" href="style.css">
<style>main{max-width:1050px;margin:30px auto;padding:0 16px}table{border-collapse:collapse;width:100%}th,td{padding:9px;border-bottom:1px solid #ddd;text-align:left}th{background:#f3f6f5}.num{text-align:right}.scroll{overflow-x:auto}.kpi{display:flex;gap:14px;flex-wrap:wrap}.kpi div{flex:1;min-width:180px;background:#f3f6f5;border-radius:10px;padding:14px}.kpi strong{display:block;font-size:1.4rem}.bar{background:#7aa89a;height:10px;border-radius:5px}form.loc{display:flex;gap:12px;flex-wrap:wrap;align-items:end}</style></head>
<body><main>
<p><a href="bangdieukhien.php">← Bảng điều khiển</a></p>
<h1>Báo cáo</h1>
<section class="panel">
  <form class="loc" method="get">
    <label>Từ ngày <input type="date" name="tu" value="<?= h($tu) ?>" required></label>
    <label>Đến ngày <input type="date" name="den" value="<?= h($den) ?>" required></label>
    <button type="submit">Xem báo cáo</button>
  </form>
  <p class="muted">Doanh thu tính theo ngày ghi nhận thanh toán; lượt đăng ký tính theo ngày đặt. Giao dịch hoàn tiền được trừ khỏi doanh thu.</p>
</section>

<section class="panel"><h2>Tổng quan <?= h($tu) ?> → <?= h($den) ?></h2>
<div class="kpi">
  <div>Doanh thu<strong><?= vnd($tongQuan['DoanhThu']) ?></strong><?= (int)$tongQuan['SoHoaDon'] ?> hóa đơn có thu tiền</div>
  <div>Lượt đăng ký<strong><?= (int)$dangKy['SoLuotDat'] ?></strong><?= (int)$dangKy['SoLuotHuy'] ?> lượt đã hủy</div>
  <div>Số người tham gia<strong><?= (int)$dangKy['SoNguoi'] ?></strong>không tính lượt hủy</div>
</div></section>

<section class="panel"><h2>Workshop phổ biến (top 10)</h2><div class="scroll"><table>
<thead><tr><th>#</th><th>Workshop</th><th class="num">Lượt đặt</th><th class="num">Số người</th><th class="num">Giá trị đặt</th><?php if ($coDanhGia): ?><th class="num">Đánh giá</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($phoBien as $i => $r): $dg = $diemTB[(int)$r['MaWS']] ?? null; ?>
<tr><td><?= $i + 1 ?></td><td><?= h($r['TenWS']) ?></td><td class="num"><?= (int)$r['SoLuotDat'] ?></td><td class="num"><?= (int)$r['SoNguoi'] ?></td><td class="num"><?= vnd($r['GiaTriDat']) ?></td>
<?php if ($coDanhGia): ?><td class="num"><?= $dg ? h($dg['Diem']) . ' ★ (' . (int)$dg['SoDanhGia'] . ')' : '—' ?></td><?php endif; ?></tr>
<?php endforeach; if (!$phoBien): ?><tr><td colspan="6">Không có lượt đặt trong khoảng này.</td></tr><?php endif; ?>
</tbody></table></div></section>

<section class="panel"><h2>Doanh thu theo ngày</h2><div class="scroll"><table>
<thead><tr><th>Ngày</th><th class="num">Giao dịch</th><th class="num">Doanh thu</th><th></th></tr></thead><tbody>
<?php $max = 0; foreach ($theoNgay as $r) { $max = max($max, (float)$r['DoanhThu']); }
foreach ($theoNgay as $r): $w = $max > 0 ? max(2, (int)round(max(0,(float)$r['DoanhThu']) / $max * 100)) : 0; ?>
<tr><td><?= h($r['Ngay']) ?></td><td class="num"><?= (int)$r['SoGiaoDich'] ?></td><td class="num"><?= vnd($r['DoanhThu']) ?></td><td style="width:30%"><div class="bar" style="width:<?= $w ?>%"></div></td></tr>
<?php endforeach; if (!$theoNgay): ?><tr><td colspan="4">Chưa có giao dịch trong khoảng này.</td></tr><?php endif; ?>
</tbody></table></div></section>

<section class="panel"><h2>Doanh thu theo phương thức</h2><div class="scroll"><table>
<thead><tr><th>Phương thức</th><th class="num">Giao dịch</th><th class="num">Doanh thu</th></tr></thead><tbody>
<?php foreach ($theoPhuongThuc as $r): ?><tr><td><?= h($r['PhuongThuc']) ?></td><td class="num"><?= (int)$r['SoGiaoDich'] ?></td><td class="num"><?= vnd($r['DoanhThu']) ?></td></tr>
<?php endforeach; if (!$theoPhuongThuc): ?><tr><td colspan="3">Chưa có giao dịch.</td></tr><?php endif; ?>
</tbody></table></div></section>

<section class="panel"><h2>Lượt đăng ký theo ngày</h2><div class="scroll"><table>
<thead><tr><th>Ngày</th><th class="num">Lượt đặt</th><th class="num">Số người (không tính hủy)</th></tr></thead><tbody>
<?php foreach ($dangKyTheoNgay as $r): ?><tr><td><?= h($r['Ngay']) ?></td><td class="num"><?= (int)$r['SoLuotDat'] ?></td><td class="num"><?= (int)$r['SoNguoi'] ?></td></tr>
<?php endforeach; if (!$dangKyTheoNgay): ?><tr><td colspan="3">Chưa có lượt đặt.</td></tr><?php endif; ?>
</tbody></table></div></section>
</main></body></html>
