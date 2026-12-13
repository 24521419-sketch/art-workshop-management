<?php
require __DIR__ . '/bootstrap.php';
$maKH = require_customer();
// Hien thi lich moi nhat truoc; tinh trang thanh toan tu hoa don that, khong doan theo TrangThai dat lich.
$sql = "SELECT d.MaDatLich,d.MaLich,w.TenWS,l.NgayToChuc,l.GioBatDau,l.GioKetThuc,l.DiaDiem,
   d.SoNguoi,d.TongTien,d.TrangThai,d.HanThanhToan,d.GhiChu,
   (d.TrangThai='CHO_THANH_TOAN' AND d.HanThanhToan IS NOT NULL AND d.HanThanhToan<=NOW()) AS DaQuaHan,
   (SELECT hd.MaHD FROM hoadon hd JOIN ct_hoadon ct ON ct.MaHD=hd.MaHD
      WHERE ct.MaDatLich=d.MaDatLich ORDER BY hd.MaHD DESC LIMIT 1) AS MaHD,
   (SELECT hd.TrangThaiThanhToan FROM hoadon hd JOIN ct_hoadon ct ON ct.MaHD=hd.MaHD
      WHERE ct.MaDatLich=d.MaDatLich ORDER BY hd.MaHD DESC LIMIT 1) AS TrangThaiThanhToan
 FROM dat_lich d
 JOIN lich_workshop l ON d.MaLich=l.MaLich
 JOIN workshop w ON l.MaWS=w.MaWS
 WHERE d.MaKH=? ORDER BY d.MaDatLich DESC LIMIT 150";
