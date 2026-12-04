-- ============================================================================
-- FILE: workshop_triggers_procedures.sql
-- MỤC ĐÍCH: Bổ sung Function, Trigger ràng buộc toàn vẹn & Stored Procedure
--           cho CSDL workshop_db (MySQL / MariaDB - XAMPP)
-- CÁCH DÙNG: Import file này vào database workshop_db SAU khi đã import workshop_db.sql
-- ============================================================================

SET NAMES utf8mb4;
DELIMITER $$

-- ============================================================================
-- PHẦN 1: FUNCTION TÍNH SỐ CHỖ CÒN TRỐNG (index.php và Procedure cùng gọi)
-- ============================================================================
DROP FUNCTION IF EXISTS fn_so_cho_con_lai$$
CREATE FUNCTION fn_so_cho_con_lai(p_MaLich BIGINT UNSIGNED)
RETURNS INT
READS SQL DATA
BEGIN
    DECLARE v_toida INT DEFAULT NULL;
    DECLARE v_dadat INT DEFAULT 0;

    SELECT SoChoToiDa INTO v_toida
      FROM lich_workshop
     WHERE MaLich = p_MaLich
     LIMIT 1;

    IF v_toida IS NULL THEN
        RETURN 0;
    END IF;

    SELECT COALESCE(SUM(SoNguoi), 0) INTO v_dadat
      FROM dat_lich
     WHERE MaLich = p_MaLich
       AND (
           TrangThai IN ('DA_XAC_NHAN', 'HOAN_THANH')
           OR (TrangThai = 'CHO_THANH_TOAN' AND (HanThanhToan IS NULL OR HanThanhToan > NOW()))
       );

    RETURN GREATEST(v_toida - v_dadat, 0);
END$$

-- ============================================================================
-- PHẦN 2: TRIGGER RÀNG BUỘC TOÀN VẸN & ĐỒNG BỘ TRẠNG THÁI
-- ============================================================================

-- 2.1. Ràng buộc 2.4.2: KHACHHANG chỉ gắn TAIKHOAN vai trò KHACH_HANG
DROP TRIGGER IF EXISTS trg_khachhang_bi$$
CREATE TRIGGER trg_khachhang_bi
BEFORE INSERT ON khachhang
FOR EACH ROW
BEGIN
    DECLARE v_vaitro VARCHAR(20) DEFAULT NULL;
    SELECT VaiTro INTO v_vaitro FROM taikhoan WHERE MaTK = NEW.MaTK LIMIT 1;
    IF v_vaitro IS NULL OR v_vaitro <> 'KHACH_HANG' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Hồ sơ khách hàng phải liên kết với tài khoản vai trò KHACH_HANG.';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_khachhang_bu$$
CREATE TRIGGER trg_khachhang_bu
BEFORE UPDATE ON khachhang
FOR EACH ROW
BEGIN
    DECLARE v_vaitro VARCHAR(20) DEFAULT NULL;
    IF NEW.MaTK <> OLD.MaTK THEN
        SELECT VaiTro INTO v_vaitro FROM taikhoan WHERE MaTK = NEW.MaTK LIMIT 1;
        IF v_vaitro IS NULL OR v_vaitro <> 'KHACH_HANG' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Hồ sơ khách hàng phải liên kết với tài khoản vai trò KHACH_HANG.';
        END IF;
    END IF;
END$$

-- 2.2. Ràng buộc 2.4.3: NHANVIEN chỉ gắn TAIKHOAN vai trò NHAN_VIEN hoặc ADMIN
DROP TRIGGER IF EXISTS trg_nhanvien_bi$$
CREATE TRIGGER trg_nhanvien_bi
BEFORE INSERT ON nhanvien
FOR EACH ROW
BEGIN
    DECLARE v_vaitro VARCHAR(20) DEFAULT NULL;
    SELECT VaiTro INTO v_vaitro FROM taikhoan WHERE MaTK = NEW.MaTK LIMIT 1;
    IF v_vaitro IS NULL OR v_vaitro NOT IN ('NHAN_VIEN', 'ADMIN') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Hồ sơ nhân viên phải liên kết tài khoản NHAN_VIEN hoặc ADMIN.';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_nhanvien_bu$$
