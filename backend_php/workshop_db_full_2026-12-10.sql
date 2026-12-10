-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 10, 2026 at 07:52 AM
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
CREATE DATABASE IF NOT EXISTS `workshop_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `workshop_db`;

DELIMITER $$
--
-- Procedures
--
DROP PROCEDURE IF EXISTS `SP_CAP_NHAT_HO_SO_KHACH`$$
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

DROP PROCEDURE IF EXISTS `SP_CAP_NHAT_TRANG_THAI_SAN_PHAM`$$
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

DROP PROCEDURE IF EXISTS `SP_CHECKIN_WORKSHOP`$$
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

DROP PROCEDURE IF EXISTS `SP_DANG_KY_KHACH_HANG`$$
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

DROP PROCEDURE IF EXISTS `SP_DAT_WORKSHOP`$$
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

DROP PROCEDURE IF EXISTS `SP_DUYET_KY_GUI`$$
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

DROP PROCEDURE IF EXISTS `SP_GHI_NHAN_THANH_TOAN`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `SP_GHI_NHAN_THANH_TOAN` (IN `p_MaHD` BIGINT UNSIGNED, IN `p_MaYeuCau` VARCHAR(100), IN `p_SoTien` DECIMAL(15,0), IN `p_PhuongThuc` VARCHAR(30), OUT `p_MaTT` BIGINT UNSIGNED)   BEGIN
 DECLARE v_CanTra DECIMAL(15,0) DEFAULT NULL;
 DECLARE v_DaTra DECIMAL(15,0) DEFAULT 0;
 DECLARE v_HDStatus VARCHAR(30) DEFAULT NULL;
 DECLARE v_DonStatus VARCHAR(30) DEFAULT NULL;
 DECLARE v_HanHD DATETIME DEFAULT NULL;
 DECLARE v_Loi INT DEFAULT 0;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 IF p_SoTien IS NULL OR p_SoTien<=0 OR p_MaYeuCau IS NULL OR TRIM(p_MaYeuCau)=''
    OR p_PhuongThuc NOT IN ('TIEN_MAT','CHUYEN_KHOAN','VI_DIEN_TU','THE') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Thong tin thanh toan khong hop le';
 END IF;
 START TRANSACTION;
 SELECT SoTienPhaiTra,TrangThaiThanhToan,TrangThaiDonHang,HanThanhToan
 INTO v_CanTra,v_HDStatus,v_DonStatus,v_HanHD FROM hoadon WHERE MaHD=p_MaHD FOR UPDATE;
 IF v_CanTra IS NULL OR v_HDStatus<>'CHUA_THANH_TOAN' OR v_DonStatus='DA_HUY' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Hoa don khong the thanh toan';
 END IF;
 -- Bao ve ca truong hop event da set dat_lich = DA_HUY.
 SELECT COUNT(*) INTO v_Loi FROM ct_hoadon ct JOIN dat_lich d ON d.MaDatLich=ct.MaDatLich
 WHERE ct.MaHD=p_MaHD AND (d.TrangThai='DA_HUY' OR
      (d.TrangThai='CHO_THANH_TOAN' AND (d.HanThanhToan IS NULL OR d.HanThanhToan<=NOW())));
 IF v_Loi>0 OR (v_HanHD IS NOT NULL AND v_HanHD<=NOW()) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Da het han thanh toan hoac dat lich da huy';
 END IF;
 SELECT COALESCE(SUM(CASE WHEN LoaiGiaoDich='THANH_TOAN' THEN SoTien ELSE -SoTien END),0)
 INTO v_DaTra FROM lsthanhtoan WHERE MaHD=p_MaHD AND TrangThai='THANH_CONG';
 IF v_DaTra+p_SoTien>v_CanTra THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='So tien vuot qua phai tra';
 END IF;
 INSERT INTO lsthanhtoan(MaHD,MaYeuCau,NhaCungCap,MaGiaoDich,LoaiGiaoDich,SoTien,PhuongThuc,TrangThai,NoiDung)
 VALUES(p_MaHD,p_MaYeuCau,NULL,NULL,'THANH_TOAN',p_SoTien,p_PhuongThuc,'THANH_CONG','Da doi soat/thu tien');
 SET p_MaTT=LAST_INSERT_ID();
 IF v_DaTra+p_SoTien=v_CanTra THEN
   UPDATE hoadon SET TrangThaiThanhToan='DA_THANH_TOAN',TrangThaiDonHang='DA_XAC_NHAN' WHERE MaHD=p_MaHD;
   UPDATE dat_lich d JOIN ct_hoadon ct ON ct.MaDatLich=d.MaDatLich
   SET d.TrangThai='DA_XAC_NHAN' WHERE ct.MaHD=p_MaHD AND d.TrangThai='CHO_THANH_TOAN';
 END IF;
 COMMIT;
END$$

DROP PROCEDURE IF EXISTS `SP_GUI_DANH_GIA`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `SP_GUI_DANH_GIA` (IN `p_MaDatLich` BIGINT UNSIGNED, IN `p_MaKH` BIGINT UNSIGNED, IN `p_SoSao` INT, IN `p_NhanXet` VARCHAR(1000), OUT `p_MaDanhGia` BIGINT UNSIGNED)   BEGIN
    DECLARE v_MaKH BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_MaLich BIGINT UNSIGNED;
    DECLARE v_MaWS BIGINT UNSIGNED;
    DECLARE v_CheckIn DATETIME;
    DECLARE v_TrangThai VARCHAR(30);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN ROLLBACK; RESIGNAL; END;

    IF p_SoSao IS NULL OR p_SoSao < 1 OR p_SoSao > 5 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'So sao phai tu 1 den 5';
    END IF;

    START TRANSACTION;
    -- Khoa dong dat lich de hai lan gui dong thoi khong cung vuot qua buoc kiem tra
    SELECT MaKH, MaLich, ThoiGianCheckIn, TrangThai
      INTO v_MaKH, v_MaLich, v_CheckIn, v_TrangThai
      FROM dat_lich WHERE MaDatLich = p_MaDatLich FOR UPDATE;

    IF v_MaKH IS NULL OR v_MaKH <> p_MaKH THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Khong tim thay luot dat cua ban';
    END IF;
    IF v_CheckIn IS NULL OR v_TrangThai = 'DA_HUY' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chi duoc danh gia sau khi da tham gia (da check-in)';
    END IF;
    IF EXISTS (SELECT 1 FROM danhgia_workshop WHERE MaDatLich = p_MaDatLich) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Luot dat nay da duoc danh gia';
    END IF;

    SELECT MaWS INTO v_MaWS FROM lich_workshop WHERE MaLich = v_MaLich;

    INSERT INTO danhgia_workshop (MaDatLich, MaKH, MaWS, SoSao, NhanXet)
    VALUES (p_MaDatLich, p_MaKH, v_MaWS, p_SoSao, NULLIF(TRIM(p_NhanXet), ''));
    SET p_MaDanhGia = LAST_INSERT_ID();
    COMMIT;
END$$

DROP PROCEDURE IF EXISTS `SP_HUY_DAT_LICH`$$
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

DROP PROCEDURE IF EXISTS `SP_HUY_DON_QUA_HAN`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `SP_HUY_DON_QUA_HAN` ()   BEGIN
  -- Khong huy hoa don co giao dich thanh cong (ke ca thanh toan mot phan): phai doi soat thu cong.
  UPDATE dat_lich d
  SET d.TrangThai='DA_HUY',d.GhiChu=LEFT(CONCAT(COALESCE(d.GhiChu,''),' [AUTO] Quá hạn thanh toán'),1000)
  WHERE d.TrangThai='CHO_THANH_TOAN' AND d.HanThanhToan IS NOT NULL AND d.HanThanhToan<=NOW()
    AND NOT EXISTS (SELECT 1 FROM ct_hoadon ct JOIN lsthanhtoan tt ON tt.MaHD=ct.MaHD
      WHERE ct.MaDatLich=d.MaDatLich AND tt.TrangThai='THANH_CONG' AND tt.LoaiGiaoDich='THANH_TOAN');

  -- Huy don mua ky gui qua han, KHONG thay doi kygui.DANG_BAN: mon hang duoc dat lai.
  UPDATE hoadon h
  JOIN ct_hoadon ct ON ct.MaHD=h.MaHD AND ct.MaKyGui IS NOT NULL
  SET h.TrangThaiDonHang='DA_HUY'
  WHERE h.TrangThaiThanhToan='CHUA_THANH_TOAN' AND h.TrangThaiDonHang='CHO_XU_LY'
    AND h.HanThanhToan IS NOT NULL AND h.HanThanhToan<=NOW()
    AND NOT EXISTS (SELECT 1 FROM lsthanhtoan tt WHERE tt.MaHD=h.MaHD AND tt.TrangThai='THANH_CONG');

  -- Huy hoa don workshop qua han ma chua co giao dich thanh cong.
  UPDATE hoadon h
  JOIN ct_hoadon ct ON ct.MaHD=h.MaHD AND ct.MaDatLich IS NOT NULL
  JOIN dat_lich d ON d.MaDatLich=ct.MaDatLich
  SET h.TrangThaiDonHang='DA_HUY'
  WHERE h.TrangThaiThanhToan='CHUA_THANH_TOAN' AND h.TrangThaiDonHang='CHO_XU_LY'
    AND h.HanThanhToan IS NOT NULL AND h.HanThanhToan<=NOW()
    AND d.TrangThai='DA_HUY'
    AND NOT EXISTS (SELECT 1 FROM lsthanhtoan tt WHERE tt.MaHD=h.MaHD AND tt.TrangThai='THANH_CONG');
END$$

DROP PROCEDURE IF EXISTS `SP_LAP_HOA_DON_WORKSHOP`$$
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

DROP PROCEDURE IF EXISTS `SP_TAO_DON_MUA_KY_GUI`$$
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

DROP PROCEDURE IF EXISTS `SP_TAO_YEU_CAU_KY_GUI`$$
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

DROP PROCEDURE IF EXISTS `SP_THANH_TOAN_KY_GUI`$$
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

DROP PROCEDURE IF EXISTS `SP_XAC_NHAN_KY_GUI`$$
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

-- --------------------------------------------------------

--
-- Table structure for table `ct_giohang_sanpham`
--

DROP TABLE IF EXISTS `ct_giohang_sanpham`;
CREATE TABLE `ct_giohang_sanpham` (
  `MaGioHang` bigint(20) UNSIGNED NOT NULL,
  `MaKyGui` bigint(20) UNSIGNED NOT NULL,
  `DonGia` decimal(15,0) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `ct_giohang_workshop`
--

DROP TABLE IF EXISTS `ct_giohang_workshop`;
CREATE TABLE `ct_giohang_workshop` (
  `MaGioHang` bigint(20) UNSIGNED NOT NULL,
  `MaLich` bigint(20) UNSIGNED NOT NULL,
  `SoNguoi` int(11) NOT NULL,
  `DonGia` decimal(15,0) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `ct_hoadon`
--

DROP TABLE IF EXISTS `ct_hoadon`;
CREATE TABLE `ct_hoadon` (
  `MaCTHD` bigint(20) UNSIGNED NOT NULL,
  `MaHD` bigint(20) UNSIGNED NOT NULL,
  `MaDatLich` bigint(20) UNSIGNED DEFAULT NULL,
  `MaKyGui` bigint(20) UNSIGNED DEFAULT NULL,
  `TenHang` varchar(200) NOT NULL,
  `SoLuong` int(11) NOT NULL,
  `DonGia` decimal(15,0) NOT NULL,
  `ThanhTien` decimal(15,0) GENERATED ALWAYS AS (`SoLuong` * `DonGia`) STORED,
  `TyLeHoaHong` decimal(5,2) DEFAULT NULL,
  `NgayBanGiao` datetime DEFAULT NULL,
  `MaNVBanGiao` bigint(20) UNSIGNED DEFAULT NULL
) ;

--
-- Dumping data for table `ct_hoadon`
--

INSERT INTO `ct_hoadon` (`MaCTHD`, `MaHD`, `MaDatLich`, `MaKyGui`, `TenHang`, `SoLuong`, `DonGia`, `TyLeHoaHong`, `NgayBanGiao`, `MaNVBanGiao`) VALUES
(1, 1, 2, NULL, 'Dat workshop #2', 1, 250000, NULL, NULL, NULL),
(2, 2, 3, NULL, 'Dat workshop #3', 1, 250000, NULL, NULL, NULL),
(3, 3, 5, NULL, 'Dat workshop #5', 1, 250000, NULL, NULL, NULL),
(4, 4, 6, NULL, 'Workshop: Cắm hoa', 2, 300000, NULL, NULL, NULL),
(5, 5, 7, NULL, 'Workshop: Cắm hoa', 1, 300000, NULL, NULL, NULL),
(6, 6, 8, NULL, 'Workshop: Làm gốm', 2, 350000, NULL, NULL, NULL),
(7, 7, 9, NULL, 'Workshop: Làm gốm', 3, 350000, NULL, NULL, NULL),
(8, 8, 10, NULL, 'Workshop: Làm gốm', 1, 350000, NULL, NULL, NULL),
(9, 9, 11, NULL, 'Workshop: Làm nến', 3, 280000, NULL, NULL, NULL),
(10, 10, 14, NULL, 'Dat workshop #14', 1, 350000, NULL, NULL, NULL),
(11, 11, 15, NULL, 'Dat workshop #15', 1, 280000, NULL, NULL, NULL),
(12, 12, 16, NULL, 'Dat workshop #16', 1, 380000, NULL, NULL, NULL),
(13, 13, NULL, 2, 'Bình gốm thủ công #5', 1, 180000, 10.00, NULL, NULL),
(14, 14, 17, NULL, 'Dat workshop #17', 1, 300000, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `ct_phieu_nhap`
--

DROP TABLE IF EXISTS `ct_phieu_nhap`;
CREATE TABLE `ct_phieu_nhap` (
  `MaCTNhap` bigint(20) UNSIGNED NOT NULL,
  `MaPhieuNhap` bigint(20) UNSIGNED NOT NULL,
  `MaNL` bigint(20) UNSIGNED NOT NULL,
  `SoLuong` decimal(15,3) NOT NULL,
  `DonGia` decimal(15,2) NOT NULL,
  `ThanhTien` decimal(18,0) GENERATED ALWAYS AS (round(`SoLuong` * `DonGia`,0)) STORED
) ;

-- --------------------------------------------------------

--
-- Table structure for table `ct_phieu_xuat`
--

DROP TABLE IF EXISTS `ct_phieu_xuat`;
CREATE TABLE `ct_phieu_xuat` (
  `MaCTXuat` bigint(20) UNSIGNED NOT NULL,
  `MaPhieuXuat` bigint(20) UNSIGNED NOT NULL,
  `MaNL` bigint(20) UNSIGNED NOT NULL,
  `SoLuong` decimal(15,3) NOT NULL,
  `DonGiaXuat` decimal(15,2) NOT NULL DEFAULT 0.00,
  `ThanhTien` decimal(18,0) GENERATED ALWAYS AS (round(`SoLuong` * `DonGiaXuat`,0)) STORED
) ;

-- --------------------------------------------------------

--
-- Table structure for table `cuahang`
--

DROP TABLE IF EXISTS `cuahang`;
CREATE TABLE `cuahang` (
  `MaCH` bigint(20) UNSIGNED NOT NULL,
  `TenCH` varchar(150) NOT NULL,
  `DiaChi` varchar(255) NOT NULL,
  `SDT` varchar(15) NOT NULL,
  `Email` varchar(150) DEFAULT NULL,
  `GioMoCua` time NOT NULL,
  `GioDongCua` time NOT NULL,
  `HinhAnh` varchar(500) DEFAULT NULL,
  `GioiThieu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cuoc_tro_chuyen`
--

DROP TABLE IF EXISTS `cuoc_tro_chuyen`;
CREATE TABLE `cuoc_tro_chuyen` (
  `MaCuocTroChuyen` bigint(20) UNSIGNED NOT NULL,
  `MaKH` bigint(20) UNSIGNED DEFAULT NULL,
  `MaPhien` varchar(100) NOT NULL,
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp(),
  `NgayKetThuc` datetime DEFAULT NULL,
  `TrangThai` enum('DANG_MO','DA_DONG') NOT NULL DEFAULT 'DANG_MO'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `danhgia_workshop`
--

DROP TABLE IF EXISTS `danhgia_workshop`;
CREATE TABLE `danhgia_workshop` (
  `MaDanhGia` bigint(20) UNSIGNED NOT NULL,
  `MaDatLich` bigint(20) UNSIGNED NOT NULL,
  `MaKH` bigint(20) UNSIGNED NOT NULL,
  `MaWS` bigint(20) UNSIGNED NOT NULL,
  `SoSao` tinyint(3) UNSIGNED NOT NULL,
  `NhanXet` varchar(1000) DEFAULT NULL,
  `NgayDanhGia` datetime NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `danhmuc_workshop`
--

DROP TABLE IF EXISTS `danhmuc_workshop`;
CREATE TABLE `danhmuc_workshop` (
  `MaDM` bigint(20) UNSIGNED NOT NULL,
  `TenDM` varchar(100) NOT NULL,
  `MoTa` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `danhmuc_workshop`
--

INSERT INTO `danhmuc_workshop` (`MaDM`, `TenDM`, `MoTa`) VALUES
(1, 'Làm gốm', 'Tạo hình và trang trí sản phẩm gốm.'),
(2, 'Làm nến', 'Làm nến thơm thủ công.'),
(3, 'Cắm hoa', 'Trải nghiệm cắm hoa và phối màu.'),
(4, 'Vẽ tranh', 'Trải nghiệm vẽ tranh sáng tạo.'),
(5, 'Làm bánh', 'Workshop lam banh thu cong'),
(6, 'Theu', 'Workshop theu thu cong');

-- --------------------------------------------------------

--
-- Table structure for table `dat_lich`
--

DROP TABLE IF EXISTS `dat_lich`;
CREATE TABLE `dat_lich` (
  `MaDatLich` bigint(20) UNSIGNED NOT NULL,
  `MaXacNhan` varchar(40) NOT NULL,
  `MaKH` bigint(20) UNSIGNED NOT NULL,
  `MaLich` bigint(20) UNSIGNED NOT NULL,
  `MaNVTao` bigint(20) UNSIGNED DEFAULT NULL,
  `KenhDat` enum('WEBSITE','TAI_QUAY') NOT NULL DEFAULT 'WEBSITE',
  `NgayDat` datetime NOT NULL DEFAULT current_timestamp(),
  `SoNguoi` int(11) NOT NULL,
  `DonGia` decimal(15,0) NOT NULL,
  `TongTien` decimal(15,0) GENERATED ALWAYS AS (`SoNguoi` * `DonGia`) STORED,
  `TrangThai` enum('CHO_THANH_TOAN','DA_XAC_NHAN','DA_HUY','HOAN_THANH') NOT NULL DEFAULT 'CHO_THANH_TOAN',
  `HanThanhToan` datetime DEFAULT NULL,
  `ThoiGianCheckIn` datetime DEFAULT NULL,
  `SoNguoiThucTe` int(11) DEFAULT NULL,
  `MaNVCheckIn` bigint(20) UNSIGNED DEFAULT NULL,
  `GhiChu` varchar(1000) DEFAULT NULL
) ;

--
-- Dumping data for table `dat_lich`
--

INSERT INTO `dat_lich` (`MaDatLich`, `MaXacNhan`, `MaKH`, `MaLich`, `MaNVTao`, `KenhDat`, `NgayDat`, `SoNguoi`, `DonGia`, `TrangThai`, `HanThanhToan`, `ThoiGianCheckIn`, `SoNguoiThucTe`, `MaNVCheckIn`, `GhiChu`) VALUES
(1, 'TEST_DL_001', 1, 1, NULL, 'WEBSITE', '2026-11-30 14:05:31', 2, 250000, 'DA_HUY', '2026-11-30 14:20:31', NULL, NULL, NULL, ' [AUTO] Quá hạn thanh toán'),
(2, 'aadae7a5daa307a84c609122b3eb6cb3', 2, 1, NULL, 'WEBSITE', '2026-11-30 14:19:35', 1, 250000, 'DA_HUY', '2026-11-30 14:34:35', NULL, NULL, NULL, ' [AUTO] Quá hạn thanh toán'),
(3, '19e5800a56595fb0785a9a67ba699129', 2, 1, NULL, 'WEBSITE', '2026-11-30 15:19:42', 1, 250000, 'DA_XAC_NHAN', '2026-11-30 15:34:42', NULL, NULL, NULL, NULL),
(4, 'de4687796ed10a840d460021aa13b00d', 2, 1, NULL, 'WEBSITE', '2026-12-07 18:05:39', 1, 250000, 'DA_HUY', '2026-12-07 18:20:39', NULL, NULL, NULL, NULL),
(5, '0dd6fb73b884d7de3e65aafb96dc9cf4', 2, 1, NULL, 'WEBSITE', '2026-12-07 18:07:43', 1, 250000, 'DA_XAC_NHAN', '2026-12-07 18:22:43', NULL, NULL, NULL, NULL),
(6, 'DEMO-SEAT-04', 3, 2, NULL, 'WEBSITE', '2026-12-10 00:14:52', 2, 300000, 'DA_XAC_NHAN', NULL, NULL, NULL, NULL, 'DEMO: da thanh toan'),
(7, 'DEMO-SEAT-05', 6, 2, NULL, 'WEBSITE', '2026-12-10 00:14:52', 1, 300000, 'DA_XAC_NHAN', NULL, NULL, NULL, NULL, 'DEMO: da thanh toan'),
(8, 'DEMO-SEAT-01', 3, 4, NULL, 'WEBSITE', '2026-12-10 00:14:52', 2, 350000, 'DA_XAC_NHAN', NULL, NULL, NULL, NULL, 'DEMO: da thanh toan'),
(9, 'DEMO-SEAT-02', 4, 4, NULL, 'WEBSITE', '2026-12-10 00:14:52', 3, 350000, 'DA_XAC_NHAN', NULL, NULL, NULL, NULL, 'DEMO: da thanh toan'),
(10, 'DEMO-SEAT-03', 5, 4, NULL, 'WEBSITE', '2026-12-10 00:14:52', 1, 350000, 'DA_XAC_NHAN', NULL, NULL, NULL, NULL, 'DEMO: da thanh toan'),
(11, 'DEMO-SEAT-06', 4, 5, NULL, 'WEBSITE', '2026-12-10 00:14:52', 3, 280000, 'DA_XAC_NHAN', NULL, NULL, NULL, NULL, 'DEMO: da thanh toan'),
(13, '8eb14f51d50bb61e3922a8ec97494a82', 2, 4, NULL, 'WEBSITE', '2026-12-10 00:17:48', 1, 350000, 'DA_HUY', '2026-12-10 00:32:48', NULL, NULL, NULL, NULL),
(14, '730fe0431b679c70a1d35883c4001029', 2, 4, NULL, 'WEBSITE', '2026-12-10 11:59:28', 1, 350000, 'DA_HUY', '2026-12-10 12:14:28', NULL, NULL, NULL, ' [AUTO] Quá hạn thanh toán'),
(15, '300b64ce493e90a3db267b1d524a3637', 2, 5, NULL, 'WEBSITE', '2026-12-10 11:59:38', 1, 280000, 'DA_HUY', '2026-12-10 12:14:38', NULL, NULL, NULL, ' [AUTO] Quá hạn thanh toán'),
(16, 'e114ea3310ef0eaf2a8c48079ef3baae', 2, 3, NULL, 'WEBSITE', '2026-12-10 11:59:46', 1, 380000, 'DA_HUY', '2026-12-10 12:14:46', NULL, NULL, NULL, ' [AUTO] Quá hạn thanh toán'),
(17, '92300e8cd87adc5cc2773c1c3cd2165f', 2, 2, NULL, 'WEBSITE', '2026-12-10 12:22:19', 1, 300000, 'DA_HUY', '2026-12-10 12:37:19', NULL, NULL, NULL, ' [AUTO] Quá hạn thanh toán');

-- --------------------------------------------------------

--
-- Table structure for table `dinhmuc_workshop`
--

DROP TABLE IF EXISTS `dinhmuc_workshop`;
CREATE TABLE `dinhmuc_workshop` (
  `MaWS` bigint(20) UNSIGNED NOT NULL,
  `MaNL` bigint(20) UNSIGNED NOT NULL,
  `SoLuongMoiNguoi` decimal(15,3) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `giohang`
--

DROP TABLE IF EXISTS `giohang`;
CREATE TABLE `giohang` (
  `MaGioHang` bigint(20) UNSIGNED NOT NULL,
  `MaKH` bigint(20) UNSIGNED NOT NULL,
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `giucho_kygui`
--

DROP TABLE IF EXISTS `giucho_kygui`;
CREATE TABLE `giucho_kygui` (
  `MaKyGui` bigint(20) UNSIGNED NOT NULL,
  `MaHD` bigint(20) UNSIGNED NOT NULL,
  `NgayGiu` datetime NOT NULL DEFAULT current_timestamp(),
  `HetHan` datetime NOT NULL
) ;

--
-- Dumping data for table `giucho_kygui`
--

INSERT INTO `giucho_kygui` (`MaKyGui`, `MaHD`, `NgayGiu`, `HetHan`) VALUES
(2, 13, '2026-12-10 12:11:24', '2026-12-10 12:26:24');

-- --------------------------------------------------------

--
-- Table structure for table `hoadon`
--

DROP TABLE IF EXISTS `hoadon`;
CREATE TABLE `hoadon` (
  `MaHD` bigint(20) UNSIGNED NOT NULL,
  `MaKH` bigint(20) UNSIGNED NOT NULL,
  `MaNV` bigint(20) UNSIGNED DEFAULT NULL,
  `KenhBan` enum('WEBSITE','TAI_QUAY') NOT NULL,
  `NgayLap` datetime NOT NULL DEFAULT current_timestamp(),
  `HanThanhToan` datetime DEFAULT NULL,
  `TongTien` decimal(15,0) NOT NULL,
  `GiamGia` decimal(15,0) NOT NULL DEFAULT 0,
  `SoTienPhaiTra` decimal(15,0) GENERATED ALWAYS AS (`TongTien` - `GiamGia`) STORED,
  `TrangThaiThanhToan` enum('CHUA_THANH_TOAN','DA_THANH_TOAN','DA_HOAN_TIEN') NOT NULL DEFAULT 'CHUA_THANH_TOAN',
  `TrangThaiDonHang` enum('CHO_XU_LY','DA_XAC_NHAN','SAN_SANG_NHAN','HOAN_THANH','DA_HUY') NOT NULL DEFAULT 'CHO_XU_LY',
  `HoTenNguoiNhan` varchar(100) DEFAULT NULL,
  `SDTNguoiNhan` varchar(15) DEFAULT NULL,
  `GhiChu` varchar(1000) DEFAULT NULL
) ;

--
-- Dumping data for table `hoadon`
--

INSERT INTO `hoadon` (`MaHD`, `MaKH`, `MaNV`, `KenhBan`, `NgayLap`, `HanThanhToan`, `TongTien`, `GiamGia`, `TrangThaiThanhToan`, `TrangThaiDonHang`, `HoTenNguoiNhan`, `SDTNguoiNhan`, `GhiChu`) VALUES
(1, 2, NULL, 'WEBSITE', '2026-11-30 14:33:42', '2026-11-30 14:34:35', 250000, 0, 'CHUA_THANH_TOAN', 'DA_HUY', NULL, NULL, NULL),
(2, 2, NULL, 'WEBSITE', '2026-11-30 15:21:39', '2026-11-30 15:34:42', 250000, 0, 'DA_THANH_TOAN', 'DA_XAC_NHAN', NULL, NULL, NULL),
(3, 2, NULL, 'WEBSITE', '2026-12-07 18:08:25', '2026-12-07 18:22:43', 250000, 0, 'DA_THANH_TOAN', 'DA_XAC_NHAN', NULL, NULL, NULL),
(4, 3, NULL, 'WEBSITE', '2026-12-10 00:14:52', NULL, 600000, 0, 'DA_THANH_TOAN', 'DA_XAC_NHAN', NULL, NULL, 'DEMO-INVOICE:DEMO-SEAT-04'),
(5, 6, NULL, 'WEBSITE', '2026-12-10 00:14:52', NULL, 300000, 0, 'DA_THANH_TOAN', 'DA_XAC_NHAN', NULL, NULL, 'DEMO-INVOICE:DEMO-SEAT-05'),
(6, 3, NULL, 'WEBSITE', '2026-12-10 00:14:52', NULL, 700000, 0, 'DA_THANH_TOAN', 'DA_XAC_NHAN', NULL, NULL, 'DEMO-INVOICE:DEMO-SEAT-01'),
(7, 4, NULL, 'WEBSITE', '2026-12-10 00:14:52', NULL, 1050000, 0, 'DA_THANH_TOAN', 'DA_XAC_NHAN', NULL, NULL, 'DEMO-INVOICE:DEMO-SEAT-02'),
(8, 5, NULL, 'WEBSITE', '2026-12-10 00:14:52', NULL, 350000, 0, 'DA_THANH_TOAN', 'DA_XAC_NHAN', NULL, NULL, 'DEMO-INVOICE:DEMO-SEAT-03'),
(9, 4, NULL, 'WEBSITE', '2026-12-10 00:14:52', NULL, 840000, 0, 'DA_THANH_TOAN', 'DA_XAC_NHAN', NULL, NULL, 'DEMO-INVOICE:DEMO-SEAT-06'),
(10, 2, NULL, 'WEBSITE', '2026-12-10 11:59:28', '2026-12-10 12:14:28', 350000, 0, 'CHUA_THANH_TOAN', 'DA_HUY', NULL, NULL, NULL),
(11, 2, NULL, 'WEBSITE', '2026-12-10 11:59:38', '2026-12-10 12:14:38', 280000, 0, 'CHUA_THANH_TOAN', 'DA_HUY', NULL, NULL, NULL),
(12, 2, NULL, 'WEBSITE', '2026-12-10 11:59:46', '2026-12-10 12:14:46', 380000, 0, 'CHUA_THANH_TOAN', 'DA_HUY', NULL, NULL, NULL),
(13, 2, NULL, 'WEBSITE', '2026-12-10 12:11:24', '2026-12-10 12:26:24', 180000, 0, 'CHUA_THANH_TOAN', 'DA_HUY', NULL, NULL, NULL),
(14, 2, NULL, 'WEBSITE', '2026-12-10 12:22:19', '2026-12-10 12:37:19', 300000, 0, 'CHUA_THANH_TOAN', 'DA_HUY', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `khachhang`
--

DROP TABLE IF EXISTS `khachhang`;
CREATE TABLE `khachhang` (
  `MaKH` bigint(20) UNSIGNED NOT NULL,
  `MaTK` bigint(20) UNSIGNED NOT NULL,
  `NgaySinh` date DEFAULT NULL,
  `GioiTinh` enum('NAM','NU','KHAC') DEFAULT NULL,
  `DiaChi` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `khachhang`
--

INSERT INTO `khachhang` (`MaKH`, `MaTK`, `NgaySinh`, `GioiTinh`, `DiaChi`) VALUES
(1, 1, '2004-05-15', 'NU', 'Thu Duc, TP HCM'),
(2, 2, '2010-06-09', 'NU', 'TP. Hồ Chí Minh'),
(3, 4, NULL, NULL, NULL),
(4, 5, NULL, NULL, NULL),
(5, 6, NULL, NULL, NULL),
(6, 7, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `kygui`
--

DROP TABLE IF EXISTS `kygui`;
CREATE TABLE `kygui` (
  `MaKyGui` bigint(20) UNSIGNED NOT NULL,
  `MaSPK` bigint(20) UNSIGNED NOT NULL,
  `MaNV` bigint(20) UNSIGNED DEFAULT NULL,
  `NgayYeuCau` datetime NOT NULL DEFAULT current_timestamp(),
  `KenhTiepNhan` enum('WEBSITE','TAI_QUAY') NOT NULL,
  `GiaDeXuat` decimal(15,0) DEFAULT NULL,
  `GiaBanCongKhai` decimal(15,0) DEFAULT NULL,
  `TyLeHoaHong` decimal(5,2) NOT NULL DEFAULT 10.00,
  `TienHoaHong` decimal(15,0) GENERATED ALWAYS AS (round(`GiaBanCongKhai` * `TyLeHoaHong` / 100,0)) STORED,
  `GiaThucNhan` decimal(15,0) GENERATED ALWAYS AS (`GiaBanCongKhai` - round(`GiaBanCongKhai` * `TyLeHoaHong` / 100,0)) STORED,
  `TrangThai` enum('CHO_DUYET','CHO_KHACH_XAC_NHAN','DANG_BAN','DA_BAN','TU_CHOI','DA_HUY') NOT NULL DEFAULT 'CHO_DUYET',
  `NgayKhachXacNhan` datetime DEFAULT NULL,
  `NgayDangBan` datetime DEFAULT NULL,
  `NgayBan` datetime DEFAULT NULL,
  `GhiChu` varchar(1000) DEFAULT NULL
) ;

--
-- Dumping data for table `kygui`
--

INSERT INTO `kygui` (`MaKyGui`, `MaSPK`, `MaNV`, `NgayYeuCau`, `KenhTiepNhan`, `GiaDeXuat`, `GiaBanCongKhai`, `TyLeHoaHong`, `TrangThai`, `NgayKhachXacNhan`, `NgayDangBan`, `NgayBan`, `GhiChu`) VALUES
(1, 1, NULL, '2026-12-10 11:55:04', 'TAI_QUAY', 180000, 180000, 10.00, 'DANG_BAN', '2026-12-10 11:55:04', '2026-12-10 11:55:04', NULL, 'DEMO: sản phẩm được đăng bán mẫu tại quầy'),
(2, 2, NULL, '2026-12-10 11:55:04', 'TAI_QUAY', 180000, 180000, 10.00, 'DANG_BAN', '2026-12-10 11:55:04', '2026-12-10 11:55:04', NULL, 'DEMO: sản phẩm được đăng bán mẫu tại quầy');

-- --------------------------------------------------------

--
-- Table structure for table `lichsu_sanpham`
--

DROP TABLE IF EXISTS `lichsu_sanpham`;
CREATE TABLE `lichsu_sanpham` (
  `MaLichSu` bigint(20) UNSIGNED NOT NULL,
  `MaSPK` bigint(20) UNSIGNED NOT NULL,
  `MaNV` bigint(20) UNSIGNED NOT NULL,
  `TrangThai` enum('TIEP_NHAN','CHO_NUNG','DANG_NUNG','CHO_TRANG_MEN','DANG_HOAN_THIEN','HOAN_THANH','DA_BAN_GIAO') NOT NULL,
  `ThoiGian` datetime NOT NULL DEFAULT current_timestamp(),
  `GhiChu` varchar(1000) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lich_workshop`
