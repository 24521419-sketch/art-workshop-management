<?php
require_once 'config.php';

// --- API AJAX: TỰ ĐỘNG KIỂM TRA SỐ SLOT TRỐNG KHI ĐỔI DỊCH VỤ / NGÀY / GIỜ ---
if (isset($_GET['action']) && $_GET['action'] === 'check_slots') {
    header('Content-Type: application/json; charset=utf-8');
    $dich_vu_id = (int)($_GET['dich_vu_id'] ?? 0);
    $ngay = $_GET['ngay'] ?? '';
    $khung_gio = $_GET['khung_gio'] ?? '';

    if ($dich_vu_id <= 0 || empty($ngay) || empty($khung_gio)) {
        echo json_encode(['slots' => 0, 'gia' => 0, 'suc_chua' => 0]);
        exit;
    }

    // Gọi Function MySQL fn_TinhChoTrong
    $stmt = $pdo->prepare("SELECT gia_tien, suc_chua, fn_TinhChoTrong(?, ?, ?) AS cho_trong FROM dich_vu_workshop WHERE id = ?");
    $stmt->execute([$dich_vu_id, $ngay, $khung_gio, $dich_vu_id]);
    $row = $stmt->fetch();

    echo json_encode([
        'slots' => (int)($row['cho_trong'] ?? 0),
        'gia' => (float)($row['gia_tien'] ?? 0),
        'suc_chua' => (int)($row['suc_chua'] ?? 0)
    ]);
    exit;
}

