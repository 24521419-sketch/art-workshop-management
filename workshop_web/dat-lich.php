<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');
session_start();
require __DIR__ . '/config.php';
require __DIR__ . '/db_error.php';

function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function vnd($n) {
    return number_format((float)$n, 0, ',', '.') . 'đ';
}

function icon($t) {
    foreach (['gốm' => '🏺', 'nến' => '🕯️', 'hoa' => '💐', 'vẽ' => '🎨', 'họa' => '🎨', 'bánh' => '🥐', 'thêu' => '🧵'] as $k => $v) {
        if (mb_stripos($t, $k) !== false) return $v;
    }
    return '✨';
}

function auto_img($name) {
    foreach (['gốm' => 'gom', 'hoa' => 'hoa', 'nến' => 'nen', 'vẽ' => 'tranh', 'họa' => 'tranh', 'bánh' => 'banh', 'thêu' => 'theu'] as $kw => $f) {
        if (mb_stripos($name, $kw) === false) continue;
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $x) {
            if (file_exists(__DIR__ . "/assets/img/$f.$x")) return "assets/img/$f.$x";
        }
    }
    return '';
}

function label_trang_thai_dl(array $b): array {
    $st = $b['TrangThai'] ?? '';
    if ($st === 'CHO_THANH_TOAN' && !empty($b['DaHetHan'])) {
        return ['Hết hạn giữ chỗ', '#667085', '#f2f4f7'];
    }
    return [
        'CHO_THANH_TOAN' => ['Chờ thanh toán', '#b54708', '#fffaeb'],
        'DA_XAC_NHAN'    => ['Đã xác nhận', '#067647', '#ecfdf3'],
        'HOAN_THANH'     => ['Hoàn thành', '#175cd3', '#eff8ff'],
        'DA_HUY'         => ['Đã hủy', '#b42318', '#fef3f2'],
    ][$st] ?? [$st, '#344054', '#f2f4f7'];
}

/**
 * Xác thực MaKH trong session vẫn tồn tại trong CSDL (tránh lỗi khi reset DB)
 */
function verify_session_customer(?PDO $pdo): ?array {
    if (!$pdo || empty($_SESSION['MaKH'])) return null;
    $stmt = $pdo->prepare("
        SELECT kh.MaKH, tk.HoTen, tk.Email, tk.SDT, tk.VaiTro, tk.TrangThai
        FROM khachhang kh
        JOIN taikhoan tk ON tk.MaTK = kh.MaTK
        WHERE kh.MaKH = ?
        LIMIT 1
    ");
    $stmt->execute([(int)$_SESSION['MaKH']]);
    $row = $stmt->fetch();
    if (!$row || $row['TrangThai'] !== 'HOAT_DONG' || $row['VaiTro'] !== 'KHACH_HANG') {
        unset($_SESSION['MaKH'], $_SESSION['KhachHoTen'], $_SESSION['KhachEmail'], $_SESSION['KhachSDT']);
        return null;
    }
    $_SESSION['KhachHoTen'] = $row['HoTen'];
    $_SESSION['KhachEmail'] = $row['Email'];
    $_SESSION['KhachSDT'] = $row['SDT'] ?? '';
    return $row;
}

/**
 * Tìm hoặc tạo khách hàng theo thông tin liên hệ (CHƯA ghi session cho tới khi commit)
 * Tuân thủ ràng buộc 2.2.2: KHACHHANG chỉ liên kết TAIKHOAN có VaiTro = 'KHACH_HANG'
 */
function resolve_customer_in_tx(PDO $pdo, ?array $currentCustomer, string $hoTen, string $email, string $sdt): array {
    if ($currentCustomer) {
        return [
            'MaKH'  => (int)$currentCustomer['MaKH'],
            'HoTen' => $currentCustomer['HoTen'],
            'Email' => $currentCustomer['Email'],
            'SDT'   => $currentCustomer['SDT'] ?? '',
        ];
    }

    $stmtTk = $pdo->prepare("SELECT MaTK, HoTen, Email, SDT, VaiTro, TrangThai FROM taikhoan WHERE Email = ? LIMIT 1");
    $stmtTk->execute([$email]);
    $tk = $stmtTk->fetch();

    if ($tk) {
        if ($tk['TrangThai'] !== 'HOAT_DONG') {
            throw new Exception('Tài khoản gắn với email này đang bị khóa.');
        }
        if ($tk['VaiTro'] !== 'KHACH_HANG') {
            throw new Exception('Email này thuộc tài khoản Nhân viên/Quản trị, vui lòng dùng email khách hàng.');
        }
        $maTK = (int)$tk['MaTK'];
        $hoTen = $tk['HoTen'];
        $sdt = $tk['SDT'] ?? $sdt;
    } else {
        $stmtInsTk = $pdo->prepare("
            INSERT INTO taikhoan (HoTen, Email, SDT, MatKhau, VaiTro, TrangThai)
            VALUES (?, ?, ?, ?, 'KHACH_HANG', 'HOAT_DONG')
        ");
        $stmtInsTk->execute([$hoTen, $email, $sdt, password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT)]);
        $maTK = (int)$pdo->lastInsertId();
    }

    $stmtKh = $pdo->prepare("SELECT MaKH FROM khachhang WHERE MaTK = ? LIMIT 1");
    $stmtKh->execute([$maTK]);
    $maKH = (int)$stmtKh->fetchColumn();

    if ($maKH <= 0) {
        $stmtInsKh = $pdo->prepare("INSERT INTO khachhang (MaTK) VALUES (?)");
        $stmtInsKh->execute([$maTK]);
        $maKH = (int)$pdo->lastInsertId();
    }

    return [
        'MaKH'  => $maKH,
        'HoTen' => $hoTen,
        'Email' => $email,
        'SDT'   => $sdt,
    ];
}

function save_customer_session(array $cust): void {
    $_SESSION['MaKH'] = (int)$cust['MaKH'];
    $_SESSION['KhachHoTen'] = $cust['HoTen'];
    $_SESSION['KhachEmail'] = $cust['Email'];
    $_SESSION['KhachSDT'] = $cust['SDT'];
}

/**
 * Tính số chỗ đã đặt hợp lệ và chỗ còn lại cho một lịch workshop (Bảng 2 STT 2)
 */
function get_schedule_capacity(PDO $pdo, int $maLich, int $soChoToiDa): array {
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(SoNguoi), 0)
        FROM dat_lich
        WHERE MaLich = ?
          AND (
            TrangThai IN ('DA_XAC_NHAN', 'HOAN_THANH')
            OR (TrangThai = 'CHO_THANH_TOAN' AND (HanThanhToan IS NULL OR HanThanhToan > NOW()))
          )
    ");
    $stmt->execute([$maLich]);
    $daDat = (int)$stmt->fetchColumn();
    $choConLai = max(0, $soChoToiDa - $daDat);
    return ['da_dat' => $daDat, 'con_lai' => $choConLai];
}

