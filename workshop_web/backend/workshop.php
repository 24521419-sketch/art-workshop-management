<?php
require __DIR__ . '/bootstrap.php';
$sql = "SELECT l.MaLich, w.TenWS, l.NgayToChuc, l.GioBatDau, l.GiaThamGia, l.SoChoToiDa,
       l.SoChoToiDa - COALESCE((
          SELECT SUM(d.SoNguoi) FROM dat_lich d WHERE d.MaLich=l.MaLich
            AND (d.TrangThai IN ('DA_XAC_NHAN','HOAN_THANH')
            OR (d.TrangThai='CHO_THANH_TOAN' AND d.HanThanhToan>NOW()))
       ), 0) AS SoChoCon
       FROM lich_workshop l JOIN workshop w ON w.MaWS=l.MaWS
       WHERE l.TrangThai='MO_DANG_KY' AND TIMESTAMP(l.NgayToChuc,l.GioBatDau)>NOW()
       ORDER BY l.NgayToChuc,l.GioBatDau LIMIT 100";
$items = $pdo->query($sql)->fetchAll();
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Đặt lịch workshop</title><link rel="stylesheet" href="style.css"></head><body>
<nav><a href="../index.php">Trang chủ</a><a href="workshop.php">Workshop</a><a href="lichcuatoi.php">Lịch của tôi</a><a href="login.php">Đăng nhập</a> · <a href="dangky.php">Đăng ký</a></nav>
<main><h1>Chọn lịch workshop</h1><p><?= isset($_SESSION['MaKH'])?'Xin chào, '.h($_SESSION['HoTen'] ?? 'khách hàng').' (MaKH '.(int)$_SESSION['MaKH'].')':'Bạn cần đăng nhập để đặt lịch.' ?></p>
<?php if (isset($_GET['welcome'])): ?><p class="success">Đăng ký thành công! Bây giờ bạn có thể đặt lịch.</p><?php endif; ?>
<?php if (!$items): ?><p>Chưa có lịch workshop sắp tới đang mở. Hãy tạo lịch tương lai trong phpMyAdmin.</p><?php endif; ?>
<div class="cards"><?php foreach($items as $i): ?><section class="panel">
<h2><?= h($i['TenWS']) ?></h2><p>Ngày: <?= h($i['NgayToChuc']) ?>, giờ <?= h(substr((string)$i['GioBatDau'],0,5)) ?></p>
<p>Giá/người: <?= number_format((float)$i['GiaThamGia'],0,',','.') ?>đ</p><p>Chỗ còn (tham khảo): <?= (int)$i['SoChoCon'] ?></p>
<?php if (!empty($_SESSION['MaKH']) && (int)$i['SoChoCon']>0): ?>
<form action="datlich.php" method="post"><input type="hidden" name="csrf" value="<?= h(token()) ?>"><input type="hidden" name="ma_lich" value="<?= (int)$i['MaLich'] ?>">
<label>Số người<input name="so_nguoi" type="number" min="1" max="<?= (int)$i['SoChoCon'] ?>" value="1" required></label>
<button type="submit">Đặt workshop</button></form>
<?php elseif (empty($_SESSION['MaKH'])): ?><a href="login.php">Đăng nhập để đặt lịch</a><?php else: ?><p>Đã hết chỗ</p><?php endif; ?>
</section><?php endforeach; ?></div></main></body></html>