CREATE TRIGGER trg_nhanvien_bu
BEFORE UPDATE ON nhanvien
FOR EACH ROW
BEGIN
    DECLARE v_vaitro VARCHAR(20) DEFAULT NULL;
    IF NEW.MaTK <> OLD.MaTK THEN
        SELECT VaiTro INTO v_vaitro FROM taikhoan WHERE MaTK = NEW.MaTK LIMIT 1;
        IF v_vaitro IS NULL OR v_vaitro NOT IN ('NHAN_VIEN', 'ADMIN') THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Hồ sơ nhân viên phải liên kết tài khoản NHAN_VIEN hoặc ADMIN.';
        END IF;
    END IF;
END$$

-- 2.3. Ràng buộc 2.4.4 & LICH_WORKSHOP: giờ, chỗ, giá hợp lệ và workshop đang mở
DROP TRIGGER IF EXISTS trg_lich_workshop_bi$$
CREATE TRIGGER trg_lich_workshop_bi
BEFORE INSERT ON lich_workshop
FOR EACH ROW
BEGIN
    DECLARE v_ws_tt VARCHAR(20) DEFAULT NULL;

    IF NEW.GioKetThuc <= NEW.GioBatDau THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Giờ kết thúc của lịch workshop phải sau giờ bắt đầu.';
    END IF;

    IF NEW.SoChoToiDa <= 0 OR NEW.GiaThamGia < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Số chỗ tối đa phải lớn hơn 0 và giá tham gia không được âm.';
    END IF;

    SELECT TrangThai INTO v_ws_tt FROM workshop WHERE MaWS = NEW.MaWS LIMIT 1;
    IF v_ws_tt IS NULL OR v_ws_tt <> 'DANG_MO' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Không thể tạo lịch cho workshop đang tạm ngưng.';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_lich_workshop_bu$$
CREATE TRIGGER trg_lich_workshop_bu
BEFORE UPDATE ON lich_workshop
FOR EACH ROW
BEGIN
    DECLARE v_dadat INT DEFAULT 0;

    IF NEW.GioKetThuc <= NEW.GioBatDau THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Giờ kết thúc của lịch workshop phải sau giờ bắt đầu.';
    END IF;

    IF NEW.SoChoToiDa <= 0 OR NEW.GiaThamGia < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Số chỗ tối đa phải lớn hơn 0 và giá tham gia không được âm.';
    END IF;

    IF NEW.SoChoToiDa < OLD.SoChoToiDa THEN
        SELECT COALESCE(SUM(SoNguoi), 0) INTO v_dadat
          FROM dat_lich
         WHERE MaLich = NEW.MaLich
           AND (
               TrangThai IN ('DA_XAC_NHAN', 'HOAN_THANH')
               OR (TrangThai = 'CHO_THANH_TOAN' AND (HanThanhToan IS NULL OR HanThanhToan > NOW()))
           );
        IF NEW.SoChoToiDa < v_dadat THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Không thể giảm số chỗ tối đa thấp hơn số người đã đặt.';
        END IF;
    END IF;
END$$

-- 2.4. Ràng buộc 2.4.5 & 2.4.6: Kiểm tra điều kiện & sức chứa khi đặt lịch
DROP TRIGGER IF EXISTS trg_dat_lich_bi$$
CREATE TRIGGER trg_dat_lich_bi
BEFORE INSERT ON dat_lich
FOR EACH ROW
BEGIN
    DECLARE v_ngay DATE DEFAULT NULL;
    DECLARE v_toida INT DEFAULT 0;
    DECLARE v_tt_lich VARCHAR(20) DEFAULT NULL;
    DECLARE v_dadat INT DEFAULT 0;

    IF NEW.SoNguoi <= 0 OR NEW.DonGia < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Số người tham gia phải lớn hơn 0 và đơn giá không được âm.';
    END IF;

    SELECT NgayToChuc, SoChoToiDa, TrangThai
      INTO v_ngay, v_toida, v_tt_lich
      FROM lich_workshop
     WHERE MaLich = NEW.MaLich
     LIMIT 1;

    IF v_tt_lich IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Lịch workshop không tồn tại.';
    END IF;

    IF v_tt_lich <> 'MO_DANG_KY' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Lịch workshop này đã đóng đăng ký, hủy hoặc hoàn thành.';
    END IF;

    IF DATE(COALESCE(NEW.NgayDat, NOW())) > v_ngay THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ngày đặt lịch phải trước hoặc bằng ngày tổ chức workshop.';
    END IF;

    IF NEW.TrangThai <> 'DA_HUY' THEN
        SELECT COALESCE(SUM(SoNguoi), 0) INTO v_dadat
          FROM dat_lich
         WHERE MaLich = NEW.MaLich
           AND (
               TrangThai IN ('DA_XAC_NHAN', 'HOAN_THANH')
               OR (TrangThai = 'CHO_THANH_TOAN' AND (HanThanhToan IS NULL OR HanThanhToan > NOW()))
           );

        IF v_dadat + NEW.SoNguoi > v_toida THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Tổng số người đặt vượt quá số chỗ tối đa của lịch workshop.';
        END IF;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dat_lich_bu$$