--

DROP TABLE IF EXISTS `lich_workshop`;
CREATE TABLE `lich_workshop` (
  `MaLich` bigint(20) UNSIGNED NOT NULL,
  `MaWS` bigint(20) UNSIGNED NOT NULL,
  `NgayToChuc` date NOT NULL,
  `GioBatDau` time NOT NULL,
  `GioKetThuc` time NOT NULL,
  `DiaDiem` varchar(255) DEFAULT NULL,
  `SoChoToiDa` int(11) NOT NULL,
  `GiaThamGia` decimal(15,0) NOT NULL,
  `TrangThai` enum('MO_DANG_KY','DONG_DANG_KY','DA_HUY','HOAN_THANH') NOT NULL DEFAULT 'MO_DANG_KY'
) ;

--
-- Dumping data for table `lich_workshop`
--

INSERT INTO `lich_workshop` (`MaLich`, `MaWS`, `NgayToChuc`, `GioBatDau`, `GioKetThuc`, `DiaDiem`, `SoChoToiDa`, `GiaThamGia`, `TrangThai`) VALUES
(1, 1, '2026-12-10', '09:00:00', '11:00:00', NULL, 10, 250000, 'MO_DANG_KY'),
(2, 3, '2026-12-18', '14:00:00', '15:30:00', 'Phong Workshop B - Atelier', 10, 300000, 'MO_DANG_KY'),
(3, 4, '2026-12-21', '09:00:00', '11:30:00', 'Bep Workshop - Atelier', 10, 380000, 'MO_DANG_KY'),
(4, 5, '2026-12-17', '09:00:00', '11:00:00', 'Phong Workshop A - Atelier', 12, 350000, 'MO_DANG_KY'),
(5, 6, '2026-12-19', '09:00:00', '10:30:00', 'Phong Workshop A - Atelier', 8, 280000, 'MO_DANG_KY'),
(6, 7, '2026-12-22', '14:00:00', '16:00:00', 'Phong Workshop A - Atelier', 10, 260000, 'MO_DANG_KY'),
(7, 8, '2026-12-20', '14:00:00', '16:00:00', 'Phong Workshop B - Atelier', 15, 320000, 'MO_DANG_KY');

