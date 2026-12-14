<?php
// Trang thanh toan QR: hien thi san pham + tong tien + ma QR VietQR, tu dong hoi he thong xem da doi soat khop chua.
// Tien chi duoc ghi nhan boi pg_receive_transaction() (cong gia lap / webhook), KHONG phai do khach bam nut.
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/kygui-layout.php';
require_once __DIR__ . '/payment_gateway.php';

$u = require_role('KHACH_HANG');
$maHD = filter_input(INPUT_GET, 'mahd', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$maHD) { http_response_code(400); exit('Mã hóa đơn không hợp lệ'); }
$hd = pg_invoice($pdo, $maHD);
if (!$hd || (int)$hd['MaKH'] !== (int)$u['MaKH']) { http_response_code(404); exit('Không tìm thấy hóa đơn của bạn.'); }

if ($hd['TrangThai'] === 'PAID') { header('Location: hoadon_in.php?mahd=' . $maHD . '&paid=1', true, 303); exit; }

$bank = pg_settings();
$amount = (int)$hd['SoTienPhaiTra'];
$content = pg_transfer_content($maHD);
$payload = (pg_bank_ready() && $amount > 0)
    ? pg_vietqr_payload((string)$bank['bank_bin'], (string)$bank['account_number'], $amount, $content) : '';
$conLai = $hd['ConLaiGiay'] === null ? null : (int)$hd['ConLaiGiay'];
$tenHang = $hd['TenHang'] ?: 'Đơn hàng HD' . $maHD;

