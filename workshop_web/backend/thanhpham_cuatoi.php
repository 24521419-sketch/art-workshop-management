<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/kygui-layout.php';
$viewer = require_role('KHACH_HANG');

// Lấy toàn bộ thành phẩm + thông tin ký gửi (nếu có) đúng theo schema thật
$stmt = $pdo->prepare("
    SELECT s.MaSPK, s.TenSP, s.HinhAnh, s.TrangThaiXuLy, s.NgayHenNhan, s.NgayBanGiao, s.GhiChu,
           w.TenWS, w.ChoPhepKyGuiOnline,
           k.MaKyGui, k.TrangThai AS TrangThaiKyGui, k.GiaDeXuat, k.GiaBanCongKhai, k.GhiChu AS GhiChuKyGui
    FROM sanpham_khach s
    JOIN dat_lich d ON d.MaDatLich = s.MaDatLich
    JOIN lich_workshop l ON l.MaLich = d.MaLich
    JOIN workshop w ON w.MaWS = l.MaWS
    LEFT JOIN kygui k ON k.MaSPK = s.MaSPK
    WHERE d.MaKH = ?
    ORDER BY s.MaSPK DESC
");
$stmt->execute([(int)$viewer['MaKH']]);
$allRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Tách thành 2 nhóm: Ký gửi vs Sản phẩm chờ hoàn thiện
$kyGuiRows = [];
$choHoanThienRows = [];
foreach ($allRows as $r) {
    if (!empty($r['MaKyGui'])) {
        $kyGuiRows[] = $r;
    } else {
        $choHoanThienRows[] = $r;
    }
}

$esc = static fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');

function img_url(?string $path): string {
    $path = trim((string)$path);
    if ($path === '') return '';
    if (preg_match('~^https?://~i', $path) || str_starts_with($path, '../') || str_starts_with($path, '/')) {
        return $path;
    }
    return '../' . ltrim($path, '/');
}

$navName = $viewer['HoTen'] ?? ($_SESSION['HoTen'] ?? 'Tài khoản');
$activeTab = $_GET['tab'] ?? 'all';
if (!in_array($activeTab, ['all', 'kygui', 'chohoanthien'], true)) {
    $activeTab = 'all';
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Sản phẩm của tôi – Atelier Workshop</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/style.css') ?>">
  <style>
    /* CSS menu đồng nhất y hệt index.php */
    .menu-logout {
      display: block; width: 100%; text-align: left; border: 0; background: transparent;
      color: inherit; font: inherit; font-size: 13px; padding: 8px 12px; border-radius: 8px; cursor: pointer;
    }
    .menu-logout:hover { background: var(--gray); }
    .menu > li > a.cart-icon-link {
      font-size: 21px; line-height: 1; display: inline-flex; align-items: center; opacity: 1;
    }

    /* CSS trang Sản phẩm của tôi */
    main.sp-page { max-width: 1200px; margin: 34px auto 80px; padding: 0 22px; }
    .sp-intro { margin: 10px 0 20px; }
    .sp-intro h1 { font-size: clamp(28px, 3vw, 40px); color: #8a1538; margin: 0 0 8px; }
    .sp-intro p { color: #6e6e73; font-size: 15px; margin: 0; max-width: 780px; }

    .flash {
      padding: 12px 16px; border-radius: 12px; margin-bottom: 16px; font-size: 14px; font-weight: 500;
    }
    .flash-ok { background: #e9f7ef; color: #137846; border: 1px solid #c3e6d1; }
    .flash-err { background: #fdecec; color: #b42318; border: 1px solid #f5c2c0; }

    /* Thanh thẻ lọc */
    .sp-tabs { display: flex; flex-wrap: wrap; gap: 10px; margin: 22px 0 26px; }
    .sp-tab {
      border: 1px solid #e4d5dc; background: #fff; color: #4b4350;
      padding: 10px 18px; border-radius: 999px; font: inherit; font-size: 14px;
      font-weight: 600; cursor: pointer; transition: all .15s ease;
    }
    .sp-tab:hover { border-color: #8a1538; color: #8a1538; }
    .sp-tab.active { background: #8a1538; border-color: #8a1538; color: #fff; }
    .sp-tab .count {
      display: inline-block; margin-left: 6px; padding: 1px 7px; border-radius: 999px;
      font-size: 12px; background: rgba(138,21,56,.1); color: #8a1538;
    }
    .sp-tab.active .count { background: rgba(255,255,255,.22); color: #fff; }

    /* Khối danh sách */
    .sp-section {
      background: #fff; border: 1px solid #eadfe5; border-radius: 24px;
      padding: clamp(18px, 3vw, 28px); box-shadow: 0 12px 32px rgba(138,21,56,.05);
      margin-bottom: 26px;
    }
    .sp-section h2 { color: #8a1538; font-size: 20px; margin: 0 0 16px; }
    .sp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 18px; }
    .sp-card {
      border: 1px solid #f0e6e9; border-radius: 16px; overflow: hidden;
      background: #fff; display: flex; flex-direction: column;
    }
    .sp-thumb { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; background: #f9f3f5; display: block; }
    .sp-thumb-placeholder {
      width: 100%; aspect-ratio: 4 / 3; background: #f9f3f5;
      display: grid; place-items: center; font-size: 40px;
    }
    .sp-body { padding: 16px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
    .sp-name { margin: 0; font-size: 16px; color: #27212a; line-height: 1.35; }
    .sp-meta { margin: 0; font-size: 13px; color: #6e6e73; }
    .sp-price { font-size: 15px; font-weight: 700; color: #8a1538; }
    .sp-note { margin: 0; font-size: 13px; color: #6e6e73; font-style: italic; }
    .sp-badge {
      align-self: flex-start; display: inline-block; padding: 4px 10px;
      border-radius: 999px; font-size: 12px; font-weight: 700;
    }
    .badge-good { background: #e9f7ef; color: #137846; }
    .badge-wait { background: #fdf3e1; color: #ad6d16; }
    .badge-sold { background: #f2f2f2; color: #666; }

    /* Form hành động */
    .sp-form {
      margin-top: 8px; padding-top: 10px; border-top: 1px dashed #efe5e8;
      display: flex; flex-direction: column; gap: 8px;
    }
    .sp-form label { font-size: 13px; font-weight: 600; color: #4b4350; display: flex; flex-direction: column; gap: 4px; }
    .sp-form input[type="date"],
    .sp-form input[type="number"] {
      padding: 8px 10px; border: 1px solid #dfd3d9; border-radius: 8px;
      font: inherit; font-size: 13px; width: 100%; box-sizing: border-box;
    }
    .sp-btn {
      padding: 9px 12px; border: 0; border-radius: 8px; background: #8a1538;
      color: #fff; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer;
    }
    .sp-btn:hover { background: #6d102d; }
    .sp-btn-outline {
      background: #f9f3f5; color: #8a1538; border: 1px solid #e4d5dc;
    }
    .sp-btn-outline:hover { background: #f1e5ea; }

    .sp-empty { color: #7a707c; font-style: italic; padding: 10px 0 4px; margin: 0; }
    .sp-foot { margin-top: 24px; padding: 20px; text-align: center; color: #6e6e73; font-size: 13px; border-top: 1px solid #e5dce0; }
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
  <li><a href="hoadoncuatoi.php">Hóa đơn</a></li>
  <li><a href="../index.php#lien-he">Hỗ trợ</a></li>
  <li><a href="lichcuatoi.php" class="cart-icon-link" title="Giỏ hàng" aria-label="Giỏ hàng">🛒</a></li>
  <li class="has-sub"><a href="hosocuatoi.php">Hồ sơ</a>
    <ul class="sub">
      <li><a href="hosocuatoi.php">👤 <?= $esc($navName) ?></a></li>
      <li><a href="lichcuatoi.php">Lịch đã đặt</a></li>
      <li><a href="hoadoncuatoi.php">Hóa đơn của tôi</a></li>
      <li><a href="thanhpham_cuatoi.php">Sản phẩm của tôi</a></li>
      <li><form method="post" action="logout.php">
        <input type="hidden" name="csrf" value="<?= $esc(token()) ?>">
        <button class="menu-logout" type="submit">Đăng xuất</button>
      </form></li>
    </ul>
  </li>
</ul><button class="burger">☰</button></nav>

<main class="sp-page">
  <header class="sp-intro">
    <h1>Sản phẩm của tôi</h1>
    <p>Theo dõi các sản phẩm bạn ký gửi tại cửa hàng và các thành phẩm workshop chờ hoàn thiện hoặc chọn ngày nhận.</p>
  </header>

  <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="flash flash-ok"><?= $esc($_SESSION['flash_success']) ?></div>
    <?php unset($_SESSION['flash_success']); ?>
  <?php endif; ?>
  <?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="flash flash-err"><?= $esc($_SESSION['flash_error']) ?></div>
    <?php unset($_SESSION['flash_error']); ?>
  <?php endif; ?>

  <!-- 3 thẻ lọc -->
  <div class="sp-tabs" role="tablist" aria-label="Lọc sản phẩm của tôi">
    <button type="button" class="sp-tab <?= $activeTab === 'all' ? 'active' : '' ?>" data-tab="all">
      Tất cả <span class="count"><?= count($allRows) ?></span>
    </button>
    <button type="button" class="sp-tab <?= $activeTab === 'kygui' ? 'active' : '' ?>" data-tab="kygui">
      Ký gửi <span class="count"><?= count($kyGuiRows) ?></span>
    </button>
    <button type="button" class="sp-tab <?= $activeTab === 'chohoanthien' ? 'active' : '' ?>" data-tab="chohoanthien">
      Sản phẩm chờ hoàn thiện <span class="count"><?= count($choHoanThienRows) ?></span>
    </button>
  </div>

  <!-- Khối 1: Sản phẩm ký gửi -->
  <section class="sp-section" id="sec-kygui" <?= $activeTab === 'chohoanthien' ? 'style="display:none"' : '' ?>>
    <h2>Sản phẩm ký gửi</h2>
    <?php if (!$kyGuiRows): ?>
      <p class="sp-empty">Bạn chưa có sản phẩm nào đang ký gửi tại cửa hàng.</p>
    <?php else: ?>
      <div class="sp-grid">
        <?php foreach ($kyGuiRows as $r):
          $img = img_url($r['HinhAnh'] ?? '');
          $st = (string)($r['TrangThaiKyGui'] ?? '');
          $badgeClass = ($st === 'DA_BAN') ? 'badge-sold' : (($st === 'DANG_BAN') ? 'badge-good' : 'badge-wait');
          $giaHienThi = $r['GiaBanCongKhai'] ?: $r['GiaDeXuat'];
        ?>
          <article class="sp-card">
            <?php if ($img): ?>
              <img class="sp-thumb" src="<?= $esc($img) ?>" alt="<?= $esc($r['TenSP']) ?>" loading="lazy" onerror="this.style.display='none'">
            <?php else: ?>
              <div class="sp-thumb-placeholder">🛍️</div>
            <?php endif; ?>
            <div class="sp-body">
              <h3 class="sp-name"><?= $esc($r['TenSP']) ?> <small style="color:#888">#<?= (int)$r['MaSPK'] ?></small></h3>
              <p class="sp-meta"><?= $esc($r['TenWS']) ?> · Yêu cầu ký gửi #<?= (int)$r['MaKyGui'] ?></p>
              <div class="sp-price"><?= kg_vnd($giaHienThi) ?></div>
              <?php if (!empty($r['GiaBanCongKhai']) && $r['GiaBanCongKhai'] != $r['GiaDeXuat']): ?>
                <p class="sp-meta">Giá đề xuất: <?= kg_vnd($r['GiaDeXuat']) ?></p>
              <?php endif; ?>
              <span class="sp-badge <?= $badgeClass ?>"><?= $esc(kg_status($st)) ?></span>
              <?php if (!empty($r['GhiChuKyGui'])): ?>
                <p class="sp-note"><?= $esc($r['GhiChuKyGui']) ?></p>
              <?php endif; ?>

              <?php if ($st === 'CHO_KHACH_XAC_NHAN'): ?>
                <form method="post" action="actions.php" class="sp-form">
                  <input type="hidden" name="csrf" value="<?= $esc(token()) ?>">
                  <input type="hidden" name="action" value="xacnhankygui">
                  <input type="hidden" name="makygui" value="<?= (int)$r['MaKyGui'] ?>">
                  <button type="submit" class="sp-btn" onclick="return confirm('Bạn đồng ý giá bán công khai này?')">Xác nhận giá để đăng bán</button>
                </form>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Khối 2: Sản phẩm chờ hoàn thiện -->
  <section class="sp-section" id="sec-chohoanthien" <?= $activeTab === 'kygui' ? 'style="display:none"' : '' ?>>
    <h2>Sản phẩm chờ hoàn thiện</h2>
    <?php if (!$choHoanThienRows): ?>
      <p class="sp-empty">Bạn chưa có sản phẩm nào đang chờ hoàn thiện.</p>
    <?php else: ?>
      <div class="sp-grid">
        <?php foreach ($choHoanThienRows as $p):
          $img = img_url($p['HinhAnh'] ?? '');
          $done = ($p['TrangThaiXuLy'] === 'HOAN_THANH');
        ?>
          <article class="sp-card">
            <?php if ($img): ?>
              <img class="sp-thumb" src="<?= $esc($img) ?>" alt="<?= $esc($p['TenSP']) ?>" loading="lazy" onerror="this.style.display='none'">
            <?php else: ?>
              <div class="sp-thumb-placeholder">🎨</div>
            <?php endif; ?>
            <div class="sp-body">
              <h3 class="sp-name"><?= $esc($p['TenSP']) ?> <small style="color:#888">#<?= (int)$p['MaSPK'] ?></small></h3>
              <p class="sp-meta">Workshop: <?= $esc($p['TenWS']) ?></p>
              <span class="sp-badge <?= $done ? 'badge-good' : 'badge-wait' ?>"><?= $esc(kg_status($p['TrangThaiXuLy'])) ?></span>
              <p class="sp-meta">Ngày dự kiến nhận: <b><?= $esc($p['NgayHenNhan'] ?: 'Chưa chọn') ?></b></p>
              <?php if (!empty($p['NgayBanGiao'])): ?>
                <p class="sp-meta">Đã bàn giao: <?= $esc($p['NgayBanGiao']) ?></p>
              <?php endif; ?>
              <?php if (!empty($p['GhiChu'])): ?>
                <p class="sp-note"><?= $esc($p['GhiChu']) ?></p>
              <?php endif; ?>

              <?php if ($done): ?>
                <form action="chon_ngay_nhan.php" method="post" class="sp-form">
                  <input type="hidden" name="csrf" value="<?= $esc(token()) ?>">
                  <input type="hidden" name="maspk" value="<?= (int)$p['MaSPK'] ?>">
                  <label>Chọn ngày dự kiến đến nhận
                    <input type="date" name="ngaynhan" min="<?= date('Y-m-d') ?>" value="<?= $esc($p['NgayHenNhan'] ?: date('Y-m-d')) ?>" required>
                  </label>
                  <button type="submit" class="sp-btn sp-btn-outline">Lưu ngày nhận</button>
                </form>

                <?php if ((int)$p['ChoPhepKyGuiOnline'] === 1): ?>
                  <form action="actions.php" method="post" class="sp-form">
                    <input type="hidden" name="csrf" value="<?= $esc(token()) ?>">
                    <input type="hidden" name="action" value="kygui">
                    <input type="hidden" name="maspk" value="<?= (int)$p['MaSPK'] ?>">
                    <label>Giá ký gửi đề xuất (VND)
                      <input type="number" name="giadeXuat" min="1000" step="1000" placeholder="VD: 150000" required>
                    </label>
                    <button type="submit" class="sp-btn">Gửi yêu cầu ký gửi</button>
                  </form>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <footer class="sp-foot">Atelier Workshop · Tận hưởng trải nghiệm sáng tạo của riêng bạn.</footer>
</main>

<script>
(function () {
  // Menu mobile
  const burger = document.querySelector('.nav .burger');
  const menu = document.querySelector('.nav .menu');
  burger?.addEventListener('click', function () { menu.classList.toggle('show'); });
  document.querySelectorAll('.nav .has-sub > a').forEach(function (a) {
    a.addEventListener('click', function (ev) {
      if (window.innerWidth <= 1150) {
        ev.preventDefault();
        a.closest('.has-sub').classList.toggle('open');
      }
    });
  });

  // Chuyển tab lọc
  const tabs = document.querySelectorAll('.sp-tab');
  const secKg = document.getElementById('sec-kygui');
  const secCht = document.getElementById('sec-chohoanthien');

  tabs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const target = btn.dataset.tab;
      tabs.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');

      if (secKg) secKg.style.display = (target === 'all' || target === 'kygui') ? '' : 'none';
      if (secCht) secCht.style.display = (target === 'all' || target === 'chohoanthien') ? '' : 'none';
    });
  });
})();
</script>
</body></html>
