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

$st=$pdo->prepare('SELECT * FROM yeucau_chuyenkhoan WHERE MaHD=? ORDER BY MaYeuCau DESC LIMIT 1');
$st->execute([$maHD]);$req=$st->fetch();

$configFile=__DIR__.'/payment-settings.php';
$bank=is_file($configFile)?require $configFile:[];
$bankReady=isset($bank['bank_name'],$bank['account_number'],$bank['account_name'])
 && $bank['bank_name']!=='TEN NGAN HANG CUA CUA HANG';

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
$isRejected = $req && ($req['TrangThai'] ?? '') === 'TU_CHOI';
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
.pay-product-box { display: flex; flex-direction: column; gap: 16px; }
.pay-product-card {
    background: #fff; border: 1px solid #eadfe5; border-radius: 18px;
    padding: 18px; text-align: center; box-shadow: 0 4px 16px rgba(138, 21, 56, 0.04);
}
.pay-product-card img {
    width: 100%; max-width: 280px; height: 280px; object-fit: cover;
    border-radius: 12px; background: #f5e9ed; display: block; margin: 0 auto 14px;
}
.pay-product-placeholder {
    width: 100%; max-width: 280px; height: 280px; border-radius: 12px;
    background: #f5e9ed; display: grid; place-items: center; font-size: 56px; margin: 0 auto 14px;
}
.pay-product-name { font-weight: 700; font-size: 16px; color: #27212a; margin-bottom: 6px; line-height: 1.45; }
.pay-product-meta { font-size: 14px; color: #4b4350; }
.pay-bank-box { background: #fff8fa; border: 1px solid #eadfe5; border-radius: 18px; padding: 22px; }
.pay-bank-info p { margin: 0 0 8px; }
.pay-qr-wrap { text-align: center; margin-top: 20px; padding-top: 18px; border-top: 1px dashed #e2cdd7; }
.pay-qr-wrap h3 { margin: 0 0 12px; }

/* Modal Thanh toán thất bại */
.pay-fail-backdrop {
    position: fixed; inset: 0; background: rgba(28, 16, 22, 0.6);
    display: none; align-items: center; justify-content: center;
    padding: 16px; z-index: 9999;
}
.pay-fail-backdrop.open { display: flex; }
.pay-fail-modal {
    position: relative;
    background: #fff; width: 100%; max-width: 440px; border-radius: 22px;
    border: 1px solid #eadfe5; box-shadow: 0 20px 56px rgba(0,0,0,.22);
    padding: 28px 24px 24px; text-align: center;
    animation: payFailIn .18s ease-out;
}
.pay-fail-close {
    position: absolute;
    top: 12px;
    right: 14px;
    border: 0;
    background: transparent;
    color: #888;
    font-size: 24px;
    line-height: 1;
    cursor: pointer;
    padding: 4px 8px;
    border-radius: 50%;
}
.pay-fail-close:hover {
    background: #f3ecef;
    color: #8a1538;
}
@keyframes payFailIn {
    from { opacity: 0; transform: scale(.96) translateY(8px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}
.pay-fail-icon {
    width: 60px; height: 60px; border-radius: 50%; margin: 0 auto 14px;
    background: #fdecec; color: #b3261e; display: grid; place-items: center;
    font-size: 28px; font-weight: 700;
}
.pay-fail-modal h3 { margin: 0 0 8px; font-size: 22px; color: #b3261e; }
.pay-fail-modal p { margin: 0 0 22px; font-size: 14.5px; line-height: 1.55; color: #4b4350; }
.pay-fail-actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
.pay-fail-actions a {
    padding: 10px 18px; border-radius: 999px; font-weight: 600;
    font-size: 14px; text-decoration: none; display: inline-block;
}
.btn-home { background: #f3ecef; color: #4b4350; }
.btn-home:hover { background: #e8dce0; }
.btn-staff { background: #8a1538; color: #fff; }
.btn-staff:hover { opacity: .92; }

@media (max-width: 820px) {
    .pay-layout { grid-template-columns: 1fr; }
}
</style>

<section class="panel">
<h2>Hóa đơn HD<?= (int)$maHD ?></h2>
<p>Loại đơn: <?=h($hd['Loai']==='KY_GUI'?'Mua sản phẩm ký gửi':'Đặt workshop')?></p>
<p>Số tiền: <strong><?=kg_vnd($hd['SoTienPhaiTra'])?></strong></p>
<p>Hạn chuyển khoản: <strong><?=h($hd['HanThanhToan']??'Chưa thiết lập')?></strong></p>
<?php if($hd['TrangThaiThanhToan']==='DA_THANH_TOAN'): ?>
<p class="badge good">Đã thanh toán – nhân viên đã xác nhận tiền</p>
<p style="margin-top:14px;"><a class="btn" href="hoadon_pdf.php?mahd=<?= (int)$maHD ?>">Xem &amp; tải hóa đơn PDF</a></p>
<?php elseif(!$payable): ?>
<p class="badge warn">Đơn đã hết hạn hoặc bị hủy. Không chuyển khoản đơn này; nếu đã chuyển, liên hệ nhân viên đối soát/hoàn tiền.</p>
<?php else: ?>
<p class="badge warn">Chưa thanh toán. Chỉ được xác nhận sau khi nhân viên đối soát giao dịch thực nhận.</p>
<?php if($bankReady): ?>

<div class="pay-layout">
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
</section>
<p><a class="btn secondary" href="hoadoncuatoi.php">Xem các hóa đơn của tôi</a></p>

<!-- Modal Thanh toán thất bại -->
<div class="pay-fail-backdrop<?= $isRejected ? ' open' : '' ?>" id="payFailModal" aria-hidden="<?= $isRejected ? 'false' : 'true' ?>">
  <div class="pay-fail-modal" role="dialog" aria-modal="true" aria-labelledby="payFailTitle">
    <button type="button" class="pay-fail-close" id="closePayFailModal" aria-label="Đóng">&times;</button>
    <div class="pay-fail-icon">✕</div>
    <h3 id="payFailTitle">Thanh toán thất bại</h3>
    <p>Nhân viên chưa xác nhận được giao dịch cho hóa đơn <strong>HD<?= (int)$maHD ?></strong>. Bạn có thể quay về trang chủ hoặc liên hệ nhân viên để được hỗ trợ kiểm tra trực tiếp.</p>
    <div class="pay-fail-actions">
      <a class="btn-home" href="../index.php">Quay về trang chủ</a>
      <a class="btn-staff" href="../index.php?open_chat=staff&amp;mahd=<?= (int)$maHD ?>">Liên hệ nhân viên</a>
    </div>
  </div>
</div>

<?php if ($hd['TrangThaiThanhToan'] !== 'DA_THANH_TOAN'): ?>
<script>
(function () {
  const maHD = <?= (int)$maHD ?>;
  const failModal = document.getElementById('payFailModal');
  const closeFailBtn = document.getElementById('closePayFailModal');
  let stopped = <?= $isRejected ? 'true' : 'false' ?>;

  function closeFailModal() {
    if (!failModal) return;
    failModal.classList.remove('open');
    failModal.setAttribute('aria-hidden', 'true');
  }

  closeFailBtn?.addEventListener('click', closeFailModal);
  failModal?.addEventListener('click', function (e) {
    if (e.target === failModal) closeFailModal();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && failModal?.classList.contains('open')) closeFailModal();
  });

  async function checkStatus() {
    if (stopped) return;
    try {
      const res = await fetch('kiemtra_trangthai_hd.php?mahd=' + maHD, {
        cache: 'no-store',
        credentials: 'same-origin'
      });
      const data = await res.json();
      if (!data.ok) return;

      if (data.payment_status === 'DA_THANH_TOAN') {
        stopped = true;
        window.location.href = 'hoadon_pdf.php?mahd=' + maHD;
        return;
      }

      if (data.request_status === 'TU_CHOI') {
        stopped = true;
        if (failModal) {
          failModal.classList.add('open');
          failModal.setAttribute('aria-hidden', 'false');
        }
        const statusText = document.querySelector('p strong:last-of-type');
        if (statusText && statusText.textContent.trim() === 'CHO_DOI_SOAT') {
          statusText.textContent = 'TU_CHOI';
        }
      }
    } catch (e) {}
  }

  if (!stopped) {
    setInterval(checkStatus, 2500);
  }
})();
</script>
<?php endif; ?>

<?php kg_footer(); ?>