CREATE TRIGGER trg_dat_lich_bu
BEFORE UPDATE ON dat_lich
FOR EACH ROW
BEGIN
    DECLARE v_ngay DATE DEFAULT NULL;
    DECLARE v_toida INT DEFAULT 0;
    DECLARE v_tt_lich VARCHAR(20) DEFAULT NULL;
    DECLARE v_dadat_khac INT DEFAULT 0;

    IF NEW.SoNguoi <= 0 OR NEW.DonGia < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Số người tham gia phải lớn hơn 0 và đơn giá không được âm.';
    END IF;

    -- Cho phép hủy đơn bất kỳ lúc nào
    IF NEW.TrangThai <> 'DA_HUY' THEN
        SELECT NgayToChuc, SoChoToiDa, TrangThai
          INTO v_ngay, v_toida, v_tt_lich
          FROM lich_workshop
         WHERE MaLich = NEW.MaLich
         LIMIT 1;

        IF v_tt_lich IS NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Lịch workshop không tồn tại.';
        END IF;

        IF NEW.MaLich <> OLD.MaLich OR OLD.TrangThai = 'DA_HUY' THEN
            IF v_tt_lich <> 'MO_DANG_KY' THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Không thể chuyển sang lịch đã đóng đăng ký, hủy hoặc hoàn thành.';
            END IF;
            IF DATE(NEW.NgayDat) > v_ngay THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Ngày đặt lịch phải trước hoặc bằng ngày tổ chức workshop.';
            END IF;
        END IF;

        IF NEW.MaLich <> OLD.MaLich
           OR NEW.SoNguoi <> OLD.SoNguoi
           OR OLD.TrangThai = 'DA_HUY'
           OR (OLD.TrangThai = 'CHO_THANH_TOAN' AND NEW.TrangThai IN ('DA_XAC_NHAN', 'HOAN_THANH')) THEN

            SELECT COALESCE(SUM(SoNguoi), 0) INTO v_dadat_khac
              FROM dat_lich
             WHERE MaLich = NEW.MaLich
               AND MaDatLich <> OLD.MaDatLich
               AND (
                   TrangThai IN ('DA_XAC_NHAN', 'HOAN_THANH')
                   OR (TrangThai = 'CHO_THANH_TOAN' AND (HanThanhToan IS NULL OR HanThanhToan > NOW()))
               );

            IF v_dadat_khac + NEW.SoNguoi > v_toida THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Tổng số người đặt vượt quá số chỗ tối đa của lịch workshop.';
            END IF;
        END IF;
    END IF;
END$$

-- 2.5. Ràng buộc 2.4.12 & 2.4.13: Chi tiết hóa đơn (XOR) & tự cập nhật TongTien hoadon
DROP TRIGGER IF EXISTS trg_ct_hoadon_bi$$
CREATE TRIGGER trg_ct_hoadon_bi
BEFORE INSERT ON ct_hoadon
FOR EACH ROW
BEGIN
    IF (NEW.MaDatLich IS NULL AND NEW.MaKyGui IS NULL)
       OR (NEW.MaDatLich IS NOT NULL AND NEW.MaKyGui IS NOT NULL) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Mỗi chi tiết hóa đơn chỉ gắn 1 đơn đặt lịch hoặc 1 sản phẩm ký gửi.';
    END IF;

    IF NEW.SoLuong <= 0 OR NEW.DonGia < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Số lượng phải lớn hơn 0 và đơn giá không được âm.';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_ct_hoadon_bu$$
