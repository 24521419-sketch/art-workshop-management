<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/kygui-layout.php';
$u = require_role('KHACH_HANG');
$s = $pdo->prepare("SELECT h.MaHD, h.NgayLap, h.SoTienPhaiTra, h.HanThanhToan,
  fn_trang_thai_hoa_don(h.MaHD) AS DisplayStatus,
  CASE WHEN EXISTS(SELECT 1 FROM ct_hoadon ct WHERE ct.MaHD=h.MaHD AND ct.MaKyGui IS NOT NULL) THEN 'Sản phẩm ký gửi' ELSE 'Workshop' END AS Loai
  FROM hoadon h WHERE h.MaKH=? ORDER BY h.MaHD DESC LIMIT 100");
$s->execute([$u['MaKH']]);
$rows = $s->fetchAll();
kg_header('Đơn hàng và thanh toán của tôi', $u);
?>
<section class="panel">
  <h2>Hóa đơn và thanh toán</h2>
  <p class="muted">Đơn còn hạn có thể bấm <b>Thanh toán QR</b> để gửi thông tin chuyển khoản cho nhân viên đối soát. Đơn quá hạn giữ chỗ 15 phút sẽ tự hủy và mở lại chỗ/sản phẩm.</p>
  <div class="table-wrap"><table>
    <thead><tr><th>Hóa đơn</th><th>Loại</th><th>Số tiền</th><th>Hạn thanh toán</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $st = (string)$r['DisplayStatus']; ?>
      <tr>
        <td>HD<?= (int)$r['MaHD'] ?></td>
        <td><?= h($r['Loai']) ?></td>
        <td><?= kg_vnd($r['SoTienPhaiTra']) ?></td>
        <td><?= h($r['HanThanhToan'] ?? '—') ?></td>
        <td>
          <?php if ($st === 'DA_THANH_TOAN'): ?><span class="badge good">Đã thanh toán</span>
          <?php elseif ($st === 'QUA_HAN'): ?><span class="badge warn">Thanh toán quá hạn</span>
          <?php elseif ($st === 'DA_HUY'): ?><span class="badge">Đã hủy</span>
          <?php elseif ($st === 'DA_HOAN_TIEN'): ?><span class="badge">Đã hoàn tiền</span>
          <?php else: ?><span class="badge warn">Chờ thanh toán</span><?php endif; ?>
        </td>
        <td>
          <a href="hoadon_in.php?mahd=<?= (int)$r['MaHD'] ?>">Xem hóa đơn</a>
          <?php if ($st === 'CHO_THANH_TOAN'): ?> · <a href="thanhtoan_online.php?mahd=<?= (int)$r['MaHD'] ?>"><b>Thanh toán QR</b></a><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; if (!$rows): ?>
      <tr><td colspan="6">Chưa có hóa đơn nào. <a href="workshop.php">Đặt workshop</a> hoặc <a href="cuahang.php">xem cửa hàng sản phẩm</a>.</td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
</section>
<?php kg_footer(); ?>
