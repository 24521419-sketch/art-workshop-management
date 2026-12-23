<?php
require __DIR__ . '/bootstrap.php';

// Lấy danh sách lịch workshop sắp tới đang mở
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

// Xác định role và thông tin tài khoản từ CSDL (giống hệt index.php)
$loggedIn = false;
$actorName = '';
$actorRole = '';
$account = null;
if (!empty($_SESSION['MaTK'])) {
    $authStmt = $pdo->prepare('SELECT HoTen,VaiTro FROM taikhoan WHERE MaTK=? AND TrangThai=? LIMIT 1');
    $authStmt->execute([(int)$_SESSION['MaTK'], 'HOAT_DONG']);
    $account = $authStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($account) {
        $loggedIn = true;
        $actorName = $account['HoTen'];
        $actorRole = $account['VaiTro'];
    }
}
$customerLoggedIn = $account && $account['VaiTro'] === 'KHACH_HANG' && !empty($_SESSION['MaKH']);
$staffLoggedIn = $account && in_array($account['VaiTro'], ['NHAN_VIEN', 'ADMIN'], true);

// Lấy danh sách workshop cho menu con "Dịch vụ workshop" giống hệt index.php
function icon($t){
    foreach (['gốm'=>'🏺','nến'=>'🕯️','hoa'=>'💐','vẽ'=>'🎨','họa'=>'🎨','bánh'=>'🥐','thêu'=>'🧵'] as $k=>$v)
        if (mb_stripos($t, $k) !== false) return $v;
    return '✨';
}
function workshop_display_group($name) {
    $name = trim(mb_strtolower((string)$name, 'UTF-8'));
    if (in_array($name, ['workshop lam gom', 'lam gom', 'làm gốm', 'workshop làm gốm'], true)) return 'Làm gốm';
    if (in_array($name, ['workshop lam nen', 'lam nen', 'làm nến', 'workshop làm nến'], true)) return 'Làm nến';
    return null;
}
$menuWs = [];
try {
    $rows = $pdo->query("SELECT TenWS FROM workshop WHERE TrangThai='DANG_MO' ORDER BY MaWS")->fetchAll(PDO::FETCH_ASSOC);
    $merged = [];
    foreach ($rows as $r) {
        $g = workshop_display_group($r['TenWS'] ?? '');
        $name = $g !== null ? $g : $r['TenWS'];
        $merged[$name] = ['TenWS' => $name];
    }
    $menuWs = array_values($merged);
} catch (Exception $ex) {}

// Ảnh của cùng workshop được sử dụng trên trang chủ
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
<link rel="stylesheet" href="workshop-page.css?v=<?= (int)@filemtime(__DIR__.'/workshop-page.css') ?>">
<link rel="stylesheet" href="../assets/css/style.css?v=<?= (int)@filemtime(__DIR__.'/../assets/css/style.css') ?>">
<style>
.menu-logout {display:block;width:100%;text-align:left;border:0;background:transparent;
  color:inherit;font:inherit;font-size:13px;padding:8px 12px;border-radius:8px;cursor:pointer}
.menu-logout:hover {background:var(--gray)}
.menu > li > a.cart-icon-link {font-size:21px;line-height:1;display:inline-flex;align-items:center;opacity:1}
</style>
</head>
<body>

<nav class="nav"><ul class="menu">
  <li class="logo"><a href="../index.php">✿</a></li>
  <li><a href="../index.php">Trang chủ</a></li>
  <li><a href="../index.php#gioi-thieu">Giới thiệu</a></li>
  <li class="has-sub"><a href="../index.php#workshop">Dịch vụ workshop</a>
    <ul class="sub"><?php foreach ($menuWs as $w): ?><li><a href="../index.php#workshop"><?= icon($w['TenWS']) ?> <?= h($w['TenWS']) ?></a></li><?php endforeach; ?></ul></li>
  <li><a href="../index.php#khong-gian">Không gian</a></li>
  <li><a href="cuahang.php">Cửa hàng sản phẩm</a></li>
  <li><a href="workshop.php">Đặt lịch</a></li>
  <?php if ($loggedIn && $actorRole==='KHACH_HANG'): ?><li><a href="hoadoncuatoi.php">Hóa đơn</a></li><?php endif; ?>
  <li><a href="../index.php#lien-he">Hỗ trợ</a></li>
  <?php if ($loggedIn && $actorRole==='KHACH_HANG'): ?>
  <li><a href="lichcuatoi.php" class="cart-icon-link" title="Giỏ hàng" aria-label="Giỏ hàng">🛒</a></li>
  <?php endif; ?>
  <?php if ($loggedIn && in_array($actorRole, ['NHAN_VIEN','ADMIN'], true)): ?><li><a href="bangdieukhien.php">Quản lý</a></li><?php endif; ?>
  <?php if ($loggedIn): ?>
  <li class="has-sub"><a href="hosocuatoi.php">Hồ sơ</a>
    <ul class="sub">
      <li><a href="hosocuatoi.php">👤 <?= h($actorName) ?></a></li>
      <?php if (in_array($actorRole, ['NHAN_VIEN','ADMIN'], true)): ?>
      <li><a href="bangdieukhien.php">Bảng điều khiển nhân viên</a></li>
      <?php else: ?>
      <li><a href="lichcuatoi.php">Lịch đã đặt</a></li>
      <li><a href="hoadoncuatoi.php">Hóa đơn của tôi</a></li>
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

<main class="booking-page">
 <header class="booking-intro">
  <h1>Chọn lịch workshop</h1>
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
 burger?.addEventListener('click',function(){menu.classList.toggle('show');});
 document.querySelectorAll('.nav .has-sub > a').forEach(a=>a.addEventListener('click',ev=>{
   if(window.innerWidth<=1150){ev.preventDefault();a.closest('.has-sub').classList.toggle('open')}
 }));
})();
</script>
</body></html>
