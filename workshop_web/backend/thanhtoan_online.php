<?php
// KHACH chi gui THONG BAO chuyen khoan. Khong duoc tu ghi nhan DA_THANH_TOAN.
require_once __DIR__.'/auth.php';
require_once __DIR__.'/kygui-layout.php';
$u=require_role('KHACH_HANG');
$maHD=filter_input(INPUT_GET,'mahd',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if (!$maHD) {http_response_code(400);exit('Mã hóa đơn không hợp lệ');}
$s=$pdo->prepare("SELECT h.MaHD,h.MaKH,h.SoTienPhaiTra,h.HanThanhToan,h.TrangThaiThanhToan,h.TrangThaiDonHang,(h.HanThanhToan>NOW()) AS ConHan,
  CASE WHEN EXISTS(SELECT 1 FROM ct_hoadon ct WHERE ct.MaHD=h.MaHD AND ct.MaKyGui IS NOT NULL) THEN 'KY_GUI' ELSE 'WORKSHOP' END Loai
 FROM hoadon h WHERE h.MaHD=? AND h.MaKH=?");
$s->execute([$maHD,(int)$u['MaKH']]);$hd=$s->fetch();
if(!$hd){http_response_code(404);exit('Không tìm thấy hóa đơn của bạn.');}
$st=$pdo->prepare('SELECT * FROM yeucau_chuyenkhoan WHERE MaHD=?');$st->execute([$maHD]);$req=$st->fetch();
$configFile=__DIR__.'/payment-settings.php';
$bank=is_file($configFile)?require $configFile:[];
$bankReady=isset($bank['bank_name'],$bank['account_number'],$bank['account_name'])
 && $bank['bank_name']!=='TEN NGAN HANG CUA CUA HANG';
// VietQR Quick Link: ma ngan hang BIN 6 chu so, SO tai khoan va ten chu tai khoan.
// Khong su dung gia tri tu query string: so tien va ma hoa don lay tu DB cua khach da dang nhap.
$qrUrl = null;
$bankBin = (string)($bank['bank_bin'] ?? '');
$accountNumber = (string)($bank['account_number'] ?? '');
$amount = (float)$hd['SoTienPhaiTra'];
if ($bankReady && preg_match('/^\d{6}$/D', $bankBin)
    && preg_match('/^\d{5,25}$/D', $accountNumber)
    && $amount > 0 && $amount == floor($amount)) {
    $qrUrl = 'https://img.vietqr.io/image/' . rawurlencode($bankBin)
        . '-' . rawurlencode($accountNumber) . '-compact2.png?' . http_build_query([
            'amount' => (string)(int)$amount,
            'addInfo' => 'ATELIER HD' . (int)$maHD,
            'accountName' => (string)$bank['account_name'],
        ], '', '&', PHP_QUERY_RFC3986);
}
$expired=$hd['HanThanhToan'] && !(int)$hd['ConHan'];
$payable=$hd['TrangThaiThanhToan']==='CHUA_THANH_TOAN' && $hd['TrangThaiDonHang']!=='DA_HUY' && !$expired;
kg_header('Thanh toán chuyển khoản – hóa đơn HD'.$maHD,$u);
?>
<section class="panel">
<h2>Hóa đơn HD<?= (int)$maHD ?></h2><p>Loại đơn: <?=h($hd['Loai']==='KY_GUI'?'Mua sản phẩm ký gửi':'Đặt workshop')?></p>
<p>Số tiền: <strong><?=kg_vnd($hd['SoTienPhaiTra'])?></strong></p>
<p>Hạn chuyển khoản: <strong><?=h($hd['HanThanhToan']??'Chưa thiết lập')?></strong></p>
<?php if($hd['TrangThaiThanhToan']==='DA_THANH_TOAN'): ?>
<p class="badge good">Đã thanh toán – nhân viên đã xác nhận tiền</p>
<?php elseif(!$payable): ?>
<?php if($expired): ?>
<p class="badge warn">Thanh toán quá hạn (hạn giữ chỗ 15 phút đã kết thúc lúc <?= h($hd['HanThanhToan']) ?>)</p>
<p class="muted">Đơn hàng đã quá hạn thanh toán nên số chỗ / sản phẩm đã được mở lại cho khách hàng khác. Vui lòng không chuyển khoản cho hóa đơn này; nếu bạn muốn tiếp tục, hãy tạo đơn mới.</p>
<?php else: ?>
<p class="badge warn">Đơn hàng đã bị hủy. Không chuyển khoản đơn này; nếu đã chuyển, liên hệ nhân viên đối soát/hoàn tiền.</p>
<?php endif; ?>
<div class="inline" style="margin-top:12px">
  <a class="btn" href="<?= $hd['Loai']==='KY_GUI' ? 'cuahang.php' : 'workshop.php' ?>"><?= $hd['Loai']==='KY_GUI' ? 'Quay lại cửa hàng sản phẩm' : 'Chọn lại lịch workshop' ?></a>
  <a class="btn secondary" href="hoadoncuatoi.php">Xem hóa đơn của tôi</a>
</div>
<?php else: ?>
<p class="badge warn">Chưa thanh toán. Chỉ được xác nhận sau khi nhân viên đối soát giao dịch thực nhận.</p>
<?php if($bankReady): ?>
<div class="panel" style="background:#fff8fa">
<p>Ngân hàng: <b><?=h($bank['bank_name'])?></b></p>
<p>Số tài khoản: <b><?=h($bank['account_number'])?></b></p>
<p>Chủ tài khoản: <b><?=h($bank['account_name'])?></b></p>
<p>Nội dung chuyển khoản: <b>ATELIER HD<?= (int)$maHD ?></b></p>
<p>Chuyển đúng <b><?=kg_vnd($hd['SoTienPhaiTra'])?></b>, trước hạn trên.</p>
<?php if ($qrUrl): ?>
<div style="text-align:center;margin:22px auto;max-width:390px">
  <h3>Quét mã VietQR để chuyển khoản</h3>
  <img src="<?=h($qrUrl)?>" alt="Mã VietQR thanh toán hóa đơn HD<?= (int)$maHD ?>"
       width="320" height="390" loading="lazy"
       style="width:100%;height:auto;max-width:320px;background:white;border:1px solid #eadfe5;border-radius:16px;padding:8px">
  <p class="muted"><small>Kiểm tra đúng người nhận, số tiền và nội dung trên ứng dụng ngân hàng trước khi xác nhận.</small></p>
  <p><a class="btn secondary" href="<?=h($qrUrl)?>" target="_blank" rel="noopener noreferrer">Mở / lưu ảnh QR</a></p>
</div>
<?php else: ?>
<p class="badge warn">Chưa thể hiển thị QR. Hãy bổ sung <code>bank_bin</code> (mã BIN 6 số) và số tài khoản hợp lệ trong <code>payment-settings.php</code>. Vẫn có thể xem thông tin chuyển khoản ở trên.</p>
<?php endif; ?>
</div>
<?php if($req): ?>
<p>Đã gửi mã giao dịch: <strong><?=h($req['MaThamChieu'])?></strong>. Trạng thái: <strong><?=h($req['TrangThai'])?></strong>.</p>
<?php else: ?>
<form action="gui_chuyenkhoan.php" method="post">
<input type="hidden" name="csrf" value="<?=h(token())?>">
<input type="hidden" name="mahd" value="<?= (int)$maHD ?>">
<label>Mã giao dịch ngân hàng / mã tham chiếu <input name="mathamchieu" maxlength="100" required></label>
<label>Ghi chú (không bắt buộc) <input name="noidung" maxlength="255" placeholder="Tên người chuyển, ngân hàng gửi..."></label>
<button type="submit">Tôi đã chuyển khoản – gửi thông tin đối soát</button>
</form>
<?php endif; ?>
<?php else: ?>
<p class="badge warn">Chưa cấu hình tài khoản ngân hàng. Quản trị viên cần tạo <code>payment-settings.php</code> từ file mẫu trước khi mở chức năng này.</p>
<?php endif; ?>
<?php endif; ?>
</section><div class="inline"><a class="btn secondary" href="lichcuatoi.php">Giỏ hàng / Lịch đã đặt</a><a class="btn secondary" href="hoadoncuatoi.php">Hóa đơn của tôi</a><a class="btn secondary" href="donhangcuatoi.php">Đơn mua hàng</a></div>
<?php kg_footer(); ?>
