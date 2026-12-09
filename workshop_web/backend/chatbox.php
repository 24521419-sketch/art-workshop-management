<?php
// API chatbox tu van (tra JSON). Luu hoi thoai vao cuoc_tro_chuyen / tin_nhan,
// tra loi tu dong theo tu khoa bang du lieu that trong CSDL, va chuyen cho nhan vien
// (yeucau_hotro) khi khach yeu cau hoac bot khong tra loi duoc.
//
//   GET  chatbox.php?action=history        -> lich su hoi thoai cua phien hien tai
//   POST chatbox.php  action=send  noidung=... csrf=...   -> gui tin nhan, nhan tra loi
//   POST chatbox.php  action=handoff csrf=...             -> yeu cau gap nhan vien
require_once __DIR__ . '/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out(array $data, int $code = 200): never {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---- Phien chat: moi trinh duyet (session) co 1 cuoc tro chuyen ----
function chat_id(PDO $pdo): int {
    if (empty($_SESSION['chat_phien'])) $_SESSION['chat_phien'] = bin2hex(random_bytes(16));
    $phien = $_SESSION['chat_phien'];
    $st = $pdo->prepare('SELECT MaCuocTroChuyen FROM cuoc_tro_chuyen WHERE MaPhien = ?');
    $st->execute([$phien]);
    $id = $st->fetchColumn();
    if ($id) return (int)$id;

    $maKH = null;
    if (!empty($_SESSION['MaTK'])) {
        $st = $pdo->prepare('SELECT MaKH FROM khachhang WHERE MaTK = ?');
        $st->execute([(int)$_SESSION['MaTK']]);
        $maKH = $st->fetchColumn() ?: null;
    }
    // INSERT IGNORE + doc lai: an toan khi 2 request dau tien den cung luc
    $pdo->prepare('INSERT IGNORE INTO cuoc_tro_chuyen (MaKH, MaPhien) VALUES (?, ?)')->execute([$maKH, $phien]);
    $st = $pdo->prepare('SELECT MaCuocTroChuyen FROM cuoc_tro_chuyen WHERE MaPhien = ?');
    $st->execute([$phien]);
    return (int)$st->fetchColumn();
}
function them_tin(PDO $pdo, int $chat, string $nguoiGui, string $noiDung, ?int $maTK = null): void {
    $pdo->prepare('INSERT INTO tin_nhan (MaCuocTroChuyen, MaTK, NguoiGui, NoiDung) VALUES (?,?,?,?)')
        ->execute([$chat, $maTK, $nguoiGui, $noiDung]);
}
function dang_cho_nv(PDO $pdo, int $chat): bool {
    $st = $pdo->prepare("SELECT COUNT(*) FROM yeucau_hotro WHERE MaCuocTroChuyen = ? AND TrangThai IN ('CHO_TIEP_NHAN','DANG_XU_LY')");
    $st->execute([$chat]);
    return (bool)$st->fetchColumn();
}
function tao_yeu_cau(PDO $pdo, int $chat, string $lyDo): bool {
    if (dang_cho_nv($pdo, $chat)) return false;
    $pdo->prepare('INSERT INTO yeucau_hotro (MaCuocTroChuyen, LyDo) VALUES (?, ?)')
        ->execute([$chat, mb_substr($lyDo, 0, 1000)]);
    return true;
}

// ---- Chuan hoa tieng Viet khong dau de so khop tu khoa ----
function khong_dau(string $s): string {
    $s = mb_strtolower($s, 'UTF-8');
    $map = [
        'a' => 'àáạảãâầấậẩẫăằắặẳẵ', 'e' => 'èéẹẻẽêềếệểễ', 'i' => 'ìíịỉĩ',
        'o' => 'òóọỏõôồốộổỗơờớợởỡ', 'u' => 'ùúụủũưừứựửữ', 'y' => 'ỳýỵỷỹ', 'd' => 'đ',
    ];
    foreach ($map as $base => $chars) {
        foreach (mb_str_split($chars) as $c) $s = str_replace($c, $base, $s);
    }
    return $s;
}
function co(string $text, array $tuKhoa): bool {
    foreach ($tuKhoa as $k) if (str_contains($text, $k)) return true;
    return false;
}
function vnd($n): string { return number_format((float)$n, 0, ',', '.') . 'đ'; }

