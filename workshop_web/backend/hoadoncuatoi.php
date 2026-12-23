<?php
require_once __DIR__ . '/auth.php';
$u = require_role('KHACH_HANG');
$maKH = (int)($u['MaKH'] ?? 0);
if ($maKH <= 0) { http_response_code(403); exit('Khong tim thay ho so khach hang'); }

// 1. Lấy danh sách hóa đơn đặt lịch dịch vụ (workshop) kèm tên dịch vụ
$stmtWs = $pdo->prepare("SELECT hd.MaHD, ct.MaDatLich, hd.NgayLap, hd.SoTienPhaiTra,
  hd.TrangThaiThanhToan, hd.TrangThaiDonHang, hd.HanThanhToan,
  dl.TrangThai AS TrangThaiDatLich, dl.HanThanhToan AS HanDatLich,
  COALESCE(ws.TenWS, ct.TenHang, 'Dịch vụ workshop') AS TenDichVu,
  (CASE WHEN hd.TrangThaiThanhToan = 'DA_THANH_TOAN' THEN 'PAID'
        WHEN hd.TrangThaiDonHang = 'DA_HUY' OR dl.TrangThai = 'DA_HUY'
          OR (hd.HanThanhToan IS NOT NULL AND hd.HanThanhToan <= NOW())
          OR (dl.TrangThai = 'CHO_THANH_TOAN' AND dl.HanThanhToan IS NOT NULL AND dl.HanThanhToan <= NOW())
        THEN 'CANCELLED' ELSE 'PENDING' END) AS DisplayStatus
 FROM hoadon hd
 JOIN ct_hoadon ct ON ct.MaHD = hd.MaHD
 JOIN dat_lich dl ON dl.MaDatLich = ct.MaDatLich
 LEFT JOIN lich_workshop lws ON lws.MaLich = dl.MaLich
 LEFT JOIN workshop ws ON ws.MaWS = lws.MaWS
 WHERE dl.MaKH = ?
 ORDER BY hd.MaHD DESC");
$stmtWs->execute([$maKH]);
$workshopRows = $stmtWs->fetchAll(PDO::FETCH_ASSOC);

// 2. Lấy danh sách hóa đơn mua sản phẩm (ký gửi)
$stmtSp = $pdo->prepare("SELECT hd.MaHD, hd.NgayLap, hd.SoTienPhaiTra,
  hd.TrangThaiThanhToan, hd.TrangThaiDonHang, hd.HanThanhToan,
  ct.MaKyGui, ct.TenHang, ct.SoLuong, s.HinhAnh,
  (CASE WHEN hd.TrangThaiThanhToan = 'DA_THANH_TOAN' THEN 'PAID'
        WHEN hd.TrangThaiDonHang = 'DA_HUY'
          OR (hd.HanThanhToan IS NOT NULL AND hd.HanThanhToan <= NOW())
        THEN 'CANCELLED' ELSE 'PENDING' END) AS DisplayStatus
 FROM hoadon hd
 JOIN ct_hoadon ct ON ct.MaHD = hd.MaHD
 LEFT JOIN kygui k ON k.MaKyGui = ct.MaKyGui
 LEFT JOIN sanpham_khach s ON s.MaSPK = k.MaSPK
 WHERE hd.MaKH = ? AND ct.MaKyGui IS NOT NULL
 ORDER BY hd.MaHD DESC");
$stmtSp->execute([$maKH]);
$productRows = $stmtSp->fetchAll(PDO::FETCH_ASSOC);

$esc = static fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');

$navRole = $u['VaiTro'] ?? ($_SESSION['VaiTro'] ?? '');
$navName = $u['HoTen'] ?? ($_SESSION['HoTen'] ?? 'Tài khoản');
$navLoggedIn = !empty($u) || !empty($_SESSION['MaTK']);
$navCustomer = $navLoggedIn && $navRole === 'KHACH_HANG';
$navStaff = $navLoggedIn && in_array($navRole, ['NHAN_VIEN', 'ADMIN'], true);
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Hóa đơn của tôi</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/style.css') ?>">
  <style>
    /* CSS menu đồng nhất y hệt trang chủ index.php */
    .menu-logout {
      display: block;
      width: 100%;
      text-align: left;
      border: 0;
      background: transparent;
      color: inherit;
      font: inherit;
      font-size: 13px;
      padding: 8px 12px;
      border-radius: 8px;
      cursor: pointer;
    }
    .menu-logout:hover { background: var(--gray); }
    .menu > li > a.cart-icon-link {
      font-size: 21px;
      line-height: 1;
      display: inline-flex;
      align-items: center;
      opacity: 1;
    }

    /* CSS trang hóa đơn */
    main.invoice-page { max-width: 1380px; margin: 34px auto 80px; padding: 0 22px; }
    .invoice-intro { margin: 10px 0 24px; }
    .invoice-intro h1 { font-size: clamp(29px, 3vw, 40px); color: #8a1538; margin: 9px 0 10px; }
    .invoice-intro p { max-width: 760px; color: #6e6e73; font-size: 15px; }

    .invoice-layout {
      display: grid;
      grid-template-columns: 270px 1fr;
      gap: 24px;
      align-items: start;
    }
    .invoice-sidebar {
      background: #fff;
      border: 1px solid #eadfe5;
      border-radius: 20px;
      padding: 20px;
      box-shadow: 0 10px 28px rgba(138,21,56,.05);
      position: sticky;
      top: 74px;
    }
    .invoice-sidebar h3 {
      margin: 0 0 14px;
      font-size: 16px;
      color: #8a1538;
    }
    .filter-group {
      margin-bottom: 16px;
    }
    .filter-group label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      color: #4b4350;
      margin-bottom: 6px;
    }
    .filter-group input[type="search"],
    .filter-group input[type="date"] {
      width: 100%;
      box-sizing: border-box;
      padding: 10px 12px;
      border: 1px solid #dfd3d9;
      border-radius: 10px;
      font: inherit;
      font-size: 14px;
      color: #27212a;
      background: #faf8f9;
      outline: none;
    }
    .filter-group input[type="search"]:focus,
    .filter-group input[type="date"]:focus {
      border-color: #8a1538;
      background: #fff;
    }
    .filter-reset {
      width: 100%;
      padding: 9px 12px;
      border: 1px solid #e4d5dc;
      border-radius: 10px;
      background: #f9f3f5;
      color: #8a1538;
      font: inherit;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
    }
    .filter-reset:hover {
      background: #f1e5ea;
    }

    .invoice-content { min-width: 0; }
    .invoice-panel {
      background: #fff;
      border-radius: 24px;
      padding: clamp(18px, 3vw, 32px);
      box-shadow: 0 12px 35px rgba(138,21,56,.05);
      margin-bottom: 28px;
    }
    .invoice-panel h2 { color: #8a1538; margin: 0 0 14px; font-size: 21px; }
    .invoice-table { overflow-x: auto; }
    .invoice-table table { min-width: 820px; width: 100%; border-collapse: collapse; }
    .invoice-table th { background: #f9f3f5; font-size: 14px; white-space: nowrap; }
    .invoice-table th, .invoice-table td { padding: 14px 12px; border-bottom: 1px solid #f0e6e9; text-align: left; vertical-align: middle; }
    .invoice-table a { color: #8a1538; text-decoration: underline; font-weight: 600; }
    .invoice-table a.invoice-pay-btn { background:#8a1538; color:white; border-radius:9px; padding:9px 13px; display:inline-block; white-space:nowrap; text-decoration:none; font-size:13px; }
    .invoice-table a.invoice-pay-btn:hover { background:#6d102d; }
    .invoice-table .status { font-size: 13px; font-weight: 700; white-space: nowrap; }
    .sp-cell { display: flex; align-items: center; gap: 10px; }
    .sp-cell img { width: 48px; height: 48px; border-radius: 8px; object-fit: cover; background: #f5e9ed; flex-shrink: 0; }
    .sp-cell-placeholder { width: 48px; height: 48px; border-radius: 8px; background: #f5e9ed; display: grid; place-items: center; font-size: 20px; flex-shrink: 0; }
    .no-match-row td { text-align: center; color: #7a707c; padding: 20px 12px; font-style: italic; }
    .invoice-foot { margin-top: 24px; padding: 20px; text-align: center; color: #6e6e73; font-size: 13px; border-top: 1px solid #e5dce0; }

    @media(max-width:1024px) {
      .invoice-layout { grid-template-columns: 1fr; }
      .invoice-sidebar { position: static; }
    }
    @media(max-width:600px) {
      main.invoice-page { margin-top: 22px; padding: 0 15px; }
    }
  </style>
</head>
<body>

<nav class="nav"><ul class="menu">
  <li class="logo"><a href="../index.php">✿</a></li>
  <li><a href="../index.php">Trang chủ</a></li>
  <li><a href="../index.php#gioi-thieu">Giới thiệu</a></li>
  <li class="has-sub"><a href="../index.php#workshop">Dịch vụ workshop</a>
    <ul class="sub">
      <li><a href="../index.php#workshop">🏺 Làm gốm</a></li>
      <li><a href="../index.php#workshop">🕯️ Làm nến</a></li>
      <li><a href="../index.php#workshop">💐 Cắm hoa</a></li>
      <li><a href="../index.php#workshop">🥐 Làm bánh</a></li>
      <li><a href="../index.php#workshop">🧵 Thêu tay</a></li>
      <li><a href="../index.php#workshop">🎨 Vẽ tranh</a></li>
    </ul>
  </li>
  <li><a href="../index.php#khong-gian">Không gian</a></li>
  <li><a href="cuahang.php">Cửa hàng sản phẩm</a></li>
  <li><a href="workshop.php">Đặt lịch</a></li>
  <?php if ($navCustomer): ?><li><a href="hoadoncuatoi.php">Hóa đơn</a></li><?php endif; ?>
  <li><a href="../index.php#lien-he">Hỗ trợ</a></li>
  <?php if ($navCustomer): ?>
  <li><a href="lichcuatoi.php" class="cart-icon-link" title="Giỏ hàng" aria-label="Giỏ hàng">🛒</a></li>
  <?php endif; ?>
  <?php if ($navStaff): ?><li><a href="bangdieukhien.php">Quản lý</a></li><?php endif; ?>
  <?php if ($navLoggedIn): ?>
  <li class="has-sub"><a href="hosocuatoi.php">Hồ sơ</a>
    <ul class="sub">
      <li><a href="hosocuatoi.php">👤 <?= $esc($navName) ?></a></li>
      <?php if ($navStaff): ?>
      <li><a href="bangdieukhien.php">Bảng điều khiển nhân viên</a></li>
      <?php else: ?>
      <li><a href="lichcuatoi.php">Lịch đã đặt</a></li>
      <li><a href="hoadoncuatoi.php">Hóa đơn của tôi</a></li>
      <li><a href="thanhpham_cuatoi.php">Sản phẩm của tôi</a></li>

      <?php endif; ?>
      <li><form method="post" action="logout.php">
        <input type="hidden" name="csrf" value="<?= $esc(token()) ?>">
        <button class="menu-logout" type="submit">Đăng xuất</button>
      </form></li>
    </ul>
  </li>
  <?php else: ?>
  <li class="has-sub"><a href="login.php">Đăng nhập / Đăng ký</a>
    <ul class="sub"><li><a href="login.php">Đăng nhập</a></li><li><a href="dangky.php">Đăng ký</a></li></ul></li>
  <?php endif; ?>
</ul><button class="burger">☰</button></nav>

<main class="invoice-page">
  <header class="invoice-intro">
    <h1>Hóa đơn của tôi</h1>
    <p>Quản lý thông tin hóa đơn và theo dõi trạng thái thanh toán cho các workshop và sản phẩm ký gửi bạn đã đặt.</p>
  </header>

  <div class="invoice-layout">
    <!-- Sidebar tìm kiếm & lọc theo ngày bên trái -->
    <aside class="invoice-sidebar" aria-label="Tìm kiếm và lọc hóa đơn">
      <h3>Tìm kiếm hóa đơn</h3>
      <div class="filter-group">
        <label for="invoiceSearch">Từ khóa</label>
        <input type="search" id="invoiceSearch" placeholder="Mã HD, tên dịch vụ, sản phẩm...">
      </div>
      <div class="filter-group">
        <label for="dateFrom">Từ ngày</label>
        <input type="date" id="dateFrom">
      </div>
      <div class="filter-group">
        <label for="dateTo">Đến ngày</label>
        <input type="date" id="dateTo">
      </div>
      <button type="button" class="filter-reset" id="resetFilter">Xóa bộ lọc</button>
    </aside>

    <!-- Nội dung 2 bảng hóa đơn bên phải -->
    <div class="invoice-content">
      <!-- Mục 1: Hóa đơn đặt lịch dịch vụ -->
      <section class="panel invoice-panel">
        <h2>Hóa đơn đặt lịch dịch vụ</h2>
        <p style="color:#6e6e73;margin-bottom:18px;font-size:14px">Trạng thái thanh toán được cập nhật sau khi nhân viên xác nhận tiền đã thu. Hóa đơn còn hạn có thể thanh toán bằng mã VietQR; giao dịch chỉ được xác nhận sau khi nhân viên đối soát.</p>
        <div class="invoice-table"><table>
          <thead><tr><th>Mã hóa đơn</th><th>Tên dịch vụ</th><th>Ngày lập</th><th>Số tiền</th><th>Hạn thanh toán</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
          <tbody id="wsTableBody">
          <?php foreach ($workshopRows as $r):
            $ngayLap = substr((string)$r['NgayLap'], 0, 10);
            $searchText = 'HD' . (int)$r['MaHD'] . ' ' . $r['TenDichVu'] . ' ' . $r['MaDatLich'];
          ?>
            <tr class="invoice-row"
                data-search="<?= $esc($searchText) ?>"
                data-date="<?= $esc($ngayLap) ?>">
              <td><a href="hoadon_in.php?mahd=<?= (int)$r['MaHD'] ?>">HD<?= (int)$r['MaHD'] ?></a></td>
              <td><?= $esc($r['TenDichVu']) ?></td>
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
          <?php if (!$workshopRows): ?>
            <tr><td colspan="7">Bạn chưa có hóa đơn đặt lịch dịch vụ nào. <a href="workshop.php">Khám phá lịch workshop</a></td></tr>
          <?php else: ?>
            <tr class="no-match-row" id="wsNoMatch" style="display:none;"><td colspan="7">Không tìm thấy hóa đơn dịch vụ phù hợp.</td></tr>
          <?php endif; ?>
          </tbody>
        </table></div>
      </section>

      <!-- Mục 2: Hóa đơn mua sản phẩm -->
      <section class="panel invoice-panel">
        <h2>Hóa đơn mua sản phẩm</h2>
        <p style="color:#6e6e73;margin-bottom:18px;font-size:14px">Danh sách các đơn mua sản phẩm thủ công ký gửi. Sản phẩm được giữ tối đa 15 phút kể từ lúc đặt mua.</p>
        <div class="invoice-table"><table>
          <thead><tr><th>Mã hóa đơn</th><th>Sản phẩm</th><th>Ngày lập</th><th>Số tiền</th><th>Hạn thanh toán</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
          <tbody id="spTableBody">
          <?php foreach ($productRows as $p):
            $ngayLap = substr((string)$p['NgayLap'], 0, 10);
            $searchText = 'HD' . (int)$p['MaHD'] . ' ' . $p['TenHang'];
          ?>
            <tr class="invoice-row"
                data-search="<?= $esc($searchText) ?>"
                data-date="<?= $esc($ngayLap) ?>">
              <td><a href="hoadon_in.php?mahd=<?= (int)$p['MaHD'] ?>">HD<?= (int)$p['MaHD'] ?></a></td>
              <td>
                <div class="sp-cell">
                  <?php if (!empty($p['HinhAnh'])): ?>
                    <img src="<?= $esc($p['HinhAnh']) ?>" alt="<?= $esc($p['TenHang']) ?>" onerror="this.style.display='none'">
                  <?php else: ?>
                    <div class="sp-cell-placeholder">🎨</div>
                  <?php endif; ?>
                  <span><?= $esc($p['TenHang']) ?></span>
                </div>
              </td>
              <td><?= $esc($p['NgayLap']) ?></td>
              <td><?= number_format((float)$p['SoTienPhaiTra'], 0, ',', '.') ?>đ</td>
              <td><?= $esc($p['HanThanhToan']) ?></td>
              <td><?php if ($p['DisplayStatus'] === 'PAID'): ?>
                <span class="status" style="color:#137846">Đã thanh toán</span>
              <?php elseif ($p['DisplayStatus'] === 'PENDING'): ?>
                <span class="status" style="color:#ad6d16">Đang thanh toán</span>
              <?php else: ?>
                <span class="status" style="color:#777">Đã hủy do quá thời gian</span>
              <?php endif; ?></td>
              <td><?php if ($p['DisplayStatus'] === 'PENDING'): ?>
                <a class="invoice-pay-btn" href="thanhtoan_online.php?mahd=<?= (int)$p['MaHD'] ?>">Thanh toán QR</a>
              <?php else: ?><span style="color:#888">—</span><?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$productRows): ?>
            <tr><td colspan="7">Bạn chưa có hóa đơn mua sản phẩm nào. <a href="cuahang.php">Khám phá cửa hàng</a></td></tr>
          <?php else: ?>
            <tr class="no-match-row" id="spNoMatch" style="display:none;"><td colspan="7">Không tìm thấy hóa đơn sản phẩm phù hợp.</td></tr>
          <?php endif; ?>
          </tbody>
        </table></div>
      </section>
    </div>
  </div>

  <footer class="invoice-foot">Atelier Workshop · Tận hưởng trải nghiệm sáng tạo của riêng bạn.</footer>
</main>
<script>
(function () {
  const burger = document.querySelector('.burger');
  const menu = document.querySelector('.nav .menu');
  burger?.addEventListener('click', function () {
    menu.classList.toggle('show');
  });
  document.querySelectorAll('.nav .has-sub > a').forEach(function (a) {
    a.addEventListener('click', function (ev) {
      if (window.innerWidth <= 1150) {
        ev.preventDefault();
        a.closest('.has-sub').classList.toggle('open');
      }
    });
  });

  // Live search + lọc theo ngày cho cả 2 bảng hóa đơn
  const searchInput = document.getElementById('invoiceSearch');
  const dateFrom = document.getElementById('dateFrom');
  const dateTo = document.getElementById('dateTo');
  const resetBtn = document.getElementById('resetFilter');

  function normalizeText(str) {
    return (str || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/đ/g, 'd')
      .trim();
  }

  function filterTable(tbodyId, noMatchId) {
    const tbody = document.getElementById(tbodyId);
    const noMatch = document.getElementById(noMatchId);
    if (!tbody) return;

    const q = normalizeText(searchInput.value);
    const from = dateFrom.value;
    const to = dateTo.value;

    const rows = tbody.querySelectorAll('tr.invoice-row');
    let visibleCount = 0;

    rows.forEach(function (row) {
      const text = normalizeText(row.dataset.search);
      const rowDate = row.dataset.date || '';

      const matchText = !q || text.includes(q);
      const matchFrom = !from || (rowDate && rowDate >= from);
      const matchTo = !to || (rowDate && rowDate <= to);

      if (matchText && matchFrom && matchTo) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });

    if (noMatch) {
      noMatch.style.display = (rows.length > 0 && visibleCount === 0) ? '' : 'none';
    }
  }

  function applyFilters() {
    filterTable('wsTableBody', 'wsNoMatch');
    filterTable('spTableBody', 'spNoMatch');
  }

  searchInput?.addEventListener('input', applyFilters);
  dateFrom?.addEventListener('change', applyFilters);
  dateTo?.addEventListener('change', applyFilters);
  resetBtn?.addEventListener('click', function () {
    searchInput.value = '';
    dateFrom.value = '';
    dateTo.value = '';
    applyFilters();
  });
})();
</script>
</body></html>
