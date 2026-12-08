<?php
// Hàm dùng chung cho các trang đặt lịch / thanh toán (đặt tiền tố bk_ để không đụng index.php)
require_once __DIR__ . '/config.php';

function bk_e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function bk_vnd($n): string { return number_format((float)$n, 0, ',', '.') . 'đ'; }

// CSRF dùng chung khóa 'csrf' với PHP Backend (cùng phiên đăng nhập)
function bk_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function bk_check_csrf(): void {
    if (!hash_equals(bk_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Phiên biểu mẫu không hợp lệ. Hãy tải lại trang.');
    }
}

// Khách hàng đang đăng nhập (null nếu chưa). Lấy tên từ CSDL, không tin dữ liệu phiên.
function bk_customer(): ?array {
    global $pdo;
    if (empty($_SESSION['MaKH'])) return null;
    $st = $pdo->prepare('SELECT k.MaKH, t.HoTen, t.Email, t.SDT FROM khachhang k JOIN taikhoan t ON t.MaTK = k.MaTK WHERE k.MaKH = ? AND t.TrangThai = ?');
    $st->execute([(int)$_SESSION['MaKH'], 'HOAT_DONG']);
    return $st->fetch() ?: null;
}

// Link đăng nhập/đăng ký của Backend, kèm ?next= để quay lại đúng trang này
function bk_login_url(string $page = 'login.php'): string {
    return BACKEND_URL . '/' . $page . '?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '');
}

// Đổi thông báo lỗi SIGNAL của Stored Procedure thành câu thân thiện
function bk_sp_error(Throwable $e): string {
    $msg = ($e instanceof PDOException && isset($e->errorInfo[2])) ? $e->errorInfo[2] : $e->getMessage();
    $map = [
        'Khong du cho trong'        => 'Rất tiếc, số chỗ còn lại không đủ cho số vé bạn chọn (có thể vừa có người đặt trước).',
        'Lich khong ton tai'        => 'Buổi workshop này đã đóng đăng ký, đã diễn ra hoặc không còn tồn tại.',
        'So nguoi hoac ma xac nhan' => 'Số lượng vé không hợp lệ.',
        'het han giu cho'           => 'Thời gian giữ chỗ đã hết hạn. Vui lòng đặt lại.',
        'da lap hoa don'            => 'Lượt đặt đã lập hóa đơn nên không thể tự hủy. Vui lòng liên hệ cửa hàng.',
        'Khong duoc huy'            => 'Không thể hủy lượt đặt này.',
        'khong du dieu kien lap hoa don' => 'Lượt đặt đã hết hạn giữ chỗ hoặc không còn ở trạng thái chờ thanh toán.',
    ];
    foreach ($map as $needle => $text) if (stripos($msg, $needle) !== false) return $text;
    error_log('Booking SP error: ' . $msg);
    return 'Không thể xử lý yêu cầu lúc này. Vui lòng thử lại sau.';
}

function bk_json($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