// ---- Bot tra loi theo tu khoa; tra ve null neu khong hieu ----
function bot_tra_loi(PDO $pdo, string $msg): ?string {
    $t = khong_dau($msg);

    if (co($t, ['huy'])) {
        return 'Bạn có thể tự hủy lượt đặt trong mục "Hủy lịch" khi lượt đặt chưa được lập hóa đơn. Nếu đã có hóa đơn, vui lòng chọn "Gặp nhân viên" để được hỗ trợ.';
    }
    if (co($t, ['thanh toan', 'chuyen khoan', 'tra tien', 'giu cho', 'het han'])) {
        return 'Sau khi đặt lịch, chỗ của bạn được giữ 15 phút. Bạn thanh toán tại cửa hàng hoặc chuyển khoản, nhân viên sẽ xác nhận khi đã nhận tiền. Quá hạn giữ chỗ mà chưa thanh toán, chỗ sẽ được nhả cho khách khác.';
    }
    if (co($t, ['hoa don', 'xuat hoa don'])) {
        return 'Bạn xem và in hóa đơn trong mục "Hóa đơn của tôi" sau khi nhân viên lập hóa đơn cho lượt đặt.';
    }
    if (co($t, ['dat lich', 'dang ky', 'cach dat', 'dat cho', 'dat workshop'])) {
        return "Cách đặt lịch:\n1. Đăng nhập (hoặc đăng ký tài khoản).\n2. Vào mục Workshop, chọn ca và số người.\n3. Bấm đặt lịch, hệ thống giữ chỗ cho bạn 15 phút.\n4. Thanh toán để xác nhận chỗ.";
    }
    if (co($t, ['gia', 'bao nhieu', 'phi', 'thoi luong', 'bao lau'])) {
        $rows = $pdo->query("SELECT TenWS, GiaThamKhao, ThoiLuong FROM workshop WHERE TrangThai='DANG_MO' ORDER BY TenWS LIMIT 10")->fetchAll();
        if (!$rows) return 'Hiện chưa có workshop nào đang mở.';
        $l = ["Giá tham khảo các workshop đang mở:"];
        foreach ($rows as $r) $l[] = '• ' . $r['TenWS'] . ': ' . vnd($r['GiaThamKhao']) . '/người, ' . (int)$r['ThoiLuong'] . ' phút';
        $l[] = 'Giá chính thức theo từng ca được hiển thị khi bạn đặt lịch.';
        return implode("\n", $l);
    }
    if (co($t, ['lich', 'khi nao', 'ngay nao', 'con cho', 'con trong', 'cho trong'])) {
        $rows = $pdo->query(
            "SELECT w.TenWS, l.NgayToChuc, l.GioBatDau, l.GiaThamGia,
                    l.SoChoToiDa - COALESCE((SELECT SUM(d.SoNguoi) FROM dat_lich d WHERE d.MaLich = l.MaLich
                        AND (d.TrangThai IN ('DA_XAC_NHAN','HOAN_THANH')
                             OR (d.TrangThai='CHO_THANH_TOAN' AND d.HanThanhToan > NOW()))),0) AS ConTrong
               FROM lich_workshop l JOIN workshop w ON w.MaWS = l.MaWS
              WHERE l.TrangThai='MO_DANG_KY' AND TIMESTAMP(l.NgayToChuc, l.GioBatDau) > NOW()
              ORDER BY l.NgayToChuc, l.GioBatDau LIMIT 6")->fetchAll();
        if (!$rows) return 'Hiện chưa có ca nào đang mở đăng ký. Bạn vui lòng quay lại sau nhé.';
        $l = ['Các ca sắp tới đang mở đăng ký:'];
        foreach ($rows as $r) {
            $l[] = '• ' . $r['TenWS'] . ' — ' . date('d/m/Y', strtotime($r['NgayToChuc'])) . ' ' . substr($r['GioBatDau'], 0, 5)
                 . ' — ' . vnd($r['GiaThamGia']) . '/người — ' . ((int)$r['ConTrong'] > 0 ? 'còn ' . (int)$r['ConTrong'] . ' chỗ' : 'hết chỗ');
        }
        return implode("\n", $l);
    }
    if (co($t, ['dia chi', 'o dau', 'gio mo cua', 'mo cua', 'dong cua', 'lien he', 'so dien thoai', 'hotline'])) {
        $r = $pdo->query('SELECT TenCH, DiaChi, SDT, GioMoCua, GioDongCua FROM cuahang ORDER BY MaCH LIMIT 1')->fetch();
        if ($r) return $r['TenCH'] . "\nĐịa chỉ: " . $r['DiaChi'] . "\nĐiện thoại: " . $r['SDT']
            . "\nGiờ mở cửa: " . substr($r['GioMoCua'], 0, 5) . ' – ' . substr($r['GioDongCua'], 0, 5);
    }
    if (co($t, ['ky gui', 'ban ho', 'tra bay'])) {
        return 'Bạn có thể ký gửi sản phẩm tự làm tại cửa hàng để trưng bày và bán hộ. Bạn đề xuất giá, cửa hàng duyệt giá bán công khai và áp dụng hoa hồng theo tỷ lệ quy định; bạn xác nhận giá trước khi sản phẩm được bán.';
    }
    if (co($t, ['nung', 'trang men', 'phoi dat', 'lay san pham', 'bao giau'])) {
        return 'Sản phẩm gốm cần được nung và tráng men sau buổi làm. Trạng thái sản phẩm được nhân viên cập nhật; bạn sẽ được hẹn lịch đến lấy khi sản phẩm hoàn thành.';
    }
    if (co($t, ['xin chao', 'hello'])) {
        return 'Xin chào! Mình có thể giúp bạn về giá, lịch, cách đặt lịch, hủy lịch, thanh toán và ký gửi. Bạn cần hỗ trợ gì?';
    }
    return null;
}

// =================== Xu ly yeu cau ===================
try {
    $chat = chat_id($pdo);
    $action = (string)($_GET['action'] ?? $_POST['action'] ?? '');

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'history') {
        $st = $pdo->prepare('SELECT MaTinNhan, NguoiGui, NoiDung, ThoiGianGui FROM tin_nhan WHERE MaCuocTroChuyen = ? ORDER BY ThoiGianGui, MaTinNhan LIMIT 200');
        $st->execute([$chat]);
        out(['ok' => true, 'csrf' => token(), 'cho_nhan_vien' => dang_cho_nv($pdo, $chat), 'messages' => $st->fetchAll()]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok' => false, 'error' => 'Yeu cau khong hop le'], 405);
    // Kiem tra CSRF: neu sai tra JSON (verify_csrf mac dinh exit voi text thuong)
    if (!hash_equals(token(), (string)($_POST['csrf'] ?? ''))) out(['ok' => false, 'error' => 'Phien khong hop le, hay tai lai trang'], 403);

    $maTK = !empty($_SESSION['MaTK']) ? (int)$_SESSION['MaTK'] : null;

    if ($action === 'handoff') {
        them_tin($pdo, $chat, 'KHACH_HANG', 'Tôi muốn gặp nhân viên tư vấn.', $maTK);
        $moi = tao_yeu_cau($pdo, $chat, 'Khách chọn "Gặp nhân viên"');
        $rep = $moi ? 'Mình đã chuyển yêu cầu đến nhân viên. Bạn vui lòng chờ, nhân viên sẽ phản hồi ngay trong khung chat này.'
                    : 'Yêu cầu của bạn đang được nhân viên xử lý, vui lòng chờ thêm một chút.';
        them_tin($pdo, $chat, 'BOT', $rep);
        out(['ok' => true, 'reply' => $rep, 'handoff' => true]);
    }

    if ($action === 'send') {
        $noiDung = trim((string)($_POST['noidung'] ?? ''));
        if ($noiDung === '' || mb_strlen($noiDung) > 1000) out(['ok' => false, 'error' => 'Tin nhan trong hoac qua dai (toi da 1000 ky tu)'], 400);

        // Gioi han tan suat don gian: toi da 30 tin trong 10 phut cho moi cuoc tro chuyen
        $st = $pdo->prepare("SELECT COUNT(*) FROM tin_nhan WHERE MaCuocTroChuyen=? AND NguoiGui='KHACH_HANG' AND ThoiGianGui > (NOW() - INTERVAL 10 MINUTE)");
        $st->execute([$chat]);
        if ((int)$st->fetchColumn() >= 30) out(['ok' => false, 'error' => 'Ban gui tin qua nhanh, vui long thu lai sau'], 429);

        them_tin($pdo, $chat, 'KHACH_HANG', $noiDung, $maTK);

        // Dang co nhan vien phu trach: khong de bot chen ngang
        if (dang_cho_nv($pdo, $chat)) out(['ok' => true, 'reply' => null, 'handoff' => true]);

        $t = khong_dau($noiDung);
        if (co($t, ['nhan vien', 'chuyen vien', 'tu van vien', 'gap nguoi', 'nguoi that'])) {
            $moi = tao_yeu_cau($pdo, $chat, $noiDung);
            $rep = 'Mình đã chuyển yêu cầu đến nhân viên. Bạn vui lòng chờ, nhân viên sẽ phản hồi trong khung chat này.';
            them_tin($pdo, $chat, 'BOT', $rep);
            out(['ok' => true, 'reply' => $rep, 'handoff' => true]);
        }

        $rep = bot_tra_loi($pdo, $noiDung);
        if ($rep === null) {
            tao_yeu_cau($pdo, $chat, 'Bot không trả lời được: ' . $noiDung);
            $rep = 'Xin lỗi, mình chưa trả lời được câu này. Mình đã chuyển câu hỏi đến nhân viên, bạn vui lòng chờ phản hồi nhé.';
            them_tin($pdo, $chat, 'BOT', $rep);
            out(['ok' => true, 'reply' => $rep, 'handoff' => true]);
        }
        them_tin($pdo, $chat, 'BOT', $rep);
        out(['ok' => true, 'reply' => $rep, 'handoff' => false]);
    }

    out(['ok' => false, 'error' => 'Hanh dong khong hop le'], 400);
} catch (Throwable $e) {
    error_log('Chatbox error: ' . $e->getMessage());
    out(['ok' => false, 'error' => 'Loi he thong, vui long thu lai'], 500);
}
