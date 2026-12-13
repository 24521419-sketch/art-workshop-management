<?php
require_once __DIR__.'/auth.php';
function staff_image(string $name): string {
    $n=mb_strtolower(trim($name),'UTF-8');
    if (str_contains($n,'gốm') || str_contains($n,'gom')) return '../assets/img/gom.jpg';
    if (str_contains($n,'nến') || str_contains($n,'nen')) return '../assets/img/nen.jpg';
    if (str_contains($n,'hoa')) return '../assets/img/hoa.jpg';
    if (str_contains($n,'bánh') || str_contains($n,'banh')) return '../assets/img/banh.jpg';
    if (str_contains($n,'thêu') || str_contains($n,'theu')) return '../assets/img/theu.jpg';
    if (str_contains($n,'tranh') || str_contains($n,'vẽ') || str_contains($n,'ve ')) return '../assets/img/tranh.jpg';
    return '../assets/img/khonggiantiem.jpg';
}
function staff_date($v): string {return $v ? date('d/m/Y H:i',strtotime((string)$v)) : '—';}
function staff_money($v): string {return number_format((float)$v,0,',','.') . ' ₫';}
function staff_label($v): string {
 return ['CHO_THANH_TOAN'=>'Chờ thanh toán','DA_XAC_NHAN'=>'Đã xác nhận','DA_HUY'=>'Đã hủy','HOAN_THANH'=>'Hoàn thành','DA_THANH_TOAN'=>'Đã thanh toán','CHUA_THANH_TOAN'=>'Chưa thanh toán','CHO_XU_LY'=>'Chờ xử lý','CHO_DUYET'=>'Chờ duyệt','CHO_KHACH_XAC_NHAN'=>'Chờ khách đồng ý','DANG_BAN'=>'Đang bán','DA_BAN'=>'Đã bán','TIEP_NHAN'=>'Đã tiếp nhận','CHO_NUNG'=>'Chờ nung','DANG_NUNG'=>'Đang nung','CHO_TRANG_MEN'=>'Chờ tráng men','DANG_HOAN_THIEN'=>'Đang hoàn thiện','DA_BAN_GIAO'=>'Đã bàn giao'][strval($v)]??strval($v);
}
function staff_header(string $title): void { $u=require_role('NHAN_VIEN'); ?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($title)?> — Atelier Workshop</title><link rel="stylesheet" href="staff-ui.css"></head><body>
<nav class="topbar"><div class="top-inner"><a class="brand" href="../index.php">✿ Atelier</a><a href="../index.php">Trang chủ</a><a href="../index.php#gioi-thieu">Giới thiệu</a><a href="../index.php#workshop">Dịch vụ workshop</a><a href="../index.php#khong-gian">Không gian</a><a href="cuahang.php">Cửa hàng sản phẩm</a><a href="workshop.php">Đặt lịch</a><a href="quanly_nghiepvu.php">Hóa đơn</a><a href="../index.php#lien-he">Hỗ trợ</a><a href="bangdieukhien.php">Quản lý</a><a href="hosocuatoi.php">Hồ sơ</a></div></nav>
<main class="staff-main"><a class="back" href="bangdieukhien.php">← Bảng điều khiển nhân viên</a><h1><?=h($title)?></h1>
<?php foreach(['flash_success'=>'good','flash_error'=>'bad'] as $k=>$c) {if(!empty($_SESSION[$k])) {echo '<p class="notice '.$c.'">'.h($_SESSION[$k]).'</p>'; unset($_SESSION[$k]);}} ?>
<?php }
function staff_footer(): void {echo '</main><footer class="staff-footer">Atelier Workshop · Quản lý nghiệp vụ nhân viên</footer></body></html>';}
