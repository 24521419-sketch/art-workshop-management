-- file này chứa các Stored Function dùng chung cho Website & Kiểm tra trạng thái dữ liệu.
-- Import file này vào workshop_db SAU 01_schema.sql, 02_procedures.sql và 03_dataset.sql.

USE `workshop_db`;

DELIMITER $$

-- 1. Tính chính xác số chỗ còn lại của 1 lịch workshop (đồng bộ 100% logic giữ chỗ 15 phút với SP_DAT_WORKSHOP)
DROP FUNCTION IF EXISTS `fn_so_cho_con_lai`$$
CREATE FUNCTION `fn_so_cho_con_lai`(`p_MaLich` BIGINT UNSIGNED)
RETURNS INT
READS SQL DATA
BEGIN
    DECLARE v_SoCho INT DEFAULT NULL;
    DECLARE v_DaGiu INT DEFAULT 0;

    SELECT SoChoToiDa INTO v_SoCho
      FROM lich_workshop
     WHERE MaLich = p_MaLich
     LIMIT 1;

    IF v_SoCho IS NULL THEN
        RETURN 0;
    END IF;

    SELECT COALESCE(SUM(SoNguoi), 0) INTO v_DaGiu
      FROM dat_lich
     WHERE MaLich = p_MaLich
       AND (
           TrangThai IN ('DA_XAC_NHAN', 'HOAN_THANH')
           OR (TrangThai = 'CHO_THANH_TOAN' AND HanThanhToan IS NOT NULL AND HanThanhToan > NOW())
       );

    RETURN GREATEST(0, v_SoCho - v_DaGiu);
END$$

-- 2. Trả về trạng thái thực tế của sản phẩm ký gửi:
--    DANG_BAN (còn hàng / đã mở bán lại sau khi hết hạn giữ) | DANG_GIU (đang giữ 15 phút) | DA_BAN | khác
DROP FUNCTION IF EXISTS `fn_trang_thai_ky_gui`$$
CREATE FUNCTION `fn_trang_thai_ky_gui`(`p_MaKyGui` BIGINT UNSIGNED)
RETURNS VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
READS SQL DATA
BEGIN
    DECLARE v_TrangThai VARCHAR(30) DEFAULT NULL;
    DECLARE v_DangGiu INT DEFAULT 0;

    SELECT TrangThai INTO v_TrangThai
      FROM kygui
     WHERE MaKyGui = p_MaKyGui
     LIMIT 1;

    IF v_TrangThai IS NULL THEN
        RETURN 'KHONG_TON_TAI';
    END IF;

    IF v_TrangThai <> 'DANG_BAN' THEN
        RETURN v_TrangThai;
    END IF;

    SELECT COUNT(*) INTO v_DangGiu
      FROM giucho_kygui gc
      JOIN hoadon hd ON hd.MaHD = gc.MaHD
     WHERE gc.MaKyGui = p_MaKyGui
       AND hd.TrangThaiDonHang <> 'DA_HUY'
       AND (gc.HetHan > NOW() OR hd.TrangThaiThanhToan = 'DA_THANH_TOAN');

    IF v_DangGiu > 0 THEN
        RETURN 'DANG_GIU';
    END IF;

    RETURN 'DANG_BAN';
END$$

-- 3. Trả về trạng thái hiển thị thực tế của hóa đơn (phân biệt rõ DA_THANH_TOAN / DA_HUY / QUA_HAN / CHO_THANH_TOAN)
DROP FUNCTION IF EXISTS `fn_trang_thai_hoa_don`$$
CREATE FUNCTION `fn_trang_thai_hoa_don`(`p_MaHD` BIGINT UNSIGNED)
RETURNS VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
READS SQL DATA
BEGIN
    DECLARE v_TTThanhToan VARCHAR(30) DEFAULT NULL;
    DECLARE v_TTDonHang VARCHAR(30) DEFAULT NULL;
    DECLARE v_Han DATETIME DEFAULT NULL;
    DECLARE v_DLHuy INT DEFAULT 0;
    DECLARE v_DLQuaHan INT DEFAULT 0;

    SELECT TrangThaiThanhToan, TrangThaiDonHang, HanThanhToan
      INTO v_TTThanhToan, v_TTDonHang, v_Han
      FROM hoadon
     WHERE MaHD = p_MaHD
     LIMIT 1;

    IF v_TTThanhToan IS NULL THEN
        RETURN 'KHONG_TON_TAI';
    END IF;

    IF v_TTThanhToan = 'DA_THANH_TOAN' THEN
        RETURN 'DA_THANH_TOAN';
    END IF;

    IF v_TTThanhToan = 'DA_HOAN_TIEN' THEN
        RETURN 'DA_HOAN_TIEN';
    END IF;

    IF v_TTDonHang = 'DA_HUY' THEN
        RETURN 'DA_HUY';
    END IF;

    SELECT COUNT(*) INTO v_DLHuy
      FROM ct_hoadon ct
      JOIN dat_lich dl ON dl.MaDatLich = ct.MaDatLich
     WHERE ct.MaHD = p_MaHD AND dl.TrangThai = 'DA_HUY';

    IF v_DLHuy > 0 THEN
        RETURN 'DA_HUY';
    END IF;

    IF v_Han IS NOT NULL AND v_Han <= NOW() THEN
        RETURN 'QUA_HAN';
    END IF;

    SELECT COUNT(*) INTO v_DLQuaHan
      FROM ct_hoadon ct
      JOIN dat_lich dl ON dl.MaDatLich = ct.MaDatLich
     WHERE ct.MaHD = p_MaHD
       AND dl.TrangThai = 'CHO_THANH_TOAN'
       AND dl.HanThanhToan IS NOT NULL
       AND dl.HanThanhToan <= NOW();

    IF v_DLQuaHan > 0 THEN
        RETURN 'QUA_HAN';
    END IF;

    RETURN 'CHO_THANH_TOAN';
END$$

-- 4. Tính tổng số tiền thực đã thanh toán thành công (trừ hoàn tiền nếu có) cho 1 hóa đơn
DROP FUNCTION IF EXISTS `fn_tong_da_thanh_toan`$$
CREATE FUNCTION `fn_tong_da_thanh_toan`(`p_MaHD` BIGINT UNSIGNED)
RETURNS DECIMAL(15,0)
READS SQL DATA
BEGIN
    DECLARE v_Tong DECIMAL(15,0) DEFAULT 0;

    SELECT COALESCE(SUM(CASE WHEN LoaiGiaoDich = 'THANH_TOAN' THEN SoTien ELSE -SoTien END), 0)
      INTO v_Tong
      FROM lsthanhtoan
     WHERE MaHD = p_MaHD
       AND TrangThai = 'THANH_CONG';

    RETURN v_Tong;
END$$

DELIMITER ;
