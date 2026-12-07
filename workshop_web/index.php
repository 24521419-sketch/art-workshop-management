<?php
require __DIR__ . '/config.php';
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function vnd($n){ return number_format((float)$n, 0, ',', '.') . 'đ'; }
function icon($t){
    foreach (['gốm'=>'🏺','nến'=>'🕯️','hoa'=>'💐','vẽ'=>'🎨','họa'=>'🎨','bánh'=>'🥐','thêu'=>'🧵'] as $k=>$v) if (mb_stripos($t,$k)!==false) return $v;
    return '✨';
}
function auto_img($name){
    foreach (['gốm'=>'gom','hoa'=>'hoa','nến'=>'nen','vẽ'=>'tranh','họa'=>'tranh','bánh'=>'banh','thêu'=>'theu'] as $kw=>$f) {
        if (mb_stripos($name,$kw)===false) continue;
        foreach (['jpg','jpeg','png','webp'] as $x) if (file_exists(__DIR__."/assets/img/$f.$x")) return "assets/img/$f.$x";
    }
    return '';
}
function pic($f){
    foreach (['jpg','jpeg','png','webp'] as $x) if (file_exists(__DIR__."/assets/img/$f.$x")) return "assets/img/$f.$x";
    return '';
}
function pic_box($f, $emoji){
    $p = pic($f);
    return '<div class="pic">' . ($p ? '<img src="' . e($p) . '" alt="">' : '<span>' . $emoji . '</span>') . '</div>';
}

