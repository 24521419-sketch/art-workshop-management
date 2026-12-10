<?php
require __DIR__ . '/bootstrap.php';
$sql = "SELECT l.MaLich, w.TenWS, l.NgayToChuc, l.GioBatDau, l.GioKetThuc, l.DiaDiem, l.GiaThamGia, l.SoChoToiDa,
       l.SoChoToiDa - COALESCE((
          SELECT SUM(d.SoNguoi) FROM dat_lich d WHERE d.MaLich=l.MaLich
            AND (d.TrangThai IN ('DA_XAC_NHAN','HOAN_THANH')
            OR (d.TrangThai='CHO_THANH_TOAN' AND d.HanThanhToan>NOW()))
       ), 0) AS SoChoCon
       FROM lich_workshop l JOIN workshop w ON w.MaWS=l.MaWS
       WHERE l.TrangThai='MO_DANG_KY' AND TIMESTAMP(l.NgayToChuc,l.GioBatDau)>NOW()
       ORDER BY l.NgayToChuc,l.GioBatDau LIMIT 100";
$items = $pdo->query($sql)->fetchAll();

// Xac dinh role va thong tin tai khoan tu CSDL (khong tin vao role client).
$account = null;
if (!empty($_SESSION['MaTK'])) {
    $authStmt = $pdo->prepare('SELECT HoTen,VaiTro FROM taikhoan WHERE MaTK=? AND TrangThai=? LIMIT 1');
    $authStmt->execute([(int)$_SESSION['MaTK'],'HOAT_DONG']);
    $account = $authStmt->fetch(PDO::FETCH_ASSOC) ?: null;
}
$customerLoggedIn = $account && $account['VaiTro']==='KHACH_HANG' && !empty($_SESSION['MaKH']);
$staffLoggedIn = $account && in_array($account['VaiTro'], ['NHAN_VIEN','ADMIN'], true);

