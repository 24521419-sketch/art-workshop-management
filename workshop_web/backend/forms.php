<?php
require_once __DIR__.'/auth.php';
$forms=[
'capnhathoso'=>['title'=>'Cập nhật hồ sơ','role'=>'KHACH_HANG','fields'=>[['hoten','Họ tên','text'],['sdt','Số điện thoại','text'],['ngaysinh','Ngày sinh','date'],['gioitinh','Giới tính (NAM / NU / KHAC)','text'],['diachi','Địa chỉ','text']]],
'huylich'=>['title'=>'Hủy lượt đặt (chưa thanh toán)','role'=>'KHACH_HANG','fields'=>[['madatlich','Mã lượt đặt','number']]],
'laphoadon'=>['title'=>'Lập hóa đơn workshop','role'=>'NHAN_VIEN','fields'=>[['madatlich','Mã lượt đặt','number']]],
'checkin'=>['title'=>'Check-in workshop','role'=>'NHAN_VIEN','fields'=>[['madatlich','Mã lượt đặt','number'],['songuoithucte','Số người thực tế','number']]],
'capnhatsanpham'=>['title'=>'Cập nhật trạng thái sản phẩm','role'=>'NHAN_VIEN','fields'=>[['maspk','Mã sản phẩm','number'],['trangthai','Trạng thái: TIEP_NHAN / CHO_NUNG / DANG_NUNG / CHO_TRANG_MEN / DANG_HOAN_THIEN / HOAN_THANH / DA_BAN_GIAO','text'],['ghichu','Ghi chú','text']]],
'kygui'=>['title'=>'Tạo yêu cầu ký gửi','role'=>'KHACH_HANG','fields'=>[['maspk','Mã sản phẩm của tôi','number'],['giadeXuat','Giá đề xuất (VND)','number']]],
'duyetkygui'=>['title'=>'Duyệt yêu cầu ký gửi','role'=>'NHAN_VIEN','fields'=>[['makygui','Mã ký gửi','number'],['giaban','Giá bán công khai','number'],['hoahong','Tỷ lệ hoa hồng (%)','number']]],
'xacnhankygui'=>['title'=>'Xác nhận giá ký gửi','role'=>'KHACH_HANG','fields'=>[['makygui','Mã ký gửi','number']]],
'muakygui'=>['title'=>'Tạo đơn mua sản phẩm ký gửi','role'=>'KHACH_HANG','fields'=>[['makygui','Mã ký gửi','number']]],
// Không cung cấp form tự xác nhận thanh toán cho khách.
'thanhtoan'=>['title'=>'Nhân viên ghi nhận tiền workshop đã THỰC NHẬN','role'=>'NHAN_VIEN','fields'=>[['mahd','Mã hóa đơn','number'],['mayeucau','Mã yêu cầu thu tiền duy nhất','text'],['sotien','Số tiền đã nhận (VND)','number'],['phuongthuc','TIEN_MAT / CHUYEN_KHOAN / VI_DIEN_TU / THE','text']]],
'thanhtoankygui'=>['title'=>'Nhân viên xác nhận tiền ký gửi đã THỰC NHẬN','role'=>'NHAN_VIEN','fields'=>[['mahd','Mã hóa đơn','number'],['mayeucau','Mã yêu cầu duy nhất','text'],['phuongthuc','TIEN_MAT / CHUYEN_KHOAN / VI_DIEN_TU / THE','text']]],
];
$key=$page??'';
if(!isset($forms[$key])){http_response_code(404);exit('Unknown form');}
$f=$forms[$key];require_role($f['role']);
?><!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($f['title'])?></title><link rel="stylesheet" href="style.css"><main><section class="panel"><p><a href="bangdieukhien.php">← Quay lại</a></p><h1><?=h($f['title'])?></h1><form method="post" action="actions.php"><input type="hidden" name="csrf" value="<?=h(token())?>"><input type="hidden" name="action" value="<?=h($key)?>"><?php foreach($f['fields'] as $field): ?><label><?=h($field[1])?><input name="<?=h($field[0])?>" type="<?=h($field[2])?>" required></label><?php endforeach; ?><button type="submit">Thực hiện</button></form><?php if(str_starts_with($key,'thanhtoan')): ?><p class="error">Chỉ bấm sau khi kiểm tra đã thu tiền thực tế. Đây KHÔNG phải cổng thanh toán.</p><?php endif;?></section></main></html>
