<?php
// Dung chung PHP session voi Backend de biet tai khoan da dang nhap.
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
    ]);
    session_start();
}
require __DIR__ . '/config.php';
$loggedIn = false;
$actorName = '';
$actorRole = '';
if (!empty($_SESSION['MaTK']) && $pdo instanceof PDO) {
    $authCheck = $pdo->prepare('SELECT HoTen, VaiTro FROM taikhoan WHERE MaTK=? AND TrangThai=? LIMIT 1');
    $authCheck->execute([(int)$_SESSION['MaTK'], 'HOAT_DONG']);
    $actor = $authCheck->fetch(PDO::FETCH_ASSOC);
    if ($actor) {
        $loggedIn = true;
        $actorName = $actor['HoTen'];
        $actorRole = $actor['VaiTro'];
    }
}
if ($loggedIn && empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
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
      l.MaLich,l.NgayToChuc,l.GioBatDau,l.DiaDiem,l.GiaThamGia,
      CASE WHEN l.MaLich IS NULL THEN NULL ELSE GREATEST(0,l.SoChoToiDa -
        COALESCE((SELECT SUM(d.SoNguoi) FROM dat_lich d WHERE d.MaLich=l.MaLich AND
          (d.TrangThai IN ('DA_XAC_NHAN','HOAN_THANH') OR
           (d.TrangThai='CHO_THANH_TOAN' AND d.HanThanhToan>NOW()))),0)) END AS ChoConLai
      FROM workshop w LEFT JOIN lich_workshop l ON l.MaLich=(
        SELECT l2.MaLich FROM lich_workshop l2 WHERE l2.MaWS=w.MaWS
        AND l2.TrangThai='MO_DANG_KY' AND TIMESTAMP(l2.NgayToChuc,l2.GioBatDau)>NOW()
        ORDER BY l2.NgayToChuc,l2.GioBatDau,l2.MaLich LIMIT 1)
      WHERE w.TrangThai='DANG_MO' ORDER BY w.MaWS")->fetchAll();
    $ws = $rows; // Khong hien thi du lieu gia khi CSDL dang trong
    $c = $pdo->query("SELECT * FROM cuahang LIMIT 1")->fetch();
    if ($c) $shop = array_merge($shop, $c);
} catch (Exception $ex) {} }
// Gop ten hien thi cua cac workshop demo cu/moi. Khong thay doi du lieu CSDL.
function workshop_display_group($name) {
    $name = trim(mb_strtolower((string)$name, 'UTF-8'));
    if (in_array($name, ['workshop lam gom', 'lam gom', 'làm gốm', 'workshop làm gốm'], true)) return 'Làm gốm';
    if (in_array($name, ['workshop lam nen', 'lam nen', 'làm nến', 'workshop làm nến'], true)) return 'Làm nến';
    return null; // Cac workshop khac giu nguyen ten va ban ghi.
}
$mergedWs = [];
$mergedScore = [];
foreach ($ws as $w) {
    $group = workshop_display_group($w['TenWS'] ?? '');
    $key = $group !== null ? 'group:' . $group : 'workshop:' . ($w['TenWS'] ?? '');
    if ($group !== null) $w['TenWS'] = $group;
    // Uu tien workshop co ca sap toi, dia diem va hinh anh; neu bang diem, giu dong moi hon.
    $score = (!empty($w['MaLich']) ? 10 : 0)
        + (!empty($w['DiaDiem']) ? 5 : 0)
        + (!empty($w['HinhAnh']) ? 2 : 0);
    if (!isset($mergedScore[$key]) || $score >= $mergedScore[$key]) {
        $mergedWs[$key] = $w;
        $mergedScore[$key] = $score;
    }
}
$ws = array_values($mergedWs);
foreach ($ws as &$w) { if (empty($w['HinhAnh'])) $w['HinhAnh'] = auto_img($w['TenWS']); } unset($w);
$gio = substr($shop['GioMoCua'],0,5).' – '.substr($shop['GioDongCua'],0,5);
$col = ['#f7c3d6','#b3d0ea','#c6b5ea','#ffeea5','#f7c6b2','#c5e6c9'];
$v = @filemtime(__DIR__.'/assets/css/style.css');

