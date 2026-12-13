<?php
// File giao dien dung chung; $viewer la actor (hoac null khi chua login).
function kg_header(string $title, ?array $viewer): void { ?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= h($title) ?> — Atelier Workshop</title><link rel="stylesheet" href="kygui-ui.css"></head><body>
<nav class="bar"><a class="brand" href="../index.php">✿ Atelier Workshop</a><a href="../index.php">Trang chủ</a><a href="../index.php#workshop">Dịch vụ workshop</a><a href="workshop.php">Đặt lịch</a><a href="cuahang.php">Cửa hàng sản phẩm</a><?php if ($viewer): ?> <a href="thanhpham_cuatoi.php">Thành phẩm của tôi</a><?php if ($viewer['VaiTro']==='KHACH_HANG'): ?><a href="kygui_cuatoi.php">Ký gửi của tôi</a><a href="hoadoncuatoi.php">Hóa đơn</a><a href="donhangcuatoi.php">Đơn mua hàng</a><?php else: ?><a href="quanly_kygui.php">Quản lý ký gửi</a><a href="doisoat_chuyenkhoan.php">Đối soát chuyển khoản</a><?php endif; ?><a href="hosocuatoi.php">Hồ sơ</a><?php else: ?><a href="login.php">Đăng nhập</a><?php endif; ?></nav>
<main><h1><?= h($title) ?></h1>
<?php }
function kg_footer(): void { ?></main><footer>Atelier Workshop · Tác phẩm thủ công từ cộng đồng</footer></body></html><?php }
function kg_viewer(): ?array { if (empty($_SESSION['MaTK'])) return null; return current_actor(); }
function kg_vnd($v): string { return number_format((float)$v,0,',','.') . ' ₫'; }
function kg_status(string $x): string { return [ 'CHO_DUYET'=>'Chờ duyệt','CHO_KHACH_XAC_NHAN'=>'Chờ xác nhận giá','DANG_BAN'=>'Đang bán','DA_BAN'=>'Đã bán','TU_CHOI'=>'Từ chối','DA_HUY'=>'Đã hủy','TIEP_NHAN'=>'Đã tiếp nhận','CHO_NUNG'=>'Chờ nung','DANG_NUNG'=>'Đang nung','CHO_TRANG_MEN'=>'Chờ tráng men','DANG_HOAN_THIEN'=>'Đang hoàn thiện','HOAN_THANH'=>'Sẵn sàng nhận','DA_BAN_GIAO'=>'Đã bàn giao'][ $x ] ?? $x; }
