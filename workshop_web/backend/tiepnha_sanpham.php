<?php
require_once __DIR__.'/auth.php';$u=require_role('NHAN_VIEN');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('POST only');}verify_csrf();
$mid=filter_var($_POST['madatlich']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$name=trim((string)($_POST['tensp']??''));$date=trim((string)($_POST['ngayhennhan']??''));
if(!$mid||$name===''||mb_strlen($name)>150){http_response_code(422);exit('Mã đặt lịch hoặc tên sản phẩm không hợp lệ');}
if($date!==''&&(!($dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date))||$dt->format('Y-m-d')!==$date)){http_response_code(422);exit('Ngày hẹn không hợp lệ');}
try {
 $pdo->beginTransaction();
 $s=$pdo->prepare("SELECT d.MaDatLich,d.TrangThai,l.NgayToChuc FROM dat_lich d JOIN lich_workshop l ON l.MaLich=d.MaLich WHERE d.MaDatLich=? FOR UPDATE");$s->execute([$mid]);$booking=$s->fetch();
 if(!$booking||!in_array($booking['TrangThai'],['DA_XAC_NHAN','HOAN_THANH'],true)||$booking['NgayToChuc']>date('Y-m-d')) throw new RuntimeException('Buổi workshop chưa diễn ra hoặc lượt đặt chưa hợp lệ.');
 $s=$pdo->prepare('INSERT INTO sanpham_khach(MaDatLich,TenSP,TrangThaiXuLy,NgayHenNhan) VALUES(?,?,?,?)');$s->execute([$mid,$name,'TIEP_NHAN',$date?:null]);$sp=(int)$pdo->lastInsertId();
 $s=$pdo->prepare("INSERT INTO lichsu_sanpham(MaSPK,MaNV,TrangThai,GhiChu) VALUES(?,?, 'TIEP_NHAN',?)");$s->execute([$sp,$u['MaNV'],'Nhân viên tiếp nhận thành phẩm']);$pdo->commit();header('Location: quanly_kygui.php?created='.$sp, true,303);exit;
} catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log($e->getMessage());http_response_code(400);echo 'Không thể tiếp nhận thành phẩm: '.h($e->getMessage()).' <a href="quanly_kygui.php">Quay lại</a>';}