// Lấy lịch nhắc hẹn cho mini calendar (nếu là khách hàng đã đăng nhập)
$calEvents = [];
if ($loggedIn && $actorRole === 'KHACH_HANG' && !empty($_SESSION['MaKH']) && $pdo instanceof PDO) {
    $maKH = (int)$_SESSION['MaKH'];
    try {
        // 1. Lịch workshop đã đặt (chưa hủy)
        $stWs = $pdo->prepare("
            SELECT l.NgayToChuc, l.GioBatDau, w.TenWS, d.TrangThai
            FROM dat_lich d
            JOIN lich_workshop l ON l.MaLich = d.MaLich
            JOIN workshop w ON w.MaWS = l.MaWS
            WHERE d.MaKH = ? AND d.TrangThai IN ('DA_XAC_NHAN', 'CHO_THANH_TOAN', 'HOAN_THANH')
            ORDER BY l.NgayToChuc, l.GioBatDau
        ");
        $stWs->execute([$maKH]);
        foreach ($stWs->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $ngay = $row['NgayToChuc'];
            $gio = substr((string)$row['GioBatDau'], 0, 5);
            $calEvents[$ngay][] = [
                'type' => 'workshop',
                'title' => 'Workshop: ' . $row['TenWS'],
                'sub' => 'Bắt đầu lúc ' . $gio,
                'url' => 'backend/lichcuatoi.php'
            ];
        }

        // 2. Ngày dự kiến nhận thành phẩm hoàn thiện
        $stSp = $pdo->prepare("
            SELECT s.TenSP, s.NgayHenNhan
            FROM sanpham_khach s
            JOIN dat_lich d ON d.MaDatLich = s.MaDatLich
            WHERE d.MaKH = ? AND s.NgayHenNhan IS NOT NULL AND s.NgayBanGiao IS NULL
            ORDER BY s.NgayHenNhan
        ");
        $stSp->execute([$maKH]);
        foreach ($stSp->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $ngay = $row['NgayHenNhan'];
            $calEvents[$ngay][] = [
                'type' => 'pickup',
                'title' => 'Nhận thành phẩm: ' . $row['TenSP'],
                'sub' => 'Ngày dự kiến đến lấy hàng',
                'url' => 'backend/thanhpham_cuatoi.php?tab=chohoanthien'
            ];
        }
    } catch (Exception $ex) {}
}

?>
<!DOCTYPE html>
<html lang="vi"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($shop['TenCH']) ?> – Workshop thủ công</title>
<link rel="stylesheet" href="assets/css/style.css?v=<?= $v ?>">
<style>
.menu-logout {display:block;width:100%;text-align:left;border:0;background:transparent;
  color:inherit;font:inherit;font-size:13px;padding:8px 12px;border-radius:8px;cursor:pointer}
.menu-logout:hover {background:var(--gray)}
.menu > li > a.cart-icon-link {font-size:21px;line-height:1;display:inline-flex;align-items:center;opacity:1}
</style>
</head><body>

<nav class="nav"><ul class="menu">
  <li class="logo"><a href="index.php">✿</a></li>
  <li><a href="index.php">Trang chủ</a></li>
  <li><a href="#gioi-thieu">Giới thiệu</a></li>
  <li class="has-sub"><a href="#workshop">Dịch vụ workshop</a>
    <ul class="sub"><?php foreach ($ws as $w): ?><li><a href="#workshop"><?= icon($w['TenWS']) ?> <?= e($w['TenWS']) ?></a></li><?php endforeach; ?></ul></li>
  <li><a href="#khong-gian">Không gian</a></li>
  <li><a href="backend/cuahang.php">Cửa hàng sản phẩm</a></li>
  <li><a href="backend/workshop.php">Đặt lịch</a></li>
  <?php if ($loggedIn && $actorRole==='KHACH_HANG'): ?><li><a href="backend/hoadoncuatoi.php">Hóa đơn</a></li><?php endif; ?>
  <li><a href="#lien-he">Hỗ trợ</a></li>
  <?php if ($loggedIn && $actorRole==='KHACH_HANG'): ?>
  <li><a href="backend/lichcuatoi.php" class="cart-icon-link" title="Giỏ hàng" aria-label="Giỏ hàng">🛒</a></li>
  <?php endif; ?>
  <?php if ($loggedIn && in_array($actorRole, ['NHAN_VIEN','ADMIN'], true)): ?><li><a href="backend/bangdieukhien.php">Quản lý</a></li><?php endif; ?>
  <?php if ($loggedIn): ?>
  <li class="has-sub"><a href="backend/hosocuatoi.php">Hồ sơ</a>
    <ul class="sub">
      <li><a href="backend/hosocuatoi.php">👤 <?= e($actorName) ?></a></li>
      <?php if (in_array($actorRole, ['NHAN_VIEN','ADMIN'], true)): ?>
      <li><a href="backend/bangdieukhien.php">Bảng điều khiển nhân viên</a></li>
      <?php else: ?>
      <li><a href="backend/lichcuatoi.php">Lịch đã đặt</a></li>
      <li><a href="backend/hoadoncuatoi.php">Hóa đơn của tôi</a></li>
      <li><a href="backend/thanhpham_cuatoi.php">Sản phẩm của tôi</a></li>

      <?php endif; ?>
      <li><form method="post" action="backend/logout.php">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <button class="menu-logout" type="submit">Đăng xuất</button>
      </form></li>
    </ul>
  </li>
  <?php else: ?>
  <li class="has-sub"><a href="backend/login.php">Đăng nhập / Đăng ký</a>
    <ul class="sub"><li><a href="backend/login.php">Đăng nhập</a></li><li><a href="backend/dangky.php">Đăng ký</a></li></ul></li>
  <?php endif; ?>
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
      <p>⏱ <?= (int)$w['ThoiLuong'] ?> phút · <?= vnd($w['GiaThamGia'] ?? $w['GiaThamKhao']) ?>/người</p>
      <?php if (!empty($w['NgayToChuc'])): ?><p>📅 <?= e(date('d/m/Y',strtotime($w['NgayToChuc']))) ?> · <?= e(substr((string)$w['GioBatDau'],0,5)) ?></p><?php endif; ?>
      <?php if (!empty($w['DiaDiem'])): ?><p>📍 <?= e($w['DiaDiem']) ?></p><?php endif; ?>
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

</div><!-- /.home-main -->

<aside class="home-side" aria-label="Lịch nhắc hẹn">
  <div class="mini-cal" id="mini-cal">
    <div class="mini-cal-title">Lịch</div>
    <div class="mini-cal-nav">
      <button type="button" id="cal-prev" aria-label="Tháng trước">◀</button>
      <div class="mini-cal-month" id="cal-month-label"></div>
      <button type="button" id="cal-next" aria-label="Tháng sau">▶</button>
    </div>
    <div class="mini-cal-grid" id="cal-grid"></div>
    <div class="mini-cal-events" id="cal-events"></div>
    <div class="mini-cal-foot">
      <?php if ($loggedIn && $actorRole === 'KHACH_HANG'): ?>
        <a href="backend/lichcuatoi.php">Lịch đã đặt</a> ·
        <a href="backend/thanhpham_cuatoi.php">Sản phẩm của tôi</a>
      <?php else: ?>
        <a href="backend/login.php">Đăng nhập để xem lịch nhắc hẹn</a>
      <?php endif; ?>
    </div>
  </div>
</aside>
</main>

<aside class="home-side" aria-label="Lịch nhắc hẹn">
  
</aside>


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
<script src="assets/js/main.js?v=<?= @filemtime(__DIR__.'/assets/js/main.js') ?>"></script>

<script>
(function () {
  const events = <?= json_encode($calEvents, JSON_UNESCAPED_UNICODE) ?>;
  const grid = document.getElementById('cal-grid');
  const label = document.getElementById('cal-month-label');
  const evBox = document.getElementById('cal-events');
  const prevBtn = document.getElementById('cal-prev');
  const nextBtn = document.getElementById('cal-next');
  if (!grid || !label || !evBox) return;

  const now = new Date();
  let viewY = now.getFullYear();
  let viewM = now.getMonth();
  const pad = n => String(n).padStart(2, '0');
  const todayKey = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
  let selectedKey = todayKey;

  function showEvents(key) {
    const list = events[key] || [];
    if (!list.length) {
      evBox.innerHTML = `<p class="mini-cal-empty">Không có lịch hẹn ngày ${key.split('-').reverse().join('/')}.</p>`;
      return;
    }
    evBox.innerHTML = list.map(ev => {
      const cls = ev.type === 'pickup' ? 'mini-cal-ev-item pickup' : 'mini-cal-ev-item';
      return `<a class="${cls}" href="${ev.url}"><strong>${ev.title}</strong><small>${ev.sub}</small></a>`;
    }).join('');
  }

  function render() {
    label.innerHTML = `Tháng ${viewM + 1}<span>${viewY}</span>`;
    const dows = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
    let html = dows.map(d => `<div class="mini-cal-dow">${d}</div>`).join('');

    const firstDay = new Date(viewY, viewM, 1).getDay();
    const daysInMonth = new Date(viewY, viewM + 1, 0).getDate();

    for (let i = 0; i < firstDay; i++) {
      html += `<span class="mini-cal-day empty"></span>`;
    }
    for (let d = 1; d <= daysInMonth; d++) {
      const key = `${viewY}-${pad(viewM + 1)}-${pad(d)}`;
      const list = events[key] || [];
      const hasWs = list.some(e => e.type === 'workshop');
      const hasPk = list.some(e => e.type === 'pickup');
      const cls = [
        'mini-cal-day',
        list.length ? 'has-ev' : '',
        key === todayKey ? 'today' : '',
        key === selectedKey ? 'selected' : ''
      ].filter(Boolean).join(' ');

      let dots = '';
      if (hasWs || hasPk) {
        dots = `<span class="mini-cal-dots">${hasWs ? '<span class="mini-cal-dot"></span>' : ''}${hasPk ? '<span class="mini-cal-dot pickup"></span>' : ''}</span>`;
      }
      html += `<button type="button" class="${cls}" data-date="${key}">${d}${dots}</button>`;
    }
    grid.innerHTML = html;

    grid.querySelectorAll('.mini-cal-day[data-date]').forEach(btn => {
      btn.addEventListener('click', () => {
        selectedKey = btn.dataset.date;
        grid.querySelectorAll('.mini-cal-day').forEach(b => b.classList.remove('selected'));
        btn.classList.add('selected');
        showEvents(selectedKey);
      });
    });
    showEvents(selectedKey);
  }

  prevBtn?.addEventListener('click', () => {
    viewM--;
    if (viewM < 0) { viewM = 11; viewY--; }
    render();
  });
  nextBtn?.addEventListener('click', () => {
    viewM++;
    if (viewM > 11) { viewM = 0; viewY++; }
    render();
  });

  render();
})();
</script>

</body></html>
