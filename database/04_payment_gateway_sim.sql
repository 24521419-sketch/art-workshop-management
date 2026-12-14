-- Cổng giả lập đối soát thanh toán (demo localhost). Chạy 1 lần trong phpMyAdmin (chọn DB workshop_db).
-- Nếu quên chạy, trang thanh toán cũng tự tạo bảng này (CREATE TABLE IF NOT EXISTS).
CREATE TABLE IF NOT EXISTS `giaodich_nganhang` (
  `MaGDNH` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `MaGiaoDich` varchar(64) NOT NULL,
  `Nguon` varchar(20) NOT NULL DEFAULT 'GIA_LAP',
  `SoTien` decimal(15,0) NOT NULL,
  `NoiDung` varchar(255) NOT NULL,
  `ThoiGian` datetime NOT NULL DEFAULT current_timestamp(),
  `MaHD` bigint(20) UNSIGNED DEFAULT NULL,
  `KetQua` enum('KHOP','SAI_SO_TIEN','KHONG_TIM_THAY_HD','HD_KHONG_CON_HIEU_LUC','LOI') NOT NULL,
  `GhiChu` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`MaGDNH`),
  UNIQUE KEY `uq_gdnh_magd` (`MaGiaoDich`),
  KEY `ix_gdnh_hd` (`MaHD`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
