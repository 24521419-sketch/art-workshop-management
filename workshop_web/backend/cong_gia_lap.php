<?php
// CONG GIA LAP NGAN HANG (chi de demo do an tren localhost).
// Dong vai app ngan hang: "chuyen tien" => tao giao dich tien vao => he thong doi soat so tien voi hoa don.
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/kygui-layout.php';
require_once __DIR__ . '/payment_gateway.php';

$u = current_actor();
$cfg = pg_settings();
if (empty($cfg['sim_enabled'])) { http_response_code(403); exit('Cổng giả lập đang tắt (sim_enabled trong payment-settings.php).'); }
pg_ensure_tables($pdo);

$result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $soTien = (int)preg_replace('/\D/', '', (string)($_POST['sotien'] ?? '0'));
    $noiDung = trim((string)($_POST['noidung'] ?? ''));
    $maGD = 'SIM' . date('ymdHis') . strtoupper(bin2hex(random_bytes(3)));
    $result = pg_receive_transaction($pdo, $maGD, $soTien, $noiDung, 'GIA_LAP');
    $result['SoTien'] = $soTien;
}

$pre = filter_input(INPUT_GET, 'mahd', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$preHD = $pre ? pg_invoice($pdo, $pre) : null;

$pending = $pdo->query("SELECT h.MaHD,h.SoTienPhaiTra,h.HanThanhToan,tk.HoTen,
    (SELECT ct.TenHang FROM ct_hoadon ct WHERE ct.MaHD=h.MaHD ORDER BY ct.MaCTHD LIMIT 1) AS TenHang
  FROM hoadon h JOIN khachhang kh ON kh.MaKH=h.MaKH JOIN taikhoan tk ON tk.MaTK=kh.MaTK
  WHERE h.TrangThaiThanhToan='CHUA_THANH_TOAN' AND h.TrangThaiDonHang<>'DA_HUY' AND h.HanThanhToan>NOW()
  ORDER BY h.MaHD DESC LIMIT 20")->fetchAll();
$log = $pdo->query('SELECT * FROM giaodich_nganhang ORDER BY MaGDNH DESC LIMIT 15')->fetchAll();

$defHD = $preHD && $preHD['TrangThai'] === 'PENDING' ? (int)$preHD['MaHD'] : null;
$defAmount = $defHD ? (int)$preHD['SoTienPhaiTra'] : 0;
$defContent = $defHD ? pg_transfer_content($defHD) : '';

kg_header('Cổng giả lập ngân hàng (demo)', $u);
?>
<style>
.sim-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.2fr);gap:24px;align-items:start}
.sim-grid input{width:100%}.sim-res{padding:12px 14px;border-radius:12px;margin-bottom:14px}
.sim-res.ok{background:#e6f4e9;color:#1e703a}.sim-res.bad{background:#fde7e7;color:#a12020}
.sim-quick{display:flex;gap:8px;flex-wrap:wrap;margin:8px 0}.sim-quick button{padding:6px 12px;font-size:14px}
@media(max-width:800px){.sim-grid{grid-template-columns:1fr}}
</style>
<p class="muted">Trang này mô phỏng <b>ứng dụng ngân hàng</b> của khách và phía ngân hàng báo “tiền vào”. Hệ thống cửa hàng nhận giao dịch, <b>tự đối soát số tiền với hóa đơn</b>: khớp thì ghi nhận thanh toán, sai thì từ chối. Chỉ dùng khi demo.</p>

<?php if ($result): $ok = $result['KetQua'] === 'KHOP'; ?>
  <div class="sim-res <?= $ok ? 'ok' : 'bad' ?>">
    <b><?= $ok ? '✅ ' : '⚠️ ' ?><?= h(pg_ketqua_label($result['KetQua'])) ?></b>
    — giao dịch <?= kg_vnd($result['SoTien']) ?><?= $result['MaHD'] ? ' cho HD' . (int)$result['MaHD'] : '' ?>.
    <?= h($result['GhiChu']) ?>
  </div>
<?php endif; ?>

<div class="sim-grid">
  <section class="panel" style="margin-top:0">
    <h2 style="margin-top:0">🏦 Chuyển khoản</h2>
    <p class="muted" style="margin:0">Đến: <b><?= h($cfg['account_name']) ?></b> · <?= h($cfg['account_number']) ?> · <?= h($cfg['bank_name']) ?></p>
    <form method="post" id="simForm">
      <input type="hidden" name="csrf" value="<?= h(token()) ?>">
      <label for="sotien">Số tiền (VNĐ)</label>
      <input id="sotien" name="sotien" inputmode="numeric" value="<?= $defAmount ?: '' ?>" required>
      <div class="sim-quick">
        <button type="button" class="btn secondary" data-delta="0">Đúng số tiền</button>
        <button type="button" class="btn secondary" data-delta="-10000">Thiếu 10.000</button>
        <button type="button" class="btn secondary" data-delta="10000">Thừa 10.000</button>
      </div>
      <label for="noidung">Nội dung chuyển khoản</label>
      <input id="noidung" name="noidung" maxlength="255" value="<?= h($defContent) ?>" placeholder="ATELIER HD20" required>
      <p><button type="submit">Chuyển tiền</button></p>
    </form>
    <?php if ($pre && !$defHD): ?><p class="badge warn">HD<?= (int)$pre ?> không còn chờ thanh toán (đã trả / hết hạn / không tồn tại).</p><?php endif; ?>

    <h3>Hóa đơn đang chờ thanh toán</h3>
    <?php foreach ($pending as $p): ?>
      <div class="row">
        <b>HD<?= (int)$p['MaHD'] ?></b> · <?= h($p['TenHang'] ?: 'Đơn hàng') ?> · <?= h($p['HoTen']) ?><br>
        <span class="price"><?= kg_vnd($p['SoTienPhaiTra']) ?></span>
        <button type="button" class="btn secondary" style="padding:4px 10px;font-size:14px"
          data-fill="<?= (int)$p['SoTienPhaiTra'] ?>|<?= h(pg_transfer_content((int)$p['MaHD'])) ?>">Điền sẵn</button>
      </div>
    <?php endforeach; if (!$pending): ?><p class="muted">Không có hóa đơn nào đang chờ.</p><?php endif; ?>
  </section>

  <section class="panel" style="margin-top:0">
    <h2 style="margin-top:0">Nhật ký đối soát (giao dịch ngân hàng)</h2>
    <div class="table-wrap"><table>
      <thead><tr><th>Thời gian</th><th>Mã GD</th><th>Số tiền</th><th>Nội dung</th><th>Kết quả</th></tr></thead>
      <tbody>
      <?php foreach ($log as $g): ?>
        <tr>
          <td><small><?= h($g['ThoiGian']) ?></small></td>
          <td><small><?= h($g['MaGiaoDich']) ?><br><?= h($g['Nguon']) ?></small></td>
          <td><?= kg_vnd($g['SoTien']) ?></td>
          <td><small><?= h($g['NoiDung']) ?></small></td>
          <td><span class="badge <?= $g['KetQua'] === 'KHOP' ? 'good' : 'warn' ?>"><?= h(pg_ketqua_label($g['KetQua'])) ?></span><br><small><?= h($g['GhiChu']) ?></small></td>
        </tr>
      <?php endforeach; if (!$log): ?><tr><td colspan="5">Chưa có giao dịch.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
</div>
<script>
(function () {
  var amount = document.getElementById('sotien'), content = document.getElementById('noidung');
  var base = <?= $defAmount ?>;
  document.querySelectorAll('[data-delta]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (!base) base = parseInt((amount.value || '0').replace(/\D/g, ''), 10) || 0;
      amount.value = Math.max(1000, base + parseInt(b.dataset.delta, 10));
    });
  });
  document.querySelectorAll('[data-fill]').forEach(function (b) {
    b.addEventListener('click', function () {
      var p = b.dataset.fill.split('|');
      base = parseInt(p[0], 10); amount.value = p[0]; content.value = p[1];
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  });
})();
</script>
<?php kg_footer(); ?>