kg_header('Thanh toán đơn hàng HD' . $maHD, $u);
?>
<style>
.pay-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.1fr);gap:24px;align-items:start}
.pay-prod img,.pay-prod .ph{width:100%;max-height:300px;object-fit:cover;border-radius:16px;display:block;background:#f5e9ed}
.pay-prod .ph{height:220px;display:grid;place-items:center;font-size:64px}
.pay-total{font-size:32px;font-weight:700;color:var(--wine);margin:6px 0}
.pay-kv{display:grid;grid-template-columns:150px 1fr;gap:6px 12px;margin:14px 0}.pay-kv dt{color:var(--muted)}.pay-kv dd{margin:0;font-weight:600;word-break:break-word}
.pay-qr{text-align:center}.pay-qr .qrbox{width:min(300px,100%);margin:10px auto;background:#fff;border:1px solid var(--line);border-radius:16px;padding:10px}
.pay-qr svg{width:100%;height:auto;display:block}
.pay-timer{font-size:22px;font-weight:700;font-variant-numeric:tabular-nums}
.pay-status{margin-top:14px;padding:12px 14px;border-radius:12px;background:#fff1d8;color:#7d4d00}
.pay-status.ok{background:#e6f4e9;color:#1e703a}.pay-status.err{background:#fde7e7;color:#a12020}
.pay-dot{display:inline-block;width:9px;height:9px;border-radius:50%;background:currentColor;margin-right:8px;animation:pd 1.2s infinite}
@keyframes pd{50%{opacity:.25}}
@media(max-width:800px){.pay-grid{grid-template-columns:1fr}}
</style>

<div class="pay-grid">
  <section class="panel pay-prod">
    <?php if (!empty($hd['HinhAnh'])): ?>
      <img src="<?= h($hd['HinhAnh']) ?>" alt="<?= h($tenHang) ?>" onerror="this.outerHTML='<div class=&quot;ph&quot;>🎨</div>'">
    <?php else: ?><div class="ph">🎨</div><?php endif; ?>
    <h2 style="margin-bottom:4px"><?= h($tenHang) ?></h2>
    <p class="muted" style="margin:0">Mã hóa đơn HD<?= (int)$maHD ?></p>
    <p class="muted" style="margin:14px 0 0">Tổng số tiền phải trả</p>
    <div class="pay-total"><?= kg_vnd($amount) ?></div>
    <p class="muted"><small>Sản phẩm ký gửi là hàng độc bản (số lượng 1) và đang được giữ cho bạn trong thời gian đếm ngược.</small></p>
  </section>

  <section class="panel pay-qr" id="payPanel">
  <?php if ($hd['TrangThai'] === 'CANCELLED' || $hd['TrangThai'] === 'EXPIRED'): ?>
    <p class="badge warn">Đơn đã hết hạn hoặc bị hủy</p>
    <p>Sản phẩm không còn được giữ cho bạn. Nếu bạn đã lỡ chuyển khoản, hãy liên hệ nhân viên để được hoàn tiền.</p>
    <a class="btn" href="cuahang.php">Quay lại cửa hàng</a>
  <?php elseif ($payload === ''): ?>
    <p class="badge warn">Chưa cấu hình tài khoản nhận tiền</p>
    <p>Cần tạo <code>payment-settings.php</code> (xem <code>payment-settings.example.php</code>) với <code>bank_bin</code> và <code>account_number</code> hợp lệ.</p>
  <?php else: ?>
    <h2 style="margin-top:0">Quét mã QR để thanh toán</h2>
    <div class="muted">Thời gian giữ hàng còn lại</div>
    <div class="pay-timer" id="timer"><?= $conLai === null ? '—' : sprintf('%02d:%02d', intdiv($conLai, 60), $conLai % 60) ?></div>
    <div class="qrbox" id="qr" data-payload="<?= h($payload) ?>" aria-label="Mã QR thanh toán"></div>
    <dl class="pay-kv" style="text-align:left">
      <dt>Ngân hàng</dt><dd><?= h($bank['bank_name'] ?: 'BIN ' . $bank['bank_bin']) ?></dd>
      <dt>Số tài khoản</dt><dd><?= h($bank['account_number']) ?></dd>
      <dt>Chủ tài khoản</dt><dd><?= h($bank['account_name']) ?></dd>
      <dt>Số tiền</dt><dd><?= kg_vnd($amount) ?></dd>
      <dt>Nội dung CK</dt><dd><?= h($content) ?></dd>
    </dl>
    <p class="muted"><small>Chuyển <b>đúng số tiền</b> và <b>đúng nội dung</b>. Hệ thống tự đối soát với hóa đơn, không cần bấm xác nhận.</small></p>
    <div class="pay-status" id="status"><span class="pay-dot"></span>Đang chờ thanh toán…</div>
    <?php if (!empty($bank['sim_enabled'])): ?>
      <p style="margin-top:16px"><a class="btn secondary" href="cong_gia_lap.php?mahd=<?= (int)$maHD ?>" target="_blank" rel="noopener">🏦 Mở cổng giả lập ngân hàng (chỉ để demo)</a></p>
    <?php endif; ?>
    <p><a href="hoadon_in.php?mahd=<?= (int)$maHD ?>">Xem hóa đơn tạm</a> · <a href="cuahang.php">Quay lại cửa hàng</a></p>
  <?php endif; ?>
  </section>
</div>

<?php if ($payload !== ''): ?>
<script src="../assets/js/vendor/qrcode.js"></script>
<script>
(function () {
  var MAHD = <?= (int)$maHD ?>;
  var remaining = <?= $conLai === null ? 'null' : (int)$conLai ?>;
  var done = false;
  var box = document.getElementById('qr');
  var statusEl = document.getElementById('status');
  var timerEl = document.getElementById('timer');
  var vnd = function (n) { return Number(n).toLocaleString('vi-VN') + ' ₫'; };

  try {
    var qr = qrcode(0, 'M');
    qr.addData(box.dataset.payload);
    qr.make();
    box.innerHTML = qr.createSvgTag({ cellSize: 6, margin: 2, scalable: true });
  } catch (e) { box.textContent = 'Không tạo được mã QR'; }

  function setStatus(cls, html) { statusEl.className = 'pay-status ' + cls; statusEl.innerHTML = html; }
  function stop(cls, html) { done = true; setStatus(cls, html); }

  setInterval(function () {
    if (done || remaining === null) return;
    remaining = Math.max(0, remaining - 1);
    timerEl.textContent = String(Math.floor(remaining / 60)).padStart(2, '0') + ':' + String(remaining % 60).padStart(2, '0');
    if (remaining === 0) poll();
  }, 1000);

  async function poll() {
    if (done) return;
    try {
      var r = await fetch('thanhtoan_trangthai.php?mahd=' + MAHD, { cache: 'no-store', credentials: 'same-origin' });
      var d = await r.json();
      if (d.status === 'PAID') {
        stop('ok', '✅ Đã nhận đúng <b>' + vnd(d.amount) + '</b>. Đang mở hóa đơn…');
        setTimeout(function () { location.href = 'hoadon_in.php?mahd=' + MAHD + '&paid=1'; }, 1200);
      } else if (d.status === 'EXPIRED' || d.status === 'CANCELLED') {
        stop('err', 'Đơn đã hết hạn nên sản phẩm không còn được giữ. <a href="cuahang.php">Quay lại cửa hàng</a>');
      } else {
        if (d.con_lai !== null && d.con_lai !== undefined) remaining = d.con_lai;
        if (d.mismatch) {
          setStatus('err', '⚠️ Hệ thống nhận được giao dịch <b>' + vnd(d.mismatch.so_tien) + '</b> nhưng <b>không khớp</b> với số tiền phải trả (<b>' + vnd(d.amount) + '</b>). Vui lòng liên hệ cửa hàng để được hoàn tiền hoặc chuyển lại đúng số tiền.');
        } else {
          setStatus('', '<span class="pay-dot"></span>Đang chờ thanh toán… hệ thống tự kiểm tra mỗi 2 giây');
        }
      }
    } catch (e) { /* mat mang tam thoi: thu lai o lan sau */ }
  }
  setInterval(poll, 2000);
  poll();
})();
</script>
<?php endif; ?>
<?php kg_footer(); ?>
