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

// Lấy danh sách sản phẩm ký gửi trong hóa đơn (kèm hình ảnh)
$stmtItems = $pdo->prepare("
    SELECT ct.TenHang, ct.SoLuong, ct.DonGia, s.HinhAnh
    FROM ct_hoadon ct
    LEFT JOIN kygui k ON k.MaKyGui = ct.MaKyGui
    LEFT JOIN sanpham_khach s ON s.MaSPK = k.MaSPK
    WHERE ct.MaHD = ? AND ct.MaKyGui IS NOT NULL
");
$stmtItems->execute([$maHD]);
$items = $stmtItems->fetchAll();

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

<style>
.pay-layout {
    display: grid;
    grid-template-columns: 360px 1fr;
    gap: 24px;
    align-items: start;
    margin-top: 20px;
}
.pay-product-box {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.pay-product-card {
    background: #fff;
    border: 1px solid #eadfe5;
    border-radius: 18px;
    padding: 18px;
    text-align: center;
    box-shadow: 0 4px 16px rgba(138, 21, 56, 0.04);
}
.pay-product-card img {
    width: 100%;
    max-width: 280px;
    height: 280px;
    object-fit: cover;
    border-radius: 12px;
    background: #f5e9ed;
    display: block;
    margin: 0 auto 14px;
}
.pay-product-placeholder {
    width: 100%;
    max-width: 280px;
    height: 280px;
    border-radius: 12px;
    background: #f5e9ed;
    display: grid;
    place-items: center;
    font-size: 56px;
    margin: 0 auto 14px;
}
.pay-product-name {
    font-weight: 700;
    font-size: 16px;
    color: #27212a;
    margin-bottom: 6px;
    line-height: 1.45;
}
.pay-product-meta {
    font-size: 14px;
    color: #4b4350;
}
.pay-bank-box {
    background: #fff8fa;
    border: 1px solid #eadfe5;
    border-radius: 18px;
    padding: 22px;
}
.pay-bank-info p {
    margin: 0 0 8px;
}
.pay-qr-wrap {
    text-align: center;
    margin-top: 20px;
    padding-top: 18px;
    border-top: 1px dashed #e2cdd7;
}
.pay-qr-wrap h3 {
    margin: 0 0 12px;
}
@media (max-width: 820px) {
    .pay-layout {
        grid-template-columns: 1fr;
    }
}
</style>

<section class="panel">
<h2>Hóa đơn HD<?= (int)$maHD ?></h2>
<p>Loại đơn: <?=h($hd['Loai']==='KY_GUI'?'Mua sản phẩm ký gửi':'Đặt workshop')?></p>
<p>Số tiền: <strong><?=kg_vnd($hd['SoTienPhaiTra'])?></strong></p>
<p>Hạn chuyển khoản: <strong><?=h($hd['HanThanhToan']??'Chưa thiết lập')?></strong></p>
<?php if($hd['TrangThaiThanhToan']==='DA_THANH_TOAN'): ?>
<p class="badge good">Đã thanh toán – nhân viên đã xác nhận tiền</p>
<?php elseif(!$payable): ?>
<p class="badge warn">Đơn đã hết hạn hoặc bị hủy. Không chuyển khoản đơn này; nếu đã chuyển, liên hệ nhân viên đối soát/hoàn tiền.</p>
<?php else: ?>
<p class="badge warn">Chưa thanh toán. Chỉ được xác nhận sau khi nhân viên đối soát giao dịch thực nhận.</p>
<?php if($bankReady): ?>

<div class="pay-layout">
  <!-- Khung riêng bên trái: Hình ảnh & tên sản phẩm -->
  <div class="pay-product-box">
    <?php if (!empty($items)): ?>
      <?php foreach ($items as $it): ?>
        <div class="pay-product-card">
          <?php if (!empty($it['HinhAnh'])): ?>
            <img src="<?= h($it['HinhAnh']) ?>" alt="<?= h($it['TenHang']) ?>" onerror="this.style.display='none'">
          <?php else: ?>
            <div class="pay-product-placeholder">🎨</div>
          <?php endif; ?>
          <div class="pay-product-name"><?= h($it['TenHang']) ?></div>
          <div class="pay-product-meta">Số lượng: <?= (int)$it['SoLuong'] ?> · <strong style="color:#8a1538;"><?= kg_vnd($it['DonGia']) ?></strong></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Khung riêng bên phải: Thông tin chuyển khoản đi kèm mã VietQR -->
  <div class="pay-bank-box">
    <div class="pay-bank-info">
      <p>Ngân hàng: <b><?=h($bank['bank_name'])?></b></p>
      <p>Số tài khoản: <b><?=h($bank['account_number'])?></b></p>
      <p>Chủ tài khoản: <b><?=h($bank['account_name'])?></b></p>
      <p>Nội dung chuyển khoản: <b>ATELIER HD<?= (int)$maHD ?></b></p>
      <p>Chuyển đúng <b><?=kg_vnd($hd['SoTienPhaiTra'])?></b>, trước hạn trên.</p>
    </div>

    <div class="pay-qr-wrap">
      <?php if ($qrUrl): ?>
        <h3>Quét mã VietQR để chuyển khoản</h3>
        <img src="<?=h($qrUrl)?>" alt="Mã VietQR thanh toán hóa đơn HD<?= (int)$maHD ?>"
             width="320" height="390" loading="lazy"
             style="width:100%;height:auto;max-width:290px;background:white;border:1px solid #eadfe5;border-radius:16px;padding:8px">
        <p class="muted"><small>Kiểm tra đúng người nhận, số tiền và nội dung trên ứng dụng ngân hàng trước khi xác nhận.</small></p>
        <p><a class="btn secondary" href="<?=h($qrUrl)?>" target="_blank" rel="noopener noreferrer">Mở / lưu ảnh QR</a></p>
      <?php else: ?>
        <p class="badge warn">Chưa thể hiển thị QR. Hãy bổ sung <code>bank_bin</code> (mã BIN 6 số) và số tài khoản hợp lệ trong <code>payment-settings.php</code>. Vẫn có thể xem thông tin chuyển khoản ở trên.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if($req): ?>
<p style="margin-top:16px;">Đã gửi mã giao dịch: <strong><?=h($req['MaThamChieu'])?></strong>. Trạng thái: <strong><?=h($req['TrangThai'])?></strong>.</p>
<?php else: ?>
<form action="gui_chuyenkhoan.php" method="post" style="margin-top:16px;">
  <input type="hidden" name="csrf" value="<?=h(token())?>">
  <input type="hidden" name="mahd" value="<?= (int)$maHD ?>">
  <input type="hidden" name="mathamchieu" value="ATELIER HD<?= (int)$maHD ?>">
  <input type="hidden" name="noidung" value="Khách báo đã chuyển khoản qua QR">
  <button type="submit">Tôi đã chuyển khoản – báo cho nhân viên</button>
</form>
<?php endif; ?>
<?php else: ?>
<p class="badge warn">Chưa cấu hình tài khoản ngân hàng. Quản trị viên cần tạo <code>payment-settings.php</code> từ file mẫu trước khi mở chức năng này.</p>
<?php endif; ?>
<?php endif; ?>
</section><p><a class="btn secondary" href="donhangcuatoi.php">Xem các đơn hàng của tôi</a></p>
<?php kg_footer(); ?>
