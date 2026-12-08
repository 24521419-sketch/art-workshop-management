-- =====================================================================
-- booking_web.sql  —  Bổ sung cho trang Đặt lịch (workshop_web/dat-lich.php)
-- Import SAU workshop_db.sql và stored_procedures.sql. CHẠY LẠI NHIỀU LẦN ĐƯỢC.
--
-- Gồm:
--   1. fn_so_cho_con_lai(MaLich)  : số chỗ còn trống của 1 buổi workshop
--   2. Dữ liệu mẫu: cửa hàng, danh mục, 6 workshop (chỉ thêm khi chưa có)
--   3. SP_SINH_LICH_WORKSHOP(n)   : tự sinh lịch n ngày tới (sức chứa mặc định 10)
--
-- Sức chứa nằm ở lich_workshop.SoChoToiDa; số chỗ đã giữ lấy từ dat_lich.SoNguoi
-- theo ĐÚNG quy tắc của SP_DAT_WORKSHOP: đã xác nhận / hoàn thành, hoặc đang
-- chờ thanh toán và còn trong hạn giữ chỗ (15 phút).
-- =====================================================================

SET NAMES utf8mb4;

DELIMITER $$

DROP FUNCTION IF EXISTS fn_so_cho_con_lai$$
CREATE FUNCTION fn_so_cho_con_lai(p_MaLich BIGINT UNSIGNED)
RETURNS INT
READS SQL DATA
BEGIN
    DECLARE v_Max INT DEFAULT NULL;
    DECLARE v_DaGiu INT DEFAULT 0;

    SELECT SoChoToiDa INTO v_Max FROM lich_workshop WHERE MaLich = p_MaLich;
    IF v_Max IS NULL THEN
        RETURN NULL;                       -- buổi không tồn tại
    END IF;

    SELECT COALESCE(SUM(SoNguoi), 0) INTO v_DaGiu
      FROM dat_lich
     WHERE MaLich = p_MaLich
       AND (TrangThai IN ('DA_XAC_NHAN','HOAN_THANH')
            OR (TrangThai = 'CHO_THANH_TOAN' AND HanThanhToan > NOW()));

    RETURN GREATEST(v_Max - v_DaGiu, 0);
END$$

DROP PROCEDURE IF EXISTS SP_SINH_LICH_WORKSHOP$$
CREATE PROCEDURE SP_SINH_LICH_WORKSHOP(IN p_SoNgay INT, IN p_SucChua INT)
BEGIN
    DECLARE v_Ngay INT DEFAULT 0;
    DECLARE v_Ca INT;
    DECLARE v_GioBD TIME;

    IF p_SoNgay IS NULL OR p_SoNgay < 1 OR p_SoNgay > 90
       OR p_SucChua IS NULL OR p_SucChua < 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tham so sinh lich khong hop le';
    END IF;

    WHILE v_Ngay < p_SoNgay DO
        SET v_Ca = 0;
        WHILE v_Ca < 3 DO
            SET v_GioBD = ELT(v_Ca + 1, '09:00:00', '14:00:00', '18:30:00');
            -- Mỗi workshop đang mở × mỗi ca; bỏ qua buổi đã tồn tại hoặc kết thúc sau giờ đóng cửa
            INSERT INTO lich_workshop (MaWS, NgayToChuc, GioBatDau, GioKetThuc, SoChoToiDa, GiaThamGia, TrangThai)
            SELECT w.MaWS, DATE_ADD(CURDATE(), INTERVAL v_Ngay DAY), v_GioBD,
                   ADDTIME(v_GioBD, SEC_TO_TIME(w.ThoiLuong * 60)), p_SucChua,
                   w.GiaThamKhao, 'MO_DANG_KY'
              FROM workshop w
             WHERE w.TrangThai = 'DANG_MO'
               AND ADDTIME(v_GioBD, SEC_TO_TIME(w.ThoiLuong * 60)) <= '21:00:00'
               AND NOT EXISTS (SELECT 1 FROM lich_workshop l
                                WHERE l.MaWS = w.MaWS
                                  AND l.NgayToChuc = DATE_ADD(CURDATE(), INTERVAL v_Ngay DAY)
                                  AND l.GioBatDau = v_GioBD);
            SET v_Ca = v_Ca + 1;
        END WHILE;
        SET v_Ngay = v_Ngay + 1;
    END WHILE;
