<?php require __DIR__.'/auth.php'; $u=current_actor(); ?>
<!doctype html><html lang="vi"><meta charset="utf-8"><link rel="stylesheet" href="style.css"><main><section class="panel"><h1>Quản lý workshop</h1><p>Vai trò: <?=h($u['VaiTro'])?></p>
<?php if($u['VaiTro']==='KHACH_HANG'): ?>
<p><a href="capnhathoso.php">Cập nhật hồ sơ</a> · <a href="workshop.php">Đặt lịch</a> · <a href="lichcuatoi.php">Lịch của tôi</a> · <a href="huylich.php">Hủy lịch</a> · <a href="laphoadon.php">Lập hóa đơn từ lượt đặt</a> · <a href="kygui.php">Ký gửi</a> · <a href="hoadoncuatoi.php">Hóa đơn của tôi</a> · <a href="danhgia.php">Đánh giá</a> · <a href="chat.php">Tư vấn</a></p>
<?php else: ?>
<p><a href="checkin.php">Check-in</a> · <a href="capnhatsanpham.php">Trạng thái sản phẩm</a> · <a href="duyetkygui.php">Duyệt ký gửi</a> · <a href="thanhtoan.php">Xác nhận tiền đã thu</a> · <a href="quanly_nghiepvu.php">Hóa đơn &amp; thanh toán</a> · <a href="baocao.php">Báo cáo</a> · <a href="hotro_nv.php">Hỗ trợ chat</a></p>
<?php endif; ?>
<form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?=h(token())?>"><button>Đăng xuất</button></form></section></main></html>
