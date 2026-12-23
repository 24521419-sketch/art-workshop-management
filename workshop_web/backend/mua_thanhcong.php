<?php
require_once __DIR__.'/auth.php';
require_once __DIR__.'/kygui-layout.php';

$viewer = require_role('KHACH_HANG');
$maHD = filter_input(INPUT_GET, 'mahd', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$maHD) {
    http_response_code(404);
    exit('Không tìm thấy đơn hàng');
}

$st = $pdo->prepare('SELECT MaHD, SoTienPhaiTra, HanThanhToan, TrangThaiThanhToan FROM hoadon WHERE MaHD = ? AND MaKH = ?');
$st->execute([$maHD, $viewer['MaKH']]);
$invoice = $st->fetch();
if (!$invoice) {
    http_response_code(404);
    exit('Không tìm thấy đơn hàng');
}

// Lấy thông tin sản phẩm ký gửi trong hóa đơn (kèm hình ảnh)
$stmtItems = $pdo->prepare("
    SELECT ct.TenHang, ct.SoLuong, ct.DonGia, s.HinhAnh
    FROM ct_hoadon ct
    LEFT JOIN kygui k ON k.MaKyGui = ct.MaKyGui
    LEFT JOIN sanpham_khach s ON s.MaSPK = k.MaSPK
    WHERE ct.MaHD = ? AND ct.MaKyGui IS NOT NULL
");
$stmtItems->execute([$maHD]);
$items = $stmtItems->fetchAll();

kg_header('Đã tạo đơn đặt mua', $viewer);
?>
<section class="panel">
    <p class="badge warn">Chưa xác nhận thanh toán</p>
    <h2>Đã giữ sản phẩm cho bạn</h2>

    <?php if (!empty($items)): ?>
    <div style="display:flex;flex-direction:column;gap:12px;margin:16px 0;">
        <?php foreach ($items as $it): ?>
        <div style="display:flex;align-items:center;gap:14px;background:#faf6f8;border:1px solid #efe4e9;border-radius:14px;padding:12px;">
            <?php if (!empty($it['HinhAnh'])): ?>
                <img src="<?= h($it['HinhAnh']) ?>" alt="<?= h($it['TenHang']) ?>"
                     style="width:76px;height:76px;object-fit:cover;border-radius:10px;background:#f5e9ed;flex-shrink:0;"
                     onerror="this.style.display='none'">
            <?php else: ?>
                <div style="width:76px;height:76px;border-radius:10px;background:#f5e9ed;display:grid;place-items:center;font-size:28px;flex-shrink:0;">🎨</div>
            <?php endif; ?>
            <div>
                <div style="font-weight:700;color:#27212a;margin-bottom:4px;"><?= h($it['TenHang']) ?></div>
                <div style="font-size:14px;color:#4b4350;">Số lượng: <?= (int)$it['SoLuong'] ?> · <strong style="color:#8a1538;"><?= kg_vnd($it['DonGia']) ?></strong></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <p>Mã hóa đơn <b>HD<?= (int)$invoice['MaHD'] ?></b> · Tổng tiền <b><?= kg_vnd($invoice['SoTienPhaiTra']) ?></b></p>
    <p>Hạn giữ hàng: <b><?= h($invoice['HanThanhToan']) ?></b> (15 phút tính từ lúc đặt). Sau thời hạn này, hàng có thể được khách khác đặt lại.</p>
    <p><strong>Lưu ý:</strong> Đây chưa phải thanh toán online. Nhân viên phải xác minh tiền thực tế và ghi nhận bằng chức năng <b>Thanh toán ký gửi</b> trước khi hàng được đánh dấu đã bán.</p>
    <div class="inline">
        <a class="btn" href="thanhtoan_online.php?mahd=<?= (int)$invoice['MaHD'] ?>">Hướng dẫn chuyển khoản / báo đã chuyển</a>
        <a class="btn" href="hoadon_in.php?mahd=<?= (int)$invoice['MaHD'] ?>">Xem hóa đơn</a>
        <a class="btn secondary" href="cuahang.php">Quay lại cửa hàng</a>
    </div>
</section>
<?php kg_footer(); ?>
