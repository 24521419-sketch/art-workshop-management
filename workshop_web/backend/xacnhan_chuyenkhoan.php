<?php
require_once __DIR__.'/auth.php';$u=require_role('NHAN_VIEN');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('POST only');}verify_csrf();
$id=filter_var($_POST['mayc']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$action=(string)($_POST['quyetdinh']??'');
if(!$id||!in_array($action,['xacnhan','tuchoi'],true)){http_response_code(422);exit('Dữ liệu không hợp lệ');}
try{
 $s=$pdo->prepare("SELECT yc.MaYeuCau,yc.MaHD,yc.TrangThai,h.HanThanhToan,h.TrangThaiThanhToan,h.TrangThaiDonHang,(h.HanThanhToan>NOW()) AS ConHan,
 CASE WHEN EXISTS(SELECT 1 FROM ct_hoadon ct WHERE ct.MaHD=h.MaHD AND ct.MaKyGui IS NOT NULL) THEN 'KY_GUI' ELSE 'WORKSHOP' END AS Loai,
 h.SoTienPhaiTra FROM yeucau_chuyenkhoan yc JOIN hoadon h ON h.MaHD=yc.MaHD WHERE yc.MaYeuCau=?");
 $s->execute([$id]);$r=$s->fetch();
 if(!$r||$r['TrangThai']!=='CHO_DOI_SOAT')throw new RuntimeException('Yêu cầu không còn chờ đối soát.');
 if($action==='tuchoi'){
   $s=$pdo->prepare("UPDATE yeucau_chuyenkhoan SET TrangThai='TU_CHOI',MaNVXacNhan=?,NgayXuLy=NOW() WHERE MaYeuCau=? AND TrangThai='CHO_DOI_SOAT'");
   $s->execute([$u['MaNV'],$id]);
 }else{
   if(($_POST['dadoisoat']??'')!=='1')throw new RuntimeException('Bạn phải xác nhận đã đối soát giao dịch thực nhận.');
   if($r['TrangThaiThanhToan']!=='CHUA_THANH_TOAN'||$r['TrangThaiDonHang']==='DA_HUY'||!$r['HanThanhToan']||!(int)$r['ConHan']) throw new RuntimeException('Đã quá hạn hoặc đơn không còn hợp lệ. Không ghi nhận; xử lý hoàn tiền ngoại lệ nếu đã nhận tiền.');
   $key='BANK-YC-'.$id; // on dinh de chong duplicate neu retry
   $pdo->exec('SET @new_ma_tt=NULL');
   if($r['Loai']==='KY_GUI'){
     $st=$pdo->prepare("CALL SP_THANH_TOAN_KY_GUI(?,?,'CHUYEN_KHOAN',@new_ma_tt)");
     $st->execute([(int)$r['MaHD'],$key]);
   }else{
     $st=$pdo->prepare("CALL SP_GHI_NHAN_THANH_TOAN(?,?,?,'CHUYEN_KHOAN',@new_ma_tt)");
     $st->execute([(int)$r['MaHD'],$key,$r['SoTienPhaiTra']]);
   }
   $st->closeCursor();
   $st=$pdo->prepare("UPDATE yeucau_chuyenkhoan SET TrangThai='DA_XAC_NHAN',MaNVXacNhan=?,NgayXuLy=NOW() WHERE MaYeuCau=? AND TrangThai='CHO_DOI_SOAT'");
   $st->execute([$u['MaNV'],$id]);
 }
 header('Location: doisoat_chuyenkhoan.php?ok=1',true,303);exit;
}catch(Throwable $e){error_log('xacnhan_chuyenkhoan '.$e->getMessage());http_response_code(409);echo '<!doctype html><html lang="vi"><meta charset="utf-8"><p>Không thể xác nhận: '.h($e->getMessage()).'</p><a href="doisoat_chuyenkhoan.php">Quay lại</a></html>';}
