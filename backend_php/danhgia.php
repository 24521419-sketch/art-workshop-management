<?php
// Khach hang danh gia workshop SAU KHI da tham gia (da duoc check-in).
// Can chay phuong_bosung.sql truoc (bang danhgia_workshop + SP_GUI_DANH_GIA).
require_once __DIR__ . '/auth.php';
$u = require_role('KHACH_HANG');
$maKH = (int)$u['MaKH'];

$loi = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $maDatLich = filter_var($_POST['madatlich'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $soSao     = filter_var($_POST['sosao'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
    $nhanXet   = trim((string)($_POST['nhanxet'] ?? ''));
    if (!$maDatLich || !$soSao || mb_strlen($nhanXet) > 1000) {
        http_response_code(400);
        $loi = 'Dữ liệu đánh giá không hợp lệ (chọn 1–5 sao, nhận xét tối đa 1000 ký tự).';
    } else {
        try {
            $pdo->exec('SET @ma_danh_gia = NULL');
            $stmt = $pdo->prepare('CALL SP_GUI_DANH_GIA(?,?,?,?,@ma_danh_gia)');
            $stmt->execute([$maDatLich, $maKH, $soSao, $nhanXet]);
            $stmt->closeCursor();
            header('Location: danhgia.php?ok=1'); exit;
        } catch (PDOException $e) {
            // Thong bao tu SP (SQLSTATE 45000) la thong bao nghiep vu, hien duoc cho khach.
            if (($e->errorInfo[0] ?? '') === '45000') {
                $loi = (string)($e->errorInfo[2] ?? 'Không thể gửi đánh giá');
            } else {
                error_log('Review error: ' . $e->getMessage());
                $loi = 'Không thể gửi đánh giá lúc này. Hãy chạy phuong_bosung.sql nếu chưa có bảng đánh giá.';
            }
            http_response_code(400);
        }
    }
}

$choDanhGia = $daDanhGia = [];
$thieuBang = false;
try {
    $sql = "SELECT d.MaDatLich, w.TenWS, l.NgayToChuc, g.SoSao, g.NhanXet, g.NgayDanhGia
              FROM dat_lich d
              JOIN lich_workshop l ON l.MaLich = d.MaLich
              JOIN workshop w ON w.MaWS = l.MaWS
         LEFT JOIN danhgia_workshop g ON g.MaDatLich = d.MaDatLich
             WHERE d.MaKH = ? AND d.ThoiGianCheckIn IS NOT NULL AND d.TrangThai <> 'DA_HUY'
          ORDER BY d.MaDatLich DESC LIMIT 100";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$maKH]);
    foreach ($stmt as $r) { if ($r['SoSao'] === null) $choDanhGia[] = $r; else $daDanhGia[] = $r; }
} catch (PDOException $e) {
    error_log('Review list error: ' . $e->getMessage());
    $thieuBang = true;
}
?>
<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Đánh giá workshop</title><link rel="stylesheet" href="style.css">
<style>main{max-width:800px;margin:30px auto;padding:0 16px}textarea{width:100%;box-sizing:border-box;min-height:80px}.ok{background:#e6f4ea;padding:10px;border-radius:8px}.err{background:#fdecea;padding:10px;border-radius:8px}</style></head>
<body><main>
<p><a href="lichcuatoi.php">← Lịch của tôi</a></p>
<h1>Đánh giá workshop</h1>
<?php if (isset($_GET['ok'])): ?><p class="ok">Cảm ơn bạn! Đánh giá đã được ghi nhận.</p><?php endif; ?>
<?php if ($loi): ?><p class="err"><?= h($loi) ?></p><?php endif; ?>
<?php if ($thieuBang): ?><p class="err">Chưa có bảng đánh giá trong CSDL. Hãy chạy file <code>phuong_bosung.sql</code> trong phpMyAdmin.</p><?php endif; ?>

<section class="panel"><h2>Chờ đánh giá</h2>
<?php foreach ($choDanhGia as $r): ?>
  <form method="post" style="margin-bottom:18px">
    <input type="hidden" name="csrf" value="<?= h(token()) ?>"><input type="hidden" name="madatlich" value="<?= (int)$r['MaDatLich'] ?>">
    <strong>#<?= (int)$r['MaDatLich'] ?> — <?= h($r['TenWS']) ?></strong> <span class="muted">(<?= h($r['NgayToChuc']) ?>)</span><br>
    <label>Số sao
      <select name="sosao" required>
        <option value="" disabled selected>Chọn</option>
        <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= str_repeat('★', $i) ?> (<?= $i ?>)</option><?php endfor; ?>
      </select></label><br>
    <label>Nhận xét (không bắt buộc)<textarea name="nhanxet" maxlength="1000"></textarea></label>
    <button type="submit">Gửi đánh giá</button>
  </form>
<?php endforeach; if (!$choDanhGia && !$thieuBang): ?><p>Không có workshop nào đang chờ đánh giá. Bạn chỉ đánh giá được sau khi đã được check-in tại workshop.</p><?php endif; ?>
</section>

<section class="panel"><h2>Đánh giá của tôi</h2>
<?php foreach ($daDanhGia as $r): ?>
  <p><strong><?= h($r['TenWS']) ?></strong> — <?= str_repeat('★', (int)$r['SoSao']) . str_repeat('☆', 5 - (int)$r['SoSao']) ?><br>
  <?= h($r['NhanXet'] ?? '') ?> <span class="muted">(<?= h($r['NgayDanhGia']) ?>)</span></p>
<?php endforeach; if (!$daDanhGia): ?><p>Bạn chưa gửi đánh giá nào.</p><?php endif; ?>
</section>
</main></body></html>
