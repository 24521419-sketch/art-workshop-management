<?php
require_once __DIR__ . '/booking_lib.php';

$kh = bk_customer();
if (!$kh) { header('Location: ' . bk_login_url('login.php')); exit; }
$maKH = (int)$kh['MaKH'];
$ma = filter_input(INPUT_GET, 'ma', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$ma) { http_response_code(404); exit('Không tìm thấy lượt đặt.'); }

/* Lượt đặt + hóa đơn (nếu có). Điều kiện MaKH bảo đảm chỉ chủ lượt đặt mới xem được. */
function tai_luot_dat(PDO $pdo, int $ma, int $maKH): ?array {
    $st = $pdo->prepare("SELECT d.MaDatLich, d.MaXacNhan, d.SoNguoi, d.DonGia, d.TongTien, d.TrangThai, d.HanThanhToan,
                                (d.HanThanhToan IS NOT NULL AND d.HanThanhToan > NOW()) AS ConHan,
                                GREATEST(TIMESTAMPDIFF(SECOND, NOW(), d.HanThanhToan), 0) AS GiayConLai,
                                w.TenWS, w.ThoiLuong, l.NgayToChuc, l.GioBatDau, l.GioKetThuc,
                                hd.MaHD, hd.SoTienPhaiTra, hd.TrangThaiThanhToan
                           FROM dat_lich d
                           JOIN lich_workshop l ON l.MaLich = d.MaLich
                           JOIN workshop w ON w.MaWS = l.MaWS
                      LEFT JOIN ct_hoadon ct ON ct.MaDatLich = d.MaDatLich
                      LEFT JOIN hoadon hd ON hd.MaHD = ct.MaHD
                          WHERE d.MaDatLich = ? AND d.MaKH = ?");
    $st->execute([$ma, $maKH]);
    return $st->fetch() ?: null;
}

$b = tai_luot_dat($pdo, $ma, $maKH);
if (!$b) { http_response_code(404); exit('Không tìm thấy lượt đặt.'); }

/* Trạng thái cho trang tự làm mới (polling) */
if (($_GET['action'] ?? '') === 'status') {
    bk_json(['trang_thai' => $b['TrangThai'], 'da_thanh_toan' => $b['TrangThaiThanhToan'] === 'DA_THANH_TOAN',
             'con_han' => (bool)$b['ConHan'], 'giay_con_lai' => (int)$b['GiayConLai']]);
}

$error = ''; $info = '';

/* Hành động của khách: lập hóa đơn / hủy lượt đặt (chưa có hóa đơn) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    bk_check_csrf();
    $act = $_POST['action'] ?? '';
    try {
        if ($act === 'invoice' && !$b['MaHD']) {
            try {
                $st = $pdo->prepare('CALL SP_LAP_HOA_DON_WORKSHOP(?, @ma_hd)');
                $st->execute([$ma]); $st->closeCursor();
            } catch (PDOException $e) {
                if ((int)($e->errorInfo[1] ?? 0) !== 1062) throw $e;   // bấm đúp: hóa đơn đã tồn tại → bỏ qua
            }
            header('Location: thanh-toan.php?ma=' . $ma); exit;
        }
        if ($act === 'cancel') {
            $st = $pdo->prepare('CALL SP_HUY_DAT_LICH(?, ?)');
            $st->execute([$ma, $maKH]); $st->closeCursor();
            header('Location: thanh-toan.php?ma=' . $ma . '&huy=1'); exit;
        }
    } catch (Throwable $e) {
        $error = bk_sp_error($e);
        $b = tai_luot_dat($pdo, $ma, $maKH) ?: $b;
    }
}
if (isset($_GET['huy'])) $info = 'Đã hủy lượt đặt. Chỗ của bạn đã được nhả lại.';

/* Xác định trạng thái hiển thị */
if ($b['TrangThai'] === 'DA_HUY')                                                     $view = 'cancelled';
elseif (in_array($b['TrangThai'], ['DA_XAC_NHAN', 'HOAN_THANH'], true)
        || $b['TrangThaiThanhToan'] === 'DA_THANH_TOAN')                              $view = 'paid';
elseif (!$b['ConHan'])                                                                $view = 'expired';
elseif ($b['MaHD'])                                                                   $view = 'pay';
else                                                                                  $view = 'review';

$ngay = date('d/m/Y', strtotime($b['NgayToChuc']));
$gio  = substr($b['GioBatDau'], 0, 5) . ' – ' . substr($b['GioKetThuc'], 0, 5);
$noiDungCK = 'WS' . (int)$b['MaDatLich'] . ' ' . $kh['SDT'];
$bank = (SHOP_BANK_ACCOUNT !== '');
$cua = $pdo->query('SELECT SDT FROM cuahang LIMIT 1')->fetchColumn() ?: '';
$v = @filemtime(__DIR__ . '/assets/css/style.css');
$navWs = []; $navActive = '';
try { $navWs = $pdo->query("SELECT MaWS, TenWS FROM workshop WHERE TrangThai='DANG_MO' ORDER BY MaWS")->fetchAll(); } catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="vi"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Thanh toán – Atelier Workshop</title>
<link rel="stylesheet" href="assets/css/style.css?v=<?= $v ?>">
</head><body>
<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="wrap bk">
  <header class="bk-head">
    <h1>Thanh toán</h1>
    <p>Lượt đặt #<?= (int)$b['MaDatLich'] ?> · Mã xác nhận <code><?= bk_e($b['MaXacNhan']) ?></code></p>
  </header>

  <?php if ($error): ?><div class="bk-alert err" role="alert"><?= bk_e($error) ?></div><?php endif; ?>
  <?php if ($info): ?><div class="bk-alert ok"><?= bk_e($info) ?></div><?php endif; ?>

  <div class="bk-grid pay">
    <div class="bk-steps">
      <?php if ($view === 'paid'): ?>
        <section class="bk-card done"><h2>✅ Đã xác nhận thanh toán</h2>
          <p>Cảm ơn bạn! Lượt đặt đã được xác nhận. Hãy đến đúng giờ và đọc mã xác nhận <b><?= bk_e($b['MaXacNhan']) ?></b> khi check-in.</p>
          <p class="bk-actions"><a class="bk-btn" href="<?= BACKEND_URL ?>/lichcuatoi.php">Xem lịch của tôi</a>
          <?php if ($b['MaHD']): ?><a class="bk-btn ghost" href="<?= BACKEND_URL ?>/hoadon_in.php?mahd=<?= (int)$b['MaHD'] ?>">Xem hóa đơn</a><?php endif; ?></p>
        </section>

      <?php elseif ($view === 'cancelled'): ?>
        <section class="bk-card"><h2>Lượt đặt đã hủy</h2>
          <p>Lượt đặt này không còn hiệu lực. Bạn có thể chọn một buổi khác.</p>
          <p class="bk-actions"><a class="bk-btn" href="dat-lich.php">Đặt lịch mới</a></p></section>

      <?php elseif ($view === 'expired'): ?>
        <section class="bk-card"><h2>⏱ Đã hết thời gian giữ chỗ</h2>
          <p>Lượt đặt chưa được thanh toán trong 15 phút nên chỗ đã được nhả lại cho khách khác. Nếu bạn đã chuyển khoản, vui lòng liên hệ cửa hàng<?= $cua ? ' qua số <b>' . bk_e($cua) . '</b>' : '' ?> để được hỗ trợ.</p>
          <p class="bk-actions"><a class="bk-btn" href="dat-lich.php">Đặt lại</a></p></section>

      <?php elseif ($view === 'review'): ?>
        <section class="bk-card"><h2>Kiểm tra lượt đặt của bạn</h2>
          <p>Chỗ đang được giữ cho bạn. Còn <b class="cd" data-sec="<?= (int)$b['GiayConLai'] ?>">--:--</b> để hoàn tất.</p>
          <form method="post" class="bk-actions">
            <input type="hidden" name="csrf" value="<?= bk_e(bk_token()) ?>">
            <button class="bk-btn" name="action" value="invoice">Tiếp tục thanh toán</button>
            <button class="bk-btn ghost" name="action" value="cancel" onclick="return confirm('Hủy lượt đặt này?')">Hủy đặt lịch</button>
          </form>
          <p class="bk-fine">Sau khi lập hóa đơn, lượt đặt không thể tự hủy trên website.</p>
        </section>

      <?php else: /* pay */ ?>
        <section class="bk-card"><h2>Hóa đơn #<?= (int)$b['MaHD'] ?> – chờ thanh toán</h2>
          <p>Chỗ được giữ thêm <b class="cd" data-sec="<?= (int)$b['GiayConLai'] ?>">--:--</b>. Vui lòng thanh toán trước khi hết giờ.</p>
          <div class="bk-pay-opt">
            <h3>Thanh toán tại quầy</h3>
            <p>Đưa mã <b><?= bk_e($b['MaXacNhan']) ?></b> cho nhân viên và thanh toán <b><?= bk_vnd($b['SoTienPhaiTra']) ?></b>.</p>
          </div>
          <?php if ($bank): ?>
          <div class="bk-pay-opt">
            <h3>Chuyển khoản</h3>
            <dl>
              <dt>Ngân hàng</dt><dd><?= bk_e(SHOP_BANK_NAME) ?></dd>
              <dt>Số tài khoản</dt><dd><?= bk_e(SHOP_BANK_ACCOUNT) ?></dd>
              <dt>Chủ tài khoản</dt><dd><?= bk_e(SHOP_BANK_HOLDER) ?></dd>
              <dt>Số tiền</dt><dd><b><?= bk_vnd($b['SoTienPhaiTra']) ?></b></dd>
              <dt>Nội dung</dt><dd><code><?= bk_e($noiDungCK) ?></code></dd>
            </dl>
          </div>
          <?php endif; ?>
          <p class="bk-wait" id="wait">⏳ Đang chờ cửa hàng xác nhận đã nhận tiền… trang sẽ tự cập nhật.</p>
          <p class="bk-fine">Đây không phải cổng thanh toán trực tuyến: lượt đặt chỉ được xác nhận sau khi nhân viên ghi nhận đã thu tiền. Cần hủy? Vui lòng liên hệ cửa hàng<?= $cua ? ' (' . bk_e($cua) . ')' : '' ?>.</p>
        </section>
      <?php endif; ?>
    </div>

    <aside class="bk-sum">
      <div class="bk-card sticky">
        <h2>Chi tiết đơn</h2>
        <dl>
          <dt>Dịch vụ</dt><dd><?= bk_e($b['TenWS']) ?></dd>
          <dt>Ngày</dt><dd><?= $ngay ?></dd>
          <dt>Giờ</dt><dd><?= $gio ?></dd>
          <dt>Giá / vé</dt><dd><?= bk_vnd($b['DonGia']) ?></dd>
          <dt>Số vé</dt><dd><?= (int)$b['SoNguoi'] ?></dd>
        </dl>
        <div class="bk-total"><span>Tổng cộng</span><b><?= bk_vnd($b['TongTien']) ?></b></div>
        <p class="bk-muted bk-who">Khách hàng: <b><?= bk_e($kh['HoTen']) ?></b></p>
      </div>
    </aside>
  </div>
</main>

<footer id="lien-he" class="foot"><div class="wrap"><p>© 2026 Atelier Workshop.</p></div></footer>

<script>
(function () {
  var menu = document.querySelector('.menu'), burger = document.querySelector('.burger');
  if (burger) burger.addEventListener('click', function () { menu.classList.toggle('show'); });
  document.querySelectorAll('.has-sub > a').forEach(function (a) {
    a.addEventListener('click', function (e) { if (window.innerWidth <= 800) { e.preventDefault(); a.parentNode.classList.toggle('open'); } });
  });
})();
<?php if (in_array($view, ['review', 'pay'], true)): ?>
(function () {
  var left = <?= (int)$b['GiayConLai'] ?>;
  function show() {
    var m = Math.floor(left / 60), s = left % 60, t = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    document.querySelectorAll('.cd').forEach(function (e) { e.textContent = t; });
  }
  show();
  setInterval(function () { if (left > 0) { left--; show(); if (left === 0) location.reload(); } }, 1000);
  // Hỏi trạng thái mỗi 5 giây: nhân viên xác nhận xong thì tự chuyển sang màn hình thành công
  setInterval(function () {
    fetch('thanh-toan.php?ma=<?= (int)$ma ?>&action=status', { cache: 'no-store' }).then(function (r) { return r.json(); })
      .then(function (j) { if (j.da_thanh_toan || j.trang_thai !== 'CHO_THANH_TOAN' || !j.con_han) location.reload(); }).catch(function () {});
  }, 5000);
})();
<?php endif; ?>
</script>
</body></html>