$stmt = $pdo->prepare($sql);
$stmt->execute([$maKH]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
function lich_photo($ten): string {
    $name=mb_strtolower(trim((string)$ten),'UTF-8');
    foreach (['gom'=>['gốm','gom'],'nen'=>['nến','nen'],'hoa'=>['hoa'],'banh'=>['bánh','banh'],'tranh'=>['tranh','vẽ','họa'],'theu'=>['thêu','theu']] as $file=>$keywords) {
        foreach ($keywords as $kw) if(mb_strpos($name,$kw)!==false) {
            foreach(['jpg','jpeg','png','webp'] as $ext) if(is_file(__DIR__.'/../assets/img/'.$file.'.'.$ext)) return '../assets/img/'.$file.'.'.$ext;
            return '';
        }
    }
    return '';
}
function lich_ws_name($name):string {
   $n=mb_strtolower(trim((string)$name),'UTF-8');
   if(in_array($n,['workshop lam gom','workshop làm gốm','lam gom','làm gốm'],true)) return 'Làm gốm';
   if(in_array($n,['workshop lam nen','workshop làm nến','lam nen','làm nến'],true)) return 'Làm nến';
   return (string)$name;
}
function lich_is_expired($row): bool {
   if ((int)($row['DaQuaHan'] ?? 0) === 1) return true;
   if ($row['TrangThai'] === 'DA_HUY' && mb_stripos((string)($row['GhiChu'] ?? ''), 'Quá hạn thanh toán') !== false) return true;
   return false;
}
function lich_group($row):string {
   if($row['TrangThaiThanhToan']==='DA_THANH_TOAN' || $row['TrangThai']==='DA_XAC_NHAN' || $row['TrangThai']==='HOAN_THANH') return 'paid';
   if($row['TrangThai']==='DA_HUY' || (int)($row['DaQuaHan'] ?? 0) === 1) return 'cancelled';
   return 'pending';
}
$groups=['pending'=>[],'paid'=>[],'cancelled'=>[]];
foreach($rows as $r) $groups[lich_group($r)][]=$r;
$counts=array_map('count',$groups);
$me=$pdo->prepare('SELECT HoTen FROM taikhoan WHERE MaTK=?');
$me->execute([(int)$_SESSION['MaTK']]);$name=$me->fetchColumn() ?: 'Khách hàng';
?>
<!doctype html><html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Giỏ hàng – Atelier Workshop</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= (int)@filemtime(__DIR__.'/../assets/css/style.css') ?>">
<style>
.nav .menu > li > a.cart-icon-link{font-size:21px;display:inline-flex;align-items:center;line-height:1;opacity:1}
.nav .nav-logout-form{width:100%;margin:0}
.nav .nav-unified-logout{width:100%;border:0;border-radius:8px;background:transparent;padding:8px 12px;cursor:pointer;text-align:left;font:inherit;font-size:14px;color:#303036;font-weight:400}
.nav .nav-unified-logout:hover{background:#f5f5f7}
</style>
<link rel="stylesheet" href="lichcuatoi-page.css?v=<?= (int)@filemtime(__DIR__.'/lichcuatoi-page.css') ?>">
</head><body>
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
  <?php if ($navCustomer): ?><li><a href="hoadoncuatoi.php">Hóa đơn</a></li><?php endif; ?>
  <li><a href="../index.php#lien-he">Hỗ trợ</a></li>
  <?php if ($navCustomer): ?><li><a href="lichcuatoi.php" class="cart-icon-link" aria-current="page" aria-label="Giỏ hàng" title="Giỏ hàng">🛒</a></li><?php endif; ?>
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
<main class="cart-page">
 <header class="cart-head"><a href="workshop.php" class="cart-back">← Tiếp tục khám phá workshop</a>
  <h1><span aria-hidden="true">🛒</span> Giỏ hàng</h1>
  <p>Xem các workshop đã đặt, trạng thái thanh toán và lịch sử hủy. Lượt mới nhất ở trên cùng.</p>
 </header>
 <?php foreach(['flash_success'=>'cart-success','flash_error'=>'cart-error'] as $key=>$class): if(isset($_SESSION[$key])): ?>
  <p class="cart-message <?= h($class) ?>"><?= h($_SESSION[$key]) ?></p>
 <?php unset($_SESSION[$key]); endif; endforeach; ?>
 <?php if(isset($_GET['created'])): ?><p class="cart-message cart-success">Đã tạo lượt đặt #<?= (int)$_GET['created'] ?>. Vui lòng thanh toán trước hạn để giữ chỗ.</p><?php endif; ?>
 <p class="cart-products-link">Đã mua sản phẩm ký gửi? <a href="donhangcuatoi.php">Xem đơn hàng sản phẩm →</a></p>
 <div class="cart-tabs" role="tablist" aria-label="Lọc lịch đặt theo trạng thái">
  <button type="button" role="tab" data-view="all" class="active" aria-selected="true">Tất cả <span><?= count($rows) ?></span></button>
  <button type="button" role="tab" data-view="pending" aria-selected="false">Chờ thanh toán <span><?= $counts['pending'] ?></span></button>
  <button type="button" role="tab" data-view="paid" aria-selected="false">Đã thanh toán <span><?= $counts['paid'] ?></span></button>
  <button type="button" role="tab" data-view="cancelled" aria-selected="false">Đã hủy <span><?= $counts['cancelled'] ?></span></button>
 </div>
 <?php if(!$rows): ?><section class="cart-empty">Bạn chưa đặt workshop nào. <a href="workshop.php">Chọn workshop ngay</a>.</section><?php endif; ?>
 <p class="cart-empty cart-no-filter" hidden>Không có workshop trong trạng thái này.</p>
 <div class="cart-grid" id="cart-grid">
 <?php foreach($rows as $r):
   $group=lich_group($r);$photo=lich_photo($r['TenWS']);
   $isExpired=lich_is_expired($r);
   $canPay=$group==='pending' && $r['TrangThai']==='CHO_THANH_TOAN' && !empty($r['MaHD']) && (int)($r['DaQuaHan'] ?? 0) === 0;
   $canCancel=$group==='pending' && $r['TrangThai']==='CHO_THANH_TOAN' && $r['TrangThaiThanhToan']!=='DA_THANH_TOAN';
   $statusTitle=$isExpired?'Thanh toán quá hạn':($group==='cancelled'?'Đã hủy':($group==='paid'?'Đã thanh toán':($r['TrangThai']==='CHO_THANH_TOAN'?'Chờ thanh toán':'Đang xử lý')));
 ?>
 <article class="cart-card" data-group="<?= h($group) ?>">
  <?php if($photo): ?><img class="cart-photo" src="<?= h($photo) ?>" alt="Hình ảnh workshop <?= h(lich_ws_name($r['TenWS'])) ?>" loading="lazy">
  <?php else: ?><div class="cart-photo cart-no-image" aria-hidden="true">✿</div><?php endif; ?>
  <div class="cart-card-body">
   <div class="cart-card-top"><span class="cart-order">Đơn #<?= (int)$r['MaDatLich'] ?></span><span class="cart-badge <?= h($group) ?>"><?= h($statusTitle) ?></span></div>
   <h2><?= h(lich_ws_name($r['TenWS'])) ?></h2>
   <p>📅 <?= h(date('d/m/Y',strtotime((string)$r['NgayToChuc']))) ?> · <?= h(substr((string)$r['GioBatDau'],0,5)) ?>–<?= h(substr((string)$r['GioKetThuc'],0,5)) ?></p>
   <?php if(!empty($r['DiaDiem'])): ?><p>📍 <?= h($r['DiaDiem']) ?></p><?php endif; ?>
   <p>👥 <?= (int)$r['SoNguoi'] ?> người</p>
   <p class="cart-price"><?= number_format((float)$r['TongTien'],0,',','.') ?> ₫</p>
   <?php if($group==='pending' && !empty($r['HanThanhToan'])): ?><p class="cart-deadline">Hạn thanh toán: <?= h(date('d/m/Y H:i',strtotime((string)$r['HanThanhToan']))) ?></p><?php endif; ?>
   <?php if($isExpired): ?><p class="cart-deadline">Đơn đã quá hạn giữ chỗ 15 phút — số chỗ đã được hoàn trả lại hệ thống.</p><?php endif; ?>
   <div class="cart-actions">
    <?php if($canPay): ?><a class="cart-primary" href="thanhtoan_online.php?mahd=<?= (int)$r['MaHD'] ?>">Thanh toán QR</a><?php endif; ?>
    <?php if(!empty($r['MaHD'])): ?><a class="cart-secondary" href="hoadon_in.php?mahd=<?= (int)$r['MaHD'] ?>">Xem hóa đơn</a><?php endif; ?>
    <?php if($canCancel): ?><form method="post" action="actions.php" onsubmit="return confirm('Bạn chắc chắn muốn hủy lượt đặt này và hoàn trả lại số chỗ trống?');"><input type="hidden" name="csrf" value="<?= h(token()) ?>"><input type="hidden" name="action" value="huylich"><input type="hidden" name="madatlich" value="<?= (int)$r['MaDatLich'] ?>"><button type="submit" class="cart-danger">Hủy lịch</button></form><?php endif; ?>
   </div>
  </div>
 </article>
 <?php endforeach; ?>
 </div>
 <footer class="cart-footer">Atelier Workshop · Cảm ơn bạn đã lựa chọn trải nghiệm sáng tạo cùng chúng tôi.</footer>
</main>
<script>
(function(){
 const burger=document.querySelector('.nav .burger'),menu=document.querySelector('.nav .menu');
 burger?.addEventListener('click',()=>{const o=menu.classList.toggle('show');burger.setAttribute('aria-expanded',String(o));});
 document.querySelectorAll('.nav .has-sub > a').forEach(a=>a.addEventListener('click',e=>{if(window.innerWidth<=1150){e.preventDefault();a.closest('.has-sub').classList.toggle('open');}}));
 const tabs=[...document.querySelectorAll('.cart-tabs [data-view]')];
 const cards=[...document.querySelectorAll('.cart-card')];
 function filter(view){let shown=0;
  tabs.forEach(t=>{const active=t.dataset.view===view;t.classList.toggle('active',active);t.setAttribute('aria-selected',String(active));});
  cards.forEach(c=>{const visible=view==='all'||c.dataset.group===view;c.hidden=!visible;if(visible)shown++;});
  document.querySelector('.cart-no-filter').hidden=shown!==0||cards.length===0;
 }
 tabs.forEach(t=>t.addEventListener('click',()=>filter(t.dataset.view)));
 const params=new URLSearchParams(location.search);
 if(params.has('created')) filter('pending');
})();
</script>
</body></html>
