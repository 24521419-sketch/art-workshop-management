<?php
require_once __DIR__.'/auth.php';$viewer=require_role('KHACH_HANG');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('POST only');}verify_csrf();
$id=filter_var($_POST['maspk']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$date=(string)($_POST['ngaynhan']??'');
$dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
if(!$id||!$dt||$dt->format('Y-m-d')!==$date||$date<date('Y-m-d')){http_response_code(422);exit('Ngày nhận không hợp lệ');}
try{
 $pdo->beginTransaction();
 $s=$pdo->prepare("SELECT s.MaSPK,s.TrangThaiXuLy FROM sanpham_khach s JOIN dat_lich d ON d.MaDatLich=s.MaDatLich WHERE s.MaSPK=? AND d.MaKH=? FOR UPDATE");$s->execute([$id,(int)$viewer['MaKH']]);$r=$s->fetch();
 if(!$r || $r['TrangThaiXuLy']!=='HOAN_THANH')throw new RuntimeException('Chỉ chọn ngày khi thành phẩm đã sẵn sàng nhận.');
 $s=$pdo->prepare('UPDATE sanpham_khach SET NgayHenNhan=? WHERE MaSPK=?');$s->execute([$date,$id]);
 $pdo->commit();$_SESSION['flash_success']='Đã ghi nhận ngày dự kiến đến nhận. Cửa hàng sẽ thấy ngày này.';
 header('Location: thanhpham_cuatoi.php',true,303);exit;
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('pickup: '.$e->getMessage());$_SESSION['flash_error']='Không chọn được ngày nhận. Chỉ áp dụng cho thành phẩm sẵn sàng nhận.';header('Location: thanhpham_cuatoi.php',true,303);exit;}
