<?php
require_once __DIR__ . '/auth.php';
$u = current_actor();
$stmt = $pdo->prepare("SELECT t.HoTen,t.Email,t.SDT,t.VaiTro,t.NgayTao,
  k.MaKH,k.NgaySinh,k.GioiTinh,k.DiaChi,
  nv.MaNV,nv.NgayVaoLam,nv.TrangThaiLamViec
  FROM taikhoan t
  LEFT JOIN khachhang k ON k.MaTK=t.MaTK
  LEFT JOIN nhanvien nv ON nv.MaTK=t.MaTK
  WHERE t.MaTK=? LIMIT 1");
$stmt->execute([(int)$u['MaTK']]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$p) {http_response_code(404);exit('Khong tim thay ho so');}
$isCustomer = $p['VaiTro'] === 'KHACH_HANG';
$roleName = ['KHACH_HANG'=>'Khách hàng','NHAN_VIEN'=>'Nhân viên','ADMIN'=>'Quản trị viên'][$p['VaiTro']] ?? $p['VaiTro'];
function profileValue($v) { return ($v===null || $v==='') ? 'Chưa cập nhật' : h($v); }
?>
<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hồ sơ của tôi – Atelier Workshop</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= (int)@filemtime(__DIR__.'/../assets/css/style.css') ?>">
<style>
.profile-page{max-width:1050px;margin:52px auto 80px;padding:0 28px}
.profile-back{color:#8a1538;font-size:15px}
.profile-page h1{color:#8a1538;font-size:38px;margin:20px 0 10px}
.profile-desc{color:#6e6e73;margin-bottom:26px}
.profile-card{background:#fff;border:1px solid #eee1e7;border-radius:22px;padding:34px;box-shadow:0 10px 28px rgba(60,20,30,.04)}
.profile-card h2{font-size:21px;color:#8a1538;margin-bottom:22px}
.profile-details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:22px}
.profile-detail{border-bottom:1px solid #f2e9ee;padding:0 0 13px;overflow-wrap:anywhere}
.profile-detail .key{display:block;color:#6e6e73;font-size:13px;margin-bottom:6px}
.profile-detail .val{font-size:17px}
.profile-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:26px}
.profile-button{display:inline-flex;align-items:center;justify-content:center;background:#8a1538;color:#fff;padding:11px 20px;border-radius:10px;font-size:14px}
.profile-button.secondary{background:#f5f5f7;color:#8a1538}
.menu-logout{display:block;width:100%;text-align:left;border:0;background:transparent;padding:8px 12px;border-radius:8px;font:inherit;font-size:13px;cursor:pointer}
.menu-logout:hover{background:#f5f5f7}
.nav{padding:0;border:0;height:54px;position:sticky;top:0;z-index:90;background:rgba(245,245,247,.94);backdrop-filter:blur(20px)}
.nav .menu{height:54px;margin:0 auto;padding:0 20px;gap:clamp(10px,1.55vw,26px);font-size:15px;font-weight:400}
.nav .menu>li>a{color:#303036;margin:0;font-size:15px;font-weight:400;opacity:.84;white-space:nowrap}
.nav .menu>li>a:hover,.nav .menu>li>a[aria-current="page"]{color:#8a1538;opacity:1}
.nav .sub{z-index:91}.nav .sub a{color:#303036;margin:0;font-size:14px}
.nav .burger{right:18px;top:9px;color:#8a1538}
@media(max-width:1150px){.nav .burger{display:block}.nav .menu{display:none;position:absolute;top:54px;left:0;right:0;height:auto;padding:12px 24px;gap:0;align-items:flex-start;flex-direction:column;background:#fff;box-shadow:0 15px 25px rgba(0,0,0,.08);max-height:75vh;overflow-y:auto}.nav .menu.show{display:flex}.nav .menu>li{width:100%;padding:9px 0}.nav .sub{position:static;box-shadow:none;padding-left:12px}.nav .has-sub:hover .sub{display:none}.nav .has-sub.open .sub{display:block}}
@media(max-width:700px){.profile-page{padding:0 18px;margin-top:30px}.profile-details{grid-template-columns:1fr}.profile-card{padding:22px}.profile-page h1{font-size:30px}}
</style><style>
.nav .menu > li > a.cart-icon-link{font-size:21px;display:inline-flex;align-items:center;line-height:1;opacity:1}
.nav .nav-logout-form{width:100%;margin:0}
.nav .nav-unified-logout{width:100%;border:0;border-radius:8px;background:transparent;padding:8px 12px;cursor:pointer;text-align:left;font:inherit;font-size:14px;color:#303036;font-weight:400}
.nav .nav-unified-logout:hover{background:#f5f5f7}
</style></head><body>
<?php $navCustomer=$isCustomer; $navStaff=!$isCustomer; $navLoggedIn=true; ?>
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
<main class="profile-page">
  <a href="../index.php" class="profile-back">← Trang chủ</a>
  <h1>Hồ sơ của tôi</h1><p class="profile-desc">Thông tin tài khoản và hồ sơ <?= h(mb_strtolower($roleName,'UTF-8')) ?> tại Atelier Workshop.</p>
  <section class="profile-card"><h2>Thông tin cá nhân</h2>
  <div class="profile-details">
  <?php foreach ([['Họ và tên',$p['HoTen']],['Vai trò',$roleName],['Email',$p['Email']],['Số điện thoại',$p['SDT']],['Ngày tạo tài khoản',$p['NgayTao']]] as $f): ?>
    <div class="profile-detail"><span class="key"><?= h($f[0]) ?></span><span class="val"><?= profileValue($f[1]) ?></span></div>
  <?php endforeach; ?>
  <?php if ($isCustomer): ?>
    <?php foreach ([['Mã khách hàng',$p['MaKH']],['Ngày sinh',$p['NgaySinh']],['Giới tính',$p['GioiTinh']],['Địa chỉ',$p['DiaChi']]] as $f): ?>
      <div class="profile-detail"><span class="key"><?= h($f[0]) ?></span><span class="val"><?= profileValue($f[1]) ?></span></div>
    <?php endforeach; ?>
  <?php else: ?>
    <?php foreach ([['Mã nhân viên',$p['MaNV']],['Ngày vào làm',$p['NgayVaoLam']],['Trạng thái làm việc',$p['TrangThaiLamViec']]] as $f): ?>
      <div class="profile-detail"><span class="key"><?= h($f[0]) ?></span><span class="val"><?= profileValue($f[1]) ?></span></div>
    <?php endforeach; ?>
  <?php endif; ?>
  </div><div class="profile-actions">
    <?php if ($isCustomer): ?><a class="profile-button" href="capnhathoso.php">Cập nhật hồ sơ</a><?php endif; ?>
    <?php if ($isCustomer): ?>
    <a class="profile-button secondary" href="lichcuatoi.php">Giỏ hàng / Lịch của tôi</a>
    <a class="profile-button secondary" href="hoadoncuatoi.php">Hóa đơn của tôi</a>
    <a class="profile-button secondary" href="donhangcuatoi.php">Đơn mua hàng</a>
    <?php else: ?>
    <a class="profile-button secondary" href="bangdieukhien.php">Bảng điều khiển nhân viên</a>
    <?php endif; ?>
  </div></section>
</main>
<script>
(function(){
  const burger=document.querySelector('.nav .burger'),menu=document.querySelector('.nav .menu');
  burger?.addEventListener('click',function(){const o=menu.classList.toggle('show');burger.setAttribute('aria-expanded',String(o));});
  document.querySelectorAll('.nav .has-sub > a').forEach(a=>a.addEventListener('click',e=>{
    if(window.innerWidth<=1150){e.preventDefault();a.closest('.has-sub').classList.toggle('open');}
  }));
})();
</script>
</body></html>
