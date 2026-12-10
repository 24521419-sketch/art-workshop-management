<?php
require __DIR__ . '/bootstrap.php';
$maKH = require_customer();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Chi chap nhan POST.'); }
verify_csrf();
$maLich = filter_var($_POST['ma_lich'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$soNguoi = filter_var($_POST['so_nguoi'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000]]);
if (!$maLich || !$soNguoi) { http_response_code(400); exit('Du lieu dat lich khong hop le.'); }
try {
    $requestId = bin2hex(random_bytes(16)); // demo; cần idempotency key ổn định khi retry thực tế
    $stmt=$pdo->prepare('CALL SP_DAT_WORKSHOP(?,?,?,?,@new_ma_dat_lich)');
    $stmt->execute([$maKH,$maLich,$soNguoi,$requestId]);
    $stmt->closeCursor();
    $newId=(int)$pdo->query('SELECT @new_ma_dat_lich')->fetchColumn();
    if ($newId<=0) throw new RuntimeException('Procedure khong tra MaDatLich');
    // Sau khi dat lich, tu tao hoa don WORKSHOP (procedure kiem tra trung lap).
    // Khong tu ghi nhan thanh toan; khach phai chuyen khoan va NV doi soat.
    try {
        $pdo->exec('SET @new_ma_hd = NULL');
        $st=$pdo->prepare('CALL SP_LAP_HOA_DON_WORKSHOP(?,@new_ma_hd)');
        $st->execute([$newId]);$st->closeCursor();
        $maHD=(int)$pdo->query('SELECT @new_ma_hd')->fetchColumn();
        if($maHD>0){header('Location: thanhtoan_online.php?mahd='.$maHD,true,303);exit;}
    } catch(Throwable $invoiceError) {
        error_log('booking-created-invoice-failed: '.$invoiceError->getMessage());
    }
    header('Location: lichcuatoi.php?created='.$newId); exit;
} catch (Throwable $e) {
    error_log('Booking error: '.$e->getMessage());
    http_response_code(400);
    echo '<!doctype html><html lang="vi"><meta charset="utf-8"><link rel="stylesheet" href="style.css"><main><section class="panel">';
    echo '<h2>Không thể đặt lịch</h2><p>Lịch đã đóng, đã hết chỗ hoặc dữ liệu không hợp lệ. Hãy kiểm tra và thử lại.</p><p><a href="workshop.php">Quay lại lịch workshop</a></p>';
    echo '</section></main></html>';
}
