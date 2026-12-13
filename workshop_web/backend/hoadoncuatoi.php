<?php
require_once __DIR__ . '/auth.php';
$u = require_role('KHACH_HANG');
$maKH = (int)($u['MaKH'] ?? 0);
if ($maKH <= 0) { http_response_code(403); exit('Khong tim thay ho so khach hang'); }
$stmt = $pdo->prepare("SELECT hd.MaHD, hd.NgayLap, hd.SoTienPhaiTra,
  hd.TrangThaiThanhToan, hd.TrangThaiDonHang, hd.HanThanhToan,
  fn_trang_thai_hoa_don(hd.MaHD) AS DisplayStatus,
  (SELECT ct.MaDatLich FROM ct_hoadon ct WHERE ct.MaHD = hd.MaHD AND ct.MaDatLich IS NOT NULL LIMIT 1) AS MaDatLich,
  (SELECT ct.MaKyGui FROM ct_hoadon ct WHERE ct.MaHD = hd.MaHD AND ct.MaKyGui IS NOT NULL LIMIT 1) AS MaKyGui,
  (SELECT ct.TenHang FROM ct_hoadon ct WHERE ct.MaHD = hd.MaHD ORDER BY ct.MaCTHD LIMIT 1) AS TenHang
 FROM hoadon hd
 WHERE hd.MaKH = ? ORDER BY hd.MaHD DESC");
$stmt->execute([$maKH]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$esc = static fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Hóa đơn của tôi – Atelier Workshop</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/style.css') ?>">
  <link rel="stylesheet" href="style.css">
  <style>
    /* Header đồng nhất trang chủ, tránh style nav mặc định của backend */
    .nav { padding: 0; border: 0; height: 54px; position: sticky; top: 0; z-index: 90; background: rgba(245,245,247,.94); backdrop-filter: blur(20px); }
    .nav .menu { height: 54px; margin: 0 auto; padding: 0 20px; gap: clamp(10px, 1.55vw, 26px); font-size: 15px; font-weight: 400; }
    .nav .menu > li > a { color: #303036; margin: 0; font-size: 15px; font-weight: 400; opacity: .84; white-space: nowrap; }
    .nav .menu > li > a:hover, .nav .menu > li > a[aria-current="page"] { color: #8a1538; opacity: 1; }
    .nav .sub { z-index: 91; }
    .nav .sub a { color: #303036; margin: 0; font-size: 14px; }
    .nav .burger { right: 18px; top: 9px; color: #8a1538; }
    main.invoice-page { max-width: 1100px; margin: 34px auto 80px; padding: 0 22px; }
    .invoice-intro { margin: 10px 0 24px; }
    .invoice-intro h1 { font-size: clamp(29px, 3vw, 40px); color: #8a1538; margin: 9px 0 10px; }
    .invoice-intro p { max-width: 760px; color: #6e6e73; font-size: 15px; }
    .invoice-back { display: inline-block; margin: 0 0 8px; font-size: 15px; }
    .invoice-panel { border-radius: 24px; padding: clamp(18px, 3.5vw, 36px); box-shadow: 0 12px 35px rgba(138,21,56,.05); }
    .invoice-panel h2 { color: #8a1538; margin: 0 0 14px; font-size: 21px; }
    .invoice-table { overflow-x: auto; }
    .invoice-table table { min-width: 850px; width: 100%; border-collapse: collapse; }
    .invoice-table th { background: #f9f3f5; font-size: 14px; white-space: nowrap; }
    .invoice-table th, .invoice-table td { padding: 14px 12px; border-bottom: 1px solid #f0e6e9; text-align: left; }
    .invoice-table a { text-decoration: underline; font-weight: 600; }
    .invoice-table a.invoice-pay-btn { background:#8a1538; color:white; border-radius:9px; padding:9px 13px; display:inline-block; white-space:nowrap; text-decoration:none; font-size:13px; }
    .invoice-table a.invoice-pay-btn:hover { background:#6d102d; }
    .invoice-table .status { font-size: 13px; font-weight: 700; white-space: nowrap; }
    .invoice-foot { margin-top: 24px; padding: 20px; text-align: center; color: #6e6e73; font-size: 13px; border-top: 1px solid #e5dce0; }
    @media(max-width:1150px) {
      .nav .burger { display: block; }
      .nav .menu { display: none; position: absolute; top: 54px; left: 0; right: 0; height: auto; padding: 12px 24px; gap: 0; align-items: flex-start; flex-direction: column; background: #fff; box-shadow: 0 15px 25px rgba(0,0,0,.08); max-height: 75vh; overflow-y: auto; }
      .nav .menu.show { display: flex; }
      .nav .menu > li { width: 100%; padding: 9px 0; }
      .nav .sub { position: static; box-shadow: none; padding-left: 12px; }
      .nav .has-sub:hover .sub { display: none; }
      .nav .has-sub.open .sub { display: block; }
    }
    @media(max-width:600px) { main.invoice-page { margin-top: 22px; padding: 0 15px; } }
  .menu-logout {display:block;width:100%;text-align:left;border:0;background:transparent;
  padding:8px 12px;border-radius:8px;font:inherit;font-size:13px;color:inherit;cursor:pointer}
.menu-logout:hover {background:#f5f5f7}
  </style>
<style>
.nav .menu > li > a.cart-icon-link{font-size:21px;display:inline-flex;align-items:center;line-height:1;opacity:1}
.nav .nav-logout-form{width:100%;margin:0}
.nav .nav-unified-logout{width:100%;border:0;border-radius:8px;background:transparent;padding:8px 12px;cursor:pointer;text-align:left;font:inherit;font-size:14px;color:#303036;font-weight:400}
.nav .nav-unified-logout:hover{background:#f5f5f7}
</style></head>
<body>
<?php $navCustomer=true; $navStaff=false; $navLoggedIn=true; ?>
<nav class="nav" aria-label="Điều hướng chính">
 <ul class="menu" id="main-menu">
  <li class="logo"><a href="../index.php">✿</a></li>
  <li><a href="../index.php">Trang chủ</a></li>
  <li><a href="../index.php#gioi-thieu">Giới thiệu</a></li>
  <li class="has-sub"><a href="../index.php#workshop">Dịch vụ workshop</a><ul class="sub">
   <li><a href="../index.php#workshop">🏺 Làm gốm</a></li><li><a href="../index.php#workshop">🕯️ Làm nến</a></li>
   <li><a href="../index.php#workshop">💐 Cắm hoa</a></li><li><a href="../index.php#workshop">🥐 Làm bánh</a></li>
   <li><a href="../index.php#workshop">🧵 Thêu tay</a></li><li><a href="../index.php#workshop">🎨 Vẽ tranh</a></li>
  </ul></li>
  <li><a href="../index.php#khong-gian">Không gian</a></li>
  <li><a href="cuahang.php">Cửa hàng sản phẩm</a></li>
  <li><a href="workshop.php">Đặt lịch</a></li>
  <?php if ($navCustomer): ?><li><a href="hoadoncuatoi.php" aria-current="page">Hóa đơn</a></li><?php endif; ?>
  <li><a href="../index.php#lien-he">Hỗ trợ</a></li>
  <?php if ($navCustomer): ?><li><a href="lichcuatoi.php" class="cart-icon-link" aria-label="Giỏ hàng" title="Giỏ hàng">🛒</a></li><?php endif; ?>
  <?php if ($navStaff): ?><li><a href="bangdieukhien.php">Quản lý</a></li><?php endif; ?>
  <?php if ($navLoggedIn): ?>
  <li class="has-sub"><a href="hosocuatoi.php">Hồ sơ</a><ul class="sub">
    <li><a href="hosocuatoi.php">Thông tin cá nhân</a></li>
    <?php if ($navStaff): ?><li><a href="bangdieukhien.php">Bảng điều khiển nhân viên</a></li>
    <?php else: ?><li><a href="lichcuatoi.php">Lịch đã đặt</a></li><li><a href="hoadoncuatoi.php">Hóa đơn của tôi</a></li><?php endif; ?>
    <li><form method="post" action="logout.php" class="nav-logout-form"><input type="hidden" name="csrf" value="<?= h(token()) ?>"><button type="submit" class="nav-unified-logout">Đăng xuất</button></form></li>
  </ul></li>
  <?php else: ?><li class="has-sub"><a href="login.php">Đăng nhập / Đăng ký</a><ul class="sub"><li><a href="login.php">Đăng nhập</a></li><li><a href="dangky.php">Đăng ký</a></li></ul></li><?php endif; ?>
 </ul><button type="button" class="burger" aria-label="Mở menu" aria-controls="main-menu" aria-expanded="false">☰</button>
</nav>

<main class="invoice-page">
  <header class="invoice-intro">
    <a class="invoice-back" href="lichcuatoi.php">← Lịch đặt của tôi</a>
    <h1>Hóa đơn của tôi</h1>
    <p>Quản lý thông tin hóa đơn và theo dõi trạng thái thanh toán cho các workshop bạn đã đặt.</p>
  </header>
  <section class="panel invoice-panel">
    <h2>Danh sách hóa đơn</h2>
    <p style="color:#6e6e73;margin-bottom:18px;font-size:14px">Trạng thái thanh toán được cập nhật sau khi nhân viên xác nhận tiền đã thu. Hóa đơn còn hạn có thể thanh toán bằng mã VietQR; giao dịch chỉ được xác nhận sau khi nhân viên đối soát.</p>
    <div class="invoice-table"><table>
      <thead><tr><th>Mã hóa đơn</th><th>Loại / Nội dung</th><th>Ngày lập</th><th>Số tiền</th><th>Hạn thanh toán</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r):
        $st = (string)$r['DisplayStatus'];
        $loai = !empty($r['MaKyGui']) ? ('Ký gửi #' . (int)$r['MaKyGui']) : ('Đặt lịch #' . (int)$r['MaDatLich']);
      ?>
        <tr>
          <td><a href="hoadon_in.php?mahd=<?= (int)$r['MaHD'] ?>">HD<?= (int)$r['MaHD'] ?></a></td>
          <td><strong><?= $esc($loai) ?></strong><?php if (!empty($r['TenHang'])): ?><br><small style="color:#6e6e73"><?= $esc($r['TenHang']) ?></small><?php endif; ?></td>
          <td><?= $esc($r['NgayLap']) ?></td>
          <td><?= number_format((float)$r['SoTienPhaiTra'], 0, ',', '.') ?>đ</td>
          <td><?= $esc($r['HanThanhToan'] ?: '—') ?></td>
          <td><?php if ($st === 'DA_THANH_TOAN'): ?>
            <span class="status" style="color:#137846">Đã thanh toán</span>
          <?php elseif ($st === 'QUA_HAN'): ?>
            <span class="status" style="color:#a42635">Thanh toán quá hạn</span>
          <?php elseif ($st === 'DA_HUY'): ?>
            <span class="status" style="color:#777">Đã hủy</span>
          <?php elseif ($st === 'DA_HOAN_TIEN'): ?>
            <span class="status" style="color:#175cd3">Đã hoàn tiền</span>
          <?php else: ?><span class="status" style="color:#ad6d16">Chờ thanh toán</span><?php endif; ?></td>
          <td><?php if ($st === 'CHO_THANH_TOAN'): ?>
            <a class="invoice-pay-btn" href="thanhtoan_online.php?mahd=<?= (int)$r['MaHD'] ?>">Thanh toán QR</a>
          <?php else: ?><a href="hoadon_in.php?mahd=<?= (int)$r['MaHD'] ?>">Xem hóa đơn</a><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="7">Bạn chưa có hóa đơn nào. <a href="workshop.php">Khám phá lịch workshop</a></td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
  <footer class="invoice-foot">Atelier Workshop · Tận hưởng trải nghiệm sáng tạo của riêng bạn.</footer>
</main>
<script>
(function () {
  const burger = document.querySelector('.burger');
  const menu = document.querySelector('.nav .menu');
  burger?.addEventListener('click', function () {
    const open = menu.classList.toggle('show');
    burger.setAttribute('aria-expanded', open ? 'true' : 'false');
  });
  document.querySelectorAll('.nav .has-sub > a').forEach(function (a) {
    a.addEventListener('click', function (ev) {
      if (window.innerWidth <= 1150) {
        ev.preventDefault();
        a.closest('.has-sub').classList.toggle('open');
      }
    });
  });
})();
</script>
</body></html>