// Anh cua cung workshop duoc su dung tren trang chu. Ho tro ten demo khong dau.
function workshop_photo(string $name): string {
    $lower = mb_strtolower(trim($name), 'UTF-8');
    $patterns = [
        'gom' => ['gốm','gom'],
        'nen' => ['nến','nen'],
        'hoa' => ['hoa'],
        'banh' => ['bánh','banh'],
        'tranh' => ['tranh','vẽ','họa','hoạ'],
        'theu' => ['thêu','theu']
    ];
    foreach ($patterns as $file => $words) {
        foreach ($words as $word) {
            if (mb_strpos($lower, $word) !== false) {
                foreach (['jpg','jpeg','png','webp'] as $ext) {
                    if (is_file(__DIR__ . '/../assets/img/' . $file . '.' . $ext)) {
                        return '../assets/img/' . $file . '.' . $ext;
                    }
                }
                return '';
            }
        }
    }
    return '';
}
function display_workshop_name(string $name): string {
    $lower = mb_strtolower(trim($name), 'UTF-8');
    if (in_array($lower, ['workshop lam gom','workshop làm gốm','lam gom','làm gốm'], true)) return 'Làm gốm';
    if (in_array($lower, ['workshop lam nen','workshop làm nến','lam nen','làm nến'], true)) return 'Làm nến';
    return $name;
}
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Đặt lịch workshop – Atelier Workshop</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= (int)@filemtime(__DIR__.'/../assets/css/style.css') ?>">
<link rel="stylesheet" href="workshop-page.css?v=<?= (int)@filemtime(__DIR__.'/workshop-page.css') ?>">
<style>
.nav .menu > li > a.cart-icon-link{font-size:21px;display:inline-flex;align-items:center;line-height:1;opacity:1}
.nav .nav-logout-form{width:100%;margin:0}
.nav .nav-unified-logout{width:100%;border:0;border-radius:8px;background:transparent;padding:8px 12px;cursor:pointer;text-align:left;font:inherit;font-size:14px;color:#303036;font-weight:400}
.nav .nav-unified-logout:hover{background:#f5f5f7}
</style></head>
<body>
<?php $navCustomer=(bool)$customerLoggedIn; $navStaff=(bool)$staffLoggedIn; $navLoggedIn=(bool)$account; ?>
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
  <li><a href="workshop.php" aria-current="page">Đặt lịch</a></li>
  <?php if ($navCustomer): ?><li><a href="hoadoncuatoi.php">Hóa đơn</a></li><?php endif; ?>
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
<main class="booking-page">
 <header class="booking-intro">
  <a class="booking-back" href="../index.php#workshop">← Dịch vụ workshop</a>
  <h1>Chọn lịch workshop</h1>
  <p>Chọn buổi học phù hợp với bạn, xem thông tin và số chỗ còn lại trước khi đăng ký.</p>
  <?php if ($customerLoggedIn): ?><p class="booking-welcome">Xin chào, <?= h($account['HoTen']) ?>!</p>
  <?php elseif (!$account): ?><p class="booking-welcome">Bạn cần <a href="login.php">đăng nhập</a> để đặt lịch.</p><?php endif; ?>
  <?php if (isset($_GET['welcome'])): ?><p class="booking-success">Đăng ký thành công! Bây giờ bạn có thể đặt lịch.</p><?php endif; ?>
 </header>
 <?php if (!$items): ?><div class="booking-empty">Chưa có lịch workshop sắp tới đang mở.</div><?php endif; ?>
 <div class="booking-grid">
  <?php foreach ($items as $i): $remaining=max(0,(int)$i['SoChoCon']); $photo=workshop_photo((string)$i['TenWS']); ?>
  <article class="booking-card">
   <?php if ($photo): ?>
    <img class="booking-photo" src="<?= h($photo) ?>" alt="Hình ảnh workshop <?= h(display_workshop_name((string)$i['TenWS'])) ?>" loading="lazy">
   <?php else: ?>
    <div class="booking-photo booking-photo-placeholder" aria-hidden="true">✿</div>
   <?php endif; ?>
   <div class="booking-card-body">
    <h2><?= h(display_workshop_name((string)$i['TenWS'])) ?></h2>
    <div class="booking-details">
      <p>📅 <?= h(date('d/m/Y',strtotime((string)$i['NgayToChuc']))) ?> · <?= h(substr((string)$i['GioBatDau'],0,5)) ?>–<?= h(substr((string)$i['GioKetThuc'],0,5)) ?></p>
      <?php if (!empty($i['DiaDiem'])): ?><p>📍 <?= h($i['DiaDiem']) ?></p><?php endif; ?>
      <p>💳 <strong><?= number_format((float)$i['GiaThamGia'],0,',','.') ?> ₫</strong> / người</p>
    </div>
    <div class="booking-seats"><span>Tổng <?= (int)$i['SoChoToiDa'] ?> chỗ · Đã giữ/đặt <?= max(0,(int)$i['SoChoToiDa'] - $remaining) ?></span><strong class="<?= $remaining ? 'available':'sold-out' ?>"><?= $remaining ? 'Còn '.$remaining.' chỗ' : 'Đã hết chỗ' ?></strong></div>
    <?php if ($customerLoggedIn && $remaining>0): ?>
     <form action="datlich.php" method="post" class="booking-form">
      <input type="hidden" name="csrf" value="<?= h(token()) ?>"><input type="hidden" name="ma_lich" value="<?= (int)$i['MaLich'] ?>">
      <label for="nguoi-<?= (int)$i['MaLich'] ?>">Số người</label>
      <input id="nguoi-<?= (int)$i['MaLich'] ?>" name="so_nguoi" type="number" min="1" max="<?= $remaining ?>" value="1" required>
      <button type="submit">Đặt workshop</button>
     </form>
    <?php elseif (!$account): ?><a class="booking-button" href="login.php">Đăng nhập để đặt lịch</a>
    <?php elseif (!$customerLoggedIn): ?><p class="booking-notice">Vui lòng dùng tài khoản khách hàng để đặt lịch.</p>
    <?php else: ?><p class="booking-notice">Buổi workshop này đã hết chỗ.</p><?php endif; ?>
   </div>
  </article>
  <?php endforeach; ?>
 </div>
 <footer class="booking-footer">Atelier Workshop · Tận hưởng trải nghiệm sáng tạo của riêng bạn.</footer>
</main>
<script>
(function(){
 const burger=document.querySelector('.nav .burger');
 const menu=document.querySelector('.nav .menu');
 burger?.addEventListener('click',function(){const open=menu.classList.toggle('show');burger.setAttribute('aria-expanded',open?'true':'false')});
 document.querySelectorAll('.nav .has-sub > a').forEach(a=>a.addEventListener('click',ev=>{
   if(window.innerWidth<=1150){ev.preventDefault();a.closest('.has-sub').classList.toggle('open')}
 }));
})();
</script>
</body></html>
