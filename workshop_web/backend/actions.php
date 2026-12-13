<?php
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('POST only');
}

verify_csrf();

$a = (string)($_POST['action'] ?? '');

// Phân quyền theo nghiệp vụ
$customerActions = [
    'capnhathoso',
    'huylich',
    'kygui',
    'xacnhankygui',
    'muakygui'
];

$staffActions = [
    'laphoadon',
    'checkin',
    'capnhatsanpham',
    'duyetkygui',
    'thanhtoan',
    'thanhtoankygui'
];

$allowed = array_merge($customerActions, $staffActions);

if (!in_array($a, $allowed, true)) {
    http_response_code(400);
    exit('Unknown action');
}

$role = in_array($a, $customerActions, true)
    ? 'KHACH_HANG'
    : 'NHAN_VIEN';

$u = require_role($role);

$kh = (int)($u['MaKH'] ?? 0);
$nv = (int)($u['MaNV'] ?? 0);

// Kiểm tra số nguyên dương
function positive_input(string $key): int {
    $v = filter_var(
        $_POST[$key] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($v === false || $v === null) {
        throw new InvalidArgumentException(
            'Thieu hoac sai ' . $key
        );
    }

    return $v;
}

// Kiểm tra chuỗi nhập
function required_text(string $key, int $max = 255): string {
    $v = trim((string)($_POST[$key] ?? ''));

    if ($v === '' || mb_strlen($v) > $max) {
        throw new InvalidArgumentException(
            'Thieu hoac sai ' . $key
        );
    }

    return $v;
}

// Gọi Stored Procedure
function call_proc(
    string $sql,
    array $args,
    ?string $out = null
): ?int {
    global $pdo;

    // Các Procedure hiện tại tự quản lý transaction
    if ($out !== null) {
        $pdo->exec('SET @result_id = NULL');
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);
    $stmt->closeCursor();

    if ($out !== null) {
        $result = $pdo->query(
            'SELECT @result_id'
        )->fetchColumn();

        $outid = (int)$result;

        if ($outid <= 0) {
            throw new RuntimeException(
                'Khong nhan duoc ma tra ve'
            );
        }

        return $outid;
    }

    return null;
}

try {
    $out = null;

    switch ($a) {

        // 1. CẬP NHẬT HỒ SƠ KHÁCH HÀNG
        case 'capnhathoso':

            $gender = strtoupper(
                required_text('gioitinh', 5)
            );

            if (!in_array(
                $gender,
                ['NAM', 'NU', 'KHAC'],
                true
            )) {
                throw new InvalidArgumentException(
                    'Gioi tinh khong hop le'
                );
            }

            $birth = required_text('ngaysinh', 10);

            $date = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $birth
            );

            if (
                !$date ||
                $date->format('Y-m-d') !== $birth ||
                $birth > date('Y-m-d')
            ) {
                throw new InvalidArgumentException(
                    'Ngay sinh khong hop le'
                );
            }

            call_proc(
                'CALL SP_CAP_NHAT_HO_SO_KHACH(?,?,?,?,?,?)',
                [
                    $kh,
                    required_text('hoten', 100),
                    required_text('sdt', 15),
                    $birth,
                    $gender,
                    required_text('diachi', 255)
                ]
            );

            break;

        // 2. HỦY LỊCH WORKSHOP
        case 'huylich':

            call_proc(
                'CALL SP_HUY_DAT_LICH(?,?)',
                [
                    positive_input('madatlich'),
                    $kh
                ]
            );

            break;

        // 3. LẬP HÓA ĐƠN - NHÂN VIÊN
        case 'laphoadon':

            $id = positive_input('madatlich');

            // Kiểm tra lượt đặt tồn tại
            $stmt = $pdo->prepare("
                SELECT MaDatLich, MaKH, TrangThai
                FROM dat_lich
                WHERE MaDatLich = ?
            ");

            $stmt->execute([$id]);
            $datLich = $stmt->fetch();

            if (!$datLich) {
                throw new RuntimeException(
                    'Khong tim thay luot dat workshop'
                );
            }

            // Không lập hóa đơn cho lịch đã hủy
            if ($datLich['TrangThai'] === 'DA_HUY') {
                throw new RuntimeException(
                    'Luot dat da bi huy'
                );
            }

            // Kiểm tra hóa đơn trùng
            $stmt = $pdo->prepare("
                SELECT MaCTHD
                FROM ct_hoadon
                WHERE MaDatLich = ?
                LIMIT 1
            ");

            $stmt->execute([$id]);

            if ($stmt->fetch()) {
                throw new RuntimeException(
                    'Luot dat da co hoa don'
                );
            }

            // Gọi Procedure lập hóa đơn
            $out = call_proc(
                'CALL SP_LAP_HOA_DON_WORKSHOP(?,@result_id)',
                [$id],
                'out'
            );

            break;

        // 4. CHECK-IN WORKSHOP
        case 'checkin':

            call_proc(
                'CALL SP_CHECKIN_WORKSHOP(?,?,?)',
                [
                    positive_input('madatlich'),
                    $nv,
                    positive_input('songuoithucte')
                ]
            );

            break;

        // 5. CẬP NHẬT TRẠNG THÁI SẢN PHẨM
        case 'capnhatsanpham':

            call_proc(
                'CALL SP_CAP_NHAT_TRANG_THAI_SAN_PHAM(?,?,?,?)',
                [
                    positive_input('maspk'),
                    $nv,
                    required_text('trangthai', 30),
                    required_text('ghichu', 1000)
                ]
            );

            break;

        // 6. TẠO YÊU CẦU KÝ GỬI
        case 'kygui':

            $out = call_proc(
                'CALL SP_TAO_YEU_CAU_KY_GUI(?,?,?,@result_id)',
                [
                    positive_input('maspk'),
                    $kh,
                    positive_input('giadeXuat')
                ],
                'out'
            );

            break;

        // 7. DUYỆT KÝ GỬI
        case 'duyetkygui':

            $rateText = required_text('hoahong', 20);

            if (!is_numeric($rateText)) {
                throw new InvalidArgumentException(
                    'Hoa hong phai la so'
                );
            }

            $rate = (float)$rateText;

            if (
                !is_finite($rate) ||
                $rate < 0 ||
                $rate > 100
            ) {
                throw new InvalidArgumentException(
                    'Ty le hoa hong khong hop le'
                );
            }

            call_proc(
                'CALL SP_DUYET_KY_GUI(?,?,?,?)',
                [
                    positive_input('makygui'),
                    $nv,
                    positive_input('giaban'),
                    $rate
                ]
            );

            break;

        // 8. KHÁCH XÁC NHẬN GIÁ KÝ GỬI
        case 'xacnhankygui':

            call_proc(
                'CALL SP_XAC_NHAN_KY_GUI(?,?)',
                [
                    positive_input('makygui'),
                    $kh
                ]
            );

            break;

        // 9. MUA SẢN PHẨM KÝ GỬI
        case 'muakygui':

            $out = call_proc(
                'CALL SP_TAO_DON_MUA_KY_GUI(?,?,@result_id)',
                [
                    $kh,
                    positive_input('makygui')
                ],
                'out'
            );

            break;

        // 10. GHI NHẬN THANH TOÁN WORKSHOP
        case 'thanhtoan':

            // Chỉ nhân viên thực hiện sau khi
            // đã xác minh nhận tiền thực tế
            $out = call_proc(
                'CALL SP_GHI_NHAN_THANH_TOAN(?,?,?,?,@result_id)',
                [
                    positive_input('mahd'),
                    (trim((string)($_POST['mayeucau'] ?? '')) !== '' ? required_text('mayeucau', 100) : ('STAFF-' . bin2hex(random_bytes(16)))),
                    positive_input('sotien'),
                    required_text('phuongthuc', 30)
                ],
                'out'
            );

            break;

        // 11. THANH TOÁN KÝ GỬI
        case 'thanhtoankygui':

            // Chỉ xác nhận sau khi tiền đã thực nhận
            $out = call_proc(
                'CALL SP_THANH_TOAN_KY_GUI(?,?,?,@result_id)',
                [
                    positive_input('mahd'),
                    (trim((string)($_POST['mayeucau'] ?? '')) !== '' ? required_text('mayeucau', 100) : ('STAFF-KG-' . bin2hex(random_bytes(16)))),
                    required_text('phuongthuc', 30)
                ],
                'out'
            );

            break;
    }

    if ($a === 'checkin') {
        $_SESSION['flash_success'] = 'Check-in thành công.';
        $back = (string)($_POST['return_ngay'] ?? '');
        header('Location: checkin.php' . (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $back) ? '?ngay='.$back : ''), true, 303);
        exit;
    }
    if ($a === 'capnhatsanpham') {
        $_SESSION['flash_success'] = 'Cập nhật trạng thái thành phẩm thành công.';
        header('Location: quanly_kygui.php', true, 303);exit;
    }
    if ($a === 'thanhtoankygui') {
        $_SESSION['flash_success'] = 'Đã xác nhận thanh toán ký gửi sau khi thực nhận tiền.';
        header('Location: quanly_nghiepvu.php', true, 303);exit;
    }
    // Chuyển hướng sau POST để tránh gửi lại khi F5
    if (in_array($a, ['huylich', 'laphoadon', 'thanhtoan'], true)) {
        $_SESSION['flash_success'] = $a === 'huylich'
            ? 'Hủy lượt đặt thành công. Số chỗ trống đã được hoàn trả lại hệ thống.'
            : ($a === 'laphoadon'
                ? 'Lập hóa đơn thành công. MaHD: ' . (int)$out
                : 'Ghi nhận thanh toán thành công. Mã giao dịch: ' . (int)$out);
        header('Location: ' . ($a === 'huylich' ? 'lichcuatoi.php' : 'quanly_nghiepvu.php'));
        exit;
    }

    // THÔNG BÁO THÀNH CÔNG
    echo '<!doctype html>
    <html lang="vi">
    <head>
        <meta charset="utf-8">
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
    <main>
    <section class="panel">
        <h1>Đã thực hiện lệnh</h1>';

    if ($out !== null) {
        echo '<p>Mã mới: ' . (int)$out . '</p>';
    }

    echo '<p><a href="bangdieukhien.php">
        Quay lại
    </a></p>
    </section>
    </main>
    </body>
    </html>';


} catch (Throwable $e) {

    error_log(
        'Action ' . $a . ': ' . $e->getMessage()
    );

    if (in_array($a, ['huylich', 'laphoadon', 'thanhtoan', 'checkin', 'capnhatsanpham', 'thanhtoankygui'], true)) {
        if ($a === 'checkin') {$_SESSION['flash_error'] = 'Check-in không thành công: lượt đã check-in, chưa xác nhận hoặc số người không phù hợp.'; header('Location: checkin.php', true, 303);exit;}
        if ($a === 'capnhatsanpham') {$_SESSION['flash_error'] = 'Không thể cập nhật thành phẩm; kiểm tra trạng thái hiện tại.';header('Location: quanly_kygui.php',true,303);exit;}
        if ($a === 'thanhtoankygui') {$_SESSION['flash_error'] = 'Không ghi nhận được tiền ký gửi; kiểm tra hóa đơn và thời hạn.';header('Location: thanhtoankygui.php',true,303);exit;}
        $_SESSION['flash_error'] = $a === 'huylich'
            ? 'Không thể hủy lượt đặt (đơn đã thanh toán cần hoàn tiền riêng, đã hủy trước đó hoặc không thuộc tài khoản của bạn).'
            : ($a === 'laphoadon'
                ? 'Không lập được hóa đơn. Kiểm tra mã đặt lịch, hạn giữ chỗ và hóa đơn trùng.'
                : 'Không ghi nhận được tiền. Kiểm tra MaHD, trạng thái, hạn giữ chỗ, số tiền và mã yêu cầu.');
        header('Location: ' . ($a === 'huylich' ? 'lichcuatoi.php' : 'quanly_nghiepvu.php'));
        exit;
    }
    http_response_code(400);

    $errorDetail = 'Thong tin khong hop le hoac khong du dieu kien nghiep vu.';

    echo '<!doctype html>
    <html lang="vi">
    <head>
        <meta charset="utf-8">
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
    <main>
    <section class="panel">
        <h1>Không thực hiện được</h1>
        <p>Vui lòng kiểm tra dữ liệu và điều kiện nghiệp vụ.</p>
        <p class="error">' . $errorDetail . '</p>
        <p><a href="bangdieukhien.php">Quay lại</a></p>
    </section>
    </main>
    </body>
    </html>';
}
