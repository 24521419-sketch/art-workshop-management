
<?php
require_once __DIR__ . '/db.php';

$email = 'nv@gmail.com';
$matKhau = password_hash('12345678', PASSWORD_DEFAULT);

try {
    $pdo->beginTransaction();

    // Kiểm tra email đã tồn tại chưa
    $stmt = $pdo->prepare(
        "SELECT MaTK FROM taikhoan WHERE Email = ?"
    );
    $stmt->execute([$email]);

    if ($stmt->fetch()) {
        throw new Exception('Email nhân viên đã tồn tại.');
    }

    // Tạo tài khoản nhân viên
    $stmt = $pdo->prepare("
        INSERT INTO taikhoan
        (HoTen, Email, SDT, MatKhau, VaiTro, TrangThai)
        VALUES (?, ?, ?, ?, 'NHAN_VIEN', 'HOAT_DONG')
    ");

    $stmt->execute([
        'Nhan Vien Test',
        $email,
        '0901234567',
        $matKhau
    ]);

    $maTK = $pdo->lastInsertId();

    // Tạo hồ sơ nhân viên
    $stmt = $pdo->prepare("
        INSERT INTO nhanvien
        (MaTK, NgayVaoLam, TrangThaiLamViec)
        VALUES (?, CURDATE(), 'DANG_LAM')
    ");

    $stmt->execute([$maTK]);

    $maNV = $pdo->lastInsertId();

    $pdo->commit();

    echo "Tao nhan vien thanh cong!<pre>";
    echo "MaTK: " . htmlspecialchars((string)$maTK) . "\n";
    echo "MaNV: " . htmlspecialchars((string)$maNV) . "\n";
    echo "Email: " . htmlspecialchars($email);
    echo "</pre>";

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(400);
    echo "Loi: " . htmlspecialchars($e->getMessage());
}
