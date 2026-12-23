<?php
require_once __DIR__.'/auth.php';
require_once __DIR__.'/kygui-layout.php';

$viewer = kg_viewer();
$maKyGui = isset($_GET['makygui']) ? (int)$_GET['makygui'] : 0;

if ($maKyGui <= 0) {
    header('Location: cuahang.php');
    exit;
}

$sql = "SELECT k.MaKyGui, k.GiaBanCongKhai, k.ThongTin, k.TrangThai,
        s.MaSPK, s.TenSP, s.HinhAnh,
        gc.MaHD AS MaHDGiu, gc.HetHan, h.TrangThaiThanhToan, h.MaKH AS MaKHGiu,
        CASE WHEN gc.MaHD IS NOT NULL AND (gc.HetHan > NOW() OR h.TrangThaiThanhToan = 'DA_THANH_TOAN') THEN 1 ELSE 0 END AS DangGiu
        FROM kygui k
        JOIN sanpham_khach s ON s.MaSPK = k.MaSPK
        LEFT JOIN giucho_kygui gc ON gc.MaKyGui = k.MaKyGui
        LEFT JOIN hoadon h ON h.MaHD = gc.MaHD
        WHERE k.MaKyGui = :id AND k.TrangThai = 'DANG_BAN'
        LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $maKyGui]);
$p = $stmt->fetch();

if (!$p) {
    kg_header('Không tìm thấy sản phẩm', $viewer);
    echo '<div class="panel"><p>Sản phẩm không tồn tại hoặc đã ngừng bán.</p><a class="btn" href="cuahang.php">Quay lại cửa hàng</a></div>';
    kg_footer();
    exit;
}

$thongTin = trim((string)($p['ThongTin'] ?? ''));

$isMyHold = (
    (int)$p['DangGiu'] === 1
    && $viewer
    && ($viewer['VaiTro'] ?? '') === 'KHACH_HANG'
    && (int)($p['MaKHGiu'] ?? 0) === (int)($viewer['MaKH'] ?? 0)
    && ($p['TrangThaiThanhToan'] ?? '') !== 'DA_THANH_TOAN'
    && !empty($p['MaHDGiu'])
);

kg_header($p['TenSP'], $viewer);
?>

