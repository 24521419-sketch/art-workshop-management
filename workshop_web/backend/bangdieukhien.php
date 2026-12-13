<?php
require_once __DIR__ . '/auth.php';
$u = current_actor();
$isCustomer = $u['VaiTro'] === 'KHACH_HANG';
$isStaff = in_array($u['VaiTro'], ['NHAN_VIEN','ADMIN'], true);
if (!$isCustomer && !$isStaff) { http_response_code(403); exit('Vai trò không được hỗ trợ'); }
$displayName = '';
$q = $pdo->prepare('SELECT HoTen FROM taikhoan WHERE MaTK=? LIMIT 1');
$q->execute([(int)$u['MaTK']]);
$displayName = (string)($q->fetchColumn() ?: 'Thành viên');
$customerLinks = [
    ['Hồ sơ của tôi', 'hosocuatoi.php', 'Xem và cập nhật thông tin cá nhân', '👤'],
    ['Đặt lịch workshop', 'workshop.php', 'Chọn workshop và số chỗ còn trống', '🎨'],
    ['Lịch của tôi', 'lichcuatoi.php', 'Theo dõi các lượt đặt lịch', '📅'],
    ['Hủy đặt lịch', 'huylich.php', 'Hủy các lượt đặt đủ điều kiện', '↩'],
    ['Hóa đơn của tôi', 'hoadoncuatoi.php', 'Kiểm tra, xem và in hóa đơn', '🧾'],
    ['Đơn hàng ký gửi', 'donhangcuatoi.php', 'Theo dõi đơn mua sản phẩm & thanh toán QR', '🛒'],
    ['Ký gửi sản phẩm', 'kygui_cuatoi.php', 'Gửi yêu cầu và xác nhận giá ký gửi', '📦'],
    ['Thành phẩm của tôi', 'thanhpham_cuatoi.php', 'Theo dõi nung, hoàn thiện và nhận thành phẩm', '🏺'],
    ['Cửa hàng ký gửi', 'cuahang.php', 'Mua sản phẩm thủ công', '🛍️'],
    ['Đánh giá', 'danhgia.php', 'Gửi đánh giá workshop', '⭐'],
    ['Tư vấn', 'chat.php', 'Trao đổi và được hỗ trợ', '💬'],
];
$staffLinks = [
    ['Hồ sơ nhân viên', 'hosocuatoi.php', 'Xem thông tin cá nhân', '👤'],
    ['Lập hóa đơn', 'laphoadon.php', 'Lập hóa đơn cho lượt đặt', '🧾'],
    ['Ghi nhận thanh toán', 'thanhtoan.php', 'Xác nhận số tiền đã thu', '💳'],
    ['Hóa đơn & thanh toán', 'quanly_nghiepvu.php', 'Theo dõi nghiệp vụ hóa đơn', '📋'],
    ['Check-in workshop', 'checkin.php', 'Xác nhận khách tham gia', '✅'],
    ['Trạng thái sản phẩm', 'capnhatsanpham.php', 'Cập nhật sản phẩm khách hàng', '🏺'],
    ['Duyệt ký gửi & thành phẩm', 'quanly_kygui.php', 'Tiếp nhận, duyệt và bàn giao', '📦'],
    ['Thanh toán đơn ký gửi', 'thanhtoankygui.php', 'Chỉ xác nhận sau khi thực nhận tiền', '💳'],
    ['Báo cáo', 'baocao.php', 'Xem báo cáo nghiệp vụ', '📊'],
    ['Hỗ trợ khách hàng', 'hotro_nv.php', 'Phản hồi yêu cầu tư vấn', '💬'],
];
$links = $isCustomer ? $customerLinks : $staffLinks;
?>
<!doctype html>
<html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $isCustomer ? 'Tài khoản của tôi' : 'Bảng điều khiển nhân viên' ?> – Atelier Workshop</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= (int)@filemtime(__DIR__.'/../assets/css/style.css') ?>">
<style>
.dashboard-nav {height:54px;z-index:90}
.dashboard-nav .menu {height:54px;gap:clamp(10px,1.5vw,25px);padding:0 16px}
.dashboard-nav .menu > li > a{font-size:15px;white-space:nowrap;font-weight:400}
.dashboard-nav .sub{z-index:95}
.dashboard-nav .sub a{font-size:14px}
.dashboard-page{max-width:1120px;margin:40px auto 80px;padding:0 22px}
.dashboard-back{display:inline-block;color:var(--ac);font-size:15px;margin-bottom:22px}
.dashboard-page h1{font-size:clamp(30px,3.5vw,42px);color:var(--ac);margin-bottom:10px}
.dashboard-desc{color:var(--mute);font-size:16px;margin-bottom:26px}
.dashboard-panel{background:#fff;border:1px solid #efe3e8;border-radius:24px;padding:clamp(20px,3vw,34px);box-shadow:0 12px 35px rgba(138,21,56,.04)}
.dashboard-panel h2{color:var(--ac);font-size:22px;margin-bottom:20px}
.dashboard-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px}
.dashboard-card{display:block;background:#f9f6f8;border:1px solid #f0e7ea;border-radius:16px;padding:19px;min-width:0;transition:transform .16s,box-shadow .16s}
.dashboard-card:hover{transform:translateY(-2px);box-shadow:0 7px 20px rgba(138,21,56,.09)}
.dashboard-icon{font-size:24px;margin-bottom:12px;display:block}
.dashboard-card strong{display:block;font-size:17px;color:#242124;margin-bottom:7px}
.dashboard-card span:last-child{display:block;font-size:13px;color:var(--mute)}
.dashboard-logout{border:0;border-radius:10px;background:var(--ac);color:#fff;padding:10px 18px;cursor:pointer;margin-top:25px;font-size:14px}
.dashboard-logout-menu{display:block;border:0;background:transparent;width:100%;padding:8px 12px;text-align:left;font:inherit;font-size:14px;cursor:pointer;border-radius:8px}
.dashboard-logout-menu:hover{background:#f5f5f7}
@media(max-width:1150px){.dashboard-nav .burger{display:block}.dashboard-nav .menu{display:none;position:absolute;top:54px;left:0;right:0;height:auto;max-height:80vh;overflow-y:auto;padding:12px 24px;flex-direction:column;align-items:flex-start;gap:0;background:#fff}.dashboard-nav .menu.show{display:flex}.dashboard-nav .menu>li{width:100%;padding:9px 0}.dashboard-nav .sub{position:static;box-shadow:none}.dashboard-nav .has-sub:hover .sub{display:none}.dashboard-nav .has-sub.open .sub{display:block}}
@media(max-width:800px){.dashboard-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:550px){.dashboard-grid{grid-template-columns:1fr}.dashboard-page{padding:0 16px;margin-top:25px}}
</style>
</head><body>
<nav class="nav dashboard-nav" aria-label="Điều hướng chính">
<ul class="menu">
<li class="logo"><a href="../index.php">✿</a></li>
<li><a href="../index.php">Trang chủ</a></li>
<li><a href="../index.php#gioi-thieu">Giới thiệu</a></li>
<li><a href="../index.php#workshop">Dịch vụ workshop</a></li>
<li><a href="../index.php#khong-gian">Không gian</a></li>
<?php if ($isCustomer): ?>
<li><a href="lichcuatoi.php">Lịch của tôi</a></li>
<li><a href="hoadoncuatoi.php">Hóa đơn</a></li>
<?php else: ?>
<li><a href="bangdieukhien.php" aria-current="page">Quản lý</a></li>
<?php endif; ?>
<li><a href="workshop.php">Đặt lịch</a></li>
<li><a href="cuahang.php">Cửa hàng sản phẩm</a></li>
<li><a href="../index.php#lien-he">Hỗ trợ / Liên hệ</a></li>
<li class="has-sub"><a href="hosocuatoi.php">Hồ sơ của tôi</a>
<ul class="sub">
<li><a href="hosocuatoi.php">Thông tin cá nhân</a></li>
<?php if ($isCustomer): ?><li><a href="lichcuatoi.php">Lịch đã đặt</a></li><li><a href="hoadoncuatoi.php">Hóa đơn của tôi</a></li>
<?php else: ?><li><a href="bangdieukhien.php">Bảng điều khiển nhân viên</a></li><?php endif; ?>
<li><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h(token()) ?>"><button class="dashboard-logout-menu" type="submit">Đăng xuất</button></form></li>
</ul></li>
</ul><button class="burger" type="button" aria-label="Mở menu">☰</button>
</nav>
<main class="dashboard-page">
<a class="dashboard-back" href="../index.php">← Trở về trang chủ</a>
<h1><?= $isCustomer ? 'Tài khoản của tôi' : 'Bảng điều khiển nhân viên' ?></h1>
<p class="dashboard-desc">Xin chào, <strong><?= h($displayName) ?></strong>. <?= $isCustomer ? 'Quản lý lịch workshop, hóa đơn và hồ sơ cá nhân của bạn.' : 'Quản lý các nghiệp vụ và hỗ trợ khách hàng tại Atelier Workshop.' ?></p>
<section class="dashboard-panel"><h2><?= $isCustomer ? 'Tiện ích tài khoản' : 'Quản lý workshop' ?></h2>
<div class="dashboard-grid">
<?php foreach ($links as $link): ?>
<a class="dashboard-card" href="<?= h($link[1]) ?>"><span class="dashboard-icon" aria-hidden="true"><?= h($link[3]) ?></span><strong><?= h($link[0]) ?></strong><span><?= h($link[2]) ?></span></a>
<?php endforeach; ?>
</div>
<form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h(token()) ?>"><button class="dashboard-logout" type="submit">Đăng xuất</button></form>
</section></main>
<script>
(function(){const burger=document.querySelector('.dashboard-nav .burger');const menu=document.querySelector('.dashboard-nav .menu');burger?.addEventListener('click',()=>menu.classList.toggle('show'));document.querySelectorAll('.dashboard-nav .has-sub>a').forEach(a=>a.addEventListener('click',e=>{if(innerWidth<=1150){e.preventDefault();a.closest('.has-sub').classList.toggle('open')}}));})();
</script>
</body></html>