CREATE TRIGGER trg_ct_hoadon_bu
BEFORE UPDATE ON ct_hoadon
FOR EACH ROW
BEGIN
    IF (NEW.MaDatLich IS NULL AND NEW.MaKyGui IS NULL)
       OR (NEW.MaDatLich IS NOT NULL AND NEW.MaKyGui IS NOT NULL) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Mỗi chi tiết hóa đơn chỉ gắn 1 đơn đặt lịch hoặc 1 sản phẩm ký gửi.';
    END IF;

    IF NEW.SoLuong <= 0 OR NEW.DonGia < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Số lượng phải lớn hơn 0 và đơn giá không được âm.';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_ct_hoadon_ai$$
CREATE TRIGGER trg_ct_hoadon_ai
AFTER INSERT ON ct_hoadon
FOR EACH ROW
BEGIN
    UPDATE hoadon
       SET TongTien = COALESCE((SELECT SUM(ThanhTien) FROM ct_hoadon WHERE MaHD = NEW.MaHD), 0)
     WHERE MaHD = NEW.MaHD;
END$$

DROP TRIGGER IF EXISTS trg_ct_hoadon_au$$
CREATE TRIGGER trg_ct_hoadon_au
AFTER UPDATE ON ct_hoadon
FOR EACH ROW
BEGIN
    UPDATE hoadon
       SET TongTien = COALESCE((SELECT SUM(ThanhTien) FROM ct_hoadon WHERE MaHD = NEW.MaHD), 0)
     WHERE MaHD = NEW.MaHD;

    IF OLD.MaHD <> NEW.MaHD THEN
        UPDATE hoadon
           SET TongTien = COALESCE((SELECT SUM(ThanhTien) FROM ct_hoadon WHERE MaHD = OLD.MaHD), 0)
         WHERE MaHD = OLD.MaHD;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_ct_hoadon_ad$$
CREATE TRIGGER trg_ct_hoadon_ad
AFTER DELETE ON ct_hoadon
FOR EACH ROW
BEGIN
    UPDATE hoadon
       SET TongTien = COALESCE((SELECT SUM(ThanhTien) FROM ct_hoadon WHERE MaHD = OLD.MaHD), 0)
     WHERE MaHD = OLD.MaHD;
END$$

-- 2.6. Ràng buộc 2.4.14: Kiểm tra giao dịch thanh toán & tự cập nhật trạng thái hóa đơn
DROP TRIGGER IF EXISTS trg_lsthanhtoan_bi$$
CREATE TRIGGER trg_lsthanhtoan_bi
BEFORE INSERT ON lsthanhtoan
FOR EACH ROW
BEGIN
    DECLARE v_phai_tra DECIMAL(15,0) DEFAULT 0;
    DECLARE v_da_tt DECIMAL(15,0) DEFAULT 0;

    IF NEW.SoTien <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Số tiền giao dịch phải lớn hơn 0.';
    END IF;

    IF NEW.LoaiGiaoDich = 'THANH_TOAN' AND NEW.TrangThai = 'THANH_CONG' THEN
        SELECT SoTienPhaiTra INTO v_phai_tra FROM hoadon WHERE MaHD = NEW.MaHD LIMIT 1;
        SELECT COALESCE(SUM(SoTien), 0) INTO v_da_tt
          FROM lsthanhtoan
         WHERE MaHD = NEW.MaHD
           AND LoaiGiaoDich = 'THANH_TOAN'
           AND TrangThai = 'THANH_CONG';

        IF v_da_tt + NEW.SoTien > v_phai_tra THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Tổng tiền thanh toán vượt quá số tiền phải trả của hóa đơn.';
        END IF;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_lsthanhtoan_bu$$
CREATE TRIGGER trg_lsthanhtoan_bu
BEFORE UPDATE ON lsthanhtoan
FOR EACH ROW
BEGIN
    DECLARE v_phai_tra DECIMAL(15,0) DEFAULT 0;
    DECLARE v_da_tt DECIMAL(15,0) DEFAULT 0;

    IF NEW.SoTien <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Số tiền giao dịch phải lớn hơn 0.';
    END IF;

    IF NEW.LoaiGiaoDich = 'THANH_TOAN' AND NEW.TrangThai = 'THANH_CONG' THEN
        SELECT SoTienPhaiTra INTO v_phai_tra FROM hoadon WHERE MaHD = NEW.MaHD LIMIT 1;
        SELECT COALESCE(SUM(SoTien), 0) INTO v_da_tt
          FROM lsthanhtoan
         WHERE MaHD = NEW.MaHD
           AND MaTT <> OLD.MaTT
           AND LoaiGiaoDich = 'THANH_TOAN'
           AND TrangThai = 'THANH_CONG';

        IF v_da_tt + NEW.SoTien > v_phai_tra THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Tổng tiền thanh toán vượt quá số tiền phải trả của hóa đơn.';
        END IF;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_lsthanhtoan_ai$$
