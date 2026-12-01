-- ============================================================
-- Phan bo sung cua Phuong: danh gia sau khi tham gia workshop
-- Chay file nay 1 lan trong phpMyAdmin (tab SQL) tren CSDL workshop_db,
-- SAU KHI da import workshop_db.sql va backend_php/stored_procedures.sql.
-- Co the chay lai nhieu lan (IF NOT EXISTS / DROP PROCEDURE IF EXISTS).
-- ============================================================

CREATE TABLE IF NOT EXISTS `danhgia_workshop` (
  `MaDanhGia` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `MaDatLich` bigint(20) UNSIGNED NOT NULL,
  `MaKH` bigint(20) UNSIGNED NOT NULL,
  `MaWS` bigint(20) UNSIGNED NOT NULL,
  `SoSao` tinyint(3) UNSIGNED NOT NULL,
  `NhanXet` varchar(1000) DEFAULT NULL,
  `NgayDanhGia` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`MaDanhGia`),
  -- Moi luot dat chi duoc danh gia 1 lan
  UNIQUE KEY `uq_dg_datlich` (`MaDatLich`),
  KEY `idx_dg_ws` (`MaWS`),
  KEY `idx_dg_kh` (`MaKH`),
  CONSTRAINT `fk_dg_datlich` FOREIGN KEY (`MaDatLich`) REFERENCES `dat_lich` (`MaDatLich`),
  CONSTRAINT `fk_dg_khach` FOREIGN KEY (`MaKH`) REFERENCES `khachhang` (`MaKH`),
  CONSTRAINT `fk_dg_ws` FOREIGN KEY (`MaWS`) REFERENCES `workshop` (`MaWS`),
  CONSTRAINT `ck_dg_sosao` CHECK (`SoSao` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$

DROP PROCEDURE IF EXISTS `SP_GUI_DANH_GIA`$$
-- Chi khach da duoc check-in vao luot dat cua chinh minh moi duoc danh gia.
CREATE PROCEDURE `SP_GUI_DANH_GIA` (
    IN `p_MaDatLich` BIGINT UNSIGNED,
    IN `p_MaKH` BIGINT UNSIGNED,
    IN `p_SoSao` INT,
    IN `p_NhanXet` VARCHAR(1000),
    OUT `p_MaDanhGia` BIGINT UNSIGNED)
BEGIN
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

DELIMITER ;