$ws = [
 ['TenWS'=>'Làm gốm','MoTa'=>'Nặn, tạo hình và trang trí gốm của riêng bạn.','ThoiLuong'=>120,'GiaThamKhao'=>350000],
 ['TenWS'=>'Cắm hoa','MoTa'=>'Phối màu và cắm một bó hoa tươi mang về nhà.','ThoiLuong'=>90,'GiaThamKhao'=>300000],
 ['TenWS'=>'Làm nến','MoTa'=>'Tự pha mùi hương và đổ nến thơm thủ công.','ThoiLuong'=>90,'GiaThamKhao'=>280000],
 ['TenWS'=>'Hội họa','MoTa'=>'Vẽ tranh sáng tạo cùng người hướng dẫn.','ThoiLuong'=>120,'GiaThamKhao'=>320000],
 ['TenWS'=>'Làm bánh','MoTa'=>'Nhào bột, nướng và trang trí bánh ngọt.','ThoiLuong'=>150,'GiaThamKhao'=>380000],
 ['TenWS'=>'Thêu','MoTa'=>'Học các mũi thêu cơ bản, hoàn thiện một tác phẩm nhỏ.','ThoiLuong'=>120,'GiaThamKhao'=>260000],
];
$shop = ['TenCH'=>'Atelier Workshop','DiaChi'=>'Thành phố Hồ Chí Minh','SDT'=>'0900 000 000','GioMoCua'=>'09:00','GioDongCua'=>'21:00','GioiThieu'=>''];
if ($pdo) { try {
    $rows = $pdo->query("SELECT w.TenWS,w.MoTa,w.HinhAnh,w.ThoiLuong,w.GiaThamKhao,
      (SELECT fn_so_cho_con_lai(l.MaLich) FROM lich_workshop l WHERE l.MaWS=w.MaWS AND l.TrangThai='MO_DANG_KY' AND l.NgayToChuc>=CURDATE() ORDER BY l.NgayToChuc,l.GioBatDau LIMIT 1) AS ChoConLai
      FROM workshop w WHERE w.TrangThai='DANG_MO' ORDER BY w.MaWS")->fetchAll();
    if ($rows) $ws = $rows;
    $c = $pdo->query("SELECT * FROM cuahang LIMIT 1")->fetch();
    if ($c) $shop = array_merge($shop, $c);
} catch (Exception $ex) {} }
foreach ($ws as &$w) { if (empty($w['HinhAnh'])) $w['HinhAnh'] = auto_img($w['TenWS']); } unset($w);
$gio = substr($shop['GioMoCua'],0,5).' – '.substr($shop['GioDongCua'],0,5);
$col = ['#f7c3d6','#b3d0ea','#c6b5ea','#ffeea5','#f7c6b2','#c5e6c9'];
$v = @filemtime(__DIR__.'/assets/css/style.css');
?>
<!DOCTYPE html>
<html lang="vi"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($shop['TenCH']) ?> – Workshop thủ công</title>
<link rel="stylesheet" href="assets/css/style.css?v=<?= $v ?>">
</head><body>

<nav class="nav"><ul class="menu">
  <li class="logo"><a href="index.php">✿</a></li>
  <li><a href="index.php">Trang chủ</a></li>
  <li><a href="#gioi-thieu">Giới thiệu</a></li>
  <li class="has-sub"><a href="#workshop">Dịch vụ workshop</a>
    <ul class="sub"><?php foreach ($ws as $w): ?><li><a href="#workshop"><?= icon($w['TenWS']) ?> <?= e($w['TenWS']) ?></a></li><?php endforeach; ?></ul></li>
  <li><a href="#khong-gian">Không gian</a></li>
  <li><a href="backend/lichcuatoi.php">Lịch của tôi</a></li>
  <li><a href="backend/hoadoncuatoi.php">Hóa đơn</a></li>
  <li><a href="backend/bangdieukhien.php">Quản lý</a></li>
  <li><a href="backend/workshop.php">Đặt lịch</a></li>
  <li><a href="#workshop" title="Cửa hàng sản phẩm đang được tích hợp">Cửa hàng sản phẩm</a></li>
  <li><a href="#lien-he">Hỗ trợ / Liên hệ</a></li>
  <li class="has-sub"><a href="#">Đăng nhập / Đăng ký</a>
    <ul class="sub"><li><a href="backend/login.php">Đăng nhập</a></li><li><a href="backend/dangky.php">Đăng ký</a></li></ul></li>
</ul><button class="burger">☰</button></nav>

<main class="wrap">
<header class="hero">
  <h1>Workshop</h1>
  <div class="mark">✿</div>
  <div class="tag"><p>Chọn trải nghiệm đúng ý, tự tay làm ra tác phẩm của bạn.</p><a href="#" id="chat-link">Kết nối với chuyên gia ↗</a></div>
</header>

<ul class="quick">
<?php foreach ($ws as $w): ?>
  <li><a href="#workshop"><span><?php if ($w['HinhAnh']): ?><img src="<?= e($w['HinhAnh']) ?>" alt=""><?php else: echo icon($w['TenWS']); endif; ?></span><?= e($w['TenWS']) ?></a></li>
<?php endforeach; ?>
</ul>

<section id="workshop" class="rw">
  <h2 class="t">Dịch vụ workshop. <em>Chọn trải nghiệm phù hợp với bạn.</em></h2>
  <div class="rail">
  <?php foreach ($ws as $i => $w): ?>
    <a class="c" href="backend/workshop.php" style="--bg:<?= $col[$i % 6] ?>">
      <small>WORKSHOP</small><h3><?= e($w['TenWS']) ?></h3>
      <p>⏱ <?= (int)$w['ThoiLuong'] ?> phút · Từ <?= vnd($w['GiaThamKhao']) ?></p>
      <?php if (isset($w['ChoConLai']) && $w['ChoConLai'] !== null): ?><p class="seat"><?= (int)$w['ChoConLai']>0 ? 'Buổi gần nhất còn '.(int)$w['ChoConLai'].' chỗ' : 'Buổi gần nhất hết chỗ' ?></p><?php endif; ?>
      <div class="pic"><?php if ($w['HinhAnh']): ?><img src="<?= e($w['HinhAnh']) ?>" alt=""><?php else: ?><span><?= icon($w['TenWS']) ?></span><?php endif; ?></div>
    </a>
  <?php endforeach; ?>
  </div>
</section>

<section id="gioi-thieu" class="rw">
  <h2 class="t">Giới thiệu. <em>Nơi tạm rời màn hình để làm ra một thứ bằng đôi tay.</em></h2>
  <div class="rail">
    <article class="c" style="--bg:#b3d0ea"><small>TỔNG QUAN</small><h3>Về cửa hàng</h3><p><?= e($shop['GioiThieu'] ?: 'Studio tổ chức workshop thủ công cho người mới, nhóm bạn và gia đình. Dụng cụ, nguyên liệu và người hướng dẫn đều có sẵn.') ?></p><?= pic_box('vecuahang', '🏪') ?></article>
    <article class="c" style="--bg:#ffeea5"><small>CÂU CHUYỆN</small><h3>Hình thành &amp; phát triển</h3><p>Bắt đầu từ một góc nhỏ làm gốm cuối tuần, lớn dần cùng cộng đồng yêu thủ công và nay có nhiều bộ môn.</p><?= pic_box('hinhthanh_phattrien', '📖') ?></article>
    <article class="c" style="--bg:#c5e6c9"><small>GIÁ TRỊ</small><h3>Phong cách hoạt động</h3><p>Chậm rãi, tử tế, không áp lực. Ai cũng làm được một sản phẩm đẹp của riêng mình.</p><?= pic_box('phongcachhoatdong', '💛') ?></article>
  </div>
</section>

<section id="khong-gian" class="rw">
  <h2 class="t">Không gian. <em>Rộng rãi, nhiều ánh sáng, đủ chỗ cho cả nhóm.</em></h2>
  <div class="rail">
    <?php $a = pic('khonggiantiem'); $b = pic('khutrungbay'); ?>
    <article class="c ph" style="--bg:#f7c6b2"><small>PHÒNG WORKSHOP</small><h3>Bàn rộng, đủ dụng cụ.</h3><div class="pic"><?php if ($a): ?><img src="<?= e($a) ?>" alt=""><?php else: ?><span>🏺</span><?php endif; ?></div></article>
    <article class="c ph" style="--bg:#c6b5ea"><small>KHU TRƯNG BÀY</small><h3>Sản phẩm ký gửi.</h3><div class="pic"><?php if ($b): ?><img src="<?= e($b) ?>" alt=""><?php else: ?><span>🛍️</span><?php endif; ?></div></article>
    <article class="c w visit"><small>THÔNG TIN</small><h3>Ghé thăm chúng tôi</h3><p><b>Địa chỉ</b><br><?= e($shop['DiaChi']) ?></p><p><b>Giờ hoạt động</b><br><?= e($gio) ?>, mỗi ngày</p><p><b>Điện thoại</b><br><?= e($shop['SDT']) ?></p></article>
  </div>
</section>

</main>

<footer id="lien-he" class="foot"><div class="wrap">
  <p>Giá hiển thị đã gồm thuế. Hotline: <?= e($shop['SDT']) ?> · <?= e($shop['DiaChi']) ?> · <?= e($gio) ?></p>
  <p>© 2026 <?= e($shop['TenCH']) ?>. Bảo lưu mọi quyền.</p>
</div></footer>

<button id="chat-open" aria-label="Chat">💬</button>
<div id="chat" hidden>
  <div class="chat-h">Tư vấn <button id="chat-x">✕</button></div>
  <div id="chat-log"><p class="bot">Xin chào! Bạn muốn hỏi về dịch vụ, giá, lịch hay cách đặt lịch?</p></div>
  <div class="chat-q"><button>Giá &amp; thời lượng</button><button>Lịch hoạt động</button><button>Cách đặt lịch</button><button>Ký gửi sản phẩm</button></div>
  <form id="chat-form"><input id="chat-in" placeholder="Nhập câu hỏi..." autocomplete="off"><button>Gửi</button></form>
  <button id="chat-human">Chuyển đến chuyên viên tư vấn</button>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script>window.SHOP = {gio: <?= json_encode($gio) ?>, sdt: <?= json_encode($shop['SDT']) ?>};</script>
<script src="assets/js/main.js"></script>
</body></html>
