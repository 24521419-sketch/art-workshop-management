<?php
require_once __DIR__.'/auth.php';require_once __DIR__.'/kygui-layout.php';$viewer=require_role('KHACH_HANG');
$maHD=filter_input(INPUT_GET,'mahd',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$maHD){http_response_code(404);exit('Không tìm thấy đơn hàng');}
$st=$pdo->prepare('SELECT MaHD,SoTienPhaiTra,HanThanhToan,TrangThaiThanhToan FROM hoadon WHERE MaHD=? AND MaKH=?');$st->execute([$maHD,$viewer['MaKH']]);$invoice=$st->fetch();
if(!$invoice){http_response_code(404);exit('Không tìm thấy đơn hàng');}
kg_header('Đã tạo đơn đặt mua',$viewer); ?>
<section class="panel"><p class="badge warn">Chưa xác nhận thanh toán</p><h2>Đã giữ sản phẩm cho bạn</h2><p>Mã hóa đơn <b>HD<?= (int)$invoice['MaHD'] ?></b> · Tổng tiền <b><?=kg_vnd($invoice['SoTienPhaiTra'])?></b></p><p>Hạn giữ hàng: <b><?=h($invoice['HanThanhToan'])?></b> (15 phút tính từ lúc đặt). Sau thời hạn này, hàng có thể được khách khác đặt lại.</p>
<p><strong>Lưu ý:</strong> Đây chưa phải thanh toán online. Nhân viên phải xác minh tiền thực tế và ghi nhận bằng chức năng <b>Thanh toán ký gửi</b> trước khi hàng được đánh dấu đã bán.</p>
<div class="inline"><a class="btn" href="thanhtoan_online.php?mahd=<?= (int)$invoice['MaHD'] ?>">Hướng dẫn chuyển khoản / báo đã chuyển</a><a class="btn" href="hoadon_in.php?mahd=<?= (int)$invoice['MaHD'] ?>">Xem hóa đơn</a><a class="btn secondary" href="cuahang.php">Quay lại cửa hàng</a></div></section>
<?php kg_footer(); ?>
