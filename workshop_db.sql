-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 16, 2026 at 08:45 AM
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

-- --------------------------------------------------------

--
-- Table structure for table `ct_giohang_sanpham`
--

CREATE TABLE `ct_giohang_sanpham` (
  `MaGioHang` bigint(20) UNSIGNED NOT NULL,
  `MaKyGui` bigint(20) UNSIGNED NOT NULL,
  `DonGia` decimal(15,0) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `ct_giohang_workshop`
--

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

-- --------------------------------------------------------

--
-- Table structure for table `ct_phieu_nhap`
--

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
-- Table structure for table `danhmuc_workshop`
--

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
(4, 'Vẽ tranh', 'Trải nghiệm vẽ tranh sáng tạo.');

-- --------------------------------------------------------

--
-- Table structure for table `dat_lich`
--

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

-- --------------------------------------------------------

--
-- Table structure for table `dinhmuc_workshop`
--

CREATE TABLE `dinhmuc_workshop` (
  `MaWS` bigint(20) UNSIGNED NOT NULL,
  `MaNL` bigint(20) UNSIGNED NOT NULL,
  `SoLuongMoiNguoi` decimal(15,3) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `giohang`
--

CREATE TABLE `giohang` (
  `MaGioHang` bigint(20) UNSIGNED NOT NULL,
  `MaKH` bigint(20) UNSIGNED NOT NULL,
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `giucho_kygui`
--

CREATE TABLE `giucho_kygui` (
  `MaKyGui` bigint(20) UNSIGNED NOT NULL,
  `MaHD` bigint(20) UNSIGNED NOT NULL,
  `NgayGiu` datetime NOT NULL DEFAULT current_timestamp(),
  `HetHan` datetime NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `hoadon`
--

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

-- --------------------------------------------------------

--
-- Table structure for table `khachhang`
--

CREATE TABLE `khachhang` (
  `MaKH` bigint(20) UNSIGNED NOT NULL,
  `MaTK` bigint(20) UNSIGNED NOT NULL,
  `NgaySinh` date DEFAULT NULL,
  `GioiTinh` enum('NAM','NU','KHAC') DEFAULT NULL,
  `DiaChi` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kygui`
--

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

-- --------------------------------------------------------

--
-- Table structure for table `lichsu_sanpham`
--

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

CREATE TABLE `lich_workshop` (
  `MaLich` bigint(20) UNSIGNED NOT NULL,
  `MaWS` bigint(20) UNSIGNED NOT NULL,
  `NgayToChuc` date NOT NULL,
  `GioBatDau` time NOT NULL,
  `GioKetThuc` time NOT NULL,
  `SoChoToiDa` int(11) NOT NULL,
  `GiaThamGia` decimal(15,0) NOT NULL,
  `TrangThai` enum('MO_DANG_KY','DONG_DANG_KY','DA_HUY','HOAN_THANH') NOT NULL DEFAULT 'MO_DANG_KY'
) ;

-- --------------------------------------------------------

--
-- Table structure for table `lsthanhtoan`
--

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

-- --------------------------------------------------------

--
-- Table structure for table `nguyenlieu`
--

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

CREATE TABLE `nhanvien` (
  `MaNV` bigint(20) UNSIGNED NOT NULL,
  `MaTK` bigint(20) UNSIGNED NOT NULL,
  `NgayVaoLam` date NOT NULL,
  `TrangThaiLamViec` enum('DANG_LAM','DA_NGHI') NOT NULL DEFAULT 'DANG_LAM'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `phieu_nhap`
--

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

-- --------------------------------------------------------

--
-- Table structure for table `su_dung_nguyenlieu`
--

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

-- --------------------------------------------------------

--
-- Table structure for table `thanhtoan_kygui`
--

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

-- --------------------------------------------------------

--
-- Table structure for table `yeucau_hotro`
--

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

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_giohang_chitiet`  AS SELECT `gh`.`MaGioHang` AS `MaGioHang`, `gh`.`MaKH` AS `MaKH`, 'WORKSHOP' AS `LoaiHang`, `ct`.`MaLich` AS `MaThamChieu`, `ws`.`TenWS` AS `TenHang`, `ws`.`HinhAnh` AS `HinhAnh`, `ct`.`SoNguoi` AS `SoLuong`, `ct`.`DonGia` AS `DonGia`, `ct`.`SoNguoi`* `ct`.`DonGia` AS `ThanhTien`, `lich`.`NgayToChuc` AS `NgayToChuc`, `lich`.`GioBatDau` AS `GioBatDau`, `lich`.`GioKetThuc` AS `GioKetThuc`, `lich`.`TrangThai` AS `TrangThaiNguon` FROM (((`giohang` `gh` join `ct_giohang_workshop` `ct` on(`ct`.`MaGioHang` = `gh`.`MaGioHang`)) join `lich_workshop` `lich` on(`lich`.`MaLich` = `ct`.`MaLich`)) join `workshop` `ws` on(`ws`.`MaWS` = `lich`.`MaWS`))union all select `gh`.`MaGioHang` AS `MaGioHang`,`gh`.`MaKH` AS `MaKH`,'SAN_PHAM' AS `LoaiHang`,`ct`.`MaKyGui` AS `MaThamChieu`,`sp`.`TenSP` AS `TenHang`,`sp`.`HinhAnh` AS `HinhAnh`,1 AS `SoLuong`,`ct`.`DonGia` AS `DonGia`,`ct`.`DonGia` AS `ThanhTien`,NULL AS `NgayToChuc`,NULL AS `GioBatDau`,NULL AS `GioKetThuc`,`kg`.`TrangThai` AS `TrangThaiNguon` from (((`giohang` `gh` join `ct_giohang_sanpham` `ct` on(`ct`.`MaGioHang` = `gh`.`MaGioHang`)) join `kygui` `kg` on(`kg`.`MaKyGui` = `ct`.`MaKyGui`)) join `sanpham_khach` `sp` on(`sp`.`MaSPK` = `kg`.`MaSPK`))  ;

-- --------------------------------------------------------

--
-- Structure for view `v_tonkho`
--
DROP TABLE IF EXISTS `v_tonkho`;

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
-- AUTO_INCREMENT for table `danhmuc_workshop`
--
ALTER TABLE `danhmuc_workshop`
  MODIFY `MaDM` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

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
  MODIFY `MaKH` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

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
  MODIFY `MaNV` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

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
  MODIFY `MaSPK` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_dung_nguyenlieu`
--
ALTER TABLE `su_dung_nguyenlieu`
  MODIFY `MaSuDung` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `taikhoan`
--
ALTER TABLE `taikhoan`
  MODIFY `MaTK` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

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
-- Constraints for table `yeucau_hotro`
--
ALTER TABLE `yeucau_hotro`
  ADD CONSTRAINT `fk_ht_chat` FOREIGN KEY (`MaCuocTroChuyen`) REFERENCES `cuoc_tro_chuyen` (`MaCuocTroChuyen`),
  ADD CONSTRAINT `fk_ht_nv` FOREIGN KEY (`MaNV`) REFERENCES `nhanvien` (`MaNV`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
