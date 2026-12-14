<?php
// Không được tự UPDATE trạng thái sản phẩm trong PHP. SP đảm bảo lock hàng và transaction.
require_once __DIR__.'/auth.php';$buyer=require_role('KHACH_HANG');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('POST only');}verify_csrf();
$maKyGui=filter_var($_POST['makygui']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$maKyGui){http_response_code(422);exit('Mã sản phẩm không hợp lệ');}
try {
  // Stored procedure tự START TRANSACTION + SELECT kygui FOR UPDATE + kiểm tra giữ hàng.
  $pdo->exec('SET @new_invoice = NULL');
  $st=$pdo->prepare('CALL SP_TAO_DON_MUA_KY_GUI(?,?,@new_invoice)');
  $st->execute([(int)$buyer['MaKH'],$maKyGui]);$st->closeCursor();
  $maHD=(int)$pdo->query('SELECT @new_invoice')->fetchColumn();
  if($maHD<1)throw new RuntimeException('Không nhận được mã hóa đơn.');
  // Chuyển sang trang thanh toán QR: chỉ đánh dấu đã thanh toán khi cổng đối soát xác nhận số tiền khớp.
  header('Location: thanhtoan_qr.php?mahd='.$maHD,true,303);exit;
} catch(Throwable $e) {
  error_log('mua_sanpham: '.$e->getMessage());
  http_response_code(409);
  $msg='Sản phẩm vừa được khách khác đặt giữ hoặc đã hết hàng. Vui lòng chọn sản phẩm khác.';
  echo '<!doctype html><html lang="vi"><meta charset="utf-8"><title>Không đặt mua được</title><link rel="stylesheet" href="kygui-ui.css"><main><section class="panel"><h1>Không thể đặt mua</h1><p>'.h($msg).'</p><a class="btn" href="cuahang.php">Trở lại cửa hàng</a></section></main></html>';
}
