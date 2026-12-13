<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/kygui-layout.php';
$maKH = require_customer();
$viewer = current_actor();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Chi chap nhan POST.'); }
verify_csrf();
$maLich = filter_var($_POST['ma_lich'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$soNguoi = filter_var($_POST['so_nguoi'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
if (!$maLich || !$soNguoi) {
    http_response_code(400);
    kg_header('Không thể đặt lịch', $viewer);
    echo '<section class="panel"><p class="badge warn">Dữ liệu không hợp lệ</p><h2>Số lượng người hoặc mã lịch không hợp lệ</h2><p>Vui lòng chọn buổi workshop hợp lệ và nhập số người từ 1 trở lên.</p><div class="inline"><a class="btn" href="workshop.php">Quay lại chọn lịch workshop</a></div></section>';
    kg_footer();
    exit;
}
try {
    $requestId = bin2hex(random_bytes(16));
    $stmt = $pdo->prepare('CALL SP_DAT_WORKSHOP(?,?,?,?,@new_ma_dat_lich)');
    $stmt->execute([$maKH, $maLich, $soNguoi, $requestId]);
    $stmt->closeCursor();
    $newId = (int)$pdo->query('SELECT @new_ma_dat_lich')->fetchColumn();
    if ($newId <= 0) throw new RuntimeException('Procedure khong tra MaDatLich');

    // Sau khi dat lich, tu tao hoa don WORKSHOP (khach can chuyen khoan va NV doi soat).
    try {
        $pdo->exec('SET @new_ma_hd = NULL');
        $st = $pdo->prepare('CALL SP_LAP_HOA_DON_WORKSHOP(?,@new_ma_hd)');
        $st->execute([$newId]);
        $st->closeCursor();
        $maHD = (int)$pdo->query('SELECT @new_ma_hd')->fetchColumn();
        if ($maHD > 0) {
            header('Location: thanhtoan_online.php?mahd=' . $maHD, true, 303);
            exit;
        }
    } catch (Throwable $invoiceError) {
        error_log('booking-created-invoice-failed: ' . $invoiceError->getMessage());
    }
    header('Location: lichcuatoi.php?created=' . $newId, true, 303);
    exit;
} catch (Throwable $e) {
    error_log('Booking error: ' . $e->getMessage());
    $sqlMsg = ($e instanceof PDOException) ? (string)($e->errorInfo[2] ?? '') : '';
    $status = 400;
    $badge = 'Không thể đặt lịch';
    $title = 'Không thể hoàn tất đặt lịch workshop';
    $detail = 'Lịch đã đóng, đã hết chỗ hoặc dữ liệu không hợp lệ. Vui lòng tải lại trang và thử lại.';

    if (stripos($sqlMsg, 'Khong du cho trong') !== false) {
        $status = 409;
        $badge = 'Hết chỗ / Không đủ chỗ trống';
        $title = 'Buổi workshop không đủ chỗ trống';
        $detail = 'Rất tiếc, buổi workshop này đã hết chỗ hoặc không còn đủ số chỗ bạn chọn (có thể khách hàng khác vừa đặt trước đó). Vui lòng quay lại xem số chỗ cập nhật mới nhất.';
    } elseif (stripos($sqlMsg, 'Lich khong ton tai') !== false) {
        $status = 409;
        $badge = 'Lịch đã đóng / quá giờ';
        $title = 'Lịch workshop không còn mở đăng ký';
        $detail = 'Buổi workshop bạn chọn đã đóng đăng ký, đã quá giờ bắt đầu hoặc không tồn tại.';
    } elseif (stripos($sqlMsg, 'So nguoi') !== false) {
        $badge = 'Số người không hợp lệ';
        $detail = 'Vui lòng nhập số người tham gia lớn hơn 0.';
    }

    http_response_code($status);
    kg_header('Không thể đặt lịch', $viewer);
    echo '<section class="panel"><p class="badge warn">' . h($badge) . '</p><h2>' . h($title) . '</h2><p>' . h($detail) . '</p><div class="inline"><a class="btn" href="workshop.php">Xem lại số chỗ trống mới nhất</a><a class="btn secondary" href="lichcuatoi.php">Xem giỏ hàng / lịch của tôi</a></div></section>';
    kg_footer();
}
