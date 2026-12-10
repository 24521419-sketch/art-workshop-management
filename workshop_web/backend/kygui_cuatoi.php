<?php
require_once __DIR__.'/auth.php';require_once __DIR__.'/kygui-layout.php';$viewer=require_role('KHACH_HANG');
$stmt=$pdo->prepare("SELECT sp.MaSPK,sp.TenSP,sp.TrangThaiXuLy,sp.NgayHenNhan,w.TenWS,w.ChoPhepKyGuiOnline,
 k.MaKyGui,k.TrangThai AS TrangThaiKyGui,k.GiaDeXuat,k.GiaBanCongKhai,k.GhiChu
 FROM sanpham_khach sp JOIN dat_lich d ON d.MaDatLich=sp.MaDatLich
 JOIN lich_workshop l ON l.MaLich=d.MaLich JOIN workshop w ON w.MaWS=l.MaWS
 LEFT JOIN kygui k ON k.MaSPK=sp.MaSPK WHERE d.MaKH=? ORDER BY sp.MaSPK DESC");
$stmt->execute([$viewer['MaKH']]);$rows=$stmt->fetchAll();kg_header('Sản phẩm ký gửi của tôi',$viewer); ?>
<p class="muted">Sau khi nhân viên hoàn thiện sản phẩm, bạn có thể yêu cầu ký gửi (nếu workshop cho phép). Nhân viên duyệt giá bán; bạn xác nhận giá trước khi sản phẩm được đăng bán.</p>
<?php if(!$rows): ?><div class="panel">Bạn chưa có thành phẩm được ghi nhận. Nhân viên sẽ tạo hồ sơ thành phẩm sau buổi workshop.</div><?php endif; ?>
<?php foreach($rows as $r): ?><section class="panel"><h2><?=h($r['TenSP'])?> <small>#<?= (int)$r['MaSPK'] ?></small></h2><p><?=h($r['TenWS'])?> · <?=kg_status($r['TrangThaiXuLy'])?></p>
<?php if($r['MaKyGui']): ?><p>Yêu cầu #<?= (int)$r['MaKyGui'] ?>: <b><?=kg_status($r['TrangThaiKyGui'])?></b></p><p>Giá đề xuất: <?=kg_vnd($r['GiaDeXuat'])?><?php if($r['GiaBanCongKhai']): ?> · Giá được duyệt: <b><?=kg_vnd($r['GiaBanCongKhai'])?></b><?php endif; ?></p>
<?php if($r['TrangThaiKyGui']==='CHO_KHACH_XAC_NHAN'): ?><form method="post" action="actions.php"><input type="hidden" name="csrf" value="<?=h(token())?>"><input type="hidden" name="action" value="xacnhankygui"><input type="hidden" name="makygui" value="<?= (int)$r['MaKyGui'] ?>"><button onclick="return confirm('Bạn đồng ý giá bán công khai này?')">Xác nhận giá để đăng bán</button></form><?php endif; ?>
<?php elseif($r['TrangThaiXuLy']==='HOAN_THANH' && (int)$r['ChoPhepKyGuiOnline']===1): ?><form action="actions.php" method="post"><input type="hidden" name="csrf" value="<?=h(token())?>"><input type="hidden" name="action" value="kygui"><input type="hidden" name="maspk" value="<?= (int)$r['MaSPK'] ?>"><label>Giá ký gửi đề xuất (VND) <input type="number" name="giadeXuat" min="1000" step="1000" required></label><button>Gửi yêu cầu ký gửi</button></form>
<?php else: ?><p class="muted">Chưa thể đăng ký ký gửi online: sản phẩm chưa hoàn thiện hoặc workshop không cho ký gửi online.</p><?php endif; ?></section><?php endforeach;kg_footer(); ?>
