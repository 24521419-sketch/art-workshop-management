<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/kygui-layout.php';

$viewer = kg_viewer();

// Chỉ hiển thị sản phẩm đã được khách xác nhận giá và nhân viên duyệt.
// Lấy thêm h.MaKH AS MaKHGiu để cho phép đúng khách đang giữ quay lại trang thanh toán QR.
$sql = "SELECT k.MaKyGui, k.GiaBanCongKhai, k.TrangThai, s.TenSP, s.HinhAnh,
        gc.MaHD AS MaHDGiu, gc.HetHan, h.TrangThaiThanhToan, h.MaKH AS MaKHGiu,
        CASE WHEN gc.MaHD IS NOT NULL AND (gc.HetHan > NOW() OR h.TrangThaiThanhToan = 'DA_THANH_TOAN') THEN 1 ELSE 0 END AS DangGiu
        FROM kygui k
        JOIN sanpham_khach s ON s.MaSPK = k.MaSPK
        LEFT JOIN giucho_kygui gc ON gc.MaKyGui = k.MaKyGui
        LEFT JOIN hoadon h ON h.MaHD = gc.MaHD
        WHERE k.TrangThai = 'DANG_BAN'
        ORDER BY k.NgayDangBan DESC, k.MaKyGui DESC";

$products = $pdo->query($sql)->fetchAll();

// Tự động phân loại sản phẩm dựa theo tên/ảnh (không cần thêm cột mới trong DB)
function kg_detect_category(string $tenSP, string $hinhAnh = ''): string {
    $text = mb_strtolower($tenSP . ' ' . $hinhAnh, 'UTF-8');
    if (preg_match('/gốm|gom|bình gốm|bát gốm|cốc gốm|sứ/u', $text)) return 'gom';
    if (preg_match('/nến|nen|candle/u', $text)) return 'nen';
    if (preg_match('/thêu|theu|khung tre/u', $text)) return 'theu';
    if (preg_match('/tranh|vẽ|ve|canvas|acrylic/u', $text)) return 'tranh';
    if (preg_match('/hoa|bó hoa|cắm hoa/u', $text)) return 'hoa';
    if (preg_match('/bánh|banh|cookie|cupcake/u', $text)) return 'banh';
    return 'khac';
}