CREATE TRIGGER trg_lsthanhtoan_ai
AFTER INSERT ON lsthanhtoan
FOR EACH ROW
BEGIN
    DECLARE v_phai_tra DECIMAL(15,0) DEFAULT 0;
    DECLARE v_da_tt DECIMAL(15,0) DEFAULT 0;
    DECLARE v_tt_don VARCHAR(30) DEFAULT NULL;

    IF NEW.LoaiGiaoDich = 'THANH_TOAN' AND NEW.TrangThai = 'THANH_CONG' THEN
        SELECT SoTienPhaiTra, TrangThaiDonHang
          INTO v_phai_tra, v_tt_don
          FROM hoadon
         WHERE MaHD = NEW.MaHD
         LIMIT 1;

        SELECT COALESCE(SUM(SoTien), 0) INTO v_da_tt
          FROM lsthanhtoan
         WHERE MaHD = NEW.MaHD
           AND LoaiGiaoDich = 'THANH_TOAN'
           AND TrangThai = 'THANH_CONG';

        IF v_phai_tra > 0 AND v_da_tt = v_phai_tra AND v_tt_don <> 'DA_HUY' THEN
            UPDATE hoadon
               SET TrangThaiThanhToan = 'DA_THANH_TOAN'
             WHERE MaHD = NEW.MaHD;
        END IF;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_lsthanhtoan_au$$
CREATE TRIGGER trg_lsthanhtoan_au
AFTER UPDATE ON lsthanhtoan
FOR EACH ROW
BEGIN
    DECLARE v_phai_tra DECIMAL(15,0) DEFAULT 0;
    DECLARE v_da_tt DECIMAL(15,0) DEFAULT 0;
    DECLARE v_tt_don VARCHAR(30) DEFAULT NULL;

    IF NEW.LoaiGiaoDich = 'THANH_TOAN' AND NEW.TrangThai = 'THANH_CONG' THEN
        SELECT SoTienPhaiTra, TrangThaiDonHang
          INTO v_phai_tra, v_tt_don
          FROM hoadon
         WHERE MaHD = NEW.MaHD
         LIMIT 1;

        SELECT COALESCE(SUM(SoTien), 0) INTO v_da_tt
          FROM lsthanhtoan
         WHERE MaHD = NEW.MaHD
           AND LoaiGiaoDich = 'THANH_TOAN'
           AND TrangThai = 'THANH_CONG';

        IF v_phai_tra > 0 AND v_da_tt = v_phai_tra AND v_tt_don <> 'DA_HUY' THEN
            UPDATE hoadon
               SET TrangThaiThanhToan = 'DA_THANH_TOAN'
             WHERE MaHD = NEW.MaHD;
        END IF;
    END IF;
END$$

-- 2.7. Đồng bộ trạng thái khi HOADON -> DA_THANH_TOAN sang DAT_LICH, KYGUI, GIUCHO_KYGUI
DROP TRIGGER IF EXISTS trg_hoadon_bu$$
CREATE TRIGGER trg_hoadon_bu
BEFORE UPDATE ON hoadon
FOR EACH ROW
BEGIN
    IF NEW.TrangThaiThanhToan = 'DA_THANH_TOAN'
       AND OLD.TrangThaiThanhToan <> 'DA_THANH_TOAN'
       AND NEW.TrangThaiDonHang = 'CHO_XU_LY' THEN
        SET NEW.TrangThaiDonHang = 'DA_XAC_NHAN';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_hoadon_au_capnhat_lien_quan$$
