<?php
require_once __DIR__.'/staff-ui.php'; $u=require_role('NHAN_VIEN');
$sql="SELECT d.MaDatLich,d.MaKH,d.SoNguoi,d.TongTien,d.TrangThai,d.HanThanhToan,d.NgayDat,w.TenWS,l.NgayToChuc,l.GioBatDau,t.HoTen,ct.MaHD
FROM dat_lich d JOIN lich_workshop l ON l.MaLich=d.MaLich JOIN workshop w ON w.MaWS=l.MaWS
JOIN khachhang k ON k.MaKH=d.MaKH JOIN taikhoan t ON t.MaTK=k.MaTK
LEFT JOIN ct_hoadon ct ON ct.MaDatLich=d.MaDatLich
ORDER BY d.MaDatLich DESC LIMIT 120";
$rows=$pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC); $need=[];$already=[];
foreach($rows as $r){if($r['MaHD']) $already[]=$r; elseif($r['TrangThai']!=='DA_HUY' && ($r['TrangThai']!=='CHO_THANH_TOAN' || ($r['HanThanhToan'] && strtotime($r['HanThanhToan'])>time())))$need[]=$r;}
staff_header('Lập hóa đơn workshop'); ?>
<p class="lead">Chọn trực tiếp lượt đặt hợp lệ để lập hóa đơn. Đặt online đã có hóa đơn tự động sẽ nằm ở mục “Đã lập”, không lập lại. Lưu ý: lập hóa đơn <b>không phải</b> xác nhận đã thanh toán.</p>
<div class="summary"><div class="stat"><strong><?=count($need)?></strong>Chưa có hóa đơn</div><div class="stat"><strong><?=count($already)?></strong>Đã lập hóa đơn</div><div class="stat"><strong><a href="doisoat_chuyenkhoan.php">Đối soát</a></strong>Xác nhận tiền QR</div></div>
<section class="panel"><h2>Lượt đặt có thể lập hóa đơn</h2><div class="cards">
<?php foreach($need as $r): ?><article class="tile"><img src="<?=h(staff_image($r['TenWS']))?>" alt="<?=h($r['TenWS'])?>" loading="lazy"><div class="tile-body"><h3><?=h($r['TenWS'])?></h3><p><b><?=h($r['HoTen'])?></b> · lượt #<?= (int)$r['MaDatLich']?></p><p><?=staff_date($r['NgayToChuc'].' '.$r['GioBatDau'])?></p><p><?= (int)$r['SoNguoi']?> người · <?=staff_money($r['TongTien'])?></p><p><span class="pill wait"><?=h(staff_label($r['TrangThai']))?></span></p><form method="post" action="actions.php" onsubmit="return confirm('Lập hóa đơn cho lượt đặt này?')"><input type="hidden" name="csrf" value="<?=h(token())?>"><input type="hidden" name="action" value="laphoadon"><input type="hidden" name="madatlich" value="<?= (int)$r['MaDatLich']?>"><button type="submit">Lập hóa đơn #<?= (int)$r['MaDatLich']?></button></form></div></article><?php endforeach;?>
</div><?php if(!$need): ?><p>Không có lượt đặt hợp lệ đang thiếu hóa đơn.</p><?php endif;?></section>
<section class="panel"><h2>Các lượt đã có hóa đơn</h2><div class="scroll"><table><thead><tr><th>Khách</th><th>Workshop</th><th>Lượt đặt</th><th>Hóa đơn</th><th>Thao tác</th></tr></thead><tbody><?php foreach($already as $r):?><tr><td><?=h($r['HoTen'])?></td><td><?=h($r['TenWS'])?><br><small><?=staff_date($r['NgayToChuc'].' '.$r['GioBatDau'])?></small></td><td>#<?= (int)$r['MaDatLich']?></td><td>HD<?= (int)$r['MaHD']?></td><td><a href="hoadon_in.php?mahd=<?= (int)$r['MaHD']?>">Xem/in hóa đơn</a></td></tr><?php endforeach;?></tbody></table></div></section>
<?php staff_footer(); ?>