END$$

DELIMITER ;

-- ---------------------------------------------------------------------
-- Dữ liệu mẫu (chỉ thêm nếu chưa có)
-- ---------------------------------------------------------------------
INSERT INTO cuahang (TenCH, DiaChi, SDT, Email, GioMoCua, GioDongCua, GioiThieu)
SELECT 'Atelier Workshop', 'Thành phố Hồ Chí Minh', '0900000000', NULL, '09:00:00', '21:00:00', NULL
 WHERE NOT EXISTS (SELECT 1 FROM cuahang);

INSERT IGNORE INTO danhmuc_workshop (TenDM, MoTa) VALUES
 ('Làm bánh', 'Nhào bột, nướng và trang trí bánh ngọt.'),
 ('Thêu',     'Học các mũi thêu cơ bản, hoàn thiện một tác phẩm nhỏ.');

INSERT INTO workshop (MaDM, TenWS, MoTa, GiaThamKhao, ThoiLuong, TrangThai)
SELECT d.MaDM, x.TenWS, x.MoTa, x.Gia, x.ThoiLuong, 'DANG_MO'
  FROM (
        SELECT 'Làm gốm' AS TenDM, 'Làm gốm' AS TenWS, 'Nặn, tạo hình và trang trí gốm của riêng bạn.' AS MoTa, 350000 AS Gia, 120 AS ThoiLuong
        UNION ALL SELECT 'Cắm hoa',  'Cắm hoa',  'Phối màu và cắm một bó hoa tươi mang về nhà.', 300000,  90
        UNION ALL SELECT 'Làm nến',  'Làm nến',  'Tự pha mùi hương và đổ nến thơm thủ công.',    280000,  90
        UNION ALL SELECT 'Vẽ tranh', 'Hội họa',  'Vẽ tranh sáng tạo cùng người hướng dẫn.',       320000, 120
        UNION ALL SELECT 'Làm bánh', 'Làm bánh', 'Nhào bột, nướng và trang trí bánh ngọt.',      380000, 150
        UNION ALL SELECT 'Thêu',     'Thêu',     'Học các mũi thêu cơ bản, hoàn thiện một tác phẩm nhỏ.', 260000, 120
       ) x
  JOIN danhmuc_workshop d ON d.TenDM = x.TenDM
 WHERE NOT EXISTS (SELECT 1 FROM workshop w WHERE w.TenWS = x.TenWS);

-- Sinh lịch 14 ngày tới, mỗi buổi tối đa 10 người. Chạy lại để gia hạn lịch.
CALL SP_SINH_LICH_WORKSHOP(14, 10);

-----------------------------------Chặn đặt lịch quá giờ------------
DELIMITER $$

DROP TRIGGER IF EXISTS `TRG_CHAN_DAT_LICH_QUA_GIO`$$

CREATE TRIGGER `TRG_CHAN_DAT_LICH_QUA_GIO`
BEFORE INSERT ON `dat_lich`
FOR EACH ROW
BEGIN
    DECLARE v_ThoiGianBatDau DATETIME;

    -- Lấy ngày tổ chức và giờ bắt đầu của ca được đặt
    SELECT TIMESTAMP(NgayToChuc, GioBatDau)
    INTO v_ThoiGianBatDau
    FROM lich_workshop
    WHERE MaLich = NEW.MaLich;

    -- Chặn nếu lịch không tồn tại hoặc đã qua giờ bắt đầu
    IF v_ThoiGianBatDau IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Lich workshop khong ton tai';
    ELSEIF v_ThoiGianBatDau <= NOW() THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Khong the dat lich cho ca da bat dau hoac da qua gio';
    END IF;
END$$

DELIMITER ;