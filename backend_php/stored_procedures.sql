-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 30, 2026 at 09:49 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `workshop_db`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `SP_CAP_NHAT_HO_SO_KHACH` (IN `p_MaKH` BIGINT UNSIGNED, IN `p_HoTen` VARCHAR(100), IN `p_SDT` VARCHAR(15), IN `p_NgaySinh` DATE, IN `p_GioiTinh` VARCHAR(5), IN `p_DiaChi` VARCHAR(255))   BEGIN
 DECLARE v_MaTK BIGINT UNSIGNED DEFAULT NULL;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 IF p_HoTen IS NULL OR TRIM(p_HoTen)='' OR
    (p_GioiTinh IS NOT NULL AND p_GioiTinh NOT IN ('NAM','NU','KHAC')) OR
    (p_NgaySinh IS NOT NULL AND p_NgaySinh > CURDATE()) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Thong tin ho so khong hop le';
 END IF;
 START TRANSACTION;
 SELECT MaTK INTO v_MaTK FROM khachhang WHERE MaKH=p_MaKH FOR UPDATE;
 IF v_MaTK IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Khach hang khong ton tai'; END IF;
 UPDATE taikhoan SET HoTen=TRIM(p_HoTen), SDT=p_SDT WHERE MaTK=v_MaTK;
 UPDATE khachhang SET NgaySinh=p_NgaySinh, GioiTinh=p_GioiTinh, DiaChi=p_DiaChi WHERE MaKH=p_MaKH;
 COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `SP_CAP_NHAT_TRANG_THAI_SAN_PHAM` (IN `p_MaSPK` BIGINT UNSIGNED, IN `p_MaNV` BIGINT UNSIGNED, IN `p_TrangThai` VARCHAR(30), IN `p_GhiChu` VARCHAR(1000))   BEGIN
    DECLARE v_TrangThaiCu VARCHAR(30);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN ROLLBACK; RESIGNAL; END;
    IF p_TrangThai NOT IN ('TIEP_NHAN','CHO_NUNG','DANG_NUNG','CHO_TRANG_MEN',
                           'DANG_HOAN_THIEN','HOAN_THANH','DA_BAN_GIAO') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Trang thai san pham khong hop le';
    END IF;
    START TRANSACTION;
    SELECT TrangThaiXuLy INTO v_TrangThaiCu
      FROM sanpham_khach WHERE MaSPK=p_MaSPK FOR UPDATE;
    IF v_TrangThaiCu = p_TrangThai THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Trang thai khong thay doi';
    END IF;
    UPDATE sanpham_khach
       SET TrangThaiXuLy=p_TrangThai,
           NgayBanGiao=IF(p_TrangThai='DA_BAN_GIAO',NOW(),NgayBanGiao)
       WHERE MaSPK=p_MaSPK;
    INSERT INTO lichsu_sanpham(MaSPK,MaNV,TrangThai,GhiChu)
      VALUES(p_MaSPK,p_MaNV,p_TrangThai,p_GhiChu);
    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `SP_CHECKIN_WORKSHOP` (IN `p_MaDatLich` BIGINT UNSIGNED, IN `p_MaNV` BIGINT UNSIGNED, IN `p_SoNguoiThucTe` INT)   BEGIN
 DECLARE v_TrangThai VARCHAR(30) DEFAULT NULL;
 DECLARE v_SoNguoi INT DEFAULT NULL;
 DECLARE v_MaNV BIGINT UNSIGNED DEFAULT NULL;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 IF p_SoNguoiThucTe IS NULL OR p_SoNguoiThucTe < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='So nguoi thuc te khong hop le';
 END IF;
 START TRANSACTION;
 SELECT MaNV INTO v_MaNV FROM nhanvien WHERE MaNV=p_MaNV AND TrangThaiLamViec='DANG_LAM';
 IF v_MaNV IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Nhan vien khong hop le'; END IF;
 SELECT TrangThai, SoNguoi INTO v_TrangThai, v_SoNguoi FROM dat_lich
   WHERE MaDatLich=p_MaDatLich FOR UPDATE;
 IF v_TrangThai IS NULL OR v_TrangThai <> 'DA_XAC_NHAN' THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Chi checkin luot dat da xac nhan';
 END IF;
 IF p_SoNguoiThucTe > v_SoNguoi THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='So nguoi checkin vuot so da dat';
 END IF;
 UPDATE dat_lich SET ThoiGianCheckIn=NOW(), SoNguoiThucTe=p_SoNguoiThucTe,
   MaNVCheckIn=p_MaNV WHERE MaDatLich=p_MaDatLich AND ThoiGianCheckIn IS NULL;
 IF ROW_COUNT()<>1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Luot dat da checkin'; END IF;
 COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `SP_DANG_KY_KHACH_HANG` (IN `p_HoTen` VARCHAR(100), IN `p_Email` VARCHAR(150), IN `p_SDT` VARCHAR(15), IN `p_MatKhauHash` VARCHAR(255), IN `p_NgaySinh` DATE, IN `p_GioiTinh` VARCHAR(5), IN `p_DiaChi` VARCHAR(255), OUT `p_MaKH` BIGINT UNSIGNED)   BEGIN
    DECLARE v_MaTK BIGINT UNSIGNED;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    IF p_HoTen IS NULL OR TRIM(p_HoTen) = '' OR p_Email IS NULL OR TRIM(p_Email) = ''
       OR p_MatKhauHash IS NULL OR CHAR_LENGTH(p_MatKhauHash) < 50 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Thong tin dang ky khong hop le';
    END IF;
    IF p_GioiTinh IS NOT NULL AND p_GioiTinh NOT IN ('NAM','NU','KHAC') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Gioi tinh khong hop le';
    END IF;
    START TRANSACTION;
    INSERT INTO taikhoan (HoTen, Email, SDT, MatKhau, VaiTro, TrangThai)
    VALUES (TRIM(p_HoTen), TRIM(p_Email), p_SDT, p_MatKhauHash, 'KHACH_HANG', 'HOAT_DONG');
    SET v_MaTK = LAST_INSERT_ID();
    INSERT INTO khachhang (MaTK, NgaySinh, GioiTinh, DiaChi)
    VALUES (v_MaTK, p_NgaySinh, p_GioiTinh, p_DiaChi);
    SET p_MaKH = LAST_INSERT_ID();
    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `SP_DAT_WORKSHOP` (IN `p_MaKH` BIGINT UNSIGNED, IN `p_MaLich` BIGINT UNSIGNED, IN `p_SoNguoi` INT, IN `p_MaXacNhan` VARCHAR(40), OUT `p_MaDatLich` BIGINT UNSIGNED)   BEGIN
    DECLARE v_SoCho INT DEFAULT NULL;
    DECLARE v_Gia DECIMAL(15,0);
    DECLARE v_TrangThai VARCHAR(30);
    DECLARE v_Ngay DATE;
    DECLARE v_Gio TIME;
    DECLARE v_DaGiu INT DEFAULT 0;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    IF p_SoNguoi IS NULL OR p_SoNguoi <= 0 OR p_MaXacNhan IS NULL OR TRIM(p_MaXacNhan) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'So nguoi hoac ma xac nhan khong hop le';
    END IF;
    START TRANSACTION;
    -- All writers of bookings must acquire this same parent row lock FIRST.
    SELECT SoChoToiDa, GiaThamGia, TrangThai, NgayToChuc, GioBatDau
      INTO v_SoCho, v_Gia, v_TrangThai, v_Ngay, v_Gio
      FROM lich_workshop WHERE MaLich = p_MaLich FOR UPDATE;
    IF v_SoCho IS NULL OR v_TrangThai <> 'MO_DANG_KY'
       OR TIMESTAMP(v_Ngay, v_Gio) <= NOW() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Lich khong ton tai, da dong hoac da qua';
    END IF;
    SELECT COALESCE(SUM(SoNguoi),0) INTO v_DaGiu
    FROM dat_lich WHERE MaLich = p_MaLich AND
        (TrangThai IN ('DA_XAC_NHAN','HOAN_THANH') OR
         (TrangThai = 'CHO_THANH_TOAN' AND HanThanhToan > NOW()));
    IF v_DaGiu + p_SoNguoi > v_SoCho THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Khong du cho trong';
    END IF;
    INSERT INTO dat_lich (MaXacNhan, MaKH, MaLich, KenhDat, SoNguoi, DonGia, TrangThai, HanThanhToan)
    VALUES (p_MaXacNhan, p_MaKH, p_MaLich, 'WEBSITE', p_SoNguoi, v_Gia,
            'CHO_THANH_TOAN', DATE_ADD(NOW(), INTERVAL 15 MINUTE));
    SET p_MaDatLich = LAST_INSERT_ID();
    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `SP_DUYET_KY_GUI` (IN `p_MaKyGui` BIGINT UNSIGNED, IN `p_MaNV` BIGINT UNSIGNED, IN `p_GiaBanCongKhai` DECIMAL(15,0), IN `p_TyLeHoaHong` DECIMAL(5,2))   BEGIN
 DECLARE v_TrangThai VARCHAR(30) DEFAULT NULL;
 DECLARE v_MaNV BIGINT UNSIGNED DEFAULT NULL;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 IF p_GiaBanCongKhai IS NULL OR p_GiaBanCongKhai<=0 OR
    p_TyLeHoaHong IS NULL OR p_TyLeHoaHong<0 OR p_TyLeHoaHong>100 THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Gia hoac hoa hong khong hop le';
 END IF;
 START TRANSACTION;
 SELECT MaNV INTO v_MaNV FROM nhanvien WHERE MaNV=p_MaNV AND TrangThaiLamViec='DANG_LAM';
 IF v_MaNV IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Nhan vien khong hop le'; END IF;
 SELECT TrangThai INTO v_TrangThai FROM kygui WHERE MaKyGui=p_MaKyGui FOR UPDATE;
 IF v_TrangThai IS NULL OR v_TrangThai<>'CHO_DUYET' THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Yeu cau khong o trang thai cho duyet';
 END IF;
 UPDATE kygui SET MaNV=p_MaNV, GiaBanCongKhai=p_GiaBanCongKhai,
   TyLeHoaHong=p_TyLeHoaHong, TrangThai='CHO_KHACH_XAC_NHAN' WHERE MaKyGui=p_MaKyGui;
 COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `SP_GHI_NHAN_THANH_TOAN` (IN `p_MaHD` BIGINT UNSIGNED, IN `p_MaYeuCau` VARCHAR(100), IN `p_SoTien` DECIMAL(15,0), IN `p_PhuongThuc` VARCHAR(30), OUT `p_MaTT` BIGINT UNSIGNED)   BEGIN
    DECLARE v_CanTra DECIMAL(15,0);
    DECLARE v_DaTra DECIMAL(15,0) DEFAULT 0;
    DECLARE v_TrangThai VARCHAR(30);
    DECLARE v_TrangThaiDon VARCHAR(30);
    DECLARE v_HetHan INT DEFAULT 0;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN ROLLBACK; RESIGNAL; END;
    IF p_SoTien IS NULL OR p_SoTien <= 0 OR p_MaYeuCau IS NULL OR TRIM(p_MaYeuCau) = ''
       OR p_PhuongThuc NOT IN ('TIEN_MAT','CHUYEN_KHOAN','VI_DIEN_TU','THE') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Thong tin thanh toan khong hop le';
    END IF;
    START TRANSACTION;
    SELECT SoTienPhaiTra, TrangThaiThanhToan, TrangThaiDonHang
       INTO v_CanTra, v_TrangThai, v_TrangThaiDon
       FROM hoadon WHERE MaHD = p_MaHD FOR UPDATE;
    IF v_TrangThai <> 'CHUA_THANH_TOAN' OR v_TrangThaiDon = 'DA_HUY' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hoa don khong the thanh toan';
    END IF;
    -- A booking whose unpaid hold expired must not be paid/confirmed,
    -- because the seat may already have been reassigned.
    SELECT COUNT(*) INTO v_HetHan FROM ct_hoadon ct
       JOIN dat_lich dl ON dl.MaDatLich=ct.MaDatLich
       WHERE ct.MaHD=p_MaHD AND dl.TrangThai='CHO_THANH_TOAN'
         AND (dl.HanThanhToan IS NULL OR dl.HanThanhToan<=NOW());
    IF v_HetHan > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Da het han giu cho; khong the xac nhan thanh toan';
    END IF;
    SELECT COALESCE(SUM(CASE WHEN LoaiGiaoDich='THANH_TOAN' THEN SoTien ELSE -SoTien END),0)
      INTO v_DaTra FROM lsthanhtoan
      WHERE MaHD = p_MaHD AND TrangThai = 'THANH_CONG';
    IF v_DaTra + p_SoTien > v_CanTra THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'So tien vuot qua so tien con thieu';
    END IF;
    -- Only record a payment AFTER cash receipt or external payment verification.
    INSERT INTO lsthanhtoan(MaHD, MaYeuCau, NhaCungCap, MaGiaoDich, LoaiGiaoDich,
                            SoTien, PhuongThuc, TrangThai, NoiDung)
    VALUES (p_MaHD, p_MaYeuCau, NULL, NULL, 'THANH_TOAN', p_SoTien, p_PhuongThuc,
            'THANH_CONG', 'Da xac nhan thu tien');
    SET p_MaTT = LAST_INSERT_ID();
    IF v_DaTra + p_SoTien = v_CanTra THEN
       UPDATE hoadon SET TrangThaiThanhToan = 'DA_THANH_TOAN',
                          TrangThaiDonHang = 'DA_XAC_NHAN' WHERE MaHD = p_MaHD;
       UPDATE dat_lich dl JOIN ct_hoadon ct ON ct.MaDatLich = dl.MaDatLich
         SET dl.TrangThai = 'DA_XAC_NHAN'
         WHERE ct.MaHD = p_MaHD AND dl.TrangThai = 'CHO_THANH_TOAN';
    END IF;
    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `SP_HUY_DAT_LICH` (IN `p_MaDatLich` BIGINT UNSIGNED, IN `p_MaKH` BIGINT UNSIGNED)   BEGIN
    DECLARE v_MaLich BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_MaKH BIGINT UNSIGNED;
    DECLARE v_TrangThai VARCHAR(30);
    DECLARE v_MaHD BIGINT UNSIGNED DEFAULT NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN ROLLBACK; RESIGNAL; END;
    -- Determine parent lock key before transaction; recheck after locking it.
    SELECT MaLich INTO v_MaLich FROM dat_lich WHERE MaDatLich = p_MaDatLich;
    IF v_MaLich IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Khong tim thay dat lich';
    END IF;
    START TRANSACTION;
    -- Same parent-to-child lock order as SP_DAT_WORKSHOP.
    SELECT MaLich INTO v_MaLich FROM lich_workshop WHERE MaLich = v_MaLich FOR UPDATE;
    SELECT MaKH, TrangThai INTO v_MaKH, v_TrangThai
       FROM dat_lich WHERE MaDatLich = p_MaDatLich AND MaLich = v_MaLich FOR UPDATE;
    IF v_MaKH IS NULL OR v_MaKH <> p_MaKH OR v_TrangThai NOT IN ('CHO_THANH_TOAN','DA_XAC_NHAN') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Khong duoc huy dat lich nay';
    END IF;
    SELECT MIN(MaHD) INTO v_MaHD FROM ct_hoadon WHERE MaDatLich = p_MaDatLich;
    IF v_MaHD IS NOT NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dat lich da lap hoa don: can xu ly hoan tien rieng';
    END IF;
    UPDATE dat_lich SET TrangThai = 'DA_HUY' WHERE MaDatLich = p_MaDatLich;
    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `SP_LAP_HOA_DON_WORKSHOP` (IN `p_MaDatLich` BIGINT UNSIGNED, OUT `p_MaHD` BIGINT UNSIGNED)   BEGIN
    DECLARE v_MaKH BIGINT UNSIGNED;
    DECLARE v_SoNguoi INT;
    DECLARE v_DonGia DECIMAL(15,0);
    DECLARE v_TrangThai VARCHAR(30);
    DECLARE v_Han DATETIME;
    DECLARE v_Kenh VARCHAR(20);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN ROLLBACK; RESIGNAL; END;
    START TRANSACTION;
    SELECT MaKH, SoNguoi, DonGia, TrangThai, HanThanhToan, KenhDat
      INTO v_MaKH, v_SoNguoi, v_DonGia, v_TrangThai, v_Han, v_Kenh
      FROM dat_lich WHERE MaDatLich = p_MaDatLich FOR UPDATE;
    IF v_TrangThai NOT IN ('CHO_THANH_TOAN','DA_XAC_NHAN') OR
       (v_TrangThai = 'CHO_THANH_TOAN' AND (v_Han IS NULL OR v_Han <= NOW())) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dat lich khong du dieu kien lap hoa don';
    END IF;
    INSERT INTO hoadon (MaKH, MaNV, KenhBan, HanThanhToan, TongTien, GiamGia,
                        TrangThaiThanhToan, TrangThaiDonHang)
    VALUES (v_MaKH, NULL, v_Kenh, v_Han, v_SoNguoi * v_DonGia, 0,
            'CHUA_THANH_TOAN','CHO_XU_LY');
    SET p_MaHD = LAST_INSERT_ID();
    INSERT INTO ct_hoadon (MaHD, MaDatLich, MaKyGui, TenHang, SoLuong, DonGia)
    VALUES (p_MaHD, p_MaDatLich, NULL, CONCAT('Dat workshop #',p_MaDatLich), v_SoNguoi, v_DonGia);
    -- UNIQUE(ct_hoadon.MaDatLich) prevents duplicate invoicing.
    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `SP_TAO_DON_MUA_KY_GUI` (IN `p_MaKH` BIGINT UNSIGNED, IN `p_MaKyGui` BIGINT UNSIGNED, OUT `p_MaHD` BIGINT UNSIGNED)   BEGIN
 DECLARE v_MaSPK BIGINT UNSIGNED DEFAULT NULL;
 DECLARE v_Gia DECIMAL(15,0) DEFAULT NULL;
 DECLARE v_TyLe DECIMAL(5,2) DEFAULT NULL;
 DECLARE v_TrangThai VARCHAR(30) DEFAULT NULL;
 DECLARE v_Giu INT DEFAULT 0;
 DECLARE v_TenSP VARCHAR(150);
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION;
 -- MaKyGui la hang duoc khoa chung cho moi luong mua san pham nay.
 SELECT MaSPK,GiaBanCongKhai,TyLeHoaHong,TrangThai
   INTO v_MaSPK,v_Gia,v_TyLe,v_TrangThai FROM kygui
   WHERE MaKyGui=p_MaKyGui FOR UPDATE;
 IF v_MaSPK IS NULL OR v_TrangThai<>'DANG_BAN' OR v_Gia IS NULL OR v_Gia<=0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='San pham khong dang ban';
 END IF;
 -- Khong tao don moi khi co giu cho con han, hoac don da thanh toan.
 SELECT COUNT(*) INTO v_Giu FROM giucho_kygui gc
    JOIN hoadon hd ON hd.MaHD=gc.MaHD
    WHERE gc.MaKyGui=p_MaKyGui AND (gc.HetHan>NOW() OR hd.TrangThaiThanhToan='DA_THANH_TOAN');
 IF v_Giu>0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='San pham dang duoc giu cho'; END IF;
 SELECT TenSP INTO v_TenSP FROM sanpham_khach WHERE MaSPK=v_MaSPK;
 INSERT INTO hoadon(MaKH,MaNV,KenhBan,HanThanhToan,TongTien,GiamGia,
   TrangThaiThanhToan,TrangThaiDonHang)
 VALUES(p_MaKH,NULL,'WEBSITE',DATE_ADD(NOW(),INTERVAL 15 MINUTE),v_Gia,0,
   'CHUA_THANH_TOAN','CHO_XU_LY');
 SET p_MaHD=LAST_INSERT_ID();
 INSERT INTO ct_hoadon(MaHD,MaDatLich,MaKyGui,TenHang,SoLuong,DonGia,TyLeHoaHong)
 VALUES(p_MaHD,NULL,p_MaKyGui,v_TenSP,1,v_Gia,v_TyLe);
 INSERT INTO giucho_kygui(MaKyGui,MaHD,HetHan)
 VALUES(p_MaKyGui,p_MaHD,DATE_ADD(NOW(),INTERVAL 15 MINUTE))
 ON DUPLICATE KEY UPDATE MaHD=VALUES(MaHD),NgayGiu=NOW(),HetHan=VALUES(HetHan);
 COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `SP_TAO_YEU_CAU_KY_GUI` (IN `p_MaSPK` BIGINT UNSIGNED, IN `p_MaKH` BIGINT UNSIGNED, IN `p_GiaDeXuat` DECIMAL(15,0), OUT `p_MaKyGui` BIGINT UNSIGNED)   BEGIN
 DECLARE v_MaDatLich BIGINT UNSIGNED DEFAULT NULL;
 DECLARE v_TrangThai VARCHAR(30) DEFAULT NULL;
 DECLARE v_MaKH BIGINT UNSIGNED DEFAULT NULL;
 DECLARE v_ChoPhep TINYINT DEFAULT 0;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 IF p_GiaDeXuat IS NULL OR p_GiaDeXuat <= 0 THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Gia de xuat phai duong';
 END IF;
 START TRANSACTION;
 SELECT MaDatLich, TrangThaiXuLy INTO v_MaDatLich, v_TrangThai
    FROM sanpham_khach WHERE MaSPK=p_MaSPK FOR UPDATE;
 IF v_MaDatLich IS NULL OR v_TrangThai <> 'HOAN_THANH' THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='San pham chua du dieu kien ky gui';
 END IF;
 SELECT dl.MaKH, ws.ChoPhepKyGuiOnline INTO v_MaKH, v_ChoPhep
   FROM dat_lich dl JOIN lich_workshop lw ON lw.MaLich=dl.MaLich
   JOIN workshop ws ON ws.MaWS=lw.MaWS WHERE dl.MaDatLich=v_MaDatLich;
 IF v_MaKH IS NULL OR v_MaKH<>p_MaKH OR v_ChoPhep<>1 THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Khong co quyen ky gui online';
 END IF;
 INSERT INTO kygui(MaSPK, MaNV, KenhTiepNhan, GiaDeXuat, TrangThai)
 VALUES(p_MaSPK,NULL,'WEBSITE',p_GiaDeXuat,'CHO_DUYET');
 SET p_MaKyGui=LAST_INSERT_ID();
 COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `SP_THANH_TOAN_KY_GUI` (IN `p_MaHD` BIGINT UNSIGNED, IN `p_MaYeuCau` VARCHAR(100), IN `p_PhuongThuc` VARCHAR(30), OUT `p_MaTT` BIGINT UNSIGNED)   BEGIN
 DECLARE v_MaKyGui BIGINT UNSIGNED DEFAULT NULL;
 DECLARE v_MaHDGiu BIGINT UNSIGNED DEFAULT NULL;
 DECLARE v_HetHan DATETIME DEFAULT NULL;
 DECLARE v_TrangThai VARCHAR(30) DEFAULT NULL;
 DECLARE v_HDThanhToan VARCHAR(30) DEFAULT NULL;
 DECLARE v_TrangThaiDon VARCHAR(30) DEFAULT NULL;
 DECLARE v_SoTien DECIMAL(15,0) DEFAULT NULL;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 IF p_MaYeuCau IS NULL OR TRIM(p_MaYeuCau)='' OR
    p_PhuongThuc IS NULL OR p_PhuongThuc NOT IN ('TIEN_MAT','CHUYEN_KHOAN','VI_DIEN_TU','THE') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Thong tin thanh toan khong hop le';
 END IF;
 -- Quy trinh nay CHI duoc goi sau khi backend da XAC THUC tien da nhan.
 -- Doc ma ky gui truoc, sau do lock theo thu tu: kygui -> hoadon -> giucho.
 SELECT MaKyGui INTO v_MaKyGui FROM ct_hoadon
   WHERE MaHD=p_MaHD AND MaKyGui IS NOT NULL LIMIT 1;
 IF v_MaKyGui IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Hoa don khong phai don ky gui'; END IF;
 START TRANSACTION;
 SELECT TrangThai INTO v_TrangThai FROM kygui WHERE MaKyGui=v_MaKyGui FOR UPDATE;
 SELECT TrangThaiThanhToan,TrangThaiDonHang,SoTienPhaiTra
   INTO v_HDThanhToan,v_TrangThaiDon,v_SoTien
   FROM hoadon WHERE MaHD=p_MaHD FOR UPDATE;
 SELECT MaHD,HetHan INTO v_MaHDGiu,v_HetHan FROM giucho_kygui
   WHERE MaKyGui=v_MaKyGui FOR UPDATE;
 IF v_TrangThai IS NULL OR v_TrangThai<>'DANG_BAN' OR
    v_HDThanhToan IS NULL OR v_HDThanhToan<>'CHUA_THANH_TOAN' OR
    v_TrangThaiDon='DA_HUY' OR v_MaHDGiu IS NULL OR v_MaHDGiu<>p_MaHD OR
    v_HetHan IS NULL OR v_HetHan<=NOW() OR v_SoTien IS NULL OR v_SoTien<=0 THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Don ky gui het han/khong du dieu kien thanh toan';
 END IF;
 INSERT INTO lsthanhtoan(MaHD,MaYeuCau,NhaCungCap,MaGiaoDich,LoaiGiaoDich,
    SoTien,PhuongThuc,TrangThai,NoiDung)
 VALUES(p_MaHD,p_MaYeuCau,NULL,NULL,'THANH_TOAN',v_SoTien,p_PhuongThuc,
    'THANH_CONG','Thanh toan ky gui da xac thuc');
 SET p_MaTT=LAST_INSERT_ID();
 UPDATE hoadon SET TrangThaiThanhToan='DA_THANH_TOAN',TrangThaiDonHang='DA_XAC_NHAN'
 WHERE MaHD=p_MaHD;
 UPDATE kygui SET TrangThai='DA_BAN',NgayBan=NOW() WHERE MaKyGui=v_MaKyGui;
 COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `SP_XAC_NHAN_KY_GUI` (IN `p_MaKyGui` BIGINT UNSIGNED, IN `p_MaKH` BIGINT UNSIGNED)   BEGIN
 DECLARE v_MaSPK BIGINT UNSIGNED DEFAULT NULL;
 DECLARE v_TrangThai VARCHAR(30) DEFAULT NULL;
 DECLARE v_MaKH BIGINT UNSIGNED DEFAULT NULL;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION;
 SELECT MaSPK, TrangThai INTO v_MaSPK, v_TrangThai
   FROM kygui WHERE MaKyGui=p_MaKyGui FOR UPDATE;
 IF v_MaSPK IS NULL OR v_TrangThai<>'CHO_KHACH_XAC_NHAN' THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Yeu cau chua duoc duyet';
 END IF;
 SELECT dl.MaKH INTO v_MaKH FROM sanpham_khach sp
   JOIN dat_lich dl ON dl.MaDatLich=sp.MaDatLich WHERE sp.MaSPK=v_MaSPK;
 IF v_MaKH IS NULL OR v_MaKH<>p_MaKH THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Khong phai chu so huu';
 END IF;
 UPDATE kygui SET TrangThai='DANG_BAN', NgayKhachXacNhan=NOW(), NgayDangBan=NOW()
   WHERE MaKyGui=p_MaKyGui;
 COMMIT;
END$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