$navName = $viewer['HoTen'] ?? ($_SESSION['HoTen'] ?? 'Tài khoản');
$navRole = $viewer['VaiTro'] ?? ($_SESSION['VaiTro'] ?? '');
$navLoggedIn = !empty($viewer) || !empty($_SESSION['MaTK']);
$navCustomer = $navLoggedIn && $navRole === 'KHACH_HANG';
$navStaff = $navLoggedIn && in_array($navRole, ['NHAN_VIEN', 'ADMIN'], true);
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Cửa hàng sản phẩm ký gửi – Atelier Workshop</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/style.css') ?>">
  <style>
    /* CSS menu đồng nhất y hệt trang chủ index.php */
    .menu-logout {
      display: block; width: 100%; text-align: left; border: 0; background: transparent;
      color: inherit; font: inherit; font-size: 13px; padding: 8px 12px; border-radius: 8px; cursor: pointer;
    }
    .menu-logout:hover { background: var(--gray); }
    .menu > li > a.cart-icon-link {
      font-size: 21px; line-height: 1; display: inline-flex; align-items: center; opacity: 1;
    }

    /* CSS trang cửa hàng */
    main.shop-page { max-width: 1200px; margin: 34px auto 80px; padding: 0 22px; }
    .shop-page h1 { font-size: clamp(28px, 3vw, 40px); color: #8a1538; margin: 10px 0 18px; }
    .panel {
      background: #fff; border: 1px solid #eadfe5; border-radius: 20px;
      padding: 20px; margin-bottom: 20px; color: #574653;
    }
    .shop-filter-panel {
      background: #fff; border: 1px solid #eadfe5; border-radius: 20px;
      padding: 18px 20px; margin: 18px 0 24px;
      box-shadow: 0 8px 24px rgba(138, 21, 56, 0.04);
    }
    .filter-row-top {
      display: flex; flex-wrap: wrap; gap: 12px; align-items: center; margin-bottom: 14px;
    }
    .search-box { position: relative; flex: 1 1 280px; }
    .search-box input {
      width: 100%; box-sizing: border-box; padding: 10px 38px 10px 14px;
      border: 1px solid #e0cfd7; border-radius: 12px; font: inherit; font-size: 14px;
      outline: none; transition: border-color .15s, box-shadow .15s;
    }
    .search-box input:focus {
      border-color: #8a1538; box-shadow: 0 0 0 3px rgba(138, 21, 56, 0.08);
    }
    .search-clear {
      position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
      border: 0; background: transparent; color: #888; font-size: 18px;
      cursor: pointer; display: none; line-height: 1; padding: 2px 6px;
    }
    .search-clear:hover { color: #8a1538; }

    .price-range-box { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .price-range-box label { font-size: 13px; font-weight: 600; color: #574653; }
    .price-range-box input {
      width: 120px; box-sizing: border-box; padding: 9px 11px;
      border: 1px solid #e0cfd7; border-radius: 10px; font: inherit; font-size: 14px; outline: none;
    }
    .price-range-box input:focus { border-color: #8a1538; }
    .btn-reset-filter {
      padding: 9px 14px; border: 1px solid #e0cfd7; border-radius: 10px;
      background: #faf5f7; color: #8a1538; font: inherit; font-size: 13px;
      font-weight: 600; cursor: pointer;
    }
    .btn-reset-filter:hover { background: #f1dfe6; }

    .cat-pills { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .cat-pills button {
      border: 1px solid #ead7df; border-radius: 999px; background: #fff;
      padding: 7px 14px; color: #574653; font: inherit; font-size: 13.5px;
      cursor: pointer; transition: all .15s ease;
    }
    .cat-pills button:hover { border-color: #8a1538; color: #8a1538; }
    .cat-pills button.active { background: #8a1538; color: #fff; border-color: #8a1538; }
    .filter-meta { margin-top: 12px; font-size: 13px; color: #6e6e73; }
    #no-match-box { display: none; text-align: center; padding: 36px 20px; }

    /* Lưới sản phẩm */
    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
      gap: 22px;
    }
    .card.product-card {
      background: #fff; border: 1px solid #eadfe5; border-radius: 20px;
      overflow: hidden; display: flex; flex-direction: column;
      box-shadow: 0 8px 24px rgba(138, 21, 56, 0.04);
    }
    .card.product-card img {
      width: 100%; height: 220px; object-fit: cover; display: block; background: #f5e9ed;
    }
    .card.product-card .content {
      padding: 16px; display: flex; flex-direction: column; gap: 8px; flex: 1;
    }
    .card.product-card h2 {
      margin: 0; font-size: 17px; line-height: 1.35; color: #27212a;
    }
    .card.product-card .price {
      font-size: 17px; font-weight: 700; color: #8a1538;
    }
    .badge {
      display: inline-block; padding: 4px 10px; border-radius: 999px;
      font-size: 12px; font-weight: 700;
    }
    .badge.good { background: #e9f7ef; color: #137846; }
    .badge.warn { background: #fdf3e1; color: #ad6d16; }
    .card.product-card button,
    .card.product-card a.btn {
      width: 100%; box-sizing: border-box; padding: 10px 14px; border: 0;
      border-radius: 10px; background: #8a1538; color: #fff; font: inherit;
      font-size: 14px; font-weight: 600; cursor: pointer; text-align: center;
      text-decoration: none; display: inline-block; margin-top: auto;
    }
    .card.product-card button:hover,
    .card.product-card a.btn:hover { background: #6d102d; }
    .card.product-card button:disabled {
      background: #d8ccd1; color: #666; cursor: not-allowed;
    }
    .shop-foot {
      margin-top: 32px; padding: 20px; text-align: center;
      color: #6e6e73; font-size: 13px; border-top: 1px solid #e5dce0;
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
      <li><a href="hosocuatoi.php">👤 <?= h($navName) ?></a></li>
      <?php if ($navStaff): ?>
      <li><a href="bangdieukhien.php">Bảng điều khiển nhân viên</a></li>
      <?php else: ?>
      <li><a href="lichcuatoi.php">Lịch đã đặt</a></li>
      <li><a href="hoadoncuatoi.php">Hóa đơn của tôi</a></li>
      <li><a href="thanhpham_cuatoi.php">Sản phẩm của tôi</a></li>
      <?php endif; ?>
      <li><form method="post" action="logout.php">
        <input type="hidden" name="csrf" value="<?= h(token()) ?>">
        <button class="menu-logout" type="submit">Đăng xuất</button>
      </form></li>
    </ul>
  </li>
  <?php else: ?>
  <li class="has-sub"><a href="login.php">Đăng nhập / Đăng ký</a>
    <ul class="sub"><li><a href="login.php">Đăng nhập</a></li><li><a href="dangky.php">Đăng ký</a></li></ul></li>
  <?php endif; ?>
</ul><button class="burger">☰</button></nav>

<main class="shop-page">
  <h1>Cửa hàng sản phẩm ký gửi</h1>

  <!-- THANH LIVE SEARCH & BỘ LỌC -->
  <section class="shop-filter-panel" aria-label="Tìm kiếm và lọc sản phẩm">
      <div class="filter-row-top">
          <div class="search-box">
              <input type="text" id="live-search" placeholder="Tìm nhanh tên sản phẩm (vd: bình gốm, nến thơm, tranh thêu...)" autocomplete="off">
              <button type="button" id="clear-search" class="search-clear" title="Xóa tìm kiếm">&times;</button>
          </div>

          <div class="price-range-box">
              <label for="price-min">Giá từ:</label>
              <input type="number" id="price-min" min="0" step="500" placeholder="0 đ">
              <span style="color:#888">–</span>
              <input type="number" id="price-max" min="0" step="500" placeholder="Tối đa">
              <button type="button" id="reset-filter" class="btn-reset-filter">Đặt lại</button>
          </div>
      </div>

      <div class="cat-pills" id="category-pills" role="group" aria-label="Lọc theo loại sản phẩm">
          <button type="button" class="active" data-cat="all">Tất cả</button>
          <button type="button" data-cat="gom">🏺 Gốm</button>
          <button type="button" data-cat="nen">🕯️ Nến</button>
          <button type="button" data-cat="hoa">💐 Hoa</button>
          <button type="button" data-cat="banh">🥐 Bánh</button>
          <button type="button" data-cat="theu">🧵 Đồ thêu</button>
          <button type="button" data-cat="tranh">🎨 Tranh vẽ</button>
      </div>

      <div class="filter-meta">
          Đang hiển thị <strong id="visible-count"><?= count($products) ?></strong> / <?= count($products) ?> sản phẩm
      </div>
  </section>

  <?php if (!$products): ?>
      <div class="panel">Hiện chưa có sản phẩm được duyệt và đăng bán.</div>
  <?php endif; ?>

  <div class="panel" id="no-match-box">
      Không tìm thấy sản phẩm phù hợp với từ khóa hoặc bộ lọc hiện tại.
  </div>

  <div class="grid" id="product-grid">
  <?php foreach ($products as $p):
      $cat = kg_detect_category((string)$p['TenSP'], (string)$p['HinhAnh']);
      $isMyHold = (
          (int)$p['DangGiu'] === 1
          && $viewer
          && ($viewer['VaiTro'] ?? '') === 'KHACH_HANG'
          && (int)($p['MaKHGiu'] ?? 0) === (int)($viewer['MaKH'] ?? 0)
          && ($p['TrangThaiThanhToan'] ?? '') !== 'DA_THANH_TOAN'
          && !empty($p['MaHDGiu'])
      );
      $productLink = $isMyHold
          ? 'thanhtoan_online.php?mahd=' . (int)$p['MaHDGiu']
          : 'chitiet_sanpham.php?makygui=' . (int)$p['MaKyGui'];
  ?>
      <article class="card product-card"
               data-name="<?= h(mb_strtolower((string)$p['TenSP'], 'UTF-8')) ?>"
               data-price="<?= (int)$p['GiaBanCongKhai'] ?>"
               data-cat="<?= h($cat) ?>">
          <a href="<?= $productLink ?>" style="display:block;text-decoration:none;color:inherit">
              <?php if ($p['HinhAnh']): ?>
                  <img src="<?= h($p['HinhAnh']) ?>" alt="<?= h($p['TenSP']) ?>" onerror="this.style.display='none'">
              <?php else: ?>
                  <div style="height:220px;background:#f5e9ed;display:grid;place-items:center;font-size:50px">🎨</div>
              <?php endif; ?>
          </a>
          <div class="content">
              <h2><a href="<?= $productLink ?>" style="text-decoration:none;color:inherit"><?= h($p['TenSP']) ?></a></h2>
              <div class="price"><?= kg_vnd($p['GiaBanCongKhai']) ?></div>
              <p style="margin:0">
                  <?php if ($isMyHold): ?>
                      <span class="badge warn">Đang giữ cho bạn (chờ thanh toán)</span>
                  <?php elseif ((int)$p['DangGiu'] === 1): ?>
                      <span class="badge warn">Đã được khách khác giữ / tạm hết hàng</span>
                  <?php else: ?>
                      <span class="badge good">Còn 1 sản phẩm</span>
                  <?php endif; ?>
              </p>
              <?php if ($isMyHold): ?>
                  <a class="btn" href="thanhtoan_online.php?mahd=<?= (int)$p['MaHDGiu'] ?>">Tiếp tục thanh toán QR</a>
              <?php elseif ((int)$p['DangGiu'] === 1): ?>
                  <button disabled>Hiện không thể mua</button>
              <?php elseif (!$viewer): ?>
                  <a class="btn" href="login.php">Đăng nhập để mua</a>
              <?php elseif ($viewer['VaiTro'] !== 'KHACH_HANG'): ?>
                  <small>Chỉ tài khoản khách hàng có thể mua.</small>
              <?php else: ?>
                  <form method="post" action="mua_sanpham.php" style="margin-top:auto">
                      <input type="hidden" name="csrf" value="<?= h(token()) ?>">
                      <input type="hidden" name="makygui" value="<?= (int)$p['MaKyGui'] ?>">
                      <button type="submit" onclick="return confirm('Đặt mua sản phẩm này và giữ hàng tối đa 15 phút?')">Đặt mua · giữ 15 phút</button>
                  </form>
              <?php endif; ?>
          </div>
      </article>
  <?php endforeach; ?>
  </div>

  <footer class="shop-foot">Atelier Workshop · Tận hưởng trải nghiệm sáng tạo của riêng bạn.</footer>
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

    // Live search & bộ lọc
    const searchInput = document.getElementById('live-search');
    const clearBtn = document.getElementById('clear-search');
    const minInput = document.getElementById('price-min');
    const maxInput = document.getElementById('price-max');
    const resetBtn = document.getElementById('reset-filter');
    const catBtns = document.querySelectorAll('#category-pills button');
    const cards = document.querySelectorAll('.product-card');
    const countEl = document.getElementById('visible-count');
    const noMatchBox = document.getElementById('no-match-box');

    let activeCat = 'all';

    function removeDiacritics(str) {
        return str.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D').toLowerCase();
    }

    function applyFilter() {
        const keyword = removeDiacritics(searchInput.value.trim());
        const minPrice = minInput.value !== '' ? Number(minInput.value) : null;
        const maxPrice = maxInput.value !== '' ? Number(maxInput.value) : null;

        clearBtn.style.display = searchInput.value ? 'block' : 'none';

        let visible = 0;
        cards.forEach(function (card) {
            const name = removeDiacritics(card.getAttribute('data-name') || '');
            const price = Number(card.getAttribute('data-price') || 0);
            const cat = card.getAttribute('data-cat') || 'khac';

            const matchName = !keyword || name.includes(keyword);
            const matchCat = (activeCat === 'all' || cat === activeCat);
            const matchMin = (minPrice === null || isNaN(minPrice) || price >= minPrice);
            const matchMax = (maxPrice === null || isNaN(maxPrice) || price <= maxPrice);

            const show = matchName && matchCat && matchMin && matchMax;
            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        countEl.textContent = visible;
        noMatchBox.style.display = (cards.length > 0 && visible === 0) ? 'block' : 'none';
    }

    searchInput.addEventListener('input', applyFilter);
    minInput.addEventListener('input', applyFilter);
    maxInput.addEventListener('input', applyFilter);

    clearBtn.addEventListener('click', function () {
        searchInput.value = '';
        searchInput.focus();
        applyFilter();
    });

    catBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            catBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            activeCat = btn.getAttribute('data-cat');
            applyFilter();
        });
    });

    resetBtn.addEventListener('click', function () {
        searchInput.value = '';
        minInput.value = '';
        maxInput.value = '';
        activeCat = 'all';
        catBtns.forEach(b => b.classList.remove('active'));
        document.querySelector('#category-pills button[data-cat="all"]').classList.add('active');
        applyFilter();
    });
})();
</script>

</body></html>