CREATE TRIGGER trg_hoadon_au_capnhat_lien_quan
AFTER UPDATE ON hoadon
FOR EACH ROW
BEGIN
    IF NEW.TrangThaiThanhToan = 'DA_THANH_TOAN'
       AND OLD.TrangThaiThanhToan <> 'DA_THANH_TOAN' THEN

        UPDATE dat_lich
           SET TrangThai = 'DA_XAC_NHAN'
         WHERE TrangThai = 'CHO_THANH_TOAN'
           AND MaDatLich IN (
               SELECT MaDatLich
                 FROM ct_hoadon
                WHERE MaHD = NEW.MaHD AND MaDatLich IS NOT NULL
           );

        UPDATE kygui
           SET TrangThai = 'DA_BAN', NgayBan = NOW()
         WHERE TrangThai = 'DANG_BAN'
           AND MaKyGui IN (
               SELECT MaKyGui
                 FROM ct_hoadon
                WHERE MaHD = NEW.MaHD AND MaKyGui IS NOT NULL
           );

        DELETE FROM giucho_kygui WHERE MaHD = NEW.MaHD;
    END IF;
END$$

-- 2.8. Ràng buộc 2.4.8: SANPHAM_KHACH (đơn đặt lịch hợp lệ, ngày hẹn/bàn giao, chặn sửa ngược)
DROP TRIGGER IF EXISTS trg_sanpham_khach_bi$$
CREATE TRIGGER trg_sanpham_khach_bi
BEFORE INSERT ON sanpham_khach
FOR EACH ROW
BEGIN
    DECLARE v_tt_dl VARCHAR(20) DEFAULT NULL;

    SELECT TrangThai INTO v_tt_dl FROM dat_lich WHERE MaDatLich = NEW.MaDatLich LIMIT 1;
    IF v_tt_dl IS NULL OR v_tt_dl NOT IN ('DA_XAC_NHAN', 'HOAN_THANH') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Chỉ tiếp nhận sản phẩm từ đơn đặt lịch đã xác nhận hoặc hoàn thành.';
    END IF;

    IF (NEW.NgayHenNhan IS NOT NULL AND NEW.NgayHenNhan < DATE(COALESCE(NEW.NgayTiepNhan, NOW())))
       OR (NEW.NgayBanGiao IS NOT NULL AND NEW.NgayBanGiao < COALESCE(NEW.NgayTiepNhan, NOW())) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ngày hẹn nhận và ngày bàn giao phải sau hoặc bằng ngày tiếp nhận.';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_sanpham_khach_bu$$
CREATE TRIGGER trg_sanpham_khach_bu
BEFORE UPDATE ON sanpham_khach
FOR EACH ROW
BEGIN
    IF (NEW.NgayHenNhan IS NOT NULL AND NEW.NgayHenNhan < DATE(NEW.NgayTiepNhan))
       OR (NEW.NgayBanGiao IS NOT NULL AND NEW.NgayBanGiao < NEW.NgayTiepNhan) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ngày hẹn nhận và ngày bàn giao phải sau hoặc bằng ngày tiếp nhận.';
    END IF;

    IF OLD.TrangThaiXuLy = 'DA_BAN_GIAO' AND NEW.TrangThaiXuLy <> 'DA_BAN_GIAO' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Sản phẩm đã bàn giao không thể chuyển ngược trạng thái.';
    END IF;

    IF NEW.NgayBanGiao IS NOT NULL AND OLD.NgayBanGiao IS NULL THEN
        IF OLD.TrangThaiXuLy NOT IN ('HOAN_THANH', 'DA_BAN_GIAO') THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Sản phẩm phải hoàn thành xử lý trước khi bàn giao.';
        END IF;
        SET NEW.TrangThaiXuLy = 'DA_BAN_GIAO';
    ELSEIF NEW.TrangThaiXuLy = 'DA_BAN_GIAO' AND OLD.TrangThaiXuLy <> 'DA_BAN_GIAO' THEN
        IF OLD.TrangThaiXuLy <> 'HOAN_THANH' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Sản phẩm phải hoàn thành xử lý trước khi bàn giao.';
        END IF;
        SET NEW.NgayBanGiao = COALESCE(NEW.NgayBanGiao, NOW());
    END IF;
END$$

