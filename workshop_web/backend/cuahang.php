<?php
require_once __DIR__.'/auth.php';require_once __DIR__.'/kygui-layout.php';
$viewer=kg_viewer();
// Chỉ hiển thị sản phẩm đã được khách xác nhận giá và nhân viên duyệt.
// Giữ hàng 15 phút: hiển thị là đã giữ, không cho bấm mua; SP vẫn kiểm tra lại dưới lock.
$sql="SELECT k.MaKyGui,k.GiaBanCongKhai,k.TrangThai,s.TenSP,s.HinhAnh,
 gc.MaHD AS MaHDGiu,gc.HetHan,h.TrangThaiThanhToan,
 CASE WHEN gc.MaHD IS NOT NULL AND (gc.HetHan>NOW() OR h.TrangThaiThanhToan='DA_THANH_TOAN') THEN 1 ELSE 0 END AS DangGiu
 FROM kygui k JOIN sanpham_khach s ON s.MaSPK=k.MaSPK
 LEFT JOIN giucho_kygui gc ON gc.MaKyGui=k.MaKyGui
 LEFT JOIN hoadon h ON h.MaHD=gc.MaHD
 WHERE k.TrangThai='DANG_BAN' ORDER BY k.NgayDangBan DESC,k.MaKyGui DESC";
$products=$pdo->query($sql)->fetchAll();kg_header('Cửa hàng sản phẩm ký gửi',$viewer); ?>
<p class="muted">Sản phẩm thủ công từ các học viên. Mỗi sản phẩm là một món độc bản (số lượng: 1). Đơn đặt mua được giữ trong 15 phút để nhân viên xác minh thanh toán.</p>
<?php if (!$products): ?><div class="panel">Hiện chưa có sản phẩm được duyệt và đăng bán.</div><?php endif; ?>
<div class="grid"><?php foreach($products as $p): ?><article class="card">
<a href="chitiet_sanpham.php?makygui=<?= (int)$p['MaKyGui'] ?>" style="display:block;text-decoration:none;color:inherit">
<?php if($p['HinhAnh']): ?><img src="<?= h($p['HinhAnh']) ?>" alt="<?= h($p['TenSP']) ?>" onerror="this.style.display='none'"><?php else: ?><div style="height:190px;background:#f5e9ed;display:grid;place-items:center;font-size:50px">🎨</div><?php endif; ?>
</a>
<div class="content">
<h2><a href="chitiet_sanpham.php?makygui=<?= (int)$p['MaKyGui'] ?>" style="text-decoration:none;color:inherit"><?= h($p['TenSP']) ?></a></h2>
<div class="price"><?=kg_vnd($p['GiaBanCongKhai'])?></div>
<p><span class="badge <?= $p['DangGiu'] ? 'warn':'good' ?>"><?= $p['DangGiu'] ? 'Đã được khách khác giữ / tạm hết hàng':'Còn 1 sản phẩm' ?></span></p>
<?php if ((int)$p['DangGiu']===1): ?><button disabled>Hiện không thể mua</button>
<?php elseif (!$viewer): ?><a class="btn" href="login.php">Đăng nhập để mua</a>
<?php elseif ($viewer['VaiTro']!=='KHACH_HANG'): ?><small>Chỉ tài khoản khách hàng có thể mua.</small>
<?php else: ?><form method="post" action="mua_sanpham.php"><input type="hidden" name="csrf" value="<?=h(token())?>"><input type="hidden" name="makygui" value="<?= (int)$p['MaKyGui'] ?>"><button type="submit" onclick="return confirm('Đặt mua sản phẩm này và đợi thanh toán tối đa 15 phút?')">Đặt mua · giữ 15 phút</button></form><?php endif; ?>
</div></article><?php endforeach;?></div>
<?php kg_footer(); ?>