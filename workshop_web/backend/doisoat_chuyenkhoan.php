<?php
require_once __DIR__.'/auth.php';require_once __DIR__.'/kygui-layout.php';$u=require_role('NHAN_VIEN');
$q=$pdo->query("SELECT yc.*,h.SoTienPhaiTra,h.HanThanhToan,h.TrangThaiDonHang,h.TrangThaiThanhToan,(h.HanThanhToan>NOW()) AS ConHan,tk.HoTen,
CASE WHEN EXISTS(SELECT 1 FROM ct_hoadon ct WHERE ct.MaHD=h.MaHD AND ct.MaKyGui IS NOT NULL) THEN 'KY_GUI' ELSE 'WORKSHOP' END AS Loai
FROM yeucau_chuyenkhoan yc JOIN hoadon h ON h.MaHD=yc.MaHD
JOIN khachhang kh ON kh.MaKH=yc.MaKH JOIN taikhoan tk ON tk.MaTK=kh.MaTK
ORDER BY FIELD(yc.TrangThai,'CHO_DOI_SOAT','TU_CHOI','DA_XAC_NHAN'),yc.MaYeuCau DESC LIMIT 100");$rows=$q->fetchAll();
kg_header('Nhân viên · Đối soát chuyển khoản',$u); ?>
<p class="muted"><b>Chỉ bấm Xác nhận</b> khi đã đối chiếu giao dịch THỰC NHẬN trên tài khoản ngân hàng cửa hàng: số tiền, mã giao dịch, nội dung và thời điểm. Không dựa vào việc khách bấm nút đã chuyển.</p>
<?php if(isset($_GET['ok'])):?><section class="panel"><span class="badge good">Đã ghi nhận giao dịch sau đối soát.</span></section><?php endif; ?>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Hóa đơn/Khách</th><th>Loại</th><th>Số tiền</th><th>Mã tham chiếu khách báo</th><th>Hạn</th><th>Trạng thái</th><th>Đối soát</th></tr></thead><tbody>
<?php foreach($rows as $r): $valid=$r['TrangThai']==='CHO_DOI_SOAT' && $r['TrangThaiThanhToan']==='CHUA_THANH_TOAN' && $r['TrangThaiDonHang']!=='DA_HUY' && $r['HanThanhToan'] && (int)$r['ConHan']===1; ?>
<tr><td>HD<?= (int)$r['MaHD']?><br><?=h($r['HoTen'])?></td><td><?=h($r['Loai'])?></td><td><?=kg_vnd($r['SoTienPhaiTra'])?></td><td><?=h($r['MaThamChieu'])?><br><small><?=h($r['NgayGui'])?></small></td><td><?=h($r['HanThanhToan'])?></td><td><?=h($r['TrangThai'])?> <br> <?=h($r['TrangThaiDonHang'])?></td><td>
<?php if($valid): ?><form action="xacnhan_chuyenkhoan.php" method="post"><input type="hidden" name="csrf" value="<?=h(token())?>"><input type="hidden" name="mayc" value="<?= (int)$r['MaYeuCau']?>"><label><input type="checkbox" name="dadoisoat" value="1" required> Đã đối soát tiền THỰC NHẬN và thời hạn</label><button type="submit" name="quyetdinh" value="xacnhan">Xác nhận tiền</button><button type="submit" name="quyetdinh" value="tuchoi" class="secondary" formnovalidate>Từ chối</button></form>
<?php else: ?>Không thể xác nhận (đã xử lý / quá hạn)<?php endif; ?>
</td></tr><?php endforeach; if(!$rows):?><tr><td colspan="7">Chưa có khách báo chuyển khoản.</td></tr><?php endif; ?></tbody></table></div></section><?php kg_footer(); ?>
