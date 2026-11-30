
<?php
require_once __DIR__ . '/db.php';

header('Content-Type: text/plain; charset=utf-8');

$action = $_GET['action'] ?? '';

if ($action === 'register') {
    try {
        // Tạo mật khẩu đã băm
        $matKhau = password_hash(
            'DemoPassword!123',
            PASSWORD_DEFAULT
        );

        // Email ngẫu nhiên để tránh trùng
        $email = 'demo' . bin2hex(random_bytes(4))
               . '@example.com';

        // Gọi Stored Procedure
        $stmt = $pdo->prepare(
            "CALL SP_DANG_KY_KHACH_HANG(
                ?, ?, ?, ?, ?, ?, ?, @maKH
            )"
        );

        $stmt->execute([
            'Khach hang demo',
            $email,
            '0900000000',
            $matKhau,
            null,
            null,
            null
        ]);

        $stmt->closeCursor();

        // Lấy mã khách hàng vừa tạo
        $result = $pdo->query(
            "SELECT @maKH"
        );

        $maKH = $result->fetchColumn();

        echo "Dang ky thanh cong!\n";
        echo "Ma khach hang: " . $maKH;

    } catch (PDOException $e) {
        http_response_code(400);
        error_log($e->getMessage());
        echo "Dang ky that bai. Kiem tra log PHP.";
    }

} else {
    echo "Vui long them ?action=register";
}
