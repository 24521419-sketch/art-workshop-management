<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/kygui-layout.php';
$viewer = kg_viewer();

// Sử dụng Stored Function fn_trang_thai_ky_gui để đồng bộ 100% trạng thái:
// DANG_BAN (còn hàng / đã mở bán lại sau khi hết hạn giữ) -> DANG_GIU (đang giữ 15 phút) -> DA_BAN (đã bán)
$sql = "SELECT k.MaKyGui, k.GiaBanCongKhai, k.TrangThai, k.NgayBan, s.TenSP, s.HinhAnh,
        gc.HetHan,
        fn_trang_thai_ky_gui(k.MaKyGui) AS TrangThaiThucTe
        FROM kygui k
        JOIN sanpham_khach s ON s.MaSPK = k.MaSPK
        LEFT JOIN giucho_kygui gc ON gc.MaKyGui = k.MaKyGui
        WHERE k.TrangThai IN ('DANG_BAN', 'DA_BAN')
        ORDER BY k.NgayDangBan DESC, k.MaKyGui DESC";
$allProducts = $pdo->query($sql)->fetchAll();
$orderMap = ['DANG_BAN' => 1, 'DANG_GIU' => 2, 'DA_BAN' => 3];
usort($allProducts, static function (array $a, array $b) use ($orderMap): int {
    $oa = $orderMap[$a['TrangThaiThucTe'] ?? ''] ?? 9;
    $ob = $orderMap[$b['TrangThaiThucTe'] ?? ''] ?? 9;
    return $oa <=> $ob;
});

$loc = (string)($_GET['loc'] ?? 'tatca');
if (!in_array($loc, ['tatca', 'DANG_BAN', 'DANG_GIU', 'DA_BAN'], true)) {
    $loc = 'tatca';
}
$counts = ['tatca' => count($allProducts), 'DANG_BAN' => 0, 'DANG_GIU' => 0, 'DA_BAN' => 0];
$products = [];
foreach ($allProducts as $p) {
    $st = (string)$p['TrangThaiThucTe'];
    if (isset($counts[$st])) $counts[$st]++;
    if ($loc === 'tatca' || $loc === $st) $products[] = $p;
}

kg_header('Cửa hàng sản phẩm ký gửi', $viewer);
?>
<p class="muted">Sản phẩm thủ công độc bản từ học viên (mỗi mẫu chỉ có 1 sản phẩm). Khi khách bấm mua, hệ thống giữ hàng tối đa <strong>15 phút</strong>; nếu quá hạn chưa thanh toán, sản phẩm sẽ <strong>tự động mở bán lại</strong>.</p>

<div class="inline" style="margin:16px 0 22px">
  <?php
  $tabs = [
      'tatca'    => 'Tất cả',
      'DANG_BAN' => 'Đang bán',
      'DANG_GIU' => 'Đang giữ 15 phút',
      'DA_BAN'   => 'Đã bán',
  ];
  foreach ($tabs as $k => $label):
  ?>
    <a class="btn <?= $loc === $k ? '' : 'secondary' ?>" href="?loc=<?= h($k) ?>"><?= h($label) ?> (<?= (int)$counts[$k] ?>)</a>
  <?php endforeach; ?>
</div>

<?php if (!$products): ?>
  <div class="panel">Hiện không có sản phẩm nào trong nhóm trạng thái này.</div>
<?php endif; ?>

<div class="grid">
<?php foreach ($products as $p):
  $st = (string)$p['TrangThaiThucTe'];
  $img = (string)($p['HinhAnh'] ?? '');
?>
  <article class="card">
    <?php if ($img !== ''): ?>
      <img src="<?= h($img) ?>" alt="<?= h($p['TenSP']) ?>" onerror="this.style.display='none'">
    <?php else: ?>
      <div style="height:190px;background:#f5e9ed;display:grid;place-items:center;font-size:50px">🎨</div>
    <?php endif; ?>
    <div class="content">
      <h2><?= h($p['TenSP']) ?></h2>
      <div class="price"><?= kg_vnd($p['GiaBanCongKhai']) ?></div>

      <?php if ($st === 'DANG_BAN'): ?>
        <p><span class="badge good">Đang bán · Còn 1 sản phẩm</span></p>
        <?php if (!$viewer): ?>
          <a class="btn" href="login.php">Đăng nhập để mua</a>
        <?php elseif ($viewer['VaiTro'] !== 'KHACH_HANG'): ?>
          <small class="muted">Chỉ tài khoản khách hàng có thể đặt mua.</small>
        <?php else: ?>
          <form method="post" action="mua_sanpham.php">
            <input type="hidden" name="csrf" value="<?= h(token()) ?>">
            <input type="hidden" name="makygui" value="<?= (int)$p['MaKyGui'] ?>">
            <button type="submit" onclick="return confirm('Đặt mua sản phẩm này và giữ hàng tối đa 15 phút?')">Đặt mua · giữ 15 phút</button>
          </form>
        <?php endif; ?>
      <?php elseif ($st === 'DANG_GIU'): ?>
        <p><span class="badge warn">Đang được giữ · Tạm hết hàng</span></p>
        <?php if (!empty($p['HetHan'])): ?>
          <p class="muted"><small>Đang giữ đến <b><?= h(date('H:i d/m/Y', strtotime((string)$p['HetHan']))) ?></b>. Nếu khách không thanh toán đúng hạn, sản phẩm sẽ tự mở bán lại.</small></p>
        <?php endif; ?>
        <button disabled>Đang được khách khác giữ</button>
      <?php else: ?>
        <p><span class="badge" style="background:#f2e4e8;color:#7a1c36">Đã bán · Hết hàng</span></p>
        <?php if (!empty($p['NgayBan'])): ?>
          <p class="muted"><small>Đã bán lúc <?= h(date('H:i d/m/Y', strtotime((string)$p['NgayBan']))) ?></small></p>
        <?php endif; ?>
        <button disabled>Đã hết hàng</button>
      <?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
</div>
<?php kg_footer(); ?>
