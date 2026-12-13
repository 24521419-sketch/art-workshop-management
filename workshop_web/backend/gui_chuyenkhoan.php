<?php
require_once __DIR__.'/auth.php';
$u=require_role('KHACH_HANG');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('POST only');}
verify_csrf();
$id=filter_var($_POST['mahd']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$ref=trim((string)($_POST['mathamchieu']??''));$note=trim((string)($_POST['noidung']??''));
if(!$id||mb_strlen($ref)<4||mb_strlen($ref)>100||mb_strlen($note)>255){http_response_code(422);exit('Thông tin giao dịch không hợp lệ');}
try{
 $pdo->beginTransaction();
 $s=$pdo->prepare('SELECT TrangThaiThanhToan,TrangThaiDonHang,HanThanhToan,(HanThanhToan>NOW()) AS ConHan FROM hoadon WHERE MaHD=? AND MaKH=? FOR UPDATE');
 $s->execute([$id,$u['MaKH']]);$h=$s->fetch();
 if(!$h||$h['TrangThaiThanhToan']!=='CHUA_THANH_TOAN'||$h['TrangThaiDonHang']==='DA_HUY'||!$h['HanThanhToan']||!(int)$h['ConHan']) throw new RuntimeException('Đơn đã hết hạn hoặc không hợp lệ.');
 $s=$pdo->prepare("INSERT INTO yeucau_chuyenkhoan(MaHD,MaKH,MaThamChieu,NoiDung) VALUES(?,?,?,?)");
 $s->execute([$id,$u['MaKH'],$ref,$note?:null]);$pdo->commit();
 header('Location: thanhtoan_online.php?mahd='.$id,true,303);exit;
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('gui_chuyenkhoan '.$e->getMessage());http_response_code(409);echo '<meta charset="utf-8">Không thể gửi yêu cầu (đã gửi trước đó, đã hết hạn hoặc dữ liệu không hợp lệ). <a href="thanhtoan_online.php?mahd='.(int)$id.'">Quay lại</a>';}