<style>
.sp-breadcrumb {
    background: var(--wine, #8a1538);
    color: #fff;
    padding: 11px 18px;
    border-radius: 12px;
    margin-bottom: 22px;
    font-size: 14px;
}
.sp-breadcrumb a {
    color: rgba(255,255,255,0.88);
    text-decoration: none;
}
.sp-breadcrumb a:hover {
    text-decoration: underline;
    color: #fff;
}
.sp-breadcrumb span {
    color: rgba(255,255,255,0.65);
}
.sp-detail-wrap {
    background: #fff;
    border: 1px solid var(--line, #eadfe5);
    border-radius: 24px;
    padding: 28px;
    display: grid;
    grid-template-columns: 1fr 1.3fr;
    gap: 32px;
    align-items: start;
    box-shadow: 0 8px 28px rgba(138, 21, 56, 0.04);
}
.sp-img-box {
    background: #faf6f8;
    border: 1px solid #efe4e9;
    border-radius: 20px;
    padding: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.sp-img-box img {
    width: 100%;
    max-height: 430px;
    object-fit: cover;
    border-radius: 14px;
    display: block;
}
.sp-info-box h2 {
    margin: 0 0 16px;
    font-size: 28px;
    color: var(--wine, #8a1538);
}
.sp-spec-table {
    background: #faf8f9;
    border: 1px solid #efe5ea;
    border-radius: 16px;
    padding: 4px 20px;
    margin-bottom: 22px;
}
.sp-spec-row {
    display: grid;
    grid-template-columns: 180px 1fr;
    gap: 16px;
    padding: 14px 0;
    border-bottom: 1px solid #ece2e7;
    font-size: 15px;
    line-height: 1.65;
}
.sp-spec-row:last-child {
    border-bottom: none;
}
.sp-spec-label {
    font-weight: 600;
    color: #27212a;
}
.sp-spec-val {
    color: #4b4350;
}
.sp-spec-price {
    color: var(--wine, #8a1538);
    font-weight: 700;
    font-size: 20px;
}
.sp-buy-area form {
    margin-top: 0;
}
.sp-buy-area button,
.sp-buy-area .btn {
    border-radius: 999px;
    padding: 12px 28px;
    font-size: 15px;
    font-weight: 600;
}

/* Modal xác nhận đặt mua có ảnh sản phẩm */
.kg-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(28, 16, 22, 0.55);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
    z-index: 9999;
}
.kg-modal-backdrop.open {
    display: flex;
}
.kg-modal {
    background: #fff;
    width: 100%;
    max-width: 440px;
    border-radius: 20px;
    border: 1px solid #eadfe5;
    box-shadow: 0 18px 48px rgba(0, 0, 0, 0.18);
    overflow: hidden;
    animation: kgModalIn 0.18s ease-out;
}
@keyframes kgModalIn {
    from { opacity: 0; transform: translateY(10px) scale(0.98); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}
.kg-modal-head {
    padding: 18px 22px 12px;
    font-size: 18px;
    font-weight: 700;
    color: var(--wine, #8a1538);
}
.kg-modal-body {
    padding: 0 22px 20px;
}
.kg-modal-product {
    display: flex;
    gap: 14px;
    align-items: center;
    background: #faf6f8;
    border: 1px solid #efe4e9;
    border-radius: 14px;
    padding: 12px;
    margin-bottom: 14px;
}
.kg-modal-thumb {
    width: 80px;
    height: 80px;
    border-radius: 10px;
    object-fit: cover;
    flex-shrink: 0;
    background: #f5e9ed;
    display: block;
}
.kg-modal-thumb-placeholder {
    width: 80px;
    height: 80px;
    border-radius: 10px;
    background: #f5e9ed;
    display: grid;
    place-items: center;
    font-size: 30px;
    flex-shrink: 0;
}
.kg-modal-pname {
    font-weight: 700;
    color: #27212a;
    margin-bottom: 4px;
    font-size: 15px;
    line-height: 1.4;
}
.kg-modal-pprice {
    color: var(--wine, #8a1538);
    font-weight: 700;
    font-size: 16px;
}
.kg-modal-note {
    margin: 0;
    font-size: 14px;
    line-height: 1.55;
    color: #4b4350;
}
.kg-modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 0 22px 20px;
}
.kg-modal-cancel {
    background: #f3ecef;
    color: #4b4350;
    border: none;
    border-radius: 999px;
    padding: 10px 20px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}
.kg-modal-cancel:hover {
    background: #e9dfe3;
}
.kg-modal-ok {
    background: var(--wine, #8a1538);
    color: #fff;
    border: none;
    border-radius: 999px;
    padding: 10px 22px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}
.kg-modal-ok:hover {
    opacity: 0.92;
}

@media (max-width: 820px) {
    .sp-detail-wrap {
        grid-template-columns: 1fr;
        padding: 18px;
    }
    .sp-spec-row {
        grid-template-columns: 1fr;
        gap: 6px;
    }
}
</style>

<div class="sp-breadcrumb">
    <a href="../index.php">Trang chủ</a> &rsaquo;
    <a href="cuahang.php">Cửa hàng sản phẩm ký gửi</a> &rsaquo;
    <span><?= h($p['TenSP']) ?></span>
</div>

<div class="sp-detail-wrap">
    <div class="sp-img-box">
        <?php if (!empty($p['HinhAnh'])): ?>
            <img src="<?= h($p['HinhAnh']) ?>" alt="<?= h($p['TenSP']) ?>" onerror="this.style.display='none'">
        <?php else: ?>
            <div style="height:340px;width:100%;background:#f5e9ed;border-radius:14px;display:grid;place-items:center;font-size:64px">🎨</div>
        <?php endif; ?>
    </div>

    <div class="sp-info-box">
        <h2><?= h($p['TenSP']) ?></h2>

        <div class="sp-spec-table">
            <div class="sp-spec-row">
                <div class="sp-spec-label">Thông tin sản phẩm</div>
                <div class="sp-spec-val">
                    <?= $thongTin !== '' ? nl2br(h($thongTin)) : '<span class="muted">Chưa cập nhật mô tả chi tiết cho sản phẩm này.</span>' ?>
                </div>
            </div>

            <div class="sp-spec-row">
                <div class="sp-spec-label">Tình trạng</div>
                <div class="sp-spec-val">
                    <?php if ($isMyHold): ?>
                        <span class="badge warn">Đang giữ cho bạn (chờ thanh toán)</span>
                    <?php elseif ((int)$p['DangGiu'] === 1): ?>
                        <span class="badge warn">Đã được khách khác giữ / tạm hết hàng</span>
                    <?php else: ?>
                        <span class="badge good">Còn 1 sản phẩm</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="sp-spec-row">
                <div class="sp-spec-label">Giá</div>
                <div class="sp-spec-val sp-spec-price"><?= kg_vnd($p['GiaBanCongKhai']) ?></div>
            </div>
        </div>

        <div class="sp-buy-area">
            <?php if ($isMyHold): ?>
                <a class="btn" href="thanhtoan_online.php?mahd=<?= (int)$p['MaHDGiu'] ?>">Tiếp tục thanh toán QR</a>
            <?php elseif ((int)$p['DangGiu'] === 1): ?>
                <button disabled>Hiện không thể mua</button>
            <?php elseif (!$viewer): ?>
                <a class="btn" href="login.php">Đăng nhập để mua</a>
            <?php elseif ($viewer['VaiTro'] !== 'KHACH_HANG'): ?>
                <small>Chỉ tài khoản khách hàng có thể mua.</small>
            <?php else: ?>
                <form method="post" action="mua_sanpham.php" id="buyForm">
                    <input type="hidden" name="csrf" value="<?= h(token()) ?>">
                    <input type="hidden" name="makygui" value="<?= (int)$p['MaKyGui'] ?>">
                    <button type="button" id="openConfirmModal">Đặt mua · giữ 15 phút</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ((int)$p['DangGiu'] !== 1 && $viewer && $viewer['VaiTro'] === 'KHACH_HANG'): ?>
<div class="kg-modal-backdrop" id="confirmBuyModal" aria-hidden="true">
    <div class="kg-modal" role="dialog" aria-modal="true" aria-labelledby="confirmBuyTitle">
        <div class="kg-modal-head" id="confirmBuyTitle">Xác nhận đặt mua</div>
        <div class="kg-modal-body">
            <div class="kg-modal-product">
                <?php if (!empty($p['HinhAnh'])): ?>
                    <img class="kg-modal-thumb" src="<?= h($p['HinhAnh']) ?>" alt="<?= h($p['TenSP']) ?>" onerror="this.style.display='none'">
                <?php else: ?>
                    <div class="kg-modal-thumb-placeholder">🎨</div>
                <?php endif; ?>
                <div>
                    <div class="kg-modal-pname"><?= h($p['TenSP']) ?></div>
                    <div class="kg-modal-pprice"><?= kg_vnd($p['GiaBanCongKhai']) ?></div>
                </div>
            </div>
            <p class="kg-modal-note">Đặt mua sản phẩm này và đợi thanh toán tối đa <strong>15 phút</strong>? Sau thời hạn này, nếu chưa thanh toán thì sản phẩm sẽ được mở bán lại.</p>
        </div>
        <div class="kg-modal-actions">
            <button type="button" class="kg-modal-cancel" id="cancelConfirmModal">Huỷ</button>
            <button type="button" class="kg-modal-ok" id="submitConfirmModal">OK, Đặt mua</button>
        </div>
    </div>
</div>

<script>
(function () {
    const openBtn = document.getElementById('openConfirmModal');
    const modal = document.getElementById('confirmBuyModal');
    const cancelBtn = document.getElementById('cancelConfirmModal');
    const submitBtn = document.getElementById('submitConfirmModal');
    const buyForm = document.getElementById('buyForm');

    if (!openBtn || !modal || !buyForm) return;

    function closeModal() {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
    }

    openBtn.addEventListener('click', function () {
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
    });

    cancelBtn.addEventListener('click', closeModal);

    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('open')) closeModal();
    });

    submitBtn.addEventListener('click', function () {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Đang tạo đơn...';
        buyForm.submit();
    });
})();
</script>
<?php endif; ?>

<?php kg_footer(); ?>
