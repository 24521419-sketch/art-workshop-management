<?php
// Menu dùng chung. Biến đầu vào: $navWs (danh sách workshop, có thể rỗng), $navHome (true nếu đang ở trang chủ)
$navWs   = $navWs ?? [];
$navHome = !empty($navHome);
$h       = $navHome ? '' : 'index.php';          // tiền tố cho link neo (#...)
$navKH   = null;
if (!empty($_SESSION['MaKH']) && function_exists('bk_customer')) $navKH = bk_customer();
$navTen  = '';
if ($navKH) { $parts = preg_split('/\s+/', trim($navKH['HoTen'])); $navTen = end($parts); }   // tên gọi = từ cuối của họ tên
?>
<nav class="nav"><ul class="menu">
  <li class="logo"><a href="index.php">✿</a></li>
  <li><a href="index.php">Trang chủ</a></li>
  <li><a href="<?= $h ?>#gioi-thieu">Giới thiệu</a></li>
  <li class="has-sub"><a href="<?= $h ?>#workshop">Dịch vụ workshop</a>
    <ul class="sub"><?php foreach ($navWs as $w): ?><li><a href="dat-lich.php<?= !empty($w['MaWS']) ? '?ws=' . (int)$w['MaWS'] : '' ?>"><?= bk_e($w['TenWS']) ?></a></li><?php endforeach; ?></ul></li>
  <li><a href="<?= $h ?>#khong-gian">Không gian</a></li>
  <li><a href="dat-lich.php"<?= ($navActive ?? '') === 'dat-lich' ? ' style="opacity:1;font-weight:600"' : '' ?>>Đặt lịch</a></li>
  <li><a href="<?= $h ?>#lien-he">Hỗ trợ / Liên hệ</a></li>
  <?php if ($navKH): ?>
  <li class="has-sub"><a href="#">Xin chào, <?= bk_e($navTen) ?></a>
    <ul class="sub">
      <li><a href="<?= BACKEND_URL ?>/lichcuatoi.php">Lịch của tôi</a></li>
      <li><a href="<?= BACKEND_URL ?>/hoadoncuatoi.php">Hóa đơn của tôi</a></li>
      <li><form method="post" action="<?= BACKEND_URL ?>/logout.php"><input type="hidden" name="csrf" value="<?= bk_e(bk_token()) ?>"><button type="submit" class="linkbtn">Đăng xuất</button></form></li>
    </ul></li>
  <?php else: ?>
  <li class="has-sub"><a href="#">Đăng nhập / Đăng ký</a>
    <ul class="sub"><li><a href="<?= bk_e(bk_login_url('login.php')) ?>">Đăng nhập</a></li><li><a href="<?= bk_e(bk_login_url('dangky.php')) ?>">Đăng ký</a></li></ul></li>
  <?php endif; ?>
</ul><button class="burger">☰</button></nav>
