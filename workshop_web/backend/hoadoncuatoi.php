<?php
require_once __DIR__ . '/auth.php';
$u = require_role('KHACH_HANG');
$maKH = (int)($u['MaKH'] ?? 0);
if ($maKH <= 0) { http_response_code(403); exit('Khong tim thay ho so khach hang'); }

// 1. Danh sách hóa đơn đặt lịch workshop
$stmt = $pdo->prepare("SELECT hd.MaHD, ct.MaDatLich, hd.NgayLap, hd.SoTienPhaiTra,
  hd.TrangThaiThanhToan, hd.TrangThaiDonHang, hd.HanThanhToan,
  dl.TrangThai AS TrangThaiDatLich, dl.HanThanhToan AS HanDatLich,
  (CASE WHEN hd.TrangThaiThanhToan = 'DA_THANH_TOAN' THEN 'PAID'
        WHEN hd.TrangThaiDonHang = 'DA_HUY' OR dl.TrangThai = 'DA_HUY'
          OR (hd.HanThanhToan IS NOT NULL AND hd.HanThanhToan <= NOW())
          OR (dl.TrangThai = 'CHO_THANH_TOAN' AND dl.HanThanhToan IS NOT NULL AND dl.HanThanhToan <= NOW())
        THEN 'CANCELLED' ELSE 'PENDING' END) AS DisplayStatus
 FROM hoadon hd
 JOIN ct_hoadon ct ON ct.MaHD = hd.MaHD
 JOIN dat_lich dl ON dl.MaDatLich = ct.MaDatLich
 WHERE dl.MaKH = ? ORDER BY hd.MaHD DESC");
$stmt->execute([$maKH]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Danh sách hóa đơn mua sản phẩm ký gửi
$stmtSp = $pdo->prepare("SELECT hd.MaHD, hd.NgayLap, hd.SoTienPhaiTra,
  hd.TrangThaiThanhToan, hd.TrangThaiDonHang, hd.HanThanhToan,
  ct.MaKyGui, ct.TenHang, ct.SoLuong, ct.DonGia,
  s.TenSP, s.HinhAnh, gc.HetHan,
  (CASE WHEN hd.TrangThaiThanhToan = 'DA_THANH_TOAN' THEN 'PAID'
        WHEN hd.TrangThaiDonHang = 'DA_HUY'
          OR (gc.HetHan IS NOT NULL AND gc.HetHan <= NOW())
          OR (hd.HanThanhToan IS NOT NULL AND hd.HanThanhToan <= NOW())
        THEN 'CANCELLED' ELSE 'PENDING' END) AS DisplayStatus
 FROM hoadon hd
 JOIN ct_hoadon ct ON ct.MaHD = hd.MaHD
 LEFT JOIN kygui k ON k.MaKyGui = ct.MaKyGui
 LEFT JOIN sanpham_khach s ON s.MaSPK = k.MaSPK
 LEFT JOIN giucho_kygui gc ON gc.MaKyGui = k.MaKyGui AND gc.MaHD = hd.MaHD
 WHERE hd.MaKH = ? AND ct.MaKyGui IS NOT NULL
 ORDER BY hd.MaHD DESC");
$stmtSp->execute([$maKH]);
$productRows = $stmtSp->fetchAll(PDO::FETCH_ASSOC);

// Tính số lượng cho từng tab (Tất cả / Đã đặt / Đã hủy)
$allItems = array_merge($productRows, $rows);
$countAll = count($allItems);
$countBooked = 0;
$countCancelled = 0;
foreach ($allItems as $item) {
    if ($item['DisplayStatus'] === 'CANCELLED') {
        $countCancelled++;
    } else {
        $countBooked++;
    }
}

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
    .nav { padding: 0; border: 0; height: 54px; position: sticky; top: 0; z-index: 90; background: rgba(245,245,247,.94); backdrop-filter: blur(20px); }
    .nav .menu { height: 54px; margin: 0 auto; padding: 0 20px; gap: clamp(10px, 1.55vw, 26px); font-size: 15px; font-weight: 400; }
    .nav .menu > li > a { color: #303036; margin: 0; font-size: 15px; font-weight: 400; opacity: .84; white-space: nowrap; }
    .nav .menu > li > a:hover, .nav .menu > li > a[aria-current="page"] { color: #8a1538; opacity: 1; }
    .nav .sub { z-index: 91; }
    .nav .sub a { color: #303036; margin: 0; font-size: 14px; }
    .nav .burger { right: 18px; top: 9px; color: #8a1538; }
    main.invoice-page { max-width: 1100px; margin: 34px auto 80px; padding: 0 22px; }
    .invoice-intro { margin: 10px 0 20px; }
    .invoice-intro h1 { font-size: clamp(29px, 3vw, 40px); color: #8a1538; margin: 9px 0 10px; }
    .invoice-intro p { max-width: 760px; color: #6e6e73; font-size: 15px; }
    .invoice-back { display: inline-block; margin: 0 0 8px; font-size: 15px; }

    /* Thanh tab lọc nhỏ */
    .invoice-tabs { display: flex; flex-wrap: wrap; gap: 9px; margin: 18px 0 24px; }
    .invoice-tabs button {
      border: 1px solid #ead7df;
      border-radius: 999px;
      background: #fff;
      padding: 9px 16px;
      color: #574653;
      font: inherit;
      font-size: 14px;
      cursor: pointer;
      transition: all .15s ease;
    }
    .invoice-tabs button:hover { border-color: #8a1538; color: #8a1538; background: #fff; }
    .invoice-tabs button.active { background: #8a1538; color: #fff; border-color: #8a1538; }
    .invoice-tabs button span {
      display: inline-flex; align-items: center; justify-content: center;
      min-width: 22px; margin-left: 6px; padding: 2px 7px;
      border-radius: 99px; background: #f4eaf0; color: #8a1538;
      font-size: 12px; font-weight: 600;
    }
    .invoice-tabs button.active span { background: #fff; color: #8a1538; }

    .invoice-panel { border-radius: 24px; padding: clamp(18px, 3.5vw, 36px); box-shadow: 0 12px 35px rgba(138,21,56,.05); margin-bottom: 24px; }
    .invoice-panel h2 { color: #8a1538; margin: 0 0 14px; font-size: 21px; }
    .invoice-table { overflow-x: auto; }
    .invoice-table table { min-width: 850px; width: 100%; border-collapse: collapse; }
    .invoice-table th { background: #f9f3f5; font-size: 14px; white-space: nowrap; }
    .invoice-table th, .invoice-table td { padding: 14px 12px; border-bottom: 1px solid #f0e6e9; text-align: left; vertical-align: middle; }
    .invoice-table a { text-decoration: underline; font-weight: 600; }
    .invoice-table a.invoice-pay-btn { background:#8a1538; color:white; border-radius:9px; padding:9px 13px; display:inline-block; white-space:nowrap; text-decoration:none; font-size:13px; }
    .invoice-table a.invoice-pay-btn:hover { background:#6d102d; }
    .invoice-table a.invoice-pdf-btn { background:#f5eaee; color:#8a1538; border:1px solid #e6cfd7; border-radius:9px; padding:8px 12px; display:inline-block; white-space:nowrap; text-decoration:none; font-size:13px; }
    .invoice-table a.invoice-pdf-btn:hover { background:#ebd6de; }
    .invoice-table .status { font-size: 13px; font-weight: 700; white-space: nowrap; }
    .sp-cell { display: flex; align-items: center; gap: 12px; }
    .sp-thumb { width: 56px; height: 56px; border-radius: 10px; object-fit: cover; border: 1px solid #eadfe5; flex-shrink: 0; background: #faf5f7; }
    .sp-thumb-fallback { width: 56px; height: 56px; border-radius: 10px; border: 1px solid #eadfe5; flex-shrink: 0; background: #faf5f7; display: grid; place-items: center; font-size: 22px; }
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
    .menu-logout {display:block;width:100%;text-align:left;border:0;background:transparent;padding:8px 12px;border-radius:8px;font:inherit;font-size:13px;color:inherit;cursor:pointer}
    .menu-logout:hover {background:#f5f5f7}
    .nav .menu > li > a.cart-icon-link{font-size:21px;display:inline-flex;align-items:center;line-height:1;opacity:1}
    .nav .nav-logout-form{width:100%;margin:0}
    .nav .nav-unified-logout{width:100%;border:0;border-radius:8px;background:transparent;padding:8px 12px;cursor:pointer;text-align:left;font:inherit;font-size:14px;color:#303036;font-weight:400}
    .nav .nav-unified-logout:hover{background:#f5f5f7}
  </style>
</head>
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
    <p>Quản lý thông tin hóa đơn và theo dõi trạng thái thanh toán cho các sản phẩm thủ công và workshop bạn đã đặt.</p>
  </header>

  <!-- THANH TAB LỌC NHỎ -->
  <div class="invoice-tabs" role="tablist" aria-label="Lọc hóa đơn">
    <button type="button" class="active" data-filter="all">Tất cả hóa đơn <span><?= $countAll ?></span></button>
    <button type="button" data-filter="booked">Đã đặt <span><?= $countBooked ?></span></button>
    <button type="button" data-filter="cancelled">Đã hủy <span><?= $countCancelled ?></span></button>
  </div>

  <!-- BẢNG 1: HÓA ĐƠN MUA SẢN PHẨM KÝ GỬI -->
  <section class="panel invoice-panel">
    <h2>Hóa đơn mua sản phẩm</h2>
    <p style="color:#6e6e73;margin-bottom:18px;font-size:14px">Danh sách các sản phẩm thủ công ký gửi bạn đã đặt mua. Hệ thống tự động cập nhật trạng thái ngay sau khi đối soát chuyển khoản VietQR thành công.</p>
    <div class="invoice-table"><table>
      <thead><tr><th>Mã hóa đơn</th><th>Sản phẩm mua</th><th>Ngày lập</th><th>Giá</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody id="tbody-products">
      <?php foreach ($productRows as $p): 
        $tenSP = $p['TenSP'] ?: $p['TenHang'];
        $group = ($p['DisplayStatus'] === 'CANCELLED') ? 'cancelled' : 'booked';
      ?>
        <tr class="invoice-row" data-group="<?= $group ?>">
          <td><a href="hoadon_in.php?mahd=<?= (int)$p['MaHD'] ?>">HD<?= (int)$p['MaHD'] ?></a></td>
          <td>
            <div class="sp-cell">
              <?php if (!empty($p['HinhAnh'])): ?>
                <img class="sp-thumb" src="<?= $esc($p['HinhAnh']) ?>" alt="<?= $esc($tenSP) ?>" onerror="this.style.display='none'">
              <?php else: ?>
                <div class="sp-thumb-fallback">🏺</div>
              <?php endif; ?>
              <div>
                <div style="font-weight:600;color:#27212a"><?= $esc($tenSP) ?></div>
                <div style="font-size:12px;color:#6e6e73">SL: <?= (int)$p['SoLuong'] ?></div>
              </div>
            </div>
          </td>
          <td><?= $esc($p['NgayLap']) ?></td>
          <td><strong style="color:#8a1538"><?= number_format((float)$p['SoTienPhaiTra'], 0, ',', '.') ?>đ</strong></td>
          <td>
            <?php if ($p['DisplayStatus'] === 'PAID'): ?>
              <span class="status" style="color:#137846">Đã thanh toán</span>
            <?php elseif ($p['DisplayStatus'] === 'CANCELLED'): ?>
              <span class="status" style="color:#777">Đã hủy / Quá hạn</span>
            <?php else: ?>
              <span class="status" style="color:#ad6d16">Chờ thanh toán</span>
            <?php endif; ?>
          </td>
          <td>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
              <?php if ($p['DisplayStatus'] === 'PAID'): ?>
                <a class="invoice-pdf-btn" href="hoadon_in.php?mahd=<?= (int)$p['MaHD'] ?>">Xem / Tải PDF</a>
              <?php elseif ($p['DisplayStatus'] === 'PENDING'): ?>
                <a class="invoice-pay-btn" href="thanhtoan_qr.php?mahd=<?= (int)$p['MaHD'] ?>">Thanh toán QR</a>
              <?php else: ?>
                <span style="color:#888">—</span>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <tr class="empty-filter-row" <?= $productRows ? 'style="display:none"' : '' ?>>
        <td colspan="6">Không có hóa đơn mua sản phẩm nào trong mục này. <a href="cuahang.php">Khám phá cửa hàng sản phẩm</a></td>
      </tr>
      </tbody>
    </table></div>
  </section>

  <!-- BẢNG 2: HÓA ĐƠN ĐẶT LỊCH WORKSHOP -->
  <section class="panel invoice-panel">
    <h2>Danh sách hóa đơn workshop</h2>
    <p style="color:#6e6e73;margin-bottom:18px;font-size:14px">Trạng thái thanh toán được cập nhật sau khi nhân viên xác nhận tiền đã thu. Hóa đơn còn hạn có thể thanh toán bằng mã VietQR; giao dịch chỉ được xác nhận sau khi nhân viên đối soát.</p>
    <div class="invoice-table"><table>
      <thead><tr><th>Mã hóa đơn</th><th>Mã đặt lịch</th><th>Ngày lập</th><th>Số tiền</th><th>Hạn thanh toán</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody id="tbody-workshops">
      <?php foreach ($rows as $r): 
        $group = ($r['DisplayStatus'] === 'CANCELLED') ? 'cancelled' : 'booked';
      ?>
        <tr class="invoice-row" data-group="<?= $group ?>">
          <td><a href="hoadon_in.php?mahd=<?= (int)$r['MaHD'] ?>">HD<?= (int)$r['MaHD'] ?></a></td>
          <td><?= $esc($r['MaDatLich']) ?></td>
          <td><?= $esc($r['NgayLap']) ?></td>
          <td><?= number_format((float)$r['SoTienPhaiTra'], 0, ',', '.') ?>đ</td>
          <td><?= $esc($r['HanThanhToan']) ?></td>
          <td><?php if ($r['DisplayStatus'] === 'PAID'): ?>
            <span class="status" style="color:#137846">Đã thanh toán</span>
          <?php elseif ($r['DisplayStatus'] === 'CANCELLED'): ?>
            <span class="status" style="color:#777">Đã hủy / Quá hạn</span>
          <?php else: ?><span class="status" style="color:#ad6d16">Chờ thanh toán</span><?php endif; ?></td>
          <td><?php if ($r['DisplayStatus'] === 'PENDING'): ?>
            <a class="invoice-pay-btn" href="thanhtoan_online.php?mahd=<?= (int)$r['MaHD'] ?>">Thanh toán QR</a>
          <?php else: ?><span style="color:#888">—</span><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <tr class="empty-filter-row" <?= $rows ? 'style="display:none"' : '' ?>>
        <td colspan="7">Không có hóa đơn workshop nào trong mục này. <a href="workshop.php">Khám phá lịch workshop</a></td>
      </tr>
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

  // Lọc theo tab: Tất cả hóa đơn / Đã đặt / Đã hủy
  const tabBtns = document.querySelectorAll('.invoice-tabs button');
  const tbodies = [document.getElementById('tbody-products'), document.getElementById('tbody-workshops')];

  tabBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      tabBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const filter = btn.getAttribute('data-filter');

      tbodies.forEach(function (tbody) {
        if (!tbody) return;
        let visibleCount = 0;
        tbody.querySelectorAll('tr.invoice-row').forEach(function (tr) {
          const show = (filter === 'all' || tr.getAttribute('data-group') === filter);
          tr.style.display = show ? '' : 'none';
          if (show) visibleCount++;
        });
        const emptyRow = tbody.querySelector('tr.empty-filter-row');
        if (emptyRow) {
          emptyRow.style.display = (visibleCount === 0) ? '' : 'none';
        }
      });
    });
  });
})();
</script>
</body></html>