-- --------------------------------------------------------

--
-- Table structure for table `lsthanhtoan`
--

DROP TABLE IF EXISTS `lsthanhtoan`;
CREATE TABLE `lsthanhtoan` (
  `MaTT` bigint(20) UNSIGNED NOT NULL,
  `MaHD` bigint(20) UNSIGNED NOT NULL,
  `MaYeuCau` varchar(100) NOT NULL,
  `NhaCungCap` varchar(50) DEFAULT NULL,
  `MaGiaoDich` varchar(150) DEFAULT NULL,
  `LoaiGiaoDich` enum('THANH_TOAN','HOAN_TIEN') NOT NULL DEFAULT 'THANH_TOAN',
  `NgayTT` datetime NOT NULL DEFAULT current_timestamp(),
  `SoTien` decimal(15,0) NOT NULL,
  `PhuongThuc` enum('TIEN_MAT','CHUYEN_KHOAN','VI_DIEN_TU','THE') NOT NULL,
  `TrangThai` enum('DANG_XU_LY','THANH_CONG','THAT_BAI') NOT NULL DEFAULT 'DANG_XU_LY',
  `NoiDung` varchar(1000) DEFAULT NULL
) ;

--
-- Dumping data for table `lsthanhtoan`
--

INSERT INTO `lsthanhtoan` (`MaTT`, `MaHD`, `MaYeuCau`, `NhaCungCap`, `MaGiaoDich`, `LoaiGiaoDich`, `NgayTT`, `SoTien`, `PhuongThuc`, `TrangThai`, `NoiDung`) VALUES
(4, 2, 'TEST-TT-003', NULL, NULL, 'THANH_TOAN', '2026-11-30 15:27:16', 250000, 'TIEN_MAT', 'THANH_CONG', 'Da xac nhan thu tien'),
(5, 3, 'TT-HD3-001', NULL, NULL, 'THANH_TOAN', '2026-12-07 18:10:39', 250000, 'TIEN_MAT', 'THANH_CONG', 'Da xac nhan thu tien'),
(6, 4, 'DEMO-PAY:DEMO-SEAT-04', NULL, NULL, 'THANH_TOAN', '2026-12-10 00:14:52', 600000, 'TIEN_MAT', 'THANH_CONG', 'DEMO: da thu tien'),
(7, 5, 'DEMO-PAY:DEMO-SEAT-05', NULL, NULL, 'THANH_TOAN', '2026-12-10 00:14:52', 300000, 'TIEN_MAT', 'THANH_CONG', 'DEMO: da thu tien'),
(8, 6, 'DEMO-PAY:DEMO-SEAT-01', NULL, NULL, 'THANH_TOAN', '2026-12-10 00:14:52', 700000, 'TIEN_MAT', 'THANH_CONG', 'DEMO: da thu tien'),
(9, 7, 'DEMO-PAY:DEMO-SEAT-02', NULL, NULL, 'THANH_TOAN', '2026-12-10 00:14:52', 1050000, 'TIEN_MAT', 'THANH_CONG', 'DEMO: da thu tien'),
(10, 8, 'DEMO-PAY:DEMO-SEAT-03', NULL, NULL, 'THANH_TOAN', '2026-12-10 00:14:52', 350000, 'TIEN_MAT', 'THANH_CONG', 'DEMO: da thu tien'),
(11, 9, 'DEMO-PAY:DEMO-SEAT-06', NULL, NULL, 'THANH_TOAN', '2026-12-10 00:14:52', 840000, 'TIEN_MAT', 'THANH_CONG', 'DEMO: da thu tien');

