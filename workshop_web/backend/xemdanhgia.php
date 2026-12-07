<?php
// Xem danh gia cua 1 workshop (cong khai, khong can dang nhap): xemdanhgia.php?maws=1
require_once __DIR__ . '/bootstrap.php';

$maWS = filter_input(INPUT_GET, 'maws', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$maWS) { http_response_code(400); exit('Thieu hoac sai ma workshop'); }

$st = $pdo->prepare('SELECT TenWS FROM workshop WHERE MaWS = ?');
$st->execute([$maWS]);
$tenWS = $st->fetchColumn();
if ($tenWS === false) { http_response_code(404); exit('Khong tim thay workshop'); }

$tomTat = ['Diem' => null, 'SoDanhGia' => 0];
$ds = [];
try {
    $st = $pdo->prepare('SELECT ROUND(AVG(SoSao),1) AS Diem, COUNT(*) AS SoDanhGia FROM danhgia_workshop WHERE MaWS = ?');
    $st->execute([$maWS]);
    $tomTat = $st->fetch();
    // Chi hien ten khach (khong lo email/SDT)
    $st = $pdo->prepare(
        "SELECT g.SoSao, g.NhanXet, g.NgayDanhGia, tk.HoTen
           FROM danhgia_workshop g
           JOIN khachhang kh ON kh.MaKH = g.MaKH
           JOIN taikhoan tk ON tk.MaTK = kh.MaTK
          WHERE g.MaWS = ? ORDER BY g.NgayDanhGia DESC, g.MaDanhGia DESC LIMIT 50");
    $st->execute([$maWS]);
    $ds = $st->fetchAll();
} catch (PDOException $e) {
    error_log('Review view error: ' . $e->getMessage());
}
?>
<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Đánh giá <?= h($tenWS) ?></title><link rel="stylesheet" href="style.css">
<style>main{max-width:800px;margin:30px auto;padding:0 16px}</style></head>
<body><main>
<p><a href="workshop.php">← Danh sách workshop</a></p>
<h1><?= h($tenWS) ?></h1>
<section class="panel">
<?php if ((int)$tomTat['SoDanhGia'] > 0): ?>
  <p><strong style="font-size:1.4rem"><?= h($tomTat['Diem']) ?> ★</strong> từ <?= (int)$tomTat['SoDanhGia'] ?> đánh giá</p>
<?php else: ?><p>Chưa có đánh giá nào.</p><?php endif; ?>
<?php foreach ($ds as $r): ?>
  <p><?= str_repeat('★', (int)$r['SoSao']) . str_repeat('☆', 5 - (int)$r['SoSao']) ?> — <strong><?= h($r['HoTen']) ?></strong>
  <span class="muted"><?= h(substr((string)$r['NgayDanhGia'], 0, 10)) ?></span><br><?= h($r['NhanXet'] ?? '') ?></p>
<?php endforeach; ?>
</section></main></body></html>