// --- XỬ LÝ SUBMIT FORM ĐẶT LỊCH ---
$thong_bao = '';
$loai_tb = ''; // 'success' hoặc 'error'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dich_vu_id = (int)($_POST['dich_vu_id'] ?? 0);
    $ho_ten = trim($_POST['ho_ten'] ?? '');
    $so_dien_thoai = trim($_POST['so_dien_thoai'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $ngay_tham_gia = $_POST['ngay_tham_gia'] ?? '';
    $khung_gio = $_POST['khung_gio'] ?? '';
    $so_luong = (int)($_POST['so_luong'] ?? 1);

    // Kiểm tra lại số chỗ trống thực tế trong CSDL để chống đặt lố
    $stmtCheck = $pdo->prepare("SELECT ten_dich_vu, gia_tien, fn_TinhChoTrong(?, ?, ?) AS cho_trong FROM dich_vu_workshop WHERE id = ?");
    $stmtCheck->execute([$dich_vu_id, $ngay_tham_gia, $khung_gio, $dich_vu_id]);
    $dv = $stmtCheck->fetch();

    if (!$dv) {
        $loai_tb = 'error';
        $thong_bao = 'Vui lòng chọn loại dịch vụ workshop hợp lệ.';
    } elseif ($so_luong <= 0) {
        $loai_tb = 'error';
        $thong_bao = 'Số lượng vé phải lớn hơn 0.';
    } elseif ($so_luong > (int)$dv['cho_trong']) {
        $loai_tb = 'error';
        $thong_bao = "Rất tiếc! Ca này chỉ còn tối đa {$dv['cho_trong']} chỗ trống.";
    } else {
        $tong_tien = $dv['gia_tien'] * $so_luong;
        $stmtInsert = $pdo->prepare("INSERT INTO dat_lich_workshop 
            (dich_vu_id, ho_ten, so_dien_thoai, email, ngay_tham_gia, khung_gio, so_luong, tong_tien) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmtInsert->execute([
            $dich_vu_id, $ho_ten, $so_dien_thoai, $email, $ngay_tham_gia, $khung_gio, $so_luong, $tong_tien
        ]);

        $loai_tb = 'success';
        $thong_bao = "Đặt lịch thành công {$so_luong} vé workshop \"{$dv['ten_dich_vu']}\" ngày " . date('d/m/Y', strtotime($ngay_tham_gia)) . " ({$khung_gio})! Tổng tiền: " . number_format($tong_tien, 0, ',', '.') . "đ.";
    }
}

// Lấy danh sách dịch vụ từ CSDL để đổ vào thẻ <select>
$ds_dich_vu = $pdo->query("SELECT * FROM dich_vu_workshop ORDER BY id ASC")->fetchAll();
$selected_dv = (int)($_GET['dv'] ?? ($ds_dich_vu[0]['id'] ?? 1));
$default_date = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt lịch Workshop - Atelier Workshop</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background-color: #fbf9f6;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #2c2520;
            margin: 0;
        }
        .topbar {
            background: #fff;
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
        }
        .topbar a {
            text-decoration: none;
            color: #4a3f35;
            font-weight: 500;
            margin: 0 12px;
        }
        .topbar a.active {
            color: #8b2635;
            font-weight: 700;
        }
        .booking-wrapper {
            max-width: 720px;
            margin: 40px auto;
            background: #fff;
            padding: 36px 40px;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }
        .booking-title {
            color: #7a1c24;
            font-size: 28px;
            margin: 0 0 8px 0;
        }
        .booking-sub {
            color: #6e645c;
            margin-bottom: 25px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
        }
        .form-group.full {
            grid-column: 1 / -1;
        }
        label {
            font-weight: 600;
            margin-bottom: 6px;
            font-size: 14px;
        }
        input, select {
            padding: 11px 14px;
            border: 1.5px solid #e2dcd5;
            border-radius: 10px;
            font-size: 15px;
            outline: none;
            background: #fff;
        }
        input:focus, select:focus {
            border-color: #7a1c24;
        }
        .slot-status-box {
            grid-column: 1 / -1;
            background: #f6f2ed;
            border-left: 4px solid #7a1c24;
            padding: 14px 18px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .slot-badge {
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 20px;
            background: #e6f4ea;
            color: #1e7e34;
        }
        .slot-badge.full {
            background: #fdecea;
            color: #c62828;
        }
        .total-price-bar {
            grid-column: 1 / -1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px dashed #ddd;
            font-size: 18px;
            font-weight: 700;
        }
        .btn-submit {
            grid-column: 1 / -1;
            background: #7a1c24;
            color: #fff;
            border: none;
            padding: 14px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-submit:hover {
            background: #5c1319;
        }
        .btn-submit:disabled {
            background: #b8b8b8;
            cursor: not-allowed;
        }
        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .alert.success { background: #e6f4ea; color: #1e7e34; border: 1px solid #b7dfbf; }
        .alert.error { background: #fdecea; color: #c62828; border: 1px solid #f5c2c7; }
    </style>
</head>
<body>

<header class="topbar">
    <a href="index.php" style="font-weight:700; color:#7a1c24;">✿ Atelier Workshop</a>
    <nav>
        <a href="index.php">Trang chủ</a>
        <a href="index.php#dich-vu">Dịch vụ workshop</a>
        <a href="dat-lich.php" class="active">Đặt lịch</a>
        <a href="../backend_php/login.php">Đăng nhập / Đăng ký</a>
    </nav>
</header>

<div class="booking-wrapper">
    <h1 class="booking-title">Đặt lịch trải nghiệm Workshop</h1>
    <!-- <p class="booking-sub">Chọn dịch vụ, ngày và khung giờ bạn muốn tham gia. Số chỗ trống được cập nhật theo thời gian thực.</p>
-->

    <?php if (!empty($thong_bao)): ?>
        <div class="alert <?= $loai_tb ?>"><?= htmlspecialchars($thong_bao) ?></div>
    <?php endif; ?>

    <form method="POST" action="dat-lich.php" class="form-grid" id="bookingForm">
        <!-- 1. Chọn loại dịch vụ từ Database -->
        <div class="form-group full">
            <label for="dich_vu_id">Loại dịch vụ Workshop *</label>
            <select name="dich_vu_id" id="dich_vu_id" required>
                <?php foreach ($ds_dich_vu as $dv): ?>
                    <option value="<?= $dv['id'] ?>" 
                            data-gia="<?= $dv['gia_tien'] ?>"
                            <?= ($dv['id'] == $selected_dv) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($dv['ten_dich_vu']) ?> — <?= number_format($dv['gia_tien'], 0, ',', '.') ?>đ / vé
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- 2. Chọn ngày tham gia -->
        <div class="form-group">
            <label for="ngay_tham_gia">Ngày tham gia *</label>
            <input type="date" name="ngay_tham_gia" id="ngay_tham_gia" 
                   min="<?= date('Y-m-d') ?>" value="<?= $default_date ?>" required>
        </div>

        <!-- 3. Chọn khung giờ -->
        <div class="form-group">
            <label for="khung_gio">Khung giờ *</label>
            <select name="khung_gio" id="khung_gio" required>
                <option value="09:00 - 11:30">Ca sáng: 09:00 - 11:30</option>
                <option value="14:00 - 16:30">Ca chiều: 14:00 - 16:30</option>
                <option value="18:30 - 21:00">Ca tối: 18:30 - 21:00</option>
            </select>
            <p id="loi-khung-gio" style="color: #d32f2f; font-size: 13px; margin-top: 6px; display: none;">
    Không thể chọn khung giờ này hôm nay
</p>
        </div>

        <!-- Hộp hiển thị số slot trống tự động -->
        <div class="slot-status-box">
            <div>
                <div style="font-size: 13px; color: #666;">Tình trạng chỗ ngồi ca đã chọn:</div>
                <div id="sucChuaText" style="font-size: 14px; margin-top: 2px;">Đang kiểm tra dữ liệu...</div>
            </div>
            <span id="slotBadge" class="slot-badge">Còn -- chỗ trống</span>
        </div>

        <!-- 4. Nhập số lượng vé muốn mua (<= số chỗ trống) -->
        <div class="form-group">
            <label for="so_luong">Số lượng vé muốn mua *</label>
            <input type="number" name="so_luong" id="so_luong" min="1" max="20" value="1" required>
            <small id="slotHint" style="color:#7a1c24; margin-top:4px;"></small>
        </div>

        <!-- 5. Thông tin khách hàng -->
        <div class="form-group">
            <label for="ho_ten">Họ và tên người đặt *</label>
            <input type="text" name="ho_ten" id="ho_ten" placeholder="Nhập họ tên của bạn" required>
        </div>

        <div class="form-group">
            <label for="so_dien_thoai">Số điện thoại liên hệ *</label>
            <input type="tel" name="so_dien_thoai" id="so_dien_thoai" placeholder="09xx xxx xxx" required>
        </div>

        <div class="form-group">
            <label for="email">Email (nhận vé điện tử)</label>
            <input type="email" name="email" id="email" placeholder="example@gmail.com">
        </div>

        <!-- Tổng thanh toán tạm tính -->
        <div class="total-price-bar">
            <span>Tạm tính tổng cộng:</span>
            <span id="tongTienText" style="color: #7a1c24;">0đ</span>
        </div>

        <button type="submit" class="btn-submit" id="btnSubmit">Xác nhận đặt lịch</button>
    </form>
</div>

<script>
const elDichVu = document.getElementById('dich_vu_id');
const elNgay = document.getElementById('ngay_tham_gia');
const elGio = document.getElementById('khung_gio');
const elSoLuong = document.getElementById('so_luong');
const elSlotBadge = document.getElementById('slotBadge');
const elSucChuaText = document.getElementById('sucChuaText');
const elSlotHint = document.getElementById('slotHint');
const elTongTien = document.getElementById('tongTienText');
const elBtnSubmit = document.getElementById('btnSubmit');

let currentGia = 0;
let maxSlots = 0;

function formatVND(num) {
    return new Intl.NumberFormat('vi-VN').format(num) + 'đ';
}

function updateTotalPrice() {
    let qty = parseInt(elSoLuong.value) || 0;
    if (maxSlots > 0 && qty > maxSlots) {
        qty = maxSlots;
        elSoLuong.value = maxSlots;
    }
    if (qty < 1 && maxSlots > 0) {
        qty = 1;
        elSoLuong.value = 1;
    }
    elTongTien.textContent = formatVND(currentGia * qty);
}

async function checkAvailableSlots() {
    const dvId = elDichVu.value;
    const ngay = elNgay.value;
    const gio = elGio.value;

    const url = `dat-lich.php?action=check_slots&dich_vu_id=${dvId}&ngay=${encodeURIComponent(ngay)}&khung_gio=${encodeURIComponent(gio)}`;
    const res = await fetch(url);
    const data = await res.json();

    maxSlots = data.slots;
    currentGia = data.gia;

    elSucChuaText.textContent = `Sức chứa tối đa: ${data.suc_chua} người / ca`;

    if (maxSlots <= 0) {
        elSlotBadge.textContent = 'Đã hết chỗ';
        elSlotBadge.classList.add('full');
        elSoLuong.value = 0;
        elSoLuong.max = 0;
        elSoLuong.disabled = true;
        elSlotHint.textContent = 'Ca này đã đủ người, vui lòng chọn ca hoặc ngày khác.';
        elBtnSubmit.disabled = true;
    } else {
        elSlotBadge.textContent = `Còn ${maxSlots} chỗ trống`;
        elSlotBadge.classList.remove('full');
        elSoLuong.disabled = false;
        elSoLuong.min = 1;
        elSoLuong.max = maxSlots;
        if (parseInt(elSoLuong.value) < 1 || parseInt(elSoLuong.value) > maxSlots) {
            elSoLuong.value = 1;
        }
        elSlotHint.textContent = `Bạn có thể đặt tối đa ${maxSlots} vé.`;
        elBtnSubmit.disabled = false;
    }

    updateTotalPrice();
}

elDichVu.addEventListener('change', checkAvailableSlots);
elNgay.addEventListener('change', checkAvailableSlots);
elGio.addEventListener('change', checkAvailableSlots);
elSoLuong.addEventListener('input', updateTotalPrice);

// Chạy lần đầu khi mở trang
checkAvailableSlots();


document.addEventListener('DOMContentLoaded', function () {
    // Tự động tìm ô Ngày tham gia (type="date") và ô Khung giờ (<select> thứ 2 trong form)
    const ngayInput = document.querySelector('input[type="date"]');
    const selects = document.querySelectorAll('select');
    const caSelect = selects[1]; // selects[0] là Loại dịch vụ, selects[1] là Khung giờ
    const loiEl = document.getElementById('loi-khung-gio');
    const submitBtn = document.querySelector('button[type="submit"]');

    if (!ngayInput || !caSelect || !loiEl) return;

    function kiemTraKhungGio() {
        const now = new Date();
        // Lấy ngày hôm nay theo giờ địa phương dạng YYYY-MM-DD
        const yyyy = now.getFullYear();
        const mm = String(now.getMonth() + 1).padStart(2, '0');
        const dd = String(now.getDate()).padStart(2, '0');
        const todayStr = `${yyyy}-${mm}-${dd}`;

        const isToday = (ngayInput.value === todayStr);
        const selectedText = caSelect.options[caSelect.selectedIndex]?.text || '';
        const match = selectedText.match(/(\d{2}):(\d{2})/); // Lấy giờ bắt đầu (vd: 09:00)

        let khongHopLe = false;
        if (isToday && match) {
            const gioCa = new Date();
            gioCa.setHours(parseInt(match[1], 10), parseInt(match[2], 10), 0, 0);
            if (gioCa <= now) {
                khongHopLe = true;
            }
        }

        // Hiện/ẩn dòng chữ đỏ và khóa/mở nút Xác nhận đặt lịch
        loiEl.style.display = khongHopLe ? 'block' : 'none';
        if (submitBtn) {
            submitBtn.disabled = khongHopLe;
            submitBtn.style.opacity = khongHopLe ? '0.6' : '1';
            submitBtn.style.cursor = khongHopLe ? 'not-allowed' : 'pointer';
        }
    }

    ngayInput.addEventListener('change', kiemTraKhungGio);
    caSelect.addEventListener('change', kiemTraKhungGio);
    kiemTraKhungGio(); // Chạy kiểm tra ngay khi vừa mở trang
});

</script>

</body>
</html>