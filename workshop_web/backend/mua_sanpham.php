<?php
// Không được tự UPDATE trạng thái sản phẩm trong PHP. SP đảm bảo lock hàng và transaction.
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/kygui-layout.php';
$buyer = require_role('KHACH_HANG');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST only'); }
verify_csrf();
$maKyGui = filter_var($_POST['makygui'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$maKyGui) { http_response_code(422); exit('Mã sản phẩm không hợp lệ'); }
try {
    // Stored procedure tự START TRANSACTION + SELECT kygui FOR UPDATE + kiểm tra giữ hàng.
    $pdo->exec('SET @new_invoice = NULL');
    $st = $pdo->prepare('CALL SP_TAO_DON_MUA_KY_GUI(?,?,@new_invoice)');
    $st->execute([(int)$buyer['MaKH'], $maKyGui]);
    $st->closeCursor();
    $maHD = (int)$pdo->query('SELECT @new_invoice')->fetchColumn();
    if ($maHD < 1) throw new RuntimeException('Không nhận được mã hóa đơn.');
    // Không thông báo đã thanh toán: nhân viên vẫn cần xác minh tiền.
    header('Location: mua_thanhcong.php?mahd=' . $maHD, true, 303);
    exit;
} catch (Throwable $e) {
    error_log('mua_sanpham: ' . $e->getMessage());
    $sqlMsg = ($e instanceof PDOException) ? (string)($e->errorInfo[2] ?? '') : '';
    $badge = 'Hết hàng / Đang giữ';
    $msg = 'Sản phẩm vừa được khách khác đặt giữ hoặc đã bán hết. Vui lòng chọn sản phẩm khác.';
    if (stripos($sqlMsg, 'dang duoc giu cho') !== false) {
        $badge = 'Đang được khách khác giữ (15 phút)';
        $msg = 'Rất tiếc, sản phẩm độc bản này vừa được một khách hàng khác đặt giữ ngay trước bạn. Nếu đơn đó quá hạn 15 phút chưa thanh toán, sản phẩm sẽ tự động mở bán lại.';
    } elseif (stripos($sqlMsg, 'khong dang ban') !== false) {
        $badge = 'Đã bán · Hết hàng';
        $msg = 'Sản phẩm này đã được bán hết hoặc không còn mở bán trên cửa hàng.';
    }
    http_response_code(409);
    kg_header('Không thể đặt mua sản phẩm', $buyer);
    echo '<section class="panel"><p class="badge warn">' . h($badge) . '</p><h2>Không thể đặt mua sản phẩm này</h2><p>' . h($msg) . '</p><div class="inline"><a class="btn" href="cuahang.php">Quay lại cửa hàng sản phẩm</a><a class="btn secondary" href="donhangcuatoi.php">Xem đơn hàng của tôi</a></div></section>';
    kg_footer();
}
