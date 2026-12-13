<?php
require __DIR__ . '/bootstrap.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['confirm'] ?? '');
    $birth = trim((string)($_POST['birth'] ?? ''));
    $gender = trim((string)($_POST['gender'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    if ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email)>150) {
        $error = 'Vui lòng nhập họ tên và email hợp lệ.';
    } elseif (strlen($pass) < 8 || $pass !== $pass2) {
        $error = 'Mật khẩu phải có từ 8 ký tự và 2 lần nhập giống nhau.';
    } elseif (strlen($phone) > 15 || strlen($address)>255 || !in_array($gender,['','NAM','NU','KHAC'],true)) {
        $error = 'Số điện thoại, địa chỉ hoặc giới tính không hợp lệ.';
    } elseif ($birth !== '' && (!DateTimeImmutable::createFromFormat('!Y-m-d', $birth) || DateTimeImmutable::createFromFormat('!Y-m-d', $birth)->format('Y-m-d') !== $birth || $birth > date('Y-m-d'))) {
        $error = 'Ngày sinh không hợp lệ.';
    } else {
        try {
            $stmt = $pdo->prepare('CALL SP_DANG_KY_KHACH_HANG(?,?,?,?,?,?,?,@new_ma_kh)');
            $stmt->execute([$name,$email,$phone?:null,password_hash($pass,PASSWORD_DEFAULT),$birth?:null,$gender?:null,$address?:null]);
            $stmt->closeCursor();
            $newId = (int)$pdo->query('SELECT @new_ma_kh')->fetchColumn();
            if ($newId <= 0) throw new RuntimeException('MaKH khong duoc tra ve');
            session_regenerate_id(true);
            $check = $pdo->prepare('SELECT MaTK FROM khachhang WHERE MaKH = ?');
            $check->execute([$newId]);
            $newTK = (int)$check->fetchColumn();
            if ($newTK <= 0) throw new RuntimeException('MaTK khong duoc tim thay');
            $_SESSION['MaTK'] = $newTK;
            $_SESSION['MaKH'] = $newId;
            $_SESSION['VaiTro'] = 'KHACH_HANG';
            unset($_SESSION['MaNV']);
            $_SESSION['HoTen'] = $name;
            header('Location: workshop.php?welcome=1'); exit;
        } catch (PDOException $e) {
            error_log('Register SQL error: ' . $e->getMessage());
            $error = $e->getCode() === '23000' ? 'Email này đã được sử dụng.' : 'Không đăng ký được. Vui lòng kiểm tra dữ liệu và thử lại.';
        } catch (Throwable $e) {
            error_log('Register error: ' . $e->getMessage());
            $error = 'Không đăng ký được. Vui lòng thử lại.';
        }
    }
}
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Đăng ký khách hàng</title><link rel="stylesheet" href="style.css"></head><body>
<nav><a href="../index.php">← Trang chủ</a><a href="workshop.php">Đặt lịch</a><a href="cuahang.php">Cửa hàng</a><a href="login.php">Đăng nhập</a></nav>
<main><section class="panel"><h1>Đăng ký khách hàng</h1><p>Đăng ký sẽ gọi <code>SP_DANG_KY_KHACH_HANG</code> trong MariaDB.</p>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<form action="dangky.php" method="post"><input type="hidden" name="csrf" value="<?= h(token()) ?>">
<label>Họ tên *<input name="name" maxlength="100" required value="<?= h($_POST['name'] ?? '') ?>"></label>
<label>Email *<input type="email" name="email" maxlength="150" required value="<?= h($_POST['email'] ?? '') ?>"></label>
<label>Số điện thoại<input name="phone" maxlength="15" value="<?= h($_POST['phone'] ?? '') ?>"></label>
<label>Mật khẩu *<input type="password" name="password" minlength="8" required></label>
<label>Nhập lại mật khẩu *<input type="password" name="confirm" minlength="8" required></label>
<label>Ngày sinh<input type="date" name="birth" max="<?= date('Y-m-d') ?>" value="<?= h($_POST['birth'] ?? '') ?>"></label>
<label>Giới tính<select name="gender"><option value="">Không chọn</option><?php foreach(['NAM'=>'Nam','NU'=>'Nữ','KHAC'=>'Khác'] as $key=>$label): ?><option value="<?= h($key) ?>" <?= ($_POST['gender'] ?? '')===$key?'selected':'' ?>><?= h($label) ?></option><?php endforeach; ?></select></label>
<label>Địa chỉ<input name="address" maxlength="255" value="<?= h($_POST['address'] ?? '') ?>"></label>
<button type="submit">Đăng ký (POST)</button></form>
</section></main></body></html>
