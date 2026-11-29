<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');
session_start();
require __DIR__ . '/config.php';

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

$shop = ['TenCH' => 'Atelier Workshop', 'DiaChi' => 'Thành phố Hồ Chí Minh', 'SDT' => '0900 000 000', 'GioMoCua' => '09:00', 'GioDongCua' => '21:00'];
$locations = [];
$categories = [];
$navWorkshops = [];
$filteredWorkshops = [];
$schedulesByWs = [];
$recommendations = [];
$hasMaCHInSchedule = false;

// Đọc tham số tìm kiếm & lọc (GET)
$q         = trim($_GET['q'] ?? '');
$danhMuc   = isset($_GET['danh_muc']) ? (int)$_GET['danh_muc'] : 0;
$diaDiem   = isset($_GET['dia_diem']) ? (int)$_GET['dia_diem'] : 0;
$ngay      = trim($_GET['ngay'] ?? '');
$buoi      = trim($_GET['buoi'] ?? '');
$giaTuRaw  = trim($_GET['gia_tu'] ?? '');
$giaDenRaw = trim($_GET['gia_den'] ?? '');
$conCho    = isset($_GET['con_cho']) && $_GET['con_cho'] === '1';
$sapXep    = trim($_GET['sap_xep'] ?? 'mac_dinh');

// Tham số khối Khuyến nghị Workshop phù hợp
$recNhuCau   = trim($_GET['rec_nhu_cau'] ?? '');
$recNganSach = isset($_GET['rec_ngan_sach']) && $_GET['rec_ngan_sach'] !== '' ? (int)$_GET['rec_ngan_sach'] : 0;
$recSoNguoi  = isset($_GET['rec_so_nguoi']) && (int)$_GET['rec_so_nguoi'] > 0 ? min(20, (int)$_GET['rec_so_nguoi']) : 1;

$giaTu  = ($giaTuRaw !== '' && is_numeric($giaTuRaw) && (float)$giaTuRaw >= 0) ? (float)$giaTuRaw : null;
$giaDen = ($giaDenRaw !== '' && is_numeric($giaDenRaw) && (float)$giaDenRaw >= 0) ? (float)$giaDenRaw : null;
if ($ngay !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay)) {
    $ngay = '';
}
if (!in_array($buoi, ['', 'sang', 'chieu', 'toi'], true)) {
    $buoi = '';
}

$seatUsedSql = "
    COALESCE((
        SELECT SUM(dl.SoNguoi)
        FROM dat_lich dl
        WHERE dl.MaLich = l.MaLich
          AND (
            dl.TrangThai IN ('DA_XAC_NHAN', 'HOAN_THANH')
            OR (dl.TrangThai = 'CHO_THANH_TOAN' AND (dl.HanThanhToan IS NULL OR dl.HanThanhToan > NOW()))
          )
    ), 0)
";

