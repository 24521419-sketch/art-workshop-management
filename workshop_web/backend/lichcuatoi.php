<?php
require __DIR__ . '/bootstrap.php';
$maKH = require_customer();
$stmt=$pdo->prepare('SELECT d.MaDatLich,w.TenWS,l.NgayToChuc,l.GioBatDau,d.SoNguoi,d.TongTien,d.TrangThai,d.HanThanhToan FROM dat_lich d JOIN lich_workshop l ON d.MaLich=l.MaLich JOIN workshop w ON l.MaWS=w.MaWS WHERE d.MaKH=? ORDER BY d.MaDatLich DESC LIMIT 100');
$stmt->execute([$maKH]);$rows=$stmt->fetchAll();
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lịch của tôi</title><link rel="stylesheet" href="style.css"></head><body><nav><a href="../index.php">Trang chủ</a><a href="workshop.php">Workshop</a><a href="lichcuatoi.php">Lịch của tôi</a></nav><main>
<h1>Lịch đặt của tôi</h1>
<?php foreach (['flash_success'=>'success','flash_error'=>'error'] as $k=>$cls): if(isset($_SESSION[$k])): ?>
<p class="<?= h($cls) ?>"><?= h($_SESSION[$k]) ?></p>
<?php unset($_SESSION[$k]); endif; endforeach; ?><?php if(isset($_GET['created'])): ?><p class="success">Đã tạo lượt đặt #<?= (int)$_GET['created'] ?> thành công. Chưa thanh toán.</p><?php endif; ?>
<?php if(!$rows): ?><p>Bạn chưa có lượt đặt nào.</p><?php endif; ?>
<div class="cards"><?php foreach($rows as $r): ?><section class="panel"><h2>#<?= (int)$r['MaDatLich'] ?> — <?= h($r['TenWS']) ?></h2><p><?= h($r['NgayToChuc']) ?> <?= h(substr((string)$r['GioBatDau'],0,5)) ?></p><p><?= (int)$r['SoNguoi'] ?> người — <?= number_format((float)$r['TongTien'],0,',','.') ?>đ</p><p>Trạng thái: <strong><?= h($r['TrangThai']) ?></strong></p><p>Hạn thanh toán: <?= h($r['HanThanhToan'] ?? '—') ?></p>
<?php if(in_array($r['TrangThai'], ['CHO_THANH_TOAN','DA_XAC_NHAN'], true)): ?>
<form method="post" action="actions.php" onsubmit="return confirm('Bạn muốn gửi yêu cầu hủy lượt đặt này? Lượt đã có hóa đơn sẽ bị từ chối.');">
<input type="hidden" name="csrf" value="<?= h(token()) ?>">
<input type="hidden" name="action" value="huylich">
<input type="hidden" name="madatlich" value="<?= (int)$r['MaDatLich'] ?>">
<button type="submit">Hủy lượt đặt</button>
</form>
<?php endif; ?>
</section><?php endforeach; ?></div></main></body></html>
