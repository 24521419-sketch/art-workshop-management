<?php
require_once __DIR__.'/auth.php';require_once __DIR__.'/kygui-layout.php';$u=require_role('KHACH_HANG');
$s=$pdo->prepare("SELECT h.MaHD,h.NgayLap,h.SoTienPhaiTra,h.HanThanhToan,h.TrangThaiThanhToan,h.TrangThaiDonHang,(h.HanThanhToan<=NOW()) AS QuaHan,
CASE WHEN EXISTS(SELECT 1 FROM ct_hoadon ct WHERE ct.MaHD=h.MaHD AND ct.MaKyGui IS NOT NULL) THEN 'Sản phẩm ký gửi' ELSE 'Workshop' END AS Loai
FROM hoadon h WHERE h.MaKH=? ORDER BY h.MaHD DESC LIMIT 100");$s->execute([$u['MaKH']]);$rows=$s->fetchAll();kg_header('Đơn hàng và thanh toán của tôi',$u);
?>
<section class="panel"><h2>Hóa đơn và thanh toán</h2><p class="muted">Đơn mua online có thể gửi thông tin chuyển khoản để nhân viên xác nhận. Không tự đánh dấu đã trả tiền.</p><div class="table-wrap"><table><thead><tr><th>Hóa đơn</th><th>Loại</th><th>Số tiền</th><th>Hạn</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach($rows as $r): $expired=(int)$r['QuaHan']===1; ?>
<tr><td>HD<?= (int)$r['MaHD']?></td><td><?=h($r['Loai'])?></td><td><?=kg_vnd($r['SoTienPhaiTra'])?></td><td><?=h($r['HanThanhToan']??'—')?></td><td><?= $r['TrangThaiThanhToan']==='DA_THANH_TOAN'?'Đã thanh toán':($r['TrangThaiDonHang']==='DA_HUY'||$expired?'Hết hạn / đã hủy':'Chưa thanh toán')?></td><td><a href="hoadon_in.php?mahd=<?= (int)$r['MaHD']?>">Hóa đơn</a> · <a href="thanhtoan_online.php?mahd=<?= (int)$r['MaHD']?>">Thanh toán</a></td></tr>
<?php endforeach; if(!$rows):?><tr><td colspan="6">Chưa có hóa đơn nào.</td></tr><?php endif; ?></tbody></table></div></section>
<?php kg_footer(); ?>
