<?php
/**
 * FILE: db_error.php
 * MỤC ĐÍCH:
 * 1. Dịch lỗi SQL (Trigger SIGNAL 45000, trùng khóa, khóa ngoại, deadlock...)
 *    sang thông báo tiếng Việt rõ ràng, an toàn cho người dùng (không lộ SQL thô).
 * 2. Cung cấp hàm gọi các Stored Procedure trong workshop_triggers_procedures.sql
 *    an toàn với PDO (tự đóng cursor tránh lỗi PDO 2014).
 */

/**
 * Chuyển đổi PDOException / Exception sang thông báo thân thiện
 */
function friendly_sql_error(Throwable $e): string {
    if ($e instanceof PDOException) {
        $sqlState   = (string)($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int)($e->errorInfo[1] ?? 0);
        $driverMsg  = trim((string)($e->errorInfo[2] ?? ''));

        // Ghi log kỹ thuật cho lập trình viên (không hiển thị ra trình duyệt)
        error_log("[DB_ERROR] SQLSTATE={$sqlState} CODE={$driverCode} MSG={$driverMsg}");

        // 1. Lỗi nghiệp vụ chủ động từ Trigger / Stored Procedure (SIGNAL SQLSTATE '45000')
        if ($sqlState === '45000' || $driverCode === 1644) {
            return $driverMsg !== '' ? $driverMsg : 'Thao tác vi phạm ràng buộc nghiệp vụ.';
        }

        // 2. Lỗi trùng dữ liệu UNIQUE (1062)
        if ($driverCode === 1062) {
            if (stripos($driverMsg, 'uq_tk_email') !== false) {
                return 'Email này đã được đăng ký trong hệ thống.';
            }
            if (stripos($driverMsg, 'uq_dl_maxacnhan') !== false) {
                return 'Mã xác nhận đặt lịch bị trùng, vui lòng thử lại.';
            }
            if (stripos($driverMsg, 'uq_dmws_ten') !== false) {
                return 'Tên danh mục workshop đã tồn tại.';
            }
            if (stripos($driverMsg, 'uq_kg_sanpham') !== false) {
                return 'Sản phẩm này đã được đăng ký ký gửi trước đó.';
            }
            if (stripos($driverMsg, 'uq_tt_yeucau') !== false || stripos($driverMsg, 'uq_tt_giaodich') !== false) {
                return 'Giao dịch thanh toán này đã được ghi nhận trước đó.';
            }
            return 'Dữ liệu bị trùng lặp với bản ghi đã tồn tại trong hệ thống.';
        }

        // 3. Lỗi ràng buộc khóa ngoại (1451 / 1452)
        if ($driverCode === 1451) {
            return 'Không thể xóa hoặc thay đổi vì dữ liệu này đang được sử dụng ở mục khác.';
        }
        if ($driverCode === 1452) {
            return 'Dữ liệu liên kết không tồn tại hoặc không hợp lệ.';
        }

        // 4. Xung đột khóa đồng thời / Deadlock (1213 / 1205)
        if ($driverCode === 1213 || $driverCode === 1205) {
            return 'Hệ thống đang xử lý giao dịch khác cùng lúc, vui lòng thử lại sau vài giây.';
        }

        // 5. Chưa nạp Stored Procedure / Function (1305)
        if ($driverCode === 1305) {
            return 'Hệ thống chưa nạp file workshop_triggers_procedures.sql vào cơ sở dữ liệu.';
        }

        // 6. Sai giá trị ENUM hoặc kiểu dữ liệu (1265 / 1366)
        if ($driverCode === 1265 || $driverCode === 1366) {
            return 'Dữ liệu hoặc trạng thái gửi lên không đúng định dạng cho phép.';
        }

        return 'Đã xảy ra lỗi cơ sở dữ liệu, vui lòng thử lại sau.';
    }

    return $e->getMessage();
}

/**
 * Gọi Stored Procedure: sp_dat_lich_workshop
 * Trả về mảng: ['MaDatLich', 'MaXacNhan', 'TongTien', 'HanThanhToan']
 */
function call_sp_dat_lich(
    PDO $pdo,
    int $maKH,
    int $maLich,
    int $soNguoi,
    string $kenhDat = 'WEBSITE',
    ?int $maNVTao = null,
    ?string $ghiChu = null
): array {
    $stmt = $pdo->prepare("
        CALL sp_dat_lich_workshop(?, ?, ?, ?, ?, ?, @o_MaDatLich, @o_MaXacNhan, @o_TongTien, @o_HanThanhToan)
    ");
    $stmt->execute([$maKH, $maLich, $soNguoi, $kenhDat, $maNVTao, $ghiChu]);
    $stmt->closeCursor();

    $out = $pdo->query("
        SELECT @o_MaDatLich AS MaDatLich,
               @o_MaXacNhan AS MaXacNhan,
               @o_TongTien AS TongTien,
               @o_HanThanhToan AS HanThanhToan
    ")->fetch();

    return [
        'MaDatLich'    => (int)($out['MaDatLich'] ?? 0),
        'MaXacNhan'    => (string)($out['MaXacNhan'] ?? ''),
        'TongTien'     => (float)($out['TongTien'] ?? 0),
        'HanThanhToan' => $out['HanThanhToan'] ?? null,
    ];
}

/**
 * Gọi Stored Procedure: sp_thanh_toan_hoadon (dùng cho luồng hóa đơn & thanh toán)
 */
function call_sp_thanh_toan(
    PDO $pdo,
    int $maHD,
    float $soTien,
    string $phuongThuc,
    ?string $maYeuCau = null,
    ?string $noiDung = null
): void {
    $stmt = $pdo->prepare("CALL sp_thanh_toan_hoadon(?, ?, ?, ?, ?)");
    $stmt->execute([$maHD, $soTien, $phuongThuc, $maYeuCau, $noiDung]);
    $stmt->closeCursor();
}

/**
 * Gọi Stored Procedure: sp_cap_nhat_san_pham_khach (dùng cho luồng hoàn thiện sản phẩm)
 */
function call_sp_cap_nhat_san_pham(
    PDO $pdo,
    int $maSPK,
    int $maNV,
    string $trangThaiMoi,
    ?string $ghiChu = null
): void {
    $stmt = $pdo->prepare("CALL sp_cap_nhat_san_pham_khach(?, ?, ?, ?)");
    $stmt->execute([$maSPK, $maNV, $trangThaiMoi, $ghiChu]);
    $stmt->closeCursor();
}
