<?php
// File giao dien dung chung; $viewer la actor (hoac null khi chua login).
function kg_header(string $title, ?array $viewer): void {
    $navLoggedIn = !empty($viewer);
    $navRole = $viewer['VaiTro'] ?? '';
    $navCustomer = $navLoggedIn && $navRole === 'KHACH_HANG';
    $navStaff = $navLoggedIn && in_array($navRole, ['NHAN_VIEN', 'ADMIN'], true);
    $navName = $viewer['HoTen'] ?? ($_SESSION['HoTen'] ?? 'Tài khoản');
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?> — Atelier Workshop</title>
  <!-- Đặt kygui-ui.css trước để style.css của trang chủ luôn được ưu tiên cho thanh menu -->
  <link rel="stylesheet" href="kygui-ui.css?v=<?= (int)@filemtime(__DIR__ . '/kygui-ui.css') ?>">
  <link rel="stylesheet" href="../assets/css/style.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/style.css') ?>">
  <style>
    .menu-logout {
      display: block; width: 100%; text-align: left; border: 0; background: transparent;
      color: inherit; font: inherit; font-size: 13px; padding: 8px 12px; border-radius: 8px; cursor: pointer;
    }
    .menu-logout:hover { background: var(--gray); }
    .menu > li > a.cart-icon-link {
      font-size: 21px; line-height: 1; display: inline-flex; align-items: center; opacity: 1;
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
  <?php if ($navStaff): ?>
  <li><a href="quanly_kygui.php">Quản lý ký gửi</a></li>
  <li><a href="doisoat_chuyenkhoan.php">Đối soát chuyển khoản</a></li>
  <?php endif; ?>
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
<main><h1><?= h($title) ?></h1>
<?php }

function kg_footer(): void { ?>
</main>
<footer>Atelier Workshop · Tác phẩm thủ công từ cộng đồng</footer>
<script>
(function(){
  const burger = document.querySelector('.nav .burger');
  const menu = document.querySelector('.nav .menu');
  burger?.addEventListener('click', function(){ menu.classList.toggle('show'); });
  document.querySelectorAll('.nav .has-sub > a').forEach(function(a){
    a.addEventListener('click', function(ev){
      if (window.innerWidth <= 1150) {
        ev.preventDefault();
        a.closest('.has-sub').classList.toggle('open');
      }
    });
  });
})();
</script>
</body></html>
<?php }

function kg_viewer(): ?array { if (empty($_SESSION['MaTK'])) return null; return current_actor(); }
function kg_vnd($v): string { return number_format((float)$v,0,',','.') . ' ₫'; }
function kg_status(string $x): string { return [ 'CHO_DUYET'=>'Chờ duyệt','CHO_KHACH_XAC_NHAN'=>'Chờ xác nhận giá','DANG_BAN'=>'Đang bán','DA_BAN'=>'Đã bán','TU_CHOI'=>'Từ chối','DA_HUY'=>'Đã hủy','TIEP_NHAN'=>'Đã tiếp nhận','CHO_NUNG'=>'Chờ nung','DANG_NUNG'=>'Đang nung','CHO_TRANG_MEN'=>'Chờ tráng men','DANG_HOAN_THIEN'=>'Đang hoàn thiện','HOAN_THANH'=>'Sẵn sàng nhận','DA_BAN_GIAO'=>'Đã bàn giao'][ $x ] ?? $x; }
