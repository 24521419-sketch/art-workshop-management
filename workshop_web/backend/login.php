<?php
require __DIR__ . '/bootstrap.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    // Lấy thông tin tài khoản, bao gồm vai trò
    $stmt = $pdo->prepare("
        SELECT MaTK, MatKhau, VaiTro, TrangThai
        FROM taikhoan
        WHERE Email = ?
    ");

    $stmt->execute([$email]);
    $row = $stmt->fetch();

    if (
        !$row ||
        $row['TrangThai'] !== 'HOAT_DONG' ||
        !password_verify($password, $row['MatKhau'])
    ) {
        $error = 'Email hoặc mật khẩu không đúng.';
    } else {

        // Tạo phiên đăng nhập mới
        session_regenerate_id(true);

        unset(
            $_SESSION['MaTK'],
            $_SESSION['MaKH'],
            $_SESSION['MaNV'],
            $_SESSION['VaiTro']
        );

        $_SESSION['MaTK'] = (int)$row['MaTK'];
        $_SESSION['VaiTro'] = $row['VaiTro'];

        // Nếu là khách hàng
        if ($row['VaiTro'] === 'KHACH_HANG') {

            $q = $pdo->prepare("
                SELECT MaKH
                FROM khachhang
                WHERE MaTK = ?
            ");

            $q->execute([$_SESSION['MaTK']]);
            $maKH = $q->fetchColumn();

            if ($maKH !== false) {
                $_SESSION['MaKH'] = (int)$maKH;
            }
        }

        // Nếu là nhân viên hoặc Admin
        if (in_array(
            $row['VaiTro'],
            ['NHAN_VIEN', 'ADMIN'],
            true
        )) {

            $q = $pdo->prepare("
                SELECT MaNV
                FROM nhanvien
                WHERE MaTK = ?
                  AND TrangThaiLamViec = 'DANG_LAM'
            ");

            $q->execute([$_SESSION['MaTK']]);
            $maNV = $q->fetchColumn();

            if ($maNV !== false) {
                $_SESSION['MaNV'] = (int)$maNV;
            }
        }

        header('Location: bangdieukhien.php');
        exit;
    }
}
?>

<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Đăng nhập – Atelier Workshop</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav><a href="../index.php">← Trang chủ</a><a href="workshop.php">Đặt lịch</a><a href="cuahang.php">Cửa hàng sản phẩm</a></nav>
<main>
    <section class="panel">
        <h1>Đăng nhập</h1>

        <?php if ($error): ?>
            <p class="error"><?= h($error) ?></p>
        <?php endif; ?>

        <form method="post">
            <input type="hidden"
                   name="csrf"
                   value="<?= h(token()) ?>">

            <label>Email
                <input type="email"
                       name="email"
                       required>
            </label>

            <label>Mật khẩu
                <input type="password"
                       name="password"
                       required>
            </label>

            <button type="submit">Đăng nhập</button>
        </form>

        <p>
            <a href="dangky.php">
                Chưa có tài khoản? Đăng ký
            </a>
        </p>
    </section>
</main>
</body>
</html>