if ($pdo) {
    // 1. Tải thông tin cửa hàng (địa điểm) và danh mục
    $locations = $pdo->query("SELECT * FROM cuahang ORDER BY MaCH")->fetchAll();
    if ($locations) {
        $shop = array_merge($shop, $locations[0]);
    }
    $categories = $pdo->query("SELECT * FROM danhmuc_workshop ORDER BY MaDM")->fetchAll();

    // Kiểm tra xem bảng lich_workshop có cột MaCH không (tương thích nếu nhóm nâng cấp đa chi nhánh)
    try {
        $colCheck = $pdo->query("SHOW COLUMNS FROM lich_workshop LIKE 'MaCH'")->fetch();
        $hasMaCHInSchedule = (bool)$colCheck;
    } catch (Exception $ex) {
        $hasMaCHInSchedule = false;
    }

    // 2. Lấy toàn bộ workshop đang mở (dùng cho menu + bộ chấm điểm khuyến nghị)
    $allWorkshops = $pdo->query("
        SELECT w.*, d.TenDM,
          COALESCE((
            SELECT SUM(dl.SoNguoi)
            FROM dat_lich dl
            JOIN lich_workshop lpop ON lpop.MaLich = dl.MaLich
            WHERE lpop.MaWS = w.MaWS AND dl.TrangThai <> 'DA_HUY'
          ), 0) AS TongNguoiDat,
          COALESCE((
            SELECT COUNT(*)
            FROM dat_lich dl
            JOIN lich_workshop lpop ON lpop.MaLich = dl.MaLich
            WHERE lpop.MaWS = w.MaWS AND dl.TrangThai <> 'DA_HUY'
          ), 0) AS SoLuotDat
        FROM workshop w
        JOIN danhmuc_workshop d ON d.MaDM = w.MaDM
        WHERE w.TrangThai = 'DANG_MO'
        ORDER BY w.MaWS
    ")->fetchAll();

    foreach ($allWorkshops as &$aw) {
        if (empty($aw['HinhAnh'])) $aw['HinhAnh'] = auto_img($aw['TenWS']);
    }
    unset($aw);
    $navWorkshops = $allWorkshops;

    // 3. Lấy toàn bộ lịch sắp tới đang mở kèm số chỗ còn trống (Bảng 2 STT 2 & 8)
    $allSchedules = $pdo->query("
        SELECT l.*, ({$seatUsedSql}) AS DaDat
        FROM lich_workshop l
        WHERE l.TrangThai = 'MO_DANG_KY'
          AND l.NgayToChuc >= CURDATE()
          AND l.GioKetThuc > l.GioBatDau
        ORDER BY l.NgayToChuc ASC, l.GioBatDau ASC
    ")->fetchAll();

    foreach ($allSchedules as $sc) {
        $toiDa = max(1, (int)$sc['SoChoToiDa']);
        $daDat = (int)$sc['DaDat'];
        $sc['ChoConLai'] = max(0, $toiDa - $daDat);
        $sc['TyLeLapDay'] = min(100, (int)round(($daDat / $toiDa) * 100));
        $schedulesByWs[(int)$sc['MaWS']][] = $sc;
    }

    // 4. Truy vấn tìm kiếm & lọc đa tiêu chí (Bảng 3 STT 3 & 4)
    $where = ["w.TrangThai = 'DANG_MO'"];
    $params = [];

    if ($q !== '') {
        $where[] = "(w.TenWS LIKE ? OR w.MoTa LIKE ? OR d.TenDM LIKE ?)";
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if ($danhMuc > 0) {
        $where[] = "w.MaDM = ?";
        $params[] = $danhMuc;
    }

    // Xác thực địa điểm nếu bảng lich_workshop chưa tách cột MaCH
    $locationInvalid = false;
    if ($diaDiem > 0 && !$hasMaCHInSchedule) {
        $validLocationIds = array_map(fn($loc) => (int)$loc['MaCH'], $locations);
        if (!in_array($diaDiem, $validLocationIds, true)) {
            $locationInvalid = true;
        }
    }

    // Điều kiện lọc trên lịch tổ chức (ngày, khung giờ, địa điểm đa chi nhánh, còn chỗ, khoảng giá)
    $lichConds = [
        "l.MaWS = w.MaWS",
        "l.TrangThai = 'MO_DANG_KY'",
        "l.NgayToChuc >= CURDATE()",
        "l.GioKetThuc > l.GioBatDau",
    ];
    $lichParams = [];
    $needScheduleExists = false;

    if ($diaDiem > 0 && $hasMaCHInSchedule) {
        $lichConds[] = "l.MaCH = ?";
        $lichParams[] = $diaDiem;
        $needScheduleExists = true;
    }
    if ($ngay !== '') {
        $lichConds[] = "l.NgayToChuc = ?";
        $lichParams[] = $ngay;
        $needScheduleExists = true;
    }
    if ($buoi === 'sang') {
        $lichConds[] = "l.GioBatDau < '12:00:00'";
        $needScheduleExists = true;
    } elseif ($buoi === 'chieu') {
        $lichConds[] = "l.GioBatDau >= '12:00:00' AND l.GioBatDau < '17:30:00'";
        $needScheduleExists = true;
    } elseif ($buoi === 'toi') {
        $lichConds[] = "l.GioBatDau >= '17:30:00'";
        $needScheduleExists = true;
    }
    if ($conCho) {
        $lichConds[] = "(l.SoChoToiDa - {$seatUsedSql}) > 0";
        $needScheduleExists = true;
    }
    if ($giaTu !== null) {
        $lichConds[] = "l.GiaThamGia >= ?";
        $lichParams[] = $giaTu;
    }
    if ($giaDen !== null) {
        $lichConds[] = "l.GiaThamGia <= ?";
        $lichParams[] = $giaDen;
    }

    if ($locationInvalid) {
        $where[] = "1 = 0";
    } elseif ($needScheduleExists) {
        $where[] = "EXISTS (SELECT 1 FROM lich_workshop l WHERE " . implode(' AND ', $lichConds) . ")";
        $params = array_merge($params, $lichParams);
    } elseif ($giaTu !== null || $giaDen !== null) {
        // Khi chỉ lọc giá (không lọc ngày/buổi/còn chỗ): khớp lịch mở có giá trong khoảng HOẶC giá tham khảo trong khoảng
        $fallbackPrice = [];
        $fallbackParams = [];
        if ($giaTu !== null) {
            $fallbackPrice[] = "w.GiaThamKhao >= ?";
            $fallbackParams[] = $giaTu;
        }
        if ($giaDen !== null) {
            $fallbackPrice[] = "w.GiaThamKhao <= ?";
            $fallbackParams[] = $giaDen;
        }
        $where[] = "(EXISTS (SELECT 1 FROM lich_workshop l WHERE " . implode(' AND ', $lichConds) . ") OR (" . implode(' AND ', $fallbackPrice) . "))";
        $params = array_merge($params, $lichParams, $fallbackParams);
    }

    $sqlList = "
        SELECT w.*, d.TenDM,
          COALESCE((
            SELECT SUM(dl.SoNguoi)
            FROM dat_lich dl
            JOIN lich_workshop lpop ON lpop.MaLich = dl.MaLich
            WHERE lpop.MaWS = w.MaWS AND dl.TrangThai <> 'DA_HUY'
          ), 0) AS TongNguoiDat
        FROM workshop w
        JOIN danhmuc_workshop d ON d.MaDM = w.MaDM
        WHERE " . implode(' AND ', $where) . "
        ORDER BY w.MaWS ASC
    ";
    $stmtList = $pdo->prepare($sqlList);
    $stmtList->execute($params);
    $filteredWorkshops = $stmtList->fetchAll();

    // Gắn lịch khớp & chỉ số chỗ trống để hiển thị và sắp xếp
    foreach ($filteredWorkshops as &$fw) {
        if (empty($fw['HinhAnh'])) $fw['HinhAnh'] = auto_img($fw['TenWS']);
        $wsLichs = $schedulesByWs[(int)$fw['MaWS']] ?? [];

        // Lọc lại danh sách lịch con hiển thị trên thẻ cho khớp đúng điều kiện người dùng chọn
        $matchedLichs = array_values(array_filter($wsLichs, function ($sc) use ($ngay, $buoi, $conCho, $giaTu, $giaDen, $diaDiem, $hasMaCHInSchedule) {
            if ($diaDiem > 0 && $hasMaCHInSchedule && (int)($sc['MaCH'] ?? 0) !== $diaDiem) return false;
            if ($ngay !== '' && $sc['NgayToChuc'] !== $ngay) return false;
            if ($buoi === 'sang' && $sc['GioBatDau'] >= '12:00:00') return false;
            if ($buoi === 'chieu' && ($sc['GioBatDau'] < '12:00:00' || $sc['GioBatDau'] >= '17:30:00')) return false;
            if ($buoi === 'toi' && $sc['GioBatDau'] < '17:30:00') return false;
            if ($conCho && $sc['ChoConLai'] <= 0) return false;
            if ($giaTu !== null && (float)$sc['GiaThamGia'] < $giaTu) return false;
            if ($giaDen !== null && (float)$sc['GiaThamGia'] > $giaDen) return false;
            return true;
        }));

        $fw['LichHienThi'] = $matchedLichs ?: $wsLichs;
        $fw['TongChoCon'] = array_sum(array_map(fn($x) => (int)$x['ChoConLai'], $fw['LichHienThi']));
        $fw['MaxCho1Buoi'] = $fw['LichHienThi'] ? max(array_map(fn($x) => (int)$x['ChoConLai'], $fw['LichHienThi'])) : 0;
        $fw['NgayGanNhat'] = $fw['LichHienThi'][0]['NgayToChuc'] ?? '9999-12-31';
        $fw['GiaThapNhat'] = $fw['LichHienThi'] ? min(array_map(fn($x) => (float)$x['GiaThamGia'], $fw['LichHienThi'])) : (float)$fw['GiaThamKhao'];
    }
    unset($fw);

    // Sắp xếp danh sách
    usort($filteredWorkshops, function ($a, $b) use ($sapXep) {
        return match ($sapXep) {
            'gia_tang'   => $a['GiaThapNhat'] <=> $b['GiaThapNhat'],
            'gia_giam'   => $b['GiaThapNhat'] <=> $a['GiaThapNhat'],
            'ngay_gan'   => strcmp($a['NgayGanNhat'], $b['NgayGanNhat']),
            'nhieu_cho'  => $b['TongChoCon'] <=> $a['TongChoCon'],
            default      => ((int)$b['TongNguoiDat'] <=> (int)$a['TongNguoiDat']) ?: strcmp($a['NgayGanNhat'], $b['NgayGanNhat']),
        };
    });

    // 5. Thuật toán KHUYẾN NGHỊ WORKSHOP PHÙ HỢP (chấm điểm 4 tiêu chí + lý do gợi ý)
    // Lấy danh mục khách đã từng đặt (nếu đã có session MaKH)
    $preferredCategoryIds = [];
    if (!empty($_SESSION['MaKH'])) {
        $stmtHist = $pdo->prepare("
            SELECT DISTINCT w.MaDM
            FROM dat_lich dl
            JOIN lich_workshop l ON l.MaLich = dl.MaLich
            JOIN workshop w ON w.MaWS = l.MaWS
            WHERE dl.MaKH = ? AND dl.TrangThai <> 'DA_HUY'
        ");
        $stmtHist->execute([(int)$_SESSION['MaKH']]);
        $preferredCategoryIds = array_map('intval', $stmtHist->fetchAll(PDO::FETCH_COLUMN));
    }

    $maxPopular = 0;
    foreach ($allWorkshops as $aw) {
        if ((int)$aw['TongNguoiDat'] > $maxPopular) $maxPopular = (int)$aw['TongNguoiDat'];
    }

    $scored = [];
    foreach ($allWorkshops as $aw) {
        $wsLichs = $schedulesByWs[(int)$aw['MaWS']] ?? [];
        $maxSeats = $wsLichs ? max(array_map(fn($x) => (int)$x['ChoConLai'], $wsLichs)) : 0;
        $minPrice = $wsLichs ? min(array_map(fn($x) => (float)$x['GiaThamGia'], $wsLichs)) : (float)$aw['GiaThamKhao'];
        $nextDate = $wsLichs[0]['NgayToChuc'] ?? null;

        $score = 0;
        $reasons = [];

        // Tiêu chí 1: Phù hợp nhu cầu / danh mục đang quan tâm / lịch sử đặt (+35 điểm)
        if ($recNhuCau === 'thu_gian' && (int)$aw['ThoiLuong'] <= 90) {
            $score += 35;
            $reasons[] = 'Thời lượng nhẹ nhàng (≤ 90 phút)';
        } elseif ($recNhuCau === 'ky_gui' && (!empty($aw['CanHoanThien']) || !empty($aw['ChoPhepKyGuiOnline']))) {
            $score += 35;
            $reasons[] = 'Có hoàn thiện / ký gửi sản phẩm';
        } elseif ($recNhuCau === 'nhom_ban' && $maxSeats >= max(4, $recSoNguoi)) {
            $score += 35;
            $reasons[] = "Phù hợp đi nhóm (còn tới {$maxSeats} chỗ)";
        } elseif ($recNhuCau === 'tiet_kiem' && $minPrice <= 300000) {
            $score += 35;
            $reasons[] = 'Mức giá tiết kiệm (≤ 300.000đ)';
        } elseif ($danhMuc > 0 && (int)$aw['MaDM'] === $danhMuc) {
            $score += 30;
            $reasons[] = 'Đúng danh mục bạn đang tìm';
        } elseif (in_array((int)$aw['MaDM'], $preferredCategoryIds, true)) {
            $score += 30;
            $reasons[] = 'Cùng chủ đề bạn đã từng trải nghiệm';
        }

        // Tiêu chí 2: Phù hợp ngân sách (+25 điểm)
        $budgetCheck = $recNganSach > 0 ? $recNganSach : ($giaDen !== null ? (int)$giaDen : 0);
        if ($budgetCheck > 0) {
            if ($minPrice <= $budgetCheck) {
                $score += 25;
                $reasons[] = 'Phù hợp ngân sách ≤ ' . vnd($budgetCheck);
            }
        } elseif ($minPrice <= 320000) {
            $score += 10;
        }

        // Tiêu chí 3: Đáp ứng đủ chỗ trống & có lịch sắp diễn ra (+25 điểm)
        if ($maxSeats >= $recSoNguoi) {
            $score += 20;
            if ($recSoNguoi > 1) {
                $reasons[] = "Đủ chỗ cho nhóm {$recSoNguoi} người";
            } elseif ($nextDate) {
                $reasons[] = 'Sắp mở ngày ' . date('d/m', strtotime($nextDate)) . " (còn {$maxSeats} chỗ)";
            }
        } elseif ($maxSeats > 0) {
            $score += 8;
        }
        if ($nextDate && strtotime($nextDate) <= strtotime('+7 days')) {
            $score += 5;
        }

        // Tiêu chí 4: Độ phổ biến từ bảng dat_lich (+15 điểm)
        $pop = (int)$aw['TongNguoiDat'];
        if ($maxPopular > 0 && $pop > 0) {
            $score += (int)round(($pop / $maxPopular) * 15);
            if ($pop === $maxPopular) {
                $reasons[] = "Được yêu thích nhất ({$pop} lượt tham gia)";
            }
        }

        if (!$reasons) {
            $reasons[] = $nextDate ? ('Lịch gần nhất ' . date('d/m/Y', strtotime($nextDate))) : 'Workshop nghệ thuật nổi bật';
        }

        $aw['RecScore'] = $score;
        $aw['RecReasons'] = array_slice(array_unique($reasons), 0, 2);
        $aw['RecMaxSeats'] = $maxSeats;
        $aw['RecMinPrice'] = $minPrice;
        $aw['RecNextDate'] = $nextDate;
        $scored[] = $aw;
    }

    usort($scored, fn($a, $b) => ($b['RecScore'] <=> $a['RecScore']) ?: ($b['RecMaxSeats'] <=> $a['RecMaxSeats']));
    $recommendations = array_slice($scored, 0, 3);
}

$gio = substr($shop['GioMoCua'], 0, 5) . ' – ' . substr($shop['GioDongCua'], 0, 5);
$v = @filemtime(__DIR__ . '/assets/css/style.css');
$hasActiveFilter = ($q !== '' || $danhMuc > 0 || $diaDiem > 0 || $ngay !== '' || $buoi !== '' || $giaTu !== null || $giaDen !== null || $conCho);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Danh sách &amp; Tìm kiếm Workshop – <?= e($shop['TenCH']) ?></title>
<link rel="stylesheet" href="assets/css/style.css?v=<?= $v ?>">
<style>
  .page-head { padding: 36px 0 22px; display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; }
  .page-head h1 { font-size: clamp(28px, 4vw, 44px); color: var(--ac); margin-bottom: 6px; }
  .page-head p { color: var(--mute); font-size: 16px; }
  .box { background: #fff; border-radius: 24px; padding: 24px; box-shadow: 0 4px 20px rgba(0,0,0,.04); margin-bottom: 28px; }
  .filter-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
  .field label { display: block; font-size: 12px; font-weight: 600; color: #344054; margin-bottom: 5px; }
  .field input, .field select { width: 100%; padding: 10px 12px; border: 1px solid #d2d2d7; border-radius: 12px; font: inherit; font-size: 14px; background: #fff; }
  .filter-actions { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-top: 16px; padding-top: 14px; border-top: 1px solid #f0f0f2; }
  .chk-wrap { display: inline-flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 500; cursor: pointer; }
  .btn-row { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
  .btn-primary { padding: 10px 20px; border: 0; border-radius: 12px; background: var(--ac); color: #fff; font-size: 14px; font-weight: 600; cursor: pointer; }
  .btn-primary:hover { opacity: .92; }
  .btn-ghost { padding: 10px 16px; border: 1px solid #d2d2d7; border-radius: 12px; background: #fff; color: #333; font-size: 14px; font-weight: 600; cursor: pointer; }
  .btn-ghost:hover { border-color: var(--ac); color: var(--ac); }
  .list-bar { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
  .list-bar h2 { font-size: 22px; color: var(--ac); }
  .list-bar span { color: var(--mute); font-size: 14px; }
  .ws-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 22px; margin-bottom: 44px; }
  .ws-card { background: #fff; border-radius: 24px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,.04); display: flex; flex-direction: column; transition: transform .2s; }
  .ws-card:hover { transform: translateY(-3px); }
  .ws-img { height: 200px; background: var(--gray); display: grid; place-items: center; font-size: 64px; position: relative; }
  .ws-img img { width: 100%; height: 100%; object-fit: cover; }
  .ws-cat { position: absolute; top: 14px; left: 14px; padding: 5px 12px; border-radius: 980px; background: rgba(255,255,255,.94); color: var(--ac); font-size: 12px; font-weight: 700; }
  .ws-body { padding: 22px; display: flex; flex-direction: column; flex: 1; }
  .ws-body h3 { font-size: 22px; margin-bottom: 6px; }
  .ws-desc { font-size: 14px; color: var(--mute); margin-bottom: 14px; }
  .ws-meta { display: flex; gap: 14px; flex-wrap: wrap; font-size: 13px; color: #344054; margin-bottom: 14px; }
  .mini-lich { background: var(--gray); border-radius: 14px; padding: 12px 14px; margin-bottom: 16px; display: grid; gap: 8px; }
  .mini-row { display: flex; justify-content: space-between; align-items: center; gap: 8px; font-size: 13px; }
  .seat-ok { color: #1d6b32; font-weight: 600; }
  .seat-low { color: #b54708; font-weight: 600; }
  .seat-full { color: #b42318; font-weight: 600; }
  .ws-foot { margin-top: auto; display: flex; justify-content: space-between; align-items: center; gap: 12px; padding-top: 12px; border-top: 1px solid #f0f0f2; }
  .ws-price strong { font-size: 20px; color: var(--ac); display: block; }
  .ws-price small { font-size: 12px; color: var(--mute); }
  /* Khối Khuyến nghị */
  .rec-box { background: linear-gradient(135deg, #fff5f8 0%, #ffffff 100%); border: 1px solid #f3dce4; border-radius: 24px; padding: 26px; margin-bottom: 60px; }
  .rec-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
  .rec-head h2 { font-size: 24px; color: var(--ac); margin-bottom: 4px; }
  .rec-head p { font-size: 14px; color: var(--mute); }
  .rec-form { display: grid; grid-template-columns: 1.5fr 1fr 0.8fr auto; gap: 12px; align-items: end; margin-bottom: 22px; background: #fff; padding: 16px; border-radius: 16px; border: 1px solid #ececf0; }
  .rec-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; }
  .rec-card { background: #fff; border-radius: 20px; overflow: hidden; box-shadow: 0 4px 16px rgba(0,0,0,.05); display: flex; flex-direction: column; transition: transform .2s; }
  .rec-card:hover { transform: translateY(-3px); }
  .rec-pic { height: 150px; background: var(--gray); display: grid; place-items: center; font-size: 52px; position: relative; }
  .rec-pic img { width: 100%; height: 100%; object-fit: cover; }
  .rec-score { position: absolute; top: 10px; right: 10px; padding: 4px 10px; border-radius: 980px; background: var(--ac); color: #fff; font-size: 11px; font-weight: 700; }
  .rec-body { padding: 16px; display: flex; flex-direction: column; flex: 1; }
  .rec-body h3 { font-size: 18px; margin: 6px 0; }
  .rec-reasons { display: flex; flex-wrap: wrap; gap: 6px; margin: 8px 0 12px; }
  .reason-tag { font-size: 11px; font-weight: 600; padding: 4px 9px; border-radius: 980px; background: #ecfdf3; color: #067647; }
  .empty-box { text-align: center; padding: 40px 20px; background: #fff; border-radius: 24px; margin-bottom: 40px; }
  .alert-err { background: #fef3f2; color: #b42318; border: 1px solid #fecdca; padding: 14px 16px; border-radius: 14px; margin-bottom: 20px; font-size: 14px; }
  @media(max-width: 960px) { .filter-grid { grid-template-columns: repeat(2, 1fr); } .rec-form { grid-template-columns: 1fr 1fr; } .rec-grid { grid-template-columns: 1fr; } }
  @media(max-width: 720px) { .filter-grid, .ws-grid, .rec-form { grid-template-columns: 1fr; } }
</style>
</head>
<body>

<nav class="nav"><ul class="menu">
  <li class="logo"><a href="index.php">✿</a></li>
  <li><a href="index.php">Trang chủ</a></li>
  <li><a href="index.php#gioi-thieu">Giới thiệu</a></li>
  <li class="has-sub"><a href="workshop.php">Dịch vụ workshop</a>
    <ul class="sub"><?php foreach ($navWorkshops as $nw): ?><li><a href="dat-lich.php?ws=<?= (int)$nw['MaWS'] ?>"><?= icon($nw['TenWS']) ?> <?= e($nw['TenWS']) ?></a></li><?php endforeach; ?></ul></li>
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
      <h1>Tìm kiếm &amp; Danh sách Workshop</h1>
      <p>Lọc theo địa điểm, ngày tổ chức, khung giờ, danh mục, khoảng giá và kiểm tra chỗ trống tức thì.</p>
    </div>
    <a class="btn-ghost" href="dat-lich.php">📅 Đi tới Đặt lịch nhanh</a>
  </header>

  <?php if (!$pdo): ?>
    <div class="alert-err">Chưa kết nối được cơ sở dữ liệu MySQL (<code>workshop_db</code>). Vui lòng bật MySQL trong XAMPP.</div>
  <?php else: ?>

    <!-- 1. BỘ LỌC TÌM KIẾM ĐA TIÊU CHÍ -->
    <section class="box">
      <form method="GET" action="workshop.php">
        <div class="filter-grid">
          <div class="field">
            <label for="q">Từ khóa Workshop</label>
            <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="VD: làm gốm, nến thơm, vẽ tranh...">
          </div>

          <div class="field">
            <label for="danh_muc">Danh mục</label>
            <select id="danh_muc" name="danh_muc">
              <option value="0">-- Tất cả danh mục --</option>
              <?php foreach ($categories as $dm): ?>
                <option value="<?= (int)$dm['MaDM'] ?>" <?= $danhMuc === (int)$dm['MaDM'] ? 'selected' : '' ?>>
                  <?= e($dm['TenDM']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="dia_diem">Địa điểm tổ chức</label>
            <select id="dia_diem" name="dia_diem">
              <option value="0">-- Tất cả địa điểm --</option>
              <?php foreach ($locations as $loc): ?>
                <option value="<?= (int)$loc['MaCH'] ?>" <?= $diaDiem === (int)$loc['MaCH'] ? 'selected' : '' ?>>
                  <?= e($loc['TenCH']) ?> – <?= e($loc['DiaChi']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="ngay">Ngày tổ chức</label>
            <input type="date" id="ngay" name="ngay" value="<?= e($ngay) ?>" min="<?= date('Y-m-d') ?>">
          </div>

          <div class="field">
            <label for="buoi">Khung giờ</label>
            <select id="buoi" name="buoi">
              <option value="">-- Tất cả khung giờ --</option>
              <option value="sang" <?= $buoi === 'sang' ? 'selected' : '' ?>>Buổi sáng (trước 12:00)</option>
              <option value="chieu" <?= $buoi === 'chieu' ? 'selected' : '' ?>>Buổi chiều (12:00 – 17:30)</option>
              <option value="toi" <?= $buoi === 'toi' ? 'selected' : '' ?>>Buổi tối (từ 17:30)</option>
            </select>
          </div>

          <div class="field">
            <label for="gia_tu">Giá từ (VNĐ)</label>
            <input type="number" id="gia_tu" name="gia_tu" min="0" step="10000" value="<?= e($giaTuRaw) ?>" placeholder="VD: 200000">
          </div>

          <div class="field">
            <label for="gia_den">Giá đến (VNĐ)</label>
            <input type="number" id="gia_den" name="gia_den" min="0" step="10000" value="<?= e($giaDenRaw) ?>" placeholder="VD: 400000">
          </div>

          <div class="field">
            <label for="sap_xep">Sắp xếp theo</label>
            <select id="sap_xep" name="sap_xep">
              <option value="mac_dinh" <?= $sapXep === 'mac_dinh' ? 'selected' : '' ?>>Phổ biến &amp; Sắp diễn ra</option>
              <option value="gia_tang" <?= $sapXep === 'gia_tang' ? 'selected' : '' ?>>Giá thấp đến cao</option>
              <option value="gia_giam" <?= $sapXep === 'gia_giam' ? 'selected' : '' ?>>Giá cao đến thấp</option>
              <option value="ngay_gan" <?= $sapXep === 'ngay_gan' ? 'selected' : '' ?>>Ngày tổ chức gần nhất</option>
              <option value="nhieu_cho" <?= $sapXep === 'nhieu_cho' ? 'selected' : '' ?>>Còn nhiều chỗ trống nhất</option>
            </select>
          </div>
        </div>

        <!-- Giữ tham số khối khuyến nghị nếu đang dùng -->
        <?php if ($recNhuCau !== ''): ?><input type="hidden" name="rec_nhu_cau" value="<?= e($recNhuCau) ?>"><?php endif; ?>
        <?php if ($recNganSach > 0): ?><input type="hidden" name="rec_ngan_sach" value="<?= $recNganSach ?>"><?php endif; ?>
        <?php if ($recSoNguoi > 1): ?><input type="hidden" name="rec_so_nguoi" value="<?= $recSoNguoi ?>"><?php endif; ?>

        <div class="filter-actions">
          <label class="chk-wrap">
            <input type="checkbox" name="con_cho" value="1" <?= $conCho ? 'checked' : '' ?>>
            Chỉ hiện Workshop có lịch còn chỗ trống
          </label>
          <div class="btn-row">
            <?php if ($hasActiveFilter): ?>
              <a class="btn-ghost" href="workshop.php">✕ Xóa bộ lọc</a>
            <?php endif; ?>
            <button type="submit" class="btn-primary">🔍 Tìm kiếm &amp; Lọc</button>
          </div>
        </div>
      </form>
    </section>

    <!-- 2. KẾT QUẢ DANH SÁCH WORKSHOP -->
    <div class="list-bar">
      <h2>Danh sách Workshop <?= $hasActiveFilter ? 'phù hợp' : 'đang mở' ?></h2>
      <span>Tìm thấy <strong><?= count($filteredWorkshops) ?></strong> workshop</span>
    </div>

    <?php if (!$filteredWorkshops): ?>
      <div class="empty-box">
        <p style="font-size:40px; margin-bottom:10px;">🔎</p>
        <h3 style="margin-bottom:8px;">Không tìm thấy Workshop khớp bộ lọc hiện tại</h3>
        <p style="color:var(--mute); margin-bottom:16px;">Bạn thử nới rộng khoảng giá, đổi ngày khác hoặc xem các Workshop được khuyến nghị bên dưới nhé.</p>
        <a class="btn-primary" href="workshop.php">Xem tất cả Workshop</a>
      </div>
    <?php else: ?>
      <div class="ws-grid">
        <?php foreach ($filteredWorkshops as $w): ?>
          <article class="ws-card">
            <div class="ws-img">
              <?php if ($w['HinhAnh']): ?>
                <img src="<?= e($w['HinhAnh']) ?>" alt="<?= e($w['TenWS']) ?>">
              <?php else: ?>
                <span><?= icon($w['TenWS']) ?></span>
              <?php endif; ?>
              <span class="ws-cat"><?= e($w['TenDM']) ?></span>
            </div>

            <div class="ws-body">
              <h3><?= e($w['TenWS']) ?></h3>
              <p class="ws-desc"><?= e($w['MoTa'] ?: 'Trải nghiệm thủ công sáng tạo cùng nghệ nhân hướng dẫn.') ?></p>

              <div class="ws-meta">
                <span>⏱ <?= (int)$w['ThoiLuong'] ?> phút</span>
                <span>📍 <?= e($shop['TenCH']) ?> (<?= e($shop['DiaChi']) ?>)</span>
                <?php if ((int)$w['TongNguoiDat'] > 0): ?>
                  <span>🔥 <?= (int)$w['TongNguoiDat'] ?> lượt đăng ký</span>
                <?php endif; ?>
              </div>

              <!-- Kiểm tra nhanh số chỗ còn trống các buổi sắp tới -->
              <div class="mini-lich">
                <?php if (!$w['LichHienThi']): ?>
                  <div class="mini-row" style="color:var(--mute);">Hiện chưa có lịch mở sắp tới</div>
                <?php else: ?>
                  <?php foreach (array_slice($w['LichHienThi'], 0, 2) as $sc):
                    $con = (int)$sc['ChoConLai'];
                    $cls = $con <= 0 ? 'seat-full' : ($con <= 3 ? 'seat-low' : 'seat-ok');
                  ?>
                    <div class="mini-row">
                      <span>📅 <strong><?= date('d/m/Y', strtotime($sc['NgayToChuc'])) ?></strong> (<?= substr($sc['GioBatDau'],0,5) ?>–<?= substr($sc['GioKetThuc'],0,5) ?>) · <?= vnd($sc['GiaThamGia']) ?></span>
                      <span class="<?= $cls ?>"><?= $con <= 0 ? 'Hết chỗ' : "Còn {$con}/" . (int)$sc['SoChoToiDa'] . ' chỗ' ?></span>
                    </div>
                  <?php endforeach; ?>
                  <?php if (count($w['LichHienThi']) > 2): ?>
                    <div style="font-size:12px; color:var(--mute);">+ còn <?= count($w['LichHienThi']) - 2 ?> khung lịch khác</div>
                  <?php endif; ?>
                <?php endif; ?>
              </div>

              <div class="ws-foot">
                <div class="ws-price">
                  <small>Giá chỉ từ</small>
                  <strong><?= vnd($w['GiaThapNhat']) ?></strong>
                </div>
                <a class="btn-primary" href="dat-lich.php?ws=<?= (int)$w['MaWS'] ?>">Xem chi tiết &amp; Đặt lịch →</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- 3. KHUYẾN NGHỊ WORKSHOP PHÙ HỢP -->
    <section id="goi-y" class="rec-box">
      <div class="rec-head">
        <div>
          <h2>✨ Khuyến nghị Workshop phù hợp cho bạn</h2>
          <p>Hệ thống chấm điểm gợi ý dựa trên nhu cầu trải nghiệm, ngân sách, số người đi cùng, lịch sử đặt và độ phổ biến.</p>
        </div>
      </div>

      <form method="GET" action="workshop.php#goi-y" class="rec-form">
        <!-- Giữ lại bộ lọc chính nếu có -->
        <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
        <?php if ($danhMuc > 0): ?><input type="hidden" name="danh_muc" value="<?= $danhMuc ?>"><?php endif; ?>
        <?php if ($diaDiem > 0): ?><input type="hidden" name="dia_diem" value="<?= $diaDiem ?>"><?php endif; ?>
        <?php if ($ngay !== ''): ?><input type="hidden" name="ngay" value="<?= e($ngay) ?>"><?php endif; ?>
        <?php if ($buoi !== ''): ?><input type="hidden" name="buoi" value="<?= e($buoi) ?>"><?php endif; ?>
        <?php if ($giaTuRaw !== ''): ?><input type="hidden" name="gia_tu" value="<?= e($giaTuRaw) ?>"><?php endif; ?>
        <?php if ($giaDenRaw !== ''): ?><input type="hidden" name="gia_den" value="<?= e($giaDenRaw) ?>"><?php endif; ?>
        <?php if ($conCho): ?><input type="hidden" name="con_cho" value="1"><?php endif; ?>

        <div class="field">
          <label for="rec_nhu_cau">Bạn đang muốn trải nghiệm kiểu nào?</label>
          <select id="rec_nhu_cau" name="rec_nhu_cau">
            <option value="" <?= $recNhuCau === '' ? 'selected' : '' ?>>Gợi ý tự động (phổ biến &amp; sắp mở)</option>
            <option value="thu_gian" <?= $recNhuCau === 'thu_gian' ? 'selected' : '' ?>>Thư giãn nhẹ nhàng (≤ 90 phút)</option>
            <option value="ky_gui" <?= $recNhuCau === 'ky_gui' ? 'selected' : '' ?>>Làm sản phẩm hoàn thiện / ký gửi bán</option>
            <option value="nhom_ban" <?= $recNhuCau === 'nhom_ban' ? 'selected' : '' ?>>Đi theo nhóm bạn (cần nhiều chỗ trống)</option>
            <option value="tiet_kiem" <?= $recNhuCau === 'tiet_kiem' ? 'selected' : '' ?>>Tiết kiệm ngân sách (≤ 300.000đ)</option>
          </select>
        </div>

        <div class="field">
          <label for="rec_ngan_sach">Ngân sách tối đa / người</label>
          <select id="rec_ngan_sach" name="rec_ngan_sach">
            <option value="">Không giới hạn</option>
            <option value="300000" <?= $recNganSach === 300000 ? 'selected' : '' ?>>Dưới 300.000đ</option>
            <option value="350000" <?= $recNganSach === 350000 ? 'selected' : '' ?>>Dưới 350.000đ</option>
            <option value="400000" <?= $recNganSach === 400000 ? 'selected' : '' ?>>Dưới 400.000đ</option>
          </select>
        </div>

        <div class="field">
          <label for="rec_so_nguoi">Số người đi cùng</label>
          <input type="number" id="rec_so_nguoi" name="rec_so_nguoi" min="1" max="20" value="<?= $recSoNguoi ?>">
        </div>

        <button type="submit" class="btn-primary">Gợi ý ngay</button>
      </form>

      <?php if ($recommendations): ?>
        <div class="rec-grid">
          <?php foreach ($recommendations as $rw): ?>
            <article class="rec-card">
              <div class="rec-pic">
                <?php if ($rw['HinhAnh']): ?>
                  <img src="<?= e($rw['HinhAnh']) ?>" alt="<?= e($rw['TenWS']) ?>">
                <?php else: ?>
                  <span><?= icon($rw['TenWS']) ?></span>
                <?php endif; ?>
                <span class="rec-score">Phù hợp <?= min(99, max(60, 55 + (int)round((int)$rw['RecScore'] * 0.44))) ?>%</span>
              </div>
              <div class="rec-body">
                <small style="color:var(--ac); font-weight:700;"><?= e($rw['TenDM']) ?></small>
                <h3><?= e($rw['TenWS']) ?></h3>
                <p style="font-size:13px; color:var(--mute);">⏱ <?= (int)$rw['ThoiLuong'] ?> phút · Từ <?= vnd($rw['RecMinPrice']) ?></p>

                <div class="rec-reasons">
                  <?php foreach ($rw['RecReasons'] as $rs): ?>
                    <span class="reason-tag">✓ <?= e($rs) ?></span>
                  <?php endforeach; ?>
                </div>

                <div style="margin-top:auto;">
                  <a class="btn-primary" style="display:block; text-align:center;" href="dat-lich.php?ws=<?= (int)$rw['MaWS'] ?>">Xem chi tiết &amp; Đặt lịch</a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  <?php endif; ?>
</main>

<footer id="lien-he" class="foot"><div class="wrap">
  <p>Giá hiển thị đã gồm thuế. Hotline: <?= e($shop['SDT']) ?> · <?= e($shop['DiaChi']) ?> · <?= e($gio) ?></p>
  <p>© 2026 <?= e($shop['TenCH']) ?>. Bảo lưu mọi quyền.</p>
</div></footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script>window.SHOP = { gio: <?= json_encode($gio) ?>, sdt: <?= json_encode($shop['SDT']) ?> };</script>
<script src="assets/js/main.js"></script>
</body>
</html>
