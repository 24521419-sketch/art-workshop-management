<?php
require_once __DIR__.'/auth.php';$u=require_role('NHAN_VIEN');if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('POST only');}verify_csrf();
$id=filter_var($_POST['makygui']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$reason=trim((string)($_POST['lydo']??''));if(!$id||$reason===''||mb_strlen($reason)>600){http_response_code(422);exit('Thông tin không hợp lệ');}
try {
 $pdo->beginTransaction();$s=$pdo->prepare('SELECT TrangThai FROM kygui WHERE MaKyGui=? FOR UPDATE');$s->execute([$id]);$status=$s->fetchColumn();
 if($status!=='CHO_DUYET')throw new RuntimeException('Yêu cầu không còn chờ duyệt.');
 $s=$pdo->prepare("UPDATE kygui SET TrangThai='TU_CHOI',MaNV=?,GhiChu=? WHERE MaKyGui=? AND TrangThai='CHO_DUYET'");$s->execute([$u['MaNV'],$reason,$id]);$pdo->commit();header('Location: quanly_kygui.php?rejected='.$id,true,303);exit;
} catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log($e->getMessage());http_response_code(409);echo 'Không thể từ chối: '.h($e->getMessage());}