-- 2.9. Ràng buộc 2.4.9: KYGUI chỉ chấp nhận sản phẩm khách đã HOAN_THANH
DROP TRIGGER IF EXISTS trg_kygui_bi$$
CREATE TRIGGER trg_kygui_bi
BEFORE INSERT ON kygui
FOR EACH ROW
BEGIN
    DECLARE v_tt_spk VARCHAR(30) DEFAULT NULL;

    SELECT TrangThaiXuLy INTO v_tt_spk FROM sanpham_khach WHERE MaSPK = NEW.MaSPK LIMIT 1;
    IF v_tt_spk IS NULL OR v_tt_spk <> 'HOAN_THANH' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Sản phẩm của khách phải ở trạng thái HOAN_THANH mới được ký gửi.';
    END IF;

    IF NEW.TyLeHoaHong < 0 OR NEW.TyLeHoaHong > 100 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Tỷ lệ hoa hồng phải nằm trong khoảng từ 0 đến 100.';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_kygui_bu$$
CREATE TRIGGER trg_kygui_bu
BEFORE UPDATE ON kygui
FOR EACH ROW
BEGIN
    IF NEW.TyLeHoaHong < 0 OR NEW.TyLeHoaHong > 100 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Tỷ lệ hoa hồng phải nằm trong khoảng từ 0 đến 100.';
    END IF;
END$$

-- 2.10. Ràng buộc 2.4.11: Giỏ hàng sản phẩm chỉ cho thêm ký gửi đang DANG_BAN
DROP TRIGGER IF EXISTS trg_ct_giohang_sanpham_bi$$
CREATE TRIGGER trg_ct_giohang_sanpham_bi
BEFORE INSERT ON ct_giohang_sanpham
FOR EACH ROW
BEGIN
    DECLARE v_tt_kg VARCHAR(30) DEFAULT NULL;
    SELECT TrangThai INTO v_tt_kg FROM kygui WHERE MaKyGui = NEW.MaKyGui LIMIT 1;
    IF v_tt_kg IS NULL OR v_tt_kg <> 'DANG_BAN' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Chỉ được thêm vào giỏ hàng sản phẩm ký gửi đang ở trạng thái DANG_BAN.';
    END IF;
END$$

-- ============================================================================
-- PHẦN 3: STORED PROCEDURES CHO BACKEND PHP GỌI
-- ============================================================================

-- 3.1. Procedure đặt lịch workshop an toàn (khóa dòng FOR UPDATE + transaction)
DROP PROCEDURE IF EXISTS sp_dat_lich_workshop$$
CREATE PROCEDURE sp_dat_lich_workshop(
    IN  p_MaKH          BIGINT UNSIGNED,
    IN  p_MaLich        BIGINT UNSIGNED,
    IN  p_SoNguoi       INT,
    IN  p_KenhDat       VARCHAR(20),
    IN  p_MaNVTao       BIGINT UNSIGNED,
    IN  p_GhiChu        VARCHAR(1000),
    OUT p_MaDatLich     BIGINT UNSIGNED,
    OUT p_MaXacNhan     VARCHAR(40),
    OUT p_TongTien      DECIMAL(15,0),
    OUT p_HanThanhToan  DATETIME
)
BEGIN
    DECLARE v_ngay DATE DEFAULT NULL;
    DECLARE v_gio_bd TIME DEFAULT NULL;
    DECLARE v_gio_kt TIME DEFAULT NULL;
    DECLARE v_gia DECIMAL(15,0) DEFAULT 0;
    DECLARE v_tt VARCHAR(20) DEFAULT NULL;
    DECLARE v_con_lai INT DEFAULT 0;
    DECLARE v_kenh VARCHAR(20);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_SoNguoi IS NULL OR p_SoNguoi <= 0 OR p_SoNguoi > 20 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Số người tham gia phải từ 1 đến 20.';
    END IF;

    SET v_kenh = IF(p_KenhDat = 'TAI_QUAY', 'TAI_QUAY', 'WEBSITE');

    START TRANSACTION;

    SELECT NgayToChuc, GioBatDau, GioKetThuc, GiaThamGia, TrangThai
      INTO v_ngay, v_gio_bd, v_gio_kt, v_gia, v_tt
      FROM lich_workshop
     WHERE MaLich = p_MaLich
     FOR UPDATE;

    IF v_tt IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Lịch workshop không tồn tại.';
    END IF;

    IF v_tt <> 'MO_DANG_KY' OR v_ngay < CURDATE() OR v_gio_kt <= v_gio_bd THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Lịch workshop đã đóng đăng ký hoặc đã qua ngày tổ chức.';
    END IF;

    SET v_con_lai = fn_so_cho_con_lai(p_MaLich);
    IF p_SoNguoi > v_con_lai THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Rất tiếc, buổi học này không đủ chỗ trống cho số lượng bạn chọn.';
    END IF;

    SET p_MaXacNhan = CONCAT('WS-', UPPER(LEFT(REPLACE(UUID(), '-', ''), 8)));
    SET p_HanThanhToan = IF(v_kenh = 'TAI_QUAY', NULL, DATE_ADD(NOW(), INTERVAL 15 MINUTE));

    INSERT INTO dat_lich (MaXacNhan, MaKH, MaLich, MaNVTao, KenhDat, SoNguoi, DonGia, TrangThai, HanThanhToan, GhiChu)
    VALUES (
        p_MaXacNhan,
        p_MaKH,
        p_MaLich,
        p_MaNVTao,
        v_kenh,
        p_SoNguoi,
        v_gia,
        'CHO_THANH_TOAN',
        p_HanThanhToan,
        NULLIF(TRIM(COALESCE(p_GhiChu, '')), '')
    );

    SET p_MaDatLich = LAST_INSERT_ID();
    SELECT TongTien INTO p_TongTien FROM dat_lich WHERE MaDatLich = p_MaDatLich;

    COMMIT;