-- --------------------------------------------------------

--
-- Table structure for table `nguyenlieu`
--

DROP TABLE IF EXISTS `nguyenlieu`;
CREATE TABLE `nguyenlieu` (
  `MaNL` bigint(20) UNSIGNED NOT NULL,
  `TenNL` varchar(150) NOT NULL,
  `LoaiNL` varchar(100) DEFAULT NULL,
  `DonViTinh` varchar(30) NOT NULL,
  `MucTonToiThieu` decimal(15,3) NOT NULL DEFAULT 0.000,
  `TrangThai` enum('DANG_SU_DUNG','NGUNG_SU_DUNG') NOT NULL DEFAULT 'DANG_SU_DUNG',
  `GhiChu` varchar(1000) DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `nhanvien`
--

DROP TABLE IF EXISTS `nhanvien`;
CREATE TABLE `nhanvien` (
  `MaNV` bigint(20) UNSIGNED NOT NULL,
  `MaTK` bigint(20) UNSIGNED NOT NULL,
  `NgayVaoLam` date NOT NULL,
  `TrangThaiLamViec` enum('DANG_LAM','DA_NGHI') NOT NULL DEFAULT 'DANG_LAM'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nhanvien`
--

INSERT INTO `nhanvien` (`MaNV`, `MaTK`, `NgayVaoLam`, `TrangThaiLamViec`) VALUES
(1, 3, '2026-11-30', 'DANG_LAM');

-- --------------------------------------------------------

--
-- Table structure for table `phieu_nhap`
--

DROP TABLE IF EXISTS `phieu_nhap`;
CREATE TABLE `phieu_nhap` (
  `MaPhieuNhap` bigint(20) UNSIGNED NOT NULL,
  `MaNV` bigint(20) UNSIGNED NOT NULL,
  `NhaCungCap` varchar(200) DEFAULT NULL,
  `NgayNhap` datetime NOT NULL DEFAULT current_timestamp(),
  `TrangThai` enum('NHAP','DA_GHI_SO','DA_HUY') NOT NULL DEFAULT 'NHAP',
  `GhiChu` varchar(1000) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `phieu_xuat`
--

DROP TABLE IF EXISTS `phieu_xuat`;
CREATE TABLE `phieu_xuat` (
  `MaPhieuXuat` bigint(20) UNSIGNED NOT NULL,
  `MaNV` bigint(20) UNSIGNED NOT NULL,
  `MaLich` bigint(20) UNSIGNED DEFAULT NULL,
  `NgayXuat` datetime NOT NULL DEFAULT current_timestamp(),
  `LyDo` enum('WORKSHOP','HU_HONG','KHAC') NOT NULL DEFAULT 'WORKSHOP',
  `TrangThai` enum('NHAP','DA_GHI_SO','DA_HUY') NOT NULL DEFAULT 'NHAP',
  `GhiChu` varchar(1000) DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `sanpham_khach`
--

DROP TABLE IF EXISTS `sanpham_khach`;
CREATE TABLE `sanpham_khach` (
  `MaSPK` bigint(20) UNSIGNED NOT NULL,
  `MaDatLich` bigint(20) UNSIGNED NOT NULL,
  `TenSP` varchar(150) NOT NULL,
  `HinhAnh` varchar(500) DEFAULT NULL,
  `NgayTiepNhan` datetime NOT NULL DEFAULT current_timestamp(),
  `TrangThaiXuLy` enum('TIEP_NHAN','CHO_NUNG','DANG_NUNG','CHO_TRANG_MEN','DANG_HOAN_THIEN','HOAN_THANH','DA_BAN_GIAO') NOT NULL DEFAULT 'TIEP_NHAN',
  `NgayHenNhan` date DEFAULT NULL,
  `NgayBanGiao` datetime DEFAULT NULL,
  `GhiChu` varchar(1000) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sanpham_khach`
--

INSERT INTO `sanpham_khach` (`MaSPK`, `MaDatLich`, `TenSP`, `HinhAnh`, `NgayTiepNhan`, `TrangThaiXuLy`, `NgayHenNhan`, `NgayBanGiao`, `GhiChu`) VALUES
(1, 3, 'Bình gốm thủ công #3', '../assets/img/gom.jpg', '2026-12-10 11:55:04', 'HOAN_THANH', NULL, NULL, 'DEMO: thành phẩm mẫu đã hoàn thiện (chỉ dùng local)'),
(2, 5, 'Bình gốm thủ công #5', '../assets/img/gom.jpg', '2026-12-10 11:55:04', 'HOAN_THANH', NULL, NULL, 'DEMO: thành phẩm mẫu đã hoàn thiện (chỉ dùng local)');

-- --------------------------------------------------------

--
-- Table structure for table `su_dung_nguyenlieu`
--

DROP TABLE IF EXISTS `su_dung_nguyenlieu`;
CREATE TABLE `su_dung_nguyenlieu` (
  `MaSuDung` bigint(20) UNSIGNED NOT NULL,
  `MaLich` bigint(20) UNSIGNED NOT NULL,
  `MaSPK` bigint(20) UNSIGNED DEFAULT NULL,
  `MaNL` bigint(20) UNSIGNED NOT NULL,
  `MaNV` bigint(20) UNSIGNED NOT NULL,
  `SoLuongSuDung` decimal(15,3) NOT NULL,
  `DonGiaTaiThoiDiem` decimal(15,2) NOT NULL DEFAULT 0.00,
  `NgayGhiNhan` datetime NOT NULL DEFAULT current_timestamp(),
  `GhiChu` varchar(1000) DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `taikhoan`
--

DROP TABLE IF EXISTS `taikhoan`;
CREATE TABLE `taikhoan` (
  `MaTK` bigint(20) UNSIGNED NOT NULL,
  `HoTen` varchar(100) NOT NULL,
  `Email` varchar(150) NOT NULL,
  `SDT` varchar(15) DEFAULT NULL,
  `MatKhau` varchar(255) NOT NULL,
  `VaiTro` enum('ADMIN','NHAN_VIEN','KHACH_HANG') NOT NULL DEFAULT 'KHACH_HANG',
  `TrangThai` enum('HOAT_DONG','BI_KHOA') NOT NULL DEFAULT 'HOAT_DONG',
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `taikhoan`
--

INSERT INTO `taikhoan` (`MaTK`, `HoTen`, `Email`, `SDT`, `MatKhau`, `VaiTro`, `TrangThai`, `NgayTao`) VALUES
(1, 'Nguyen Thi A', 'demobf4ef50e@example.com', '0912345678', '$2y$10$ZvaRjOYIwCnGw0ThqPdUY.MB7K6vaCuB9eEpAyZzp7TlvZwrhwOR6', 'KHACH_HANG', 'HOAT_DONG', '2026-11-30 13:22:19'),
(2, 'Nguyễn Minh Anh', 'kh@gmail.com', '0912345678', '$2y$10$w7B1/IP06sfuWl7G.esy4.gzp3TtNlblLasm2rOe6OLNYW64jQkUi', 'KHACH_HANG', 'HOAT_DONG', '2026-11-30 14:18:21'),
(3, 'Nhan Vien Test', 'nv@gmail.com', '0901234567', '$2y$10$fDlqq0tZk5vxlq0UwH.sx.uBqJjZZPsiDchmmYig3NU/YYWWdo4L6', 'NHAN_VIEN', 'HOAT_DONG', '2026-11-30 14:22:32'),
(4, 'Khach demo 01', 'demo-seat-01@example.invalid', NULL, 'DEMO_DISABLED_NO_LOGIN', 'KHACH_HANG', 'BI_KHOA', '2026-12-10 00:14:52'),
(5, 'Khach demo 02', 'demo-seat-02@example.invalid', NULL, 'DEMO_DISABLED_NO_LOGIN', 'KHACH_HANG', 'BI_KHOA', '2026-12-10 00:14:52'),
(6, 'Khach demo 03', 'demo-seat-03@example.invalid', NULL, 'DEMO_DISABLED_NO_LOGIN', 'KHACH_HANG', 'BI_KHOA', '2026-12-10 00:14:52'),
(7, 'Khach demo 04', 'demo-seat-04@example.invalid', NULL, 'DEMO_DISABLED_NO_LOGIN', 'KHACH_HANG', 'BI_KHOA', '2026-12-10 00:14:52');

-- --------------------------------------------------------

--
-- Table structure for table `thanhtoan_kygui`
--

DROP TABLE IF EXISTS `thanhtoan_kygui`;
CREATE TABLE `thanhtoan_kygui` (
  `MaTTKyGui` bigint(20) UNSIGNED NOT NULL,
  `MaKyGui` bigint(20) UNSIGNED NOT NULL,
  `MaCTHD` bigint(20) UNSIGNED NOT NULL,
  `MaNV` bigint(20) UNSIGNED DEFAULT NULL,
  `SoTien` decimal(15,0) NOT NULL,
  `NgayThanhToan` datetime DEFAULT NULL,
  `PhuongThuc` enum('TIEN_MAT','CHUYEN_KHOAN') DEFAULT NULL,
  `TrangThai` enum('CHO_THANH_TOAN','DA_THANH_TOAN','DA_HUY') NOT NULL DEFAULT 'CHO_THANH_TOAN',
  `MaGiaoDich` varchar(150) DEFAULT NULL,
  `NoiDung` varchar(1000) DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `tin_nhan`
--

DROP TABLE IF EXISTS `tin_nhan`;
CREATE TABLE `tin_nhan` (
  `MaTinNhan` bigint(20) UNSIGNED NOT NULL,
  `MaCuocTroChuyen` bigint(20) UNSIGNED NOT NULL,
  `MaTK` bigint(20) UNSIGNED DEFAULT NULL,
  `NguoiGui` enum('KHACH_HANG','NHAN_VIEN','BOT') NOT NULL,
  `NoiDung` text NOT NULL,
  `ThoiGianGui` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_giohang_chitiet`
-- (See below for the actual view)
--
DROP VIEW IF EXISTS `v_giohang_chitiet`;
CREATE TABLE `v_giohang_chitiet` (
`MaGioHang` bigint(20) unsigned
,`MaKH` bigint(20) unsigned
,`LoaiHang` varchar(8)
,`MaThamChieu` bigint(20) unsigned
,`TenHang` varchar(150)
,`HinhAnh` varchar(500)
,`SoLuong` int(11)
,`DonGia` decimal(15,0)
,`ThanhTien` decimal(25,0)
,`NgayToChuc` date
,`GioBatDau` time
,`GioKetThuc` time
,`TrangThaiNguon` varchar(18)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_tonkho`
-- (See below for the actual view)
--
DROP VIEW IF EXISTS `v_tonkho`;
CREATE TABLE `v_tonkho` (
`MaNL` bigint(20) unsigned
,`TenNL` varchar(150)
,`DonViTinh` varchar(30)
,`MucTonToiThieu` decimal(15,3)
,`TongNhap` decimal(37,3)
,`TongXuat` decimal(37,3)
,`SoLuongTon` decimal(38,3)
);

-- --------------------------------------------------------

--
-- Table structure for table `workshop`
--

DROP TABLE IF EXISTS `workshop`;
CREATE TABLE `workshop` (
  `MaWS` bigint(20) UNSIGNED NOT NULL,
  `MaDM` bigint(20) UNSIGNED NOT NULL,
  `TenWS` varchar(150) NOT NULL,
  `MoTa` text DEFAULT NULL,
  `HinhAnh` varchar(500) DEFAULT NULL,
  `GiaThamKhao` decimal(15,0) NOT NULL DEFAULT 0,
  `ThoiLuong` int(11) NOT NULL,
  `CanHoanThien` tinyint(1) NOT NULL DEFAULT 0,
  `ChoPhepKyGuiOnline` tinyint(1) NOT NULL DEFAULT 0,
  `TrangThai` enum('DANG_MO','TAM_NGUNG') NOT NULL DEFAULT 'DANG_MO'
) ;

--
-- Dumping data for table `workshop`
--

INSERT INTO `workshop` (`MaWS`, `MaDM`, `TenWS`, `MoTa`, `HinhAnh`, `GiaThamKhao`, `ThoiLuong`, `CanHoanThien`, `ChoPhepKyGuiOnline`, `TrangThai`) VALUES
(1, 1, 'Workshop Lam Gom', 'Trai nghiem lam gom', NULL, 250000, 120, 0, 1, 'DANG_MO'),
(2, 2, 'Workshop Lam Nen', 'Trai nghiem lam nen', NULL, 200000, 90, 0, 1, 'DANG_MO'),
(3, 3, 'Cắm hoa', 'Tu tay cam hoa va phoi mau', NULL, 300000, 90, 0, 1, 'DANG_MO'),
(4, 5, 'Làm bánh', 'Lam va trang tri banh ngot', NULL, 380000, 150, 0, 1, 'DANG_MO'),
(5, 1, 'Làm gốm', 'Nan va trang tri gom thu cong', NULL, 350000, 120, 0, 1, 'DANG_MO'),
(6, 2, 'Làm nến', 'Làm nến thom thu cong', NULL, 280000, 90, 0, 1, 'DANG_MO'),
(7, 6, 'Thêu tay', 'Thêu tay co ban', NULL, 260000, 120, 0, 1, 'DANG_MO'),
(8, 4, 'Vẽ tranh', 'Vẽ tranh acrylic cho nguoi moi', NULL, 320000, 120, 0, 1, 'DANG_MO');

-- --------------------------------------------------------

--
-- Table structure for table `yeucau_chuyenkhoan`
--

DROP TABLE IF EXISTS `yeucau_chuyenkhoan`;
CREATE TABLE `yeucau_chuyenkhoan` (
  `MaYeuCau` bigint(20) UNSIGNED NOT NULL,
  `MaHD` bigint(20) UNSIGNED NOT NULL,
  `MaKH` bigint(20) UNSIGNED NOT NULL,
  `MaThamChieu` varchar(100) NOT NULL,
  `NoiDung` varchar(255) DEFAULT NULL,
  `NgayGui` datetime NOT NULL DEFAULT current_timestamp(),
  `TrangThai` enum('CHO_DOI_SOAT','DA_XAC_NHAN','TU_CHOI') NOT NULL DEFAULT 'CHO_DOI_SOAT',
  `MaNVXacNhan` bigint(20) UNSIGNED DEFAULT NULL,
  `NgayXuLy` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `yeucau_hotro`
--

DROP TABLE IF EXISTS `yeucau_hotro`;
CREATE TABLE `yeucau_hotro` (
  `MaYeuCau` bigint(20) UNSIGNED NOT NULL,
  `MaCuocTroChuyen` bigint(20) UNSIGNED NOT NULL,
  `MaNV` bigint(20) UNSIGNED DEFAULT NULL,
  `LyDo` varchar(1000) DEFAULT NULL,
  `NgayYeuCau` datetime NOT NULL DEFAULT current_timestamp(),
  `NgayTiepNhan` datetime DEFAULT NULL,
  `NgayHoanTat` datetime DEFAULT NULL,
  `TrangThai` enum('CHO_TIEP_NHAN','DANG_XU_LY','HOAN_THANH','DA_HUY') NOT NULL DEFAULT 'CHO_TIEP_NHAN'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure for view `v_giohang_chitiet`
--
DROP TABLE IF EXISTS `v_giohang_chitiet`;

DROP VIEW IF EXISTS `v_giohang_chitiet`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_giohang_chitiet`  AS SELECT `gh`.`MaGioHang` AS `MaGioHang`, `gh`.`MaKH` AS `MaKH`, 'WORKSHOP' AS `LoaiHang`, `ct`.`MaLich` AS `MaThamChieu`, `ws`.`TenWS` AS `TenHang`, `ws`.`HinhAnh` AS `HinhAnh`, `ct`.`SoNguoi` AS `SoLuong`, `ct`.`DonGia` AS `DonGia`, `ct`.`SoNguoi`* `ct`.`DonGia` AS `ThanhTien`, `lich`.`NgayToChuc` AS `NgayToChuc`, `lich`.`GioBatDau` AS `GioBatDau`, `lich`.`GioKetThuc` AS `GioKetThuc`, `lich`.`TrangThai` AS `TrangThaiNguon` FROM (((`giohang` `gh` join `ct_giohang_workshop` `ct` on(`ct`.`MaGioHang` = `gh`.`MaGioHang`)) join `lich_workshop` `lich` on(`lich`.`MaLich` = `ct`.`MaLich`)) join `workshop` `ws` on(`ws`.`MaWS` = `lich`.`MaWS`))union all select `gh`.`MaGioHang` AS `MaGioHang`,`gh`.`MaKH` AS `MaKH`,'SAN_PHAM' AS `LoaiHang`,`ct`.`MaKyGui` AS `MaThamChieu`,`sp`.`TenSP` AS `TenHang`,`sp`.`HinhAnh` AS `HinhAnh`,1 AS `SoLuong`,`ct`.`DonGia` AS `DonGia`,`ct`.`DonGia` AS `ThanhTien`,NULL AS `NgayToChuc`,NULL AS `GioBatDau`,NULL AS `GioKetThuc`,`kg`.`TrangThai` AS `TrangThaiNguon` from (((`giohang` `gh` join `ct_giohang_sanpham` `ct` on(`ct`.`MaGioHang` = `gh`.`MaGioHang`)) join `kygui` `kg` on(`kg`.`MaKyGui` = `ct`.`MaKyGui`)) join `sanpham_khach` `sp` on(`sp`.`MaSPK` = `kg`.`MaSPK`))  ;

-- --------------------------------------------------------

--
-- Structure for view `v_tonkho`
--
DROP TABLE IF EXISTS `v_tonkho`;

DROP VIEW IF EXISTS `v_tonkho`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_tonkho`  AS SELECT `nl`.`MaNL` AS `MaNL`, `nl`.`TenNL` AS `TenNL`, `nl`.`DonViTinh` AS `DonViTinh`, `nl`.`MucTonToiThieu` AS `MucTonToiThieu`, coalesce(`nhap`.`TongNhap`,0) AS `TongNhap`, coalesce(`xuat`.`TongXuat`,0) AS `TongXuat`, coalesce(`nhap`.`TongNhap`,0) - coalesce(`xuat`.`TongXuat`,0) AS `SoLuongTon` FROM ((`nguyenlieu` `nl` left join (select `ct`.`MaNL` AS `MaNL`,sum(`ct`.`SoLuong`) AS `TongNhap` from (`ct_phieu_nhap` `ct` join `phieu_nhap` `pn` on(`pn`.`MaPhieuNhap` = `ct`.`MaPhieuNhap`)) where `pn`.`TrangThai` = 'DA_GHI_SO' group by `ct`.`MaNL`) `nhap` on(`nhap`.`MaNL` = `nl`.`MaNL`)) left join (select `ct`.`MaNL` AS `MaNL`,sum(`ct`.`SoLuong`) AS `TongXuat` from (`ct_phieu_xuat` `ct` join `phieu_xuat` `px` on(`px`.`MaPhieuXuat` = `ct`.`MaPhieuXuat`)) where `px`.`TrangThai` = 'DA_GHI_SO' group by `ct`.`MaNL`) `xuat` on(`xuat`.`MaNL` = `nl`.`MaNL`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ct_giohang_sanpham`
--
ALTER TABLE `ct_giohang_sanpham`
  ADD PRIMARY KEY (`MaGioHang`,`MaKyGui`),
  ADD KEY `fk_ghsp_kygui` (`MaKyGui`);

--
-- Indexes for table `ct_giohang_workshop`
--
ALTER TABLE `ct_giohang_workshop`
  ADD PRIMARY KEY (`MaGioHang`,`MaLich`),
  ADD KEY `fk_ghws_lich` (`MaLich`);

--
-- Indexes for table `ct_hoadon`
--
ALTER TABLE `ct_hoadon`
  ADD PRIMARY KEY (`MaCTHD`),
  ADD UNIQUE KEY `uq_cthd_datlich` (`MaDatLich`),
  ADD UNIQUE KEY `uq_cthd_kygui` (`MaHD`,`MaKyGui`),
  ADD KEY `fk_cthd_kg` (`MaKyGui`),
  ADD KEY `fk_cthd_bangiao` (`MaNVBanGiao`);

--
-- Indexes for table `ct_phieu_nhap`
--
ALTER TABLE `ct_phieu_nhap`
  ADD PRIMARY KEY (`MaCTNhap`),
  ADD UNIQUE KEY `uq_ctpn_nguyenlieu` (`MaPhieuNhap`,`MaNL`),
  ADD KEY `fk_ctpn_nl` (`MaNL`);

--
-- Indexes for table `ct_phieu_xuat`
--
ALTER TABLE `ct_phieu_xuat`
  ADD PRIMARY KEY (`MaCTXuat`),
  ADD UNIQUE KEY `uq_ctpx_nguyenlieu` (`MaPhieuXuat`,`MaNL`),
  ADD KEY `fk_ctpx_nl` (`MaNL`);

--
-- Indexes for table `cuahang`
--
ALTER TABLE `cuahang`
  ADD PRIMARY KEY (`MaCH`);

--
-- Indexes for table `cuoc_tro_chuyen`
--
ALTER TABLE `cuoc_tro_chuyen`
  ADD PRIMARY KEY (`MaCuocTroChuyen`),
  ADD UNIQUE KEY `uq_chat_phien` (`MaPhien`),
  ADD KEY `fk_chat_khach` (`MaKH`);

--
-- Indexes for table `danhgia_workshop`
--
ALTER TABLE `danhgia_workshop`
  ADD PRIMARY KEY (`MaDanhGia`),
  ADD UNIQUE KEY `uq_dg_datlich` (`MaDatLich`),
  ADD KEY `idx_dg_ws` (`MaWS`),
  ADD KEY `idx_dg_kh` (`MaKH`);

--
-- Indexes for table `danhmuc_workshop`
--
ALTER TABLE `danhmuc_workshop`
  ADD PRIMARY KEY (`MaDM`),
  ADD UNIQUE KEY `uq_dmws_ten` (`TenDM`);

--
-- Indexes for table `dat_lich`
--
ALTER TABLE `dat_lich`
  ADD PRIMARY KEY (`MaDatLich`),
  ADD UNIQUE KEY `uq_dl_maxacnhan` (`MaXacNhan`),
  ADD KEY `fk_dl_khach` (`MaKH`),
  ADD KEY `fk_dl_nvtao` (`MaNVTao`),
  ADD KEY `fk_dl_nvcheckin` (`MaNVCheckIn`),
  ADD KEY `idx_dl_giucho` (`MaLich`,`TrangThai`,`HanThanhToan`);

--
-- Indexes for table `dinhmuc_workshop`
--
ALTER TABLE `dinhmuc_workshop`
  ADD PRIMARY KEY (`MaWS`,`MaNL`),
  ADD KEY `fk_dm_nl` (`MaNL`);

--
-- Indexes for table `giohang`
--
ALTER TABLE `giohang`
  ADD PRIMARY KEY (`MaGioHang`),
  ADD UNIQUE KEY `uq_gh_khach` (`MaKH`);

--
-- Indexes for table `giucho_kygui`
--
ALTER TABLE `giucho_kygui`
  ADD PRIMARY KEY (`MaKyGui`),
  ADD KEY `fk_giucho_hd` (`MaHD`);

--
-- Indexes for table `hoadon`
--
ALTER TABLE `hoadon`
  ADD PRIMARY KEY (`MaHD`),
  ADD KEY `fk_hd_khach` (`MaKH`),
  ADD KEY `fk_hd_nv` (`MaNV`),
  ADD KEY `idx_hd_ngay` (`NgayLap`);

--
-- Indexes for table `khachhang`
--
ALTER TABLE `khachhang`
  ADD PRIMARY KEY (`MaKH`),
  ADD UNIQUE KEY `uq_kh_taikhoan` (`MaTK`);

--
-- Indexes for table `kygui`
--
ALTER TABLE `kygui`
  ADD PRIMARY KEY (`MaKyGui`),
  ADD UNIQUE KEY `uq_kg_sanpham` (`MaSPK`),
  ADD KEY `fk_kg_nv` (`MaNV`);

--
-- Indexes for table `lichsu_sanpham`
--
ALTER TABLE `lichsu_sanpham`
  ADD PRIMARY KEY (`MaLichSu`),
  ADD KEY `fk_lssp_sanpham` (`MaSPK`),
  ADD KEY `fk_lssp_nv` (`MaNV`);

--
-- Indexes for table `lich_workshop`
--
ALTER TABLE `lich_workshop`
  ADD PRIMARY KEY (`MaLich`),
  ADD KEY `fk_lich_ws` (`MaWS`),
  ADD KEY `idx_lich_ngay` (`NgayToChuc`,`TrangThai`);

--
-- Indexes for table `lsthanhtoan`
--
ALTER TABLE `lsthanhtoan`
  ADD PRIMARY KEY (`MaTT`),
  ADD UNIQUE KEY `uq_tt_yeucau` (`MaYeuCau`),
  ADD UNIQUE KEY `uq_tt_giaodich` (`NhaCungCap`,`MaGiaoDich`),
  ADD KEY `fk_tt_hd` (`MaHD`);

--
-- Indexes for table `nguyenlieu`
--
ALTER TABLE `nguyenlieu`
  ADD PRIMARY KEY (`MaNL`);

--
-- Indexes for table `nhanvien`
--
ALTER TABLE `nhanvien`
  ADD PRIMARY KEY (`MaNV`),
  ADD UNIQUE KEY `uq_nv_taikhoan` (`MaTK`);

--
-- Indexes for table `phieu_nhap`
--
ALTER TABLE `phieu_nhap`
  ADD PRIMARY KEY (`MaPhieuNhap`),
  ADD KEY `fk_pn_nv` (`MaNV`);

--
-- Indexes for table `phieu_xuat`
--
ALTER TABLE `phieu_xuat`
  ADD PRIMARY KEY (`MaPhieuXuat`),
  ADD KEY `fk_px_nv` (`MaNV`),
  ADD KEY `fk_px_lich` (`MaLich`);

--
-- Indexes for table `sanpham_khach`
--
ALTER TABLE `sanpham_khach`
  ADD PRIMARY KEY (`MaSPK`),
  ADD KEY `fk_spk_datlich` (`MaDatLich`);

--
-- Indexes for table `su_dung_nguyenlieu`
--
ALTER TABLE `su_dung_nguyenlieu`
  ADD PRIMARY KEY (`MaSuDung`),
  ADD KEY `fk_sdnl_lich` (`MaLich`),
  ADD KEY `fk_sdnl_sp` (`MaSPK`),
  ADD KEY `fk_sdnl_nl` (`MaNL`),
  ADD KEY `fk_sdnl_nv` (`MaNV`);

--
-- Indexes for table `taikhoan`
--
ALTER TABLE `taikhoan`
  ADD PRIMARY KEY (`MaTK`),
  ADD UNIQUE KEY `uq_tk_email` (`Email`);

--
-- Indexes for table `thanhtoan_kygui`
--
ALTER TABLE `thanhtoan_kygui`
  ADD PRIMARY KEY (`MaTTKyGui`),
  ADD UNIQUE KEY `uq_ttkg_kygui` (`MaKyGui`),
  ADD UNIQUE KEY `uq_ttkg_cthd` (`MaCTHD`),
  ADD KEY `fk_ttkg_nv` (`MaNV`);

--
-- Indexes for table `tin_nhan`
--
ALTER TABLE `tin_nhan`
  ADD PRIMARY KEY (`MaTinNhan`),
  ADD KEY `fk_tn_taikhoan` (`MaTK`),
  ADD KEY `idx_tn_thoigian` (`MaCuocTroChuyen`,`ThoiGianGui`,`MaTinNhan`);

--
-- Indexes for table `workshop`
--
ALTER TABLE `workshop`
  ADD PRIMARY KEY (`MaWS`),
  ADD KEY `fk_ws_danhmuc` (`MaDM`);

--
-- Indexes for table `yeucau_chuyenkhoan`
--
ALTER TABLE `yeucau_chuyenkhoan`
  ADD PRIMARY KEY (`MaYeuCau`),
  ADD UNIQUE KEY `uq_yc_ck_mahd` (`MaHD`),
  ADD KEY `ix_yc_ck_status` (`TrangThai`,`NgayGui`),
  ADD KEY `fk_yc_ck_kh` (`MaKH`),
  ADD KEY `fk_yc_ck_nv` (`MaNVXacNhan`);

--
-- Indexes for table `yeucau_hotro`
--
ALTER TABLE `yeucau_hotro`
  ADD PRIMARY KEY (`MaYeuCau`),
  ADD KEY `fk_ht_chat` (`MaCuocTroChuyen`),
  ADD KEY `fk_ht_nv` (`MaNV`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ct_hoadon`
--
ALTER TABLE `ct_hoadon`
  MODIFY `MaCTHD` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ct_phieu_nhap`
--
ALTER TABLE `ct_phieu_nhap`
  MODIFY `MaCTNhap` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ct_phieu_xuat`
--
ALTER TABLE `ct_phieu_xuat`
  MODIFY `MaCTXuat` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cuahang`
--
ALTER TABLE `cuahang`
  MODIFY `MaCH` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cuoc_tro_chuyen`
--
ALTER TABLE `cuoc_tro_chuyen`
  MODIFY `MaCuocTroChuyen` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `danhgia_workshop`
--
ALTER TABLE `danhgia_workshop`
  MODIFY `MaDanhGia` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `danhmuc_workshop`
--
ALTER TABLE `danhmuc_workshop`
  MODIFY `MaDM` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `dat_lich`
--
ALTER TABLE `dat_lich`
  MODIFY `MaDatLich` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `giohang`
--
ALTER TABLE `giohang`
  MODIFY `MaGioHang` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hoadon`
--
ALTER TABLE `hoadon`
  MODIFY `MaHD` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `khachhang`
--
ALTER TABLE `khachhang`
  MODIFY `MaKH` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `kygui`
--
ALTER TABLE `kygui`
  MODIFY `MaKyGui` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lichsu_sanpham`
--
ALTER TABLE `lichsu_sanpham`
  MODIFY `MaLichSu` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lich_workshop`
--
ALTER TABLE `lich_workshop`
  MODIFY `MaLich` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lsthanhtoan`
--
ALTER TABLE `lsthanhtoan`
  MODIFY `MaTT` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `nguyenlieu`
--
ALTER TABLE `nguyenlieu`
  MODIFY `MaNL` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `nhanvien`
--
ALTER TABLE `nhanvien`
  MODIFY `MaNV` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `phieu_nhap`
--
ALTER TABLE `phieu_nhap`
  MODIFY `MaPhieuNhap` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `phieu_xuat`
--
ALTER TABLE `phieu_xuat`
  MODIFY `MaPhieuXuat` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sanpham_khach`
--
ALTER TABLE `sanpham_khach`
  MODIFY `MaSPK` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `su_dung_nguyenlieu`
--
ALTER TABLE `su_dung_nguyenlieu`
  MODIFY `MaSuDung` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `taikhoan`
--
ALTER TABLE `taikhoan`
  MODIFY `MaTK` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `thanhtoan_kygui`
--
ALTER TABLE `thanhtoan_kygui`
  MODIFY `MaTTKyGui` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tin_nhan`
--
ALTER TABLE `tin_nhan`
  MODIFY `MaTinNhan` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `workshop`
--
ALTER TABLE `workshop`
  MODIFY `MaWS` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `yeucau_chuyenkhoan`
--
ALTER TABLE `yeucau_chuyenkhoan`
  MODIFY `MaYeuCau` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `yeucau_hotro`
--
ALTER TABLE `yeucau_hotro`
  MODIFY `MaYeuCau` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ct_giohang_sanpham`
--
ALTER TABLE `ct_giohang_sanpham`
  ADD CONSTRAINT `fk_ghsp_gio` FOREIGN KEY (`MaGioHang`) REFERENCES `giohang` (`MaGioHang`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ghsp_kygui` FOREIGN KEY (`MaKyGui`) REFERENCES `kygui` (`MaKyGui`);

--
-- Constraints for table `ct_giohang_workshop`
--
ALTER TABLE `ct_giohang_workshop`
  ADD CONSTRAINT `fk_ghws_gio` FOREIGN KEY (`MaGioHang`) REFERENCES `giohang` (`MaGioHang`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ghws_lich` FOREIGN KEY (`MaLich`) REFERENCES `lich_workshop` (`MaLich`);

--
-- Constraints for table `ct_hoadon`
--
ALTER TABLE `ct_hoadon`
  ADD CONSTRAINT `fk_cthd_bangiao` FOREIGN KEY (`MaNVBanGiao`) REFERENCES `nhanvien` (`MaNV`),
  ADD CONSTRAINT `fk_cthd_dl` FOREIGN KEY (`MaDatLich`) REFERENCES `dat_lich` (`MaDatLich`),
  ADD CONSTRAINT `fk_cthd_hd` FOREIGN KEY (`MaHD`) REFERENCES `hoadon` (`MaHD`),
  ADD CONSTRAINT `fk_cthd_kg` FOREIGN KEY (`MaKyGui`) REFERENCES `kygui` (`MaKyGui`);

--
-- Constraints for table `ct_phieu_nhap`
--
ALTER TABLE `ct_phieu_nhap`
  ADD CONSTRAINT `fk_ctpn_nl` FOREIGN KEY (`MaNL`) REFERENCES `nguyenlieu` (`MaNL`),
  ADD CONSTRAINT `fk_ctpn_phieu` FOREIGN KEY (`MaPhieuNhap`) REFERENCES `phieu_nhap` (`MaPhieuNhap`);

--
-- Constraints for table `ct_phieu_xuat`
--
ALTER TABLE `ct_phieu_xuat`
  ADD CONSTRAINT `fk_ctpx_nl` FOREIGN KEY (`MaNL`) REFERENCES `nguyenlieu` (`MaNL`),
  ADD CONSTRAINT `fk_ctpx_phieu` FOREIGN KEY (`MaPhieuXuat`) REFERENCES `phieu_xuat` (`MaPhieuXuat`);

--
-- Constraints for table `cuoc_tro_chuyen`
--
ALTER TABLE `cuoc_tro_chuyen`
  ADD CONSTRAINT `fk_chat_khach` FOREIGN KEY (`MaKH`) REFERENCES `khachhang` (`MaKH`);

--
-- Constraints for table `danhgia_workshop`
--
ALTER TABLE `danhgia_workshop`
  ADD CONSTRAINT `fk_dg_datlich` FOREIGN KEY (`MaDatLich`) REFERENCES `dat_lich` (`MaDatLich`),
  ADD CONSTRAINT `fk_dg_khach` FOREIGN KEY (`MaKH`) REFERENCES `khachhang` (`MaKH`),
  ADD CONSTRAINT `fk_dg_ws` FOREIGN KEY (`MaWS`) REFERENCES `workshop` (`MaWS`);

--
-- Constraints for table `dat_lich`
--
ALTER TABLE `dat_lich`
  ADD CONSTRAINT `fk_dl_khach` FOREIGN KEY (`MaKH`) REFERENCES `khachhang` (`MaKH`),
  ADD CONSTRAINT `fk_dl_lich` FOREIGN KEY (`MaLich`) REFERENCES `lich_workshop` (`MaLich`),
  ADD CONSTRAINT `fk_dl_nvcheckin` FOREIGN KEY (`MaNVCheckIn`) REFERENCES `nhanvien` (`MaNV`),
  ADD CONSTRAINT `fk_dl_nvtao` FOREIGN KEY (`MaNVTao`) REFERENCES `nhanvien` (`MaNV`);

--
-- Constraints for table `dinhmuc_workshop`
--
ALTER TABLE `dinhmuc_workshop`
  ADD CONSTRAINT `fk_dm_nl` FOREIGN KEY (`MaNL`) REFERENCES `nguyenlieu` (`MaNL`),
  ADD CONSTRAINT `fk_dm_ws` FOREIGN KEY (`MaWS`) REFERENCES `workshop` (`MaWS`);

--
-- Constraints for table `giohang`
--
ALTER TABLE `giohang`
  ADD CONSTRAINT `fk_gh_khach` FOREIGN KEY (`MaKH`) REFERENCES `khachhang` (`MaKH`);

--
-- Constraints for table `giucho_kygui`
--
ALTER TABLE `giucho_kygui`
  ADD CONSTRAINT `fk_giucho_hd` FOREIGN KEY (`MaHD`) REFERENCES `hoadon` (`MaHD`),
  ADD CONSTRAINT `fk_giucho_kg` FOREIGN KEY (`MaKyGui`) REFERENCES `kygui` (`MaKyGui`);

--
-- Constraints for table `hoadon`
--
ALTER TABLE `hoadon`
  ADD CONSTRAINT `fk_hd_khach` FOREIGN KEY (`MaKH`) REFERENCES `khachhang` (`MaKH`),
  ADD CONSTRAINT `fk_hd_nv` FOREIGN KEY (`MaNV`) REFERENCES `nhanvien` (`MaNV`);

--
-- Constraints for table `khachhang`
--
ALTER TABLE `khachhang`
  ADD CONSTRAINT `fk_kh_taikhoan` FOREIGN KEY (`MaTK`) REFERENCES `taikhoan` (`MaTK`);

--
-- Constraints for table `kygui`
--
ALTER TABLE `kygui`
  ADD CONSTRAINT `fk_kg_nv` FOREIGN KEY (`MaNV`) REFERENCES `nhanvien` (`MaNV`),
  ADD CONSTRAINT `fk_kg_sp` FOREIGN KEY (`MaSPK`) REFERENCES `sanpham_khach` (`MaSPK`);

--
-- Constraints for table `lichsu_sanpham`
--
ALTER TABLE `lichsu_sanpham`
  ADD CONSTRAINT `fk_lssp_nv` FOREIGN KEY (`MaNV`) REFERENCES `nhanvien` (`MaNV`),
  ADD CONSTRAINT `fk_lssp_sanpham` FOREIGN KEY (`MaSPK`) REFERENCES `sanpham_khach` (`MaSPK`);

--
-- Constraints for table `lich_workshop`
--
ALTER TABLE `lich_workshop`
  ADD CONSTRAINT `fk_lich_ws` FOREIGN KEY (`MaWS`) REFERENCES `workshop` (`MaWS`);

--
-- Constraints for table `lsthanhtoan`
--
ALTER TABLE `lsthanhtoan`
  ADD CONSTRAINT `fk_tt_hd` FOREIGN KEY (`MaHD`) REFERENCES `hoadon` (`MaHD`);

--
-- Constraints for table `nhanvien`
--
ALTER TABLE `nhanvien`
  ADD CONSTRAINT `fk_nv_taikhoan` FOREIGN KEY (`MaTK`) REFERENCES `taikhoan` (`MaTK`);

--
-- Constraints for table `phieu_nhap`
--
ALTER TABLE `phieu_nhap`
  ADD CONSTRAINT `fk_pn_nv` FOREIGN KEY (`MaNV`) REFERENCES `nhanvien` (`MaNV`);

--
-- Constraints for table `phieu_xuat`
--
ALTER TABLE `phieu_xuat`
  ADD CONSTRAINT `fk_px_lich` FOREIGN KEY (`MaLich`) REFERENCES `lich_workshop` (`MaLich`),
  ADD CONSTRAINT `fk_px_nv` FOREIGN KEY (`MaNV`) REFERENCES `nhanvien` (`MaNV`);

--
-- Constraints for table `sanpham_khach`
--
ALTER TABLE `sanpham_khach`
  ADD CONSTRAINT `fk_spk_datlich` FOREIGN KEY (`MaDatLich`) REFERENCES `dat_lich` (`MaDatLich`);

--
-- Constraints for table `su_dung_nguyenlieu`
--
ALTER TABLE `su_dung_nguyenlieu`
  ADD CONSTRAINT `fk_sdnl_lich` FOREIGN KEY (`MaLich`) REFERENCES `lich_workshop` (`MaLich`),
  ADD CONSTRAINT `fk_sdnl_nl` FOREIGN KEY (`MaNL`) REFERENCES `nguyenlieu` (`MaNL`),
  ADD CONSTRAINT `fk_sdnl_nv` FOREIGN KEY (`MaNV`) REFERENCES `nhanvien` (`MaNV`),
  ADD CONSTRAINT `fk_sdnl_sp` FOREIGN KEY (`MaSPK`) REFERENCES `sanpham_khach` (`MaSPK`);

--
-- Constraints for table `thanhtoan_kygui`
--
ALTER TABLE `thanhtoan_kygui`
  ADD CONSTRAINT `fk_ttkg_cthd` FOREIGN KEY (`MaCTHD`) REFERENCES `ct_hoadon` (`MaCTHD`),
  ADD CONSTRAINT `fk_ttkg_kg` FOREIGN KEY (`MaKyGui`) REFERENCES `kygui` (`MaKyGui`),
  ADD CONSTRAINT `fk_ttkg_nv` FOREIGN KEY (`MaNV`) REFERENCES `nhanvien` (`MaNV`);

--
-- Constraints for table `tin_nhan`
--
ALTER TABLE `tin_nhan`
  ADD CONSTRAINT `fk_tn_chat` FOREIGN KEY (`MaCuocTroChuyen`) REFERENCES `cuoc_tro_chuyen` (`MaCuocTroChuyen`),
  ADD CONSTRAINT `fk_tn_taikhoan` FOREIGN KEY (`MaTK`) REFERENCES `taikhoan` (`MaTK`);

--
-- Constraints for table `workshop`
--
ALTER TABLE `workshop`
  ADD CONSTRAINT `fk_ws_danhmuc` FOREIGN KEY (`MaDM`) REFERENCES `danhmuc_workshop` (`MaDM`);

--
-- Constraints for table `yeucau_chuyenkhoan`
--
ALTER TABLE `yeucau_chuyenkhoan`
  ADD CONSTRAINT `fk_yc_ck_hd` FOREIGN KEY (`MaHD`) REFERENCES `hoadon` (`MaHD`),
  ADD CONSTRAINT `fk_yc_ck_kh` FOREIGN KEY (`MaKH`) REFERENCES `khachhang` (`MaKH`),
  ADD CONSTRAINT `fk_yc_ck_nv` FOREIGN KEY (`MaNVXacNhan`) REFERENCES `nhanvien` (`MaNV`);

--
-- Constraints for table `yeucau_hotro`
--
ALTER TABLE `yeucau_hotro`
  ADD CONSTRAINT `fk_ht_chat` FOREIGN KEY (`MaCuocTroChuyen`) REFERENCES `cuoc_tro_chuyen` (`MaCuocTroChuyen`),
  ADD CONSTRAINT `fk_ht_nv` FOREIGN KEY (`MaNV`) REFERENCES `nhanvien` (`MaNV`);

DELIMITER $$
--
-- Events
--
DROP EVENT IF EXISTS `ev_huy_don_qua_han`$$
CREATE DEFINER=`root`@`localhost` EVENT `ev_huy_don_qua_han` ON SCHEDULE EVERY 1 MINUTE STARTS '2026-12-10 11:55:37' ON COMPLETION NOT PRESERVE ENABLE DO CALL SP_HUY_DON_QUA_HAN()$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