$shop = ['TenCH' => 'Atelier Workshop', 'DiaChi' => 'Thành phố Hồ Chí Minh', 'SDT' => '0900 000 000', 'GioMoCua' => '09:00', 'GioDongCua' => '21:00'];
$workshops = [];
$selectedWs = null;
$schedules = [];
$recommended = [];
$cartItems = [];
$myBookings = [];
$err = '';
$cartMsg = '';
$bookingSuccessList = [];

$currentCustomer = verify_session_customer($pdo);

if ($pdo) {
    $c = $pdo->query("SELECT * FROM cuahang LIMIT 1")->fetch();
    if ($c) $shop = array_merge($shop, $c);

    $workshops = $pdo->query("
        SELECT w.*, d.TenDM
        FROM workshop w
        JOIN danhmuc_workshop d ON d.MaDM = w.MaDM
        WHERE w.TrangThai = 'DANG_MO'
        ORDER BY w.MaWS
    ")->fetchAll();

    foreach ($workshops as &$w) {
        if (empty($w['HinhAnh'])) $w['HinhAnh'] = auto_img($w['TenWS']);
    }
    unset($w);
}

// Xác định workshop đang xem qua ?ws=...
$wsId = isset($_GET['ws']) ? (int)$_GET['ws'] : (isset($_POST['ma_ws']) ? (int)$_POST['ma_ws'] : 0);
if ($workshops) {
    foreach ($workshops as $w) {
        if ((int)$w['MaWS'] === $wsId) {
            $selectedWs = $w;
            break;
        }
    }
    if (!$selectedWs) {
        $selectedWs = $workshops[0];
        $wsId = (int)$selectedWs['MaWS'];
    }
}

// Xử lý các thao tác POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $action = $_POST['action'] ?? 'book_now';

    if ($action === 'clear_guest') {
        unset($_SESSION['MaKH'], $_SESSION['KhachHoTen'], $_SESSION['KhachEmail'], $_SESSION['KhachSDT']);
        $currentCustomer = null;
        $cartMsg = 'Đã xóa phiên khách tạm. Bạn có thể nhập thông tin khách mới.';
    } elseif ($action === 'cancel_booking' && $currentCustomer) {
        try {
            $maDatLich = (int)($_POST['ma_dat_lich'] ?? 0);
            $stmtCancel = $pdo->prepare("
                UPDATE dat_lich
                SET TrangThai = 'DA_HUY'
                WHERE MaDatLich = ? AND MaKH = ? AND TrangThai = 'CHO_THANH_TOAN'
            ");
            $stmtCancel->execute([$maDatLich, (int)$currentCustomer['MaKH']]);
            if ($stmtCancel->rowCount() > 0) {
                $cartMsg = 'Đã hủy đơn giữ chỗ và hoàn trả lại số chỗ trống.';
            }
        } catch (Throwable $ex) {
            $err = friendly_sql_error($ex);
        }
    } elseif ($action === 'remove_cart' && $currentCustomer) {
        try {
            $maLichXoa = (int)($_POST['ma_lich'] ?? 0);
            $stmtDel = $pdo->prepare("
                DELETE ct FROM ct_giohang_workshop ct
                JOIN giohang gh ON gh.MaGioHang = ct.MaGioHang
                WHERE gh.MaKH = ? AND ct.MaLich = ?
            ");
            $stmtDel->execute([(int)$currentCustomer['MaKH'], $maLichXoa]);
            $cartMsg = 'Đã xóa lịch khỏi giỏ hàng workshop.';
        } catch (Throwable $ex) {
            $err = friendly_sql_error($ex);
        }
    } elseif ($action === 'checkout_cart' && $currentCustomer) {
        // Quy trình 2.1.1: Xác nhận đặt tất cả lịch workshop đang có trong giỏ hàng (kích hoạt Trigger trg_dat_lich_bi)
        try {
            $pdo->beginTransaction();

            $stmtItems = $pdo->prepare("
                SELECT ct.MaGioHang, ct.MaLich, ct.SoNguoi, l.NgayToChuc, l.GioBatDau, l.GioKetThuc,
                       l.SoChoToiDa, l.GiaThamGia, l.TrangThai, w.TenWS,
                       (l.NgayToChuc < CURDATE() OR l.GioKetThuc <= l.GioBatDau) AS KhongHopLe
                FROM giohang gh
                JOIN ct_giohang_workshop ct ON ct.MaGioHang = gh.MaGioHang
                JOIN lich_workshop l ON l.MaLich = ct.MaLich
                JOIN workshop w ON w.MaWS = l.MaWS
                WHERE gh.MaKH = ?
                ORDER BY l.MaLich ASC
                FOR UPDATE
            ");
            $stmtItems->execute([(int)$currentCustomer['MaKH']]);
            $items = $stmtItems->fetchAll();

            if (!$items) {
                throw new Exception('Giỏ hàng workshop của bạn đang trống.');
            }

            $created = [];
            $maGioHang = (int)$items[0]['MaGioHang'];

            foreach ($items as $it) {
                if ($it['TrangThai'] !== 'MO_DANG_KY' || !empty($it['KhongHopLe'])) {
                    throw new Exception("Lịch \"{$it['TenWS']}\" ngày " . date('d/m/Y', strtotime($it['NgayToChuc'])) . " đã đóng đăng ký hoặc quá hạn. Vui lòng xóa khỏi giỏ.");
                }
                $cap = get_schedule_capacity($pdo, (int)$it['MaLich'], (int)$it['SoChoToiDa']);
                if ((int)$it['SoNguoi'] > $cap['con_lai']) {
                    throw new Exception("Lịch \"{$it['TenWS']}\" ngày " . date('d/m/Y', strtotime($it['NgayToChuc'])) . " chỉ còn {$cap['con_lai']} chỗ trống.");
                }

                $maXacNhan = 'WS-' . strtoupper(bin2hex(random_bytes(4)));
                $donGia = (float)$it['GiaThamGia'];
                $soNguoi = (int)$it['SoNguoi'];

                $stmtInsDl = $pdo->prepare("
                    INSERT INTO dat_lich (MaXacNhan, MaKH, MaLich, KenhDat, SoNguoi, DonGia, TrangThai, HanThanhToan)
                    VALUES (?, ?, ?, 'WEBSITE', ?, ?, 'CHO_THANH_TOAN', DATE_ADD(NOW(), INTERVAL 15 MINUTE))
                ");
                $stmtInsDl->execute([$maXacNhan, (int)$currentCustomer['MaKH'], (int)$it['MaLich'], $soNguoi, $donGia]);
                $newId = (int)$pdo->lastInsertId();

                $hanTT = $pdo->query("SELECT HanThanhToan FROM dat_lich WHERE MaDatLich = {$newId}")->fetchColumn();
                $created[] = [
                    'MaXacNhan'    => $maXacNhan,
                    'TenWS'        => $it['TenWS'],
                    'NgayToChuc'   => $it['NgayToChuc'],
                    'GioBatDau'    => substr($it['GioBatDau'], 0, 5),
                    'GioKetThuc'   => substr($it['GioKetThuc'], 0, 5),
                    'SoNguoi'      => $soNguoi,
                    'DonGia'       => $donGia,
                    'TongTien'     => $soNguoi * $donGia,
                    'HanThanhToan' => $hanTT,
                ];
            }

            // Xóa các mục workshop đã đặt khỏi giỏ
            $pdo->prepare("DELETE FROM ct_giohang_workshop WHERE MaGioHang = ?")->execute([$maGioHang]);
            $pdo->commit();
            $bookingSuccessList = $created;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err = friendly_sql_error($ex);
        }
    } elseif (($action === 'book_now' || $action === 'add_cart') && $selectedWs) {
        $maLich = (int)($_POST['ma_lich'] ?? 0);
        $soNguoi = (int)($_POST['so_nguoi'] ?? 0);
        $hoTen = trim($_POST['ho_ten'] ?? ($currentCustomer['HoTen'] ?? ''));
        $email = trim($_POST['email'] ?? ($currentCustomer['Email'] ?? ''));
        $sdt = trim($_POST['sdt'] ?? ($currentCustomer['SDT'] ?? ''));
        $ghiChu = trim($_POST['ghi_chu'] ?? '');

        if ($maLich <= 0) {
            $err = 'Vui lòng chọn một lịch tổ chức còn chỗ trống.';
        } elseif ($soNguoi <= 0 || $soNguoi > 20) {
            $err = 'Số người tham gia phải từ 1 đến 20.';
        } elseif (!$currentCustomer && ($hoTen === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $sdt === '')) {
            $err = 'Vui lòng nhập đầy đủ Họ tên, Email hợp lệ và Số điện thoại.';
        } elseif ($action === 'book_now') {
            // Đặt lịch ngay -> gọi trực tiếp Stored Procedure sp_dat_lich_workshop (kèm Trigger & bắt lỗi SQL)
            try {
                $stmtInfo = $pdo->prepare("
                    SELECT l.MaLich, l.NgayToChuc, l.GioBatDau, l.GioKetThuc, l.GiaThamGia, w.TenWS
                    FROM lich_workshop l
                    JOIN workshop w ON w.MaWS = l.MaWS
                    WHERE l.MaLich = ? AND l.MaWS = ?
                    LIMIT 1
                ");
                $stmtInfo->execute([$maLich, $wsId]);
                $lich = $stmtInfo->fetch();

                if (!$lich) {
                    throw new Exception('Lịch workshop không thuộc workshop bạn đang chọn.');
                }

                // Tìm hoặc tạo khách hàng (commit riêng trước khi gọi SP vì SP tự quản lý transaction)
                $pdo->beginTransaction();
                $cust = resolve_customer_in_tx($pdo, $currentCustomer, $hoTen, $email, $sdt);
                $pdo->commit();
                save_customer_session($cust);
                $currentCustomer = $cust;

                // Gọi Stored Procedure sp_dat_lich_workshop (tự khóa dòng FOR UPDATE + kiểm tra chỗ + kích hoạt Trigger)
                $spRes = call_sp_dat_lich(
                    $pdo,
                    (int)$cust['MaKH'],
                    $maLich,
                    $soNguoi,
                    'WEBSITE',
                    null,
                    $ghiChu !== '' ? $ghiChu : null
                );

                $bookingSuccessList[] = [
                    'MaXacNhan'    => $spRes['MaXacNhan'],
                    'TenWS'        => $lich['TenWS'],
                    'NgayToChuc'   => $lich['NgayToChuc'],
                    'GioBatDau'    => substr($lich['GioBatDau'], 0, 5),
                    'GioKetThuc'   => substr($lich['GioKetThuc'], 0, 5),
                    'SoNguoi'      => $soNguoi,
                    'DonGia'       => (float)$lich['GiaThamGia'],
                    'TongTien'     => (float)$spRes['TongTien'],
                    'HanThanhToan' => $spRes['HanThanhToan'],
                ];
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $err = friendly_sql_error($ex);
            }
        } else {
            // Quy trình 2.1.1: Thêm lịch workshop vào giỏ hàng
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    SELECT l.*, w.TenWS
                    FROM lich_workshop l
                    JOIN workshop w ON w.MaWS = l.MaWS
                    WHERE l.MaLich = ?
                      AND l.MaWS = ?
                      AND l.TrangThai = 'MO_DANG_KY'
                      AND l.NgayToChuc >= CURDATE()
                      AND l.GioKetThuc > l.GioBatDau
                    FOR UPDATE
                ");
                $stmt->execute([$maLich, $wsId]);
                $lich = $stmt->fetch();

                if (!$lich) {
                    throw new Exception('Lịch workshop không tồn tại, đã qua ngày tổ chức hoặc đã đóng đăng ký.');
                }

                $cap = get_schedule_capacity($pdo, $maLich, (int)$lich['SoChoToiDa']);
                $choConLai = $cap['con_lai'];

                if ($soNguoi > $choConLai) {
                    throw new Exception("Rất tiếc, buổi học này chỉ còn {$choConLai} chỗ trống.");
                }

                $cust = resolve_customer_in_tx($pdo, $currentCustomer, $hoTen, $email, $sdt);
                $maKH = (int)$cust['MaKH'];
                $donGia = (float)$lich['GiaThamGia'];

                $stmtGh = $pdo->prepare("SELECT MaGioHang FROM giohang WHERE MaKH = ? LIMIT 1");
                $stmtGh->execute([$maKH]);
                $maGioHang = (int)$stmtGh->fetchColumn();
                if ($maGioHang <= 0) {
                    $pdo->prepare("INSERT INTO giohang (MaKH) VALUES (?)")->execute([$maKH]);
                    $maGioHang = (int)$pdo->lastInsertId();
                }

                $stmtCur = $pdo->prepare("SELECT SoNguoi FROM ct_giohang_workshop WHERE MaGioHang = ? AND MaLich = ?");
                $stmtCur->execute([$maGioHang, $maLich]);
                $soTrongGio = (int)$stmtCur->fetchColumn();
                $tongMoi = $soTrongGio + $soNguoi;
                if ($tongMoi > $choConLai) {
                    throw new Exception("Trong giỏ đã có {$soTrongGio} chỗ cho buổi này. Tổng cộng ({$tongMoi}) vượt quá {$choConLai} chỗ còn trống.");
                }

                $stmtCart = $pdo->prepare("
                    INSERT INTO ct_giohang_workshop (MaGioHang, MaLich, SoNguoi, DonGia)
                    VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE SoNguoi = VALUES(SoNguoi), DonGia = VALUES(DonGia)
                ");
                $stmtCart->execute([$maGioHang, $maLich, $tongMoi, $donGia]);

                $pdo->commit();
                save_customer_session($cust);
                $currentCustomer = $cust;
                $cartMsg = "Đã thêm lịch workshop \"{$lich['TenWS']}\" ({$tongMoi} người) vào giỏ hàng bên dưới!";
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $err = friendly_sql_error($ex);
            }
        }
    }
}

// Tra cứu nhanh theo mã xác nhận hoặc email (GET ?tra_cuu=...)
$traCuu = trim($_GET['tra_cuu'] ?? '');
$postedMaLich = isset($_POST['ma_lich']) ? (int)$_POST['ma_lich'] : 0;

if ($pdo && $selectedWs) {
    // 1. Lấy lịch workshop + số chỗ đã đặt + tỷ lệ lấp đầy (Bảng 2 STT 2 & 8)
    $stmtLich = $pdo->prepare("
        SELECT l.*,
          COALESCE((
            SELECT SUM(dl.SoNguoi)
            FROM dat_lich dl
            WHERE dl.MaLich = l.MaLich
              AND (
                dl.TrangThai IN ('DA_XAC_NHAN', 'HOAN_THANH')
                OR (dl.TrangThai = 'CHO_THANH_TOAN' AND (dl.HanThanhToan IS NULL OR dl.HanThanhToan > NOW()))
              )
          ), 0) AS DaDat
        FROM lich_workshop l
        WHERE l.MaWS = ?
          AND l.TrangThai = 'MO_DANG_KY'
          AND l.NgayToChuc >= CURDATE()
          AND l.GioKetThuc > l.GioBatDau
        ORDER BY l.NgayToChuc ASC, l.GioBatDau ASC
    ");
    $stmtLich->execute([$wsId]);
    $schedules = $stmtLich->fetchAll();

    // 2. Gợi ý các workshop khác phù hợp (ưu tiên cùng danh mục, có lịch mở, gần mức giá)
    $stmtRec = $pdo->prepare("
        SELECT w.*, d.TenDM,
          (SELECT COUNT(*) FROM lich_workshop l WHERE l.MaWS = w.MaWS AND l.TrangThai = 'MO_DANG_KY' AND l.NgayToChuc >= CURDATE()) AS SoLichMo
        FROM workshop w
        JOIN danhmuc_workshop d ON d.MaDM = w.MaDM
        WHERE w.TrangThai = 'DANG_MO' AND w.MaWS <> ?
        ORDER BY (w.MaDM = ?) DESC, SoLichMo DESC, ABS(w.GiaThamKhao - ?) ASC
        LIMIT 3
    ");
    $stmtRec->execute([$wsId, (int)$selectedWs['MaDM'], (float)$selectedWs['GiaThamKhao']]);
    $recommended = $stmtRec->fetchAll();
    foreach ($recommended as &$rw) {
        if (empty($rw['HinhAnh'])) $rw['HinhAnh'] = auto_img($rw['TenWS']);
    }
    unset($rw);

    // 3. Lấy giỏ hàng workshop của khách hiện tại (từ giohang & ct_giohang_workshop)
    if ($currentCustomer) {
        $stmtC = $pdo->prepare("
            SELECT ct.MaLich, ct.SoNguoi, ct.DonGia, (ct.SoNguoi * ct.DonGia) AS ThanhTien,
                   l.NgayToChuc, l.GioBatDau, l.GioKetThuc, w.MaWS, w.TenWS
            FROM giohang gh
            JOIN ct_giohang_workshop ct ON ct.MaGioHang = gh.MaGioHang
            JOIN lich_workshop l ON l.MaLich = ct.MaLich
            JOIN workshop w ON w.MaWS = l.MaWS
            WHERE gh.MaKH = ?
            ORDER BY l.NgayToChuc ASC, l.GioBatDau ASC
        ");
        $stmtC->execute([(int)$currentCustomer['MaKH']]);
        $cartItems = $stmtC->fetchAll();
    }

    // 4. Tra cứu lịch đặt (theo Mã xác nhận / Email, hoặc đơn của khách hiện tại)
    if ($traCuu !== '') {
        $stmtB = $pdo->prepare("
            SELECT dl.*, l.NgayToChuc, l.GioBatDau, l.GioKetThuc, w.TenWS, w.MaWS, tk.HoTen, tk.Email,
                   (dl.TrangThai = 'CHO_THANH_TOAN' AND dl.HanThanhToan IS NOT NULL AND dl.HanThanhToan <= NOW()) AS DaHetHan
            FROM dat_lich dl
            JOIN lich_workshop l ON l.MaLich = dl.MaLich
            JOIN workshop w ON w.MaWS = l.MaWS
            JOIN khachhang kh ON kh.MaKH = dl.MaKH
            JOIN taikhoan tk ON tk.MaTK = kh.MaTK
            WHERE dl.MaXacNhan = ? OR tk.Email = ?
            ORDER BY dl.NgayDat DESC
            LIMIT 10
        ");
        $stmtB->execute([$traCuu, $traCuu]);
        $myBookings = $stmtB->fetchAll();
    } elseif ($currentCustomer) {
        $stmtB = $pdo->prepare("
            SELECT dl.*, l.NgayToChuc, l.GioBatDau, l.GioKetThuc, w.TenWS, w.MaWS, tk.HoTen, tk.Email,
                   (dl.TrangThai = 'CHO_THANH_TOAN' AND dl.HanThanhToan IS NOT NULL AND dl.HanThanhToan <= NOW()) AS DaHetHan
            FROM dat_lich dl
            JOIN lich_workshop l ON l.MaLich = dl.MaLich
            JOIN workshop w ON w.MaWS = l.MaWS
            JOIN khachhang kh ON kh.MaKH = dl.MaKH
            JOIN taikhoan tk ON tk.MaTK = kh.MaTK
            WHERE dl.MaKH = ?
            ORDER BY dl.NgayDat DESC
            LIMIT 10
        ");
        $stmtB->execute([(int)$currentCustomer['MaKH']]);
        $myBookings = $stmtB->fetchAll();
    }
}

// Xác định trước có ít nhất 1 lịch còn chỗ trống hay không
$hasAvailableSchedule = false;
foreach ($schedules as $s) {
    if (((int)$s['SoChoToiDa'] - (int)$s['DaDat']) > 0) {
        $hasAvailableSchedule = true;
        break;
    }
}

$gio = substr($shop['GioMoCua'], 0, 5) . ' – ' . substr($shop['GioDongCua'], 0, 5);
$v = @filemtime(__DIR__ . '/assets/css/style.css');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Đặt lịch Workshop – <?= e($shop['TenCH']) ?></title>
<link rel="stylesheet" href="assets/css/style.css?v=<?= $v ?>">
<style>
  .page-head { padding: 36px 0 22px; display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; }
  .page-head h1 { font-size: clamp(28px, 4vw, 44px); color: var(--ac); margin-bottom: 6px; }
  .page-head p { color: var(--mute); font-size: 16px; }
  .btn-link { display: inline-block; padding: 10px 18px; border-radius: 980px; background: #fff; border: 1px solid #d2d2d7; font-size: 14px; font-weight: 600; }
  .btn-link:hover { border-color: var(--ac); color: var(--ac); }
  .ws-tabs { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 24px; }
  .ws-tab { padding: 8px 16px; border-radius: 980px; background: #fff; font-size: 14px; font-weight: 500; border: 1px solid #e5e5ea; transition: .2s; }
  .ws-tab.active, .ws-tab:hover { background: var(--ac); color: #fff; border-color: var(--ac); }
  .book-grid { display: grid; grid-template-columns: 1fr 1.15fr; gap: 24px; margin-bottom: 42px; }
  .box { background: #fff; border-radius: 24px; padding: 26px; box-shadow: 0 4px 20px rgba(0,0,0,.04); }
  .ws-cover { width: 100%; height: 240px; border-radius: 16px; overflow: hidden; background: var(--gray); display: grid; place-items: center; font-size: 72px; margin-bottom: 18px; }
  .ws-cover img { width: 100%; height: 100%; object-fit: cover; }
  .badge { display: inline-block; padding: 4px 10px; border-radius: 980px; font-size: 12px; font-weight: 600; background: #f3e6ea; color: var(--ac); margin-bottom: 8px; margin-right: 6px; }
  .badge-info { background: #eff8ff; color: #175cd3; }
  .meta-list { margin-top: 16px; display: grid; gap: 10px; font-size: 14px; color: #333; padding-top: 14px; border-top: 1px solid #f0f0f2; }
  .lich-list { display: grid; gap: 10px; margin: 14px 0 20px; }
  .lich-item { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 16px; border: 1.5px solid #e5e5ea; border-radius: 14px; cursor: pointer; transition: .15s; }
  .lich-item:hover { border-color: var(--ac); }
  .lich-item.disabled { opacity: .55; cursor: not-allowed; background: #fafafa; }
  .lich-left { display: flex; align-items: center; gap: 10px; }
  .seat-right { text-align: right; }
  .seat-ok { color: #1d6b32; font-weight: 600; font-size: 13px; }
  .seat-low { color: #b54708; font-weight: 600; font-size: 13px; }
  .seat-full { color: #b42318; font-weight: 600; font-size: 13px; }
  .fill-note { font-size: 11px; color: var(--mute); margin-top: 2px; }
  .field { margin-bottom: 14px; }
  .field label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
  .field input, .field textarea { width: 100%; padding: 11px 13px; border: 1px solid #d2d2d7; border-radius: 12px; font: inherit; font-size: 14px; }
  .row2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  .guest-bar { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; background: #f8f9fb; padding: 10px 14px; border-radius: 12px; font-size: 13px; color: #344054; margin-bottom: 14px; }
  .total-bar { background: var(--gray); border-radius: 14px; padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; margin: 16px 0; font-weight: 600; }
  .total-bar strong { font-size: 20px; color: var(--ac); }
  .btn-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
  .btn-submit { width: 100%; padding: 14px; border: 0; border-radius: 14px; background: var(--ac); color: #fff; font-size: 15px; font-weight: 600; cursor: pointer; }
  .btn-cart { width: 100%; padding: 14px; border: 1.5px solid var(--ac); border-radius: 14px; background: #fff; color: var(--ac); font-size: 15px; font-weight: 600; cursor: pointer; }
  .btn-submit:hover, .btn-cart:hover { opacity: .9; }
  .btn-submit:disabled, .btn-cart:disabled { opacity: .45; cursor: not-allowed; }
  .alert-err { background: #fef3f2; color: #b42318; border: 1px solid #fecdca; padding: 12px 14px; border-radius: 12px; margin-bottom: 16px; font-size: 14px; }
  .alert-ok { background: #ecfdf3; color: #067647; border: 1px solid #abefc6; padding: 20px; border-radius: 18px; margin-bottom: 24px; }
  .alert-ok h3 { margin-bottom: 10px; font-size: 20px; }
  .alert-ok p { margin-bottom: 6px; font-size: 15px; }
  .sec-title { font-size: 22px; font-weight: 700; color: var(--ac); margin: 8px 0 16px; }
  .tbl-wrap { overflow-x: auto; }
  table.tb { width: 100%; border-collapse: collapse; font-size: 14px; }
  table.tb th, table.tb td { padding: 12px 10px; border-bottom: 1px solid #ececf0; text-align: left; }
  table.tb th { color: var(--mute); font-weight: 600; font-size: 12px; text-transform: uppercase; }
  .pill { display: inline-block; padding: 4px 10px; border-radius: 980px; font-size: 12px; font-weight: 600; }
  .btn-sm { padding: 6px 12px; border-radius: 8px; border: 1px solid #d2d2d7; background: #fff; cursor: pointer; font-size: 12px; font-weight: 600; }
  .btn-sm.danger { color: #b42318; border-color: #fecdca; }
  .cart-foot { display: flex; justify-content: space-between; align-items: center; gap: 14px; flex-wrap: wrap; margin-top: 16px; padding-top: 14px; border-top: 1px solid #ececf0; }
  .lookup-form { display: flex; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; }
  .lookup-form input { flex: 1; min-width: 220px; padding: 10px 14px; border: 1px solid #d2d2d7; border-radius: 12px; font-size: 14px; }
  .lookup-form button { padding: 10px 18px; border: 0; border-radius: 12px; background: var(--blue); color: #fff; font-weight: 600; cursor: pointer; }
  .rec-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; margin-bottom: 60px; }
  .rec-card { background: #fff; border-radius: 20px; overflow: hidden; box-shadow: 0 4px 16px rgba(0,0,0,.04); display: flex; flex-direction: column; transition: transform .2s; }
  .rec-card:hover { transform: translateY(-3px); }
  .rec-pic { height: 150px; background: var(--gray); display: grid; place-items: center; font-size: 52px; }
  .rec-pic img { width: 100%; height: 100%; object-fit: cover; }
  .rec-body { padding: 16px; }
  .rec-body h3 { font-size: 18px; margin: 6px 0; }
  .rec-body p { font-size: 13px; color: var(--mute); }
  @media(max-width: 860px) { .book-grid, .row2, .btn-row, .rec-grid { grid-template-columns: 1fr; } }
</style>
</head>
<body>

<nav class="nav"><ul class="menu">
  <li class="logo"><a href="index.php">✿</a></li>
  <li><a href="index.php">Trang chủ</a></li>
  <li><a href="index.php#gioi-thieu">Giới thiệu</a></li>
  <li class="has-sub"><a href="workshop.php">Dịch vụ workshop</a>
    <ul class="sub"><?php foreach ($workshops as $w): ?><li><a href="dat-lich.php?ws=<?= (int)$w['MaWS'] ?>"><?= icon($w['TenWS']) ?> <?= e($w['TenWS']) ?></a></li><?php endforeach; ?></ul></li>
  <li><a href="index.php#khong-gian">Không gian</a></li>
  <li><a href="dat-lich.php">Đặt lịch</a></li>
  <li><a href="san-pham.php">Cửa hàng sản phẩm</a></li>
  <li><a href="index.php#lien-he">Hỗ trợ / Liên hệ</a></li>
  <li class="has-sub"><a href="#">Đăng nhập / Đăng ký</a>
    <ul class="sub"><li><a href="dang-nhap.php">Đăng nhập</a></li><li><a href="dang-ky.php">Đăng ký</a></li></ul></li>
</ul><button class="burger">☰</button></nav>

<main class="wrap">
  <header class="page-head">
    <div>
      <h1>Chi tiết &amp; Đặt lịch Workshop</h1>
      <p>Kiểm tra số chỗ còn trống theo thời gian thực, thêm vào giỏ hoặc đặt giữ chỗ ngay.</p>
    </div>
    <a class="btn-link" href="workshop.php">🔍 Tìm kiếm &amp; Lọc Workshop</a>
  </header>

  <?php if (!$pdo): ?>
    <div class="alert-err">Chưa kết nối được cơ sở dữ liệu MySQL (<code>workshop_db</code>). Vui lòng bật MySQL trong XAMPP.</div>
  <?php elseif (!$workshops): ?>
    <div class="alert-err">Hiện chưa có workshop nào đang mở trong cơ sở dữ liệu.</div>
  <?php else: ?>

    <?php if ($bookingSuccessList): ?>
      <div class="alert-ok">
        <h3>🎉 Đặt lịch thành công! (<?= count($bookingSuccessList) ?> lịch)</h3>
        <?php foreach ($bookingSuccessList as $bk): ?>
          <div style="padding:10px 0; border-top:1px solid #abefc6;">
            <p><strong>Mã xác nhận:</strong> <?= e($bk['MaXacNhan']) ?> · <strong>Workshop:</strong> <?= e($bk['TenWS']) ?></p>
            <p><strong>Thời gian:</strong> <?= date('d/m/Y', strtotime($bk['NgayToChuc'])) ?> (<?= e($bk['GioBatDau']) ?> – <?= e($bk['GioKetThuc']) ?>) · <strong>Số người:</strong> <?= (int)$bk['SoNguoi'] ?> × <?= vnd($bk['DonGia']) ?> = <strong><?= vnd($bk['TongTien']) ?></strong></p>
            <p style="margin-bottom:0;"><strong>Trạng thái:</strong> Chờ thanh toán (giữ chỗ đến <?= date('H:i d/m/Y', strtotime($bk['HanThanhToan'])) ?>)</p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($cartMsg): ?>
      <div class="alert-ok" style="padding:14px 18px;">
        ✅ <?= e($cartMsg) ?>
      </div>
    <?php endif; ?>

    <!-- Chọn nhanh giữa các Workshop -->
    <div class="ws-tabs">
      <?php foreach ($workshops as $w): ?>
        <a class="ws-tab <?= (int)$w['MaWS'] === $wsId ? 'active' : '' ?>" href="dat-lich.php?ws=<?= (int)$w['MaWS'] ?>">
          <?= icon($w['TenWS']) ?> <?= e($w['TenWS']) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="book-grid">
      <!-- CỘT TRÁI: CHI TIẾT WORKSHOP -->
      <section class="box">
        <div class="ws-cover">
          <?php if ($selectedWs['HinhAnh']): ?>
            <img src="<?= e($selectedWs['HinhAnh']) ?>" alt="<?= e($selectedWs['TenWS']) ?>">
          <?php else: ?>
            <span><?= icon($selectedWs['TenWS']) ?></span>
          <?php endif; ?>
        </div>
        <span class="badge"><?= e($selectedWs['TenDM']) ?></span>
        <?php if (!empty($selectedWs['CanHoanThien'])): ?>
          <span class="badge badge-info">Có hoàn thiện tại xưởng</span>
        <?php endif; ?>
        <?php if (!empty($selectedWs['ChoPhepKyGuiOnline'])): ?>
          <span class="badge badge-info">Hỗ trợ ký gửi bán</span>
        <?php endif; ?>

        <h2 style="font-size:26px; margin-bottom:8px;"><?= e($selectedWs['TenWS']) ?></h2>
        <p style="color:var(--mute); font-size:15px;"><?= e($selectedWs['MoTa'] ?: 'Trải nghiệm thủ công cùng nghệ nhân hướng dẫn tận tình.') ?></p>
        <div class="meta-list">
          <div>⏱ <strong>Thời lượng:</strong> <?= (int)$selectedWs['ThoiLuong'] ?> phút</div>
          <div>💰 <strong>Giá tham khảo:</strong> Từ <?= vnd($selectedWs['GiaThamKhao']) ?> / người</div>
          <div>📍 <strong>Địa điểm:</strong> <?= e($shop['TenCH']) ?> — <?= e($shop['DiaChi']) ?></div>
          <div>🕒 <strong>Giờ mở cửa:</strong> <?= e($gio) ?> · Hotline: <?= e($shop['SDT']) ?></div>
        </div>
      </section>

      <!-- CỘT PHẢI: CHỌN LỊCH, KIỂM TRA CHỖ TRỐNG & ĐĂNG KÝ -->
      <section class="box">
        <h2 style="font-size:22px; margin-bottom:6px;">Chọn lịch, số người &amp; Đăng ký</h2>
        <p style="color:var(--mute); font-size:14px;">Số chỗ còn trống và tỷ lệ lấp đầy được cập nhật trực tiếp từ CSDL.</p>

        <?php if ($err): ?>
          <div class="alert-err" style="margin-top:12px;"><?= e($err) ?></div>
        <?php endif; ?>

        <?php if (!$schedules): ?>
          <p style="margin-top:18px; color:var(--mute);">Workshop này hiện chưa có lịch mở đăng ký sắp tới. Bạn có thể chọn workshop gợi ý bên dưới nhé.</p>
        <?php else: ?>
          <?php if ($currentCustomer): ?>
            <div class="guest-bar" style="margin-top:12px;">
              <div>
                Đang đặt với: <strong><?= e($currentCustomer['HoTen']) ?></strong> (<?= e($currentCustomer['Email']) ?>)
              </div>
              <form method="POST" action="dat-lich.php?ws=<?= $wsId ?>" style="margin:0;">
                <input type="hidden" name="action" value="clear_guest">
                <button type="submit" class="btn-sm">Đổi khách</button>
              </form>
            </div>
          <?php endif; ?>

          <form method="POST" action="dat-lich.php?ws=<?= $wsId ?>" id="booking-form">
            <input type="hidden" name="ma_ws" value="<?= $wsId ?>">

            <div class="lich-list">
              <?php
              $defaultMaLich = 0;
              foreach ($schedules as $tmpS) {
                if (((int)$tmpS['SoChoToiDa'] - (int)$tmpS['DaDat']) <= 0) continue;
                if ($defaultMaLich === 0) $defaultMaLich = (int)$tmpS['MaLich'];
                if ($postedMaLich > 0 && $postedMaLich === (int)$tmpS['MaLich']) {
                  $defaultMaLich = (int)$tmpS['MaLich'];
                  break;
                }
              }
              foreach ($schedules as $s):
                $toiDa = max(1, (int)$s['SoChoToiDa']);
                $daDat = (int)$s['DaDat'];
                $con = max(0, $toiDa - $daDat);
                $tyLe = min(100, (int)round(($daDat / $toiDa) * 100));
                $full = $con <= 0;
                $isSelected = !$full && ((int)$s['MaLich'] === $defaultMaLich);
              ?>
                <label class="lich-item <?= $full ? 'disabled' : '' ?>">
                  <div class="lich-left">
                    <input type="radio"
                           name="ma_lich"
                           value="<?= (int)$s['MaLich'] ?>"
                           data-price="<?= (float)$s['GiaThamGia'] ?>"
                           data-max="<?= $con ?>"
                           <?= $full ? 'disabled' : ($isSelected ? 'checked' : '') ?>>
                    <div>
                      <strong><?= date('d/m/Y', strtotime($s['NgayToChuc'])) ?></strong>
                      <div style="font-size:13px; color:var(--mute);">
                        <?= substr($s['GioBatDau'], 0, 5) ?> – <?= substr($s['GioKetThuc'], 0, 5) ?> · <?= vnd($s['GiaThamGia']) ?>/người
                      </div>
                    </div>
                  </div>
                  <div class="seat-right">
                    <div class="<?= $full ? 'seat-full' : ($con <= 3 ? 'seat-low' : 'seat-ok') ?>">
                      <?= $full ? 'Hết chỗ' : "Còn {$con}/{$toiDa} chỗ" ?>
                    </div>
                    <div class="fill-note">Lấp đầy: <?= $tyLe ?>%</div>
                  </div>
                </label>
              <?php endforeach; ?>
            </div>

            <?php if (!$hasAvailableSchedule): ?>
              <div class="alert-err">Tất cả các buổi sắp tới của workshop này đã hết chỗ. Bạn hãy chọn workshop khác gợi ý bên dưới nhé.</div>
            <?php else: ?>
              <div class="field">
                <label for="so_nguoi">Số người tham gia</label>
                <input type="number" id="so_nguoi" name="so_nguoi" min="1" max="20" value="<?= max(1, (int)($_POST['so_nguoi'] ?? 1)) ?>" required>
              </div>

              <?php if (!$currentCustomer): ?>
                <div class="row2">
                  <div class="field">
                    <label for="ho_ten">Họ và tên *</label>
                    <input type="text" id="ho_ten" name="ho_ten" value="<?= e($_POST['ho_ten'] ?? '') ?>" placeholder="Nguyễn Văn A" required>
                  </div>
                  <div class="field">
                    <label for="sdt">Số điện thoại *</label>
                    <input type="text" id="sdt" name="sdt" value="<?= e($_POST['sdt'] ?? '') ?>" placeholder="0901234567" required>
                  </div>
                </div>
                <div class="field">
                  <label for="email">Email nhận mã xác nhận *</label>
                  <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="email@example.com" required>
                </div>
              <?php endif; ?>

              <div class="field">
                <label for="ghi_chu">Ghi chú (tuỳ chọn)</label>
                <textarea id="ghi_chu" name="ghi_chu" rows="2" placeholder="Ví dụ: Đi nhóm bạn, cần hỗ trợ người mới..."><?= e($_POST['ghi_chu'] ?? '') ?></textarea>
              </div>

              <div class="total-bar">
                <span>Tổng tiền (= Đơn giá × Số người)</span>
                <strong id="tong-tien">0đ</strong>
              </div>

              <div class="btn-row">
                <button type="submit" name="action" value="add_cart" class="btn-cart">🛒 Thêm vào giỏ hàng</button>
                <button type="submit" name="action" value="book_now" class="btn-submit">Xác nhận đặt lịch</button>
              </div>
            <?php endif; ?>
          </form>
        <?php endif; ?>
      </section>
    </div>

    <!-- GIỎ HÀNG WORKSHOP HIỆN TẠI (Quy trình 2.1.1) -->
    <?php if ($cartItems): ?>
      <section class="box" style="margin-bottom:28px;">
        <h2 class="sec-title" style="margin-top:0;">🛒 Giỏ hàng Workshop của bạn</h2>
        <div class="tbl-wrap">
          <table class="tb">
            <thead>
              <tr>
                <th>Workshop</th>
                <th>Lịch học</th>
                <th>Số người</th>
                <th>Đơn giá</th>
                <th>Thành tiền</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php $tongGio = 0; foreach ($cartItems as $ci): $tongGio += (float)$ci['ThanhTien']; ?>
                <tr>
                  <td><a href="dat-lich.php?ws=<?= (int)$ci['MaWS'] ?>" style="font-weight:600; color:var(--ac);"><?= e($ci['TenWS']) ?></a></td>
                  <td><?= date('d/m/Y', strtotime($ci['NgayToChuc'])) ?> (<?= substr($ci['GioBatDau'], 0, 5) ?> – <?= substr($ci['GioKetThuc'], 0, 5) ?>)</td>
                  <td><?= (int)$ci['SoNguoi'] ?></td>
                  <td><?= vnd($ci['DonGia']) ?></td>
                  <td><strong><?= vnd($ci['ThanhTien']) ?></strong></td>
                  <td>
                    <form method="POST" action="dat-lich.php?ws=<?= $wsId ?>" style="margin:0;">
                      <input type="hidden" name="action" value="remove_cart">
                      <input type="hidden" name="ma_lich" value="<?= (int)$ci['MaLich'] ?>">
                      <button type="submit" class="btn-sm danger">Xóa</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="cart-foot">
          <div style="font-size:16px;">
            Tổng tiền giỏ workshop: <strong style="color:var(--ac); font-size:20px;"><?= vnd($tongGio) ?></strong>
          </div>
          <form method="POST" action="dat-lich.php?ws=<?= $wsId ?>" style="margin:0;">
            <input type="hidden" name="action" value="checkout_cart">
            <button type="submit" class="btn-submit" style="width:auto; padding:12px 24px;">Đặt toàn bộ lịch trong giỏ</button>
          </form>
        </div>
      </section>
    <?php endif; ?>

    <!-- TRA CỨU LỊCH ĐẶT CỦA KHÁCH HÀNG (Bảng 3 STT 5) -->
    <section class="box" style="margin-bottom:42px;">
      <h2 class="sec-title" style="margin-top:0;">📋 Tra cứu lịch đặt của bạn</h2>
      <form method="GET" action="dat-lich.php" class="lookup-form">
        <input type="hidden" name="ws" value="<?= $wsId ?>">
        <input type="text" name="tra_cuu" value="<?= e($traCuu) ?>" placeholder="Nhập Mã xác nhận (VD: WS-TEST-01) hoặc Email để tra cứu...">
        <button type="submit">Tra cứu</button>
      </form>

      <?php if (!$myBookings): ?>
        <p style="color:var(--mute); font-size:14px;">Chưa có đơn đặt lịch nào được hiển thị. Hãy đặt lịch hoặc nhập mã xác nhận / email ở trên.</p>
      <?php else: ?>
        <div class="tbl-wrap">
          <table class="tb">
            <thead>
              <tr>
                <th>Mã xác nhận</th>
                <th>Workshop</th>
                <th>Ngày &amp; Giờ</th>
                <th>Số người</th>
                <th>Tổng tiền</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($myBookings as $b): [$lb, $colTxt, $colBg] = label_trang_thai_dl($b); ?>
                <tr>
                  <td><strong><?= e($b['MaXacNhan']) ?></strong></td>
                  <td><a href="dat-lich.php?ws=<?= (int)$b['MaWS'] ?>"><?= e($b['TenWS']) ?></a></td>
                  <td><?= date('d/m/Y', strtotime($b['NgayToChuc'])) ?> (<?= substr($b['GioBatDau'], 0, 5) ?>–<?= substr($b['GioKetThuc'], 0, 5) ?>)</td>
                  <td><?= (int)$b['SoNguoi'] ?></td>
                  <td><strong><?= vnd($b['TongTien']) ?></strong></td>
                  <td><span class="pill" style="color:<?= $colTxt ?>; background:<?= $colBg ?>;"><?= e($lb) ?></span></td>
                  <td>
                    <?php if ($b['TrangThai'] === 'CHO_THANH_TOAN' && empty($b['DaHetHan']) && $currentCustomer && (int)$b['MaKH'] === (int)$currentCustomer['MaKH']): ?>
                      <form method="POST" action="dat-lich.php?ws=<?= $wsId ?>" style="margin:0;">
                        <input type="hidden" name="action" value="cancel_booking">
                        <input type="hidden" name="ma_dat_lich" value="<?= (int)$b['MaDatLich'] ?>">
                        <button type="submit" class="btn-sm danger" onclick="return confirm('Hủy giữ chỗ đơn này?')">Hủy giữ chỗ</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <!-- KHUYẾN NGHỊ WORKSHOP PHÙ HỢP -->
    <?php if ($recommended): ?>
      <section>
        <h2 class="sec-title">✨ Gợi ý Workshop phù hợp khác</h2>
        <div class="rec-grid">
          <?php foreach ($recommended as $rw): ?>
            <a class="rec-card" href="dat-lich.php?ws=<?= (int)$rw['MaWS'] ?>">
              <div class="rec-pic">
                <?php if ($rw['HinhAnh']): ?>
                  <img src="<?= e($rw['HinhAnh']) ?>" alt="<?= e($rw['TenWS']) ?>">
                <?php else: ?>
                  <span><?= icon($rw['TenWS']) ?></span>
                <?php endif; ?>
              </div>
              <div class="rec-body">
                <span class="badge"><?= e($rw['TenDM']) ?></span>
                <h3><?= e($rw['TenWS']) ?></h3>
                <p>⏱ <?= (int)$rw['ThoiLuong'] ?> phút · Từ <?= vnd($rw['GiaThamKhao']) ?> · <?= (int)$rw['SoLichMo'] ?> lịch mở</p>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

  <?php endif; ?>
</main>

<footer id="lien-he" class="foot"><div class="wrap">
  <p>Giá hiển thị đã gồm thuế. Hotline: <?= e($shop['SDT']) ?> · <?= e($shop['DiaChi']) ?> · <?= e($gio) ?></p>
  <p>© 2026 <?= e($shop['TenCH']) ?>. Bảo lưu mọi quyền.</p>
</div></footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script>
  window.SHOP = { gio: <?= json_encode($gio) ?>, sdt: <?= json_encode($shop['SDT']) ?> };
  function updateTotal(clamp) {
    var radio = document.querySelector('input[name="ma_lich"]:checked');
    var qtyInput = document.getElementById('so_nguoi');
    var totalEl = document.getElementById('tong-tien');
    if (!radio || !qtyInput || !totalEl) return;
    var max = parseInt(radio.dataset.max || '1', 10);
    if (max > 0) {
      qtyInput.max = max;
      if (clamp && parseInt(qtyInput.value || '1', 10) > max) {
        qtyInput.value = max;
      }
    }
    var qty = Math.max(1, parseInt(qtyInput.value || '1', 10));
    var price = parseFloat(radio.dataset.price || '0');
    totalEl.textContent = (qty * price).toLocaleString('vi-VN') + 'đ';
  }
  document.querySelectorAll('input[name="ma_lich"]').forEach(function (r) {
    r.addEventListener('change', function () { updateTotal(true); });
  });
  var qtyEl = document.getElementById('so_nguoi');
  if (qtyEl) qtyEl.addEventListener('input', function () { updateTotal(false); });
  updateTotal(false);
</script>
<script src="assets/js/main.js"></script>
</body>
</html>