END$$

-- 3.2. Procedure ghi nhận thanh toán hóa đơn (kích hoạt chuỗi Trigger hoadon -> dat_lich -> kygui)
DROP PROCEDURE IF EXISTS sp_thanh_toan_hoadon$$
CREATE PROCEDURE sp_thanh_toan_hoadon(
    IN p_MaHD       BIGINT UNSIGNED,
    IN p_SoTien     DECIMAL(15,0),
    IN p_PhuongThuc VARCHAR(30),
    IN p_MaYeuCau   VARCHAR(100),
    IN p_NoiDung    VARCHAR(1000)
)
BEGIN
    DECLARE v_tt_tt VARCHAR(30) DEFAULT NULL;
    DECLARE v_tt_don VARCHAR(30) DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT TrangThaiThanhToan, TrangThaiDonHang
      INTO v_tt_tt, v_tt_don
      FROM hoadon
     WHERE MaHD = p_MaHD
     FOR UPDATE;

    IF v_tt_tt IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Hóa đơn không tồn tại.';
    END IF;

    IF v_tt_don = 'DA_HUY' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Không thể thanh toán cho hóa đơn đã hủy.';
    END IF;

    IF v_tt_tt = 'DA_THANH_TOAN' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Hóa đơn này đã được thanh toán đầy đủ trước đó.';
    END IF;

    INSERT INTO lsthanhtoan (MaHD, MaYeuCau, LoaiGiaoDich, SoTien, PhuongThuc, TrangThai, NoiDung)
    VALUES (
        p_MaHD,
        COALESCE(NULLIF(TRIM(p_MaYeuCau), ''), CONCAT('PAY-', UPPER(LEFT(REPLACE(UUID(), '-', ''), 10)))),
        'THANH_TOAN',
        p_SoTien,
        p_PhuongThuc,
        'THANH_CONG',
        p_NoiDung
    );

    COMMIT;
END$$

-- 3.3. Procedure cập nhật tiến độ sản phẩm khách & tự ghi lịch sử sản phẩm
DROP PROCEDURE IF EXISTS sp_cap_nhat_san_pham_khach$$
CREATE PROCEDURE sp_cap_nhat_san_pham_khach(
    IN p_MaSPK        BIGINT UNSIGNED,
    IN p_MaNV         BIGINT UNSIGNED,
    IN p_TrangThaiMoi VARCHAR(30),
    IN p_GhiChu       VARCHAR(1000)
)
BEGIN
    DECLARE v_cur VARCHAR(30) DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT TrangThaiXuLy INTO v_cur
      FROM sanpham_khach
     WHERE MaSPK = p_MaSPK
     FOR UPDATE;

    IF v_cur IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Sản phẩm của khách không tồn tại.';
    END IF;

    UPDATE sanpham_khach
       SET TrangThaiXuLy = p_TrangThaiMoi,
           GhiChu = COALESCE(NULLIF(TRIM(p_GhiChu), ''), GhiChu)
     WHERE MaSPK = p_MaSPK;

    INSERT INTO lichsu_sanpham (MaSPK, MaNV, TrangThai, GhiChu)
    VALUES (p_MaSPK, p_MaNV, p_TrangThaiMoi, p_GhiChu);

    COMMIT;
END$$

DELIMITER ;
