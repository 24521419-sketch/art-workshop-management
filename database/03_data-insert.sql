-- file này chỉ chứa dữ liệu mẫu (INSERT INTO) để khởi tạo và test hệ thống.

USE `workshop_db`;

START TRANSACTION;

INSERT INTO `danhmuc_workshop` (`MaDM`, `TenDM`, `MoTa`) VALUES
(1, 'Làm gốm', 'Tạo hình và trang trí sản phẩm gốm.'),
(2, 'Làm nến', 'Làm nến thơm thủ công.'),
(3, 'Cắm hoa', 'Trải nghiệm cắm hoa và phối màu.'),
(4, 'Vẽ tranh', 'Trải nghiệm vẽ tranh sáng tạo.'),
(5, 'Làm bánh', 'Workshop lam banh thu cong'),
(6, 'Theu', 'Workshop theu thu cong');

INSERT INTO `taikhoan` (`MaTK`, `HoTen`, `Email`, `SDT`, `MatKhau`, `VaiTro`, `TrangThai`, `NgayTao`) VALUES
(1, 'Nguyen Thi A', 'demobf4ef50e@example.com', '0912345678', '$2y$10$ZvaRjOYIwCnGw0ThqPdUY.MB7K6vaCuB9eEpAyZzp7TlvZwrhwOR6', 'KHACH_HANG', 'HOAT_DONG', '2026-11-30 13:22:19'),
(2, 'Nguyễn Minh Anh', 'kh@gmail.com', '0912345678', '$2y$10$w7B1/IP06sfuWl7G.esy4.gzp3TtNlblLasm2rOe6OLNYW64jQkUi', 'KHACH_HANG', 'HOAT_DONG', '2026-11-30 14:18:21'),
(3, 'Nhan Vien Test', 'nv@gmail.com', '0901234567', '$2y$10$fDlqq0tZk5vxlq0UwH.sx.uBqJjZZPsiDchmmYig3NU/YYWWdo4L6', 'NHAN_VIEN', 'HOAT_DONG', '2026-11-30 14:22:32'),
(4, 'Khach demo 01', 'demo-seat-01@example.invalid', NULL, 'DEMO_DISABLED_NO_LOGIN', 'KHACH_HANG', 'BI_KHOA', '2026-12-10 00:14:52'),
(5, 'Khach demo 02', 'demo-seat-02@example.invalid', NULL, 'DEMO_DISABLED_NO_LOGIN', 'KHACH_HANG', 'BI_KHOA', '2026-12-10 00:14:52'),
(6, 'Khach demo 03', 'kh03@example.invalid', NULL, 'DEMO_DISABLED_NO_LOGIN', 'KHACH_HANG', 'BI_KHOA', '2026-12-10 00:14:52'),
(7, 'Khach demo 04', 'kh04@example.invalid', NULL, 'DEMO_DISABLED_NO_LOGIN', 'KHACH_HANG', 'BI_KHOA', '2026-12-10 00:14:52'),
(8, 'Khách 05', 'kh05@gmail.com', '0987654321', '$2y$10$Sl6U5RvaZIqti2OVsJ8KmuHHok3HpjVhNSZ.wGFfiX72RBwEvooJS', 'KHACH_HANG', 'HOAT_DONG', '2026-12-10 17:00:00'),
(9, 'Khách 06', 'kh06@gmail.com', '0987654322', '$2y$10$FWBq8XZrRzTJjzJjddfFS.m2jz9i9r09LXEFvMTA9s4P14esZyEiW', 'KHACH_HANG', 'HOAT_DONG', '2026-12-10 17:00:00');
-- pass: kh05, kh06
-- pass khác: 12345678

INSERT INTO `khachhang` (`MaKH`, `MaTK`, `NgaySinh`, `GioiTinh`, `DiaChi`) VALUES
(1, 1, '2004-05-15', 'NU', 'Thu Duc, TP HCM'),
(2, 2, '2010-06-09', 'NU', 'TP. Hồ Chí Minh'),
(3, 4, NULL, NULL, NULL),
(4, 5, NULL, NULL, NULL),
(5, 6, NULL, NULL, NULL),
(6, 7, NULL, NULL, NULL),
(7, 8, '2000-01-01', 'NU', 'TP. Hồ Chí Minh'),
(8, 9, '2000-01-01', 'NAM', 'TP. Hồ Chí Minh');

INSERT INTO `nhanvien` (`MaNV`, `MaTK`, `NgayVaoLam`, `TrangThaiLamViec`) VALUES
(1, 3, '2026-11-30', 'DANG_LAM');

INSERT INTO `workshop` (`MaWS`, `MaDM`, `TenWS`, `MoTa`, `HinhAnh`, `GiaThamKhao`, `ThoiLuong`, `CanHoanThien`, `ChoPhepKyGuiOnline`, `TrangThai`) VALUES
(1, 1, 'Làm gốm', 'Trai nghiem lam gom', NULL, 250000, 120, 0, 1, 'DANG_MO'),
(2, 2, 'Làm nến', 'Trai nghiem lam nen', NULL, 200000, 90, 0, 1, 'DANG_MO'),
(3, 3, 'Cắm hoa', 'Tu tay cam hoa va phoi mau', NULL, 300000, 90, 0, 1, 'DANG_MO'),
(4, 5, 'Làm bánh', 'Lam va trang tri banh ngot', NULL, 380000, 150, 0, 1, 'DANG_MO'),
(5, 1, 'Làm gốm', 'Nan va trang tri gom thu cong', NULL, 350000, 120, 0, 1, 'DANG_MO'),
(6, 2, 'Làm nến', 'Làm nến thom thu cong', NULL, 280000, 90, 0, 1, 'DANG_MO'),
(7, 6, 'Thêu tay', 'Thêu tay co ban', NULL, 260000, 120, 0, 1, 'DANG_MO'),
(8, 4, 'Vẽ tranh', 'Vẽ tranh acrylic cho nguoi moi', NULL, 320000, 120, 0, 1, 'DANG_MO');

INSERT INTO `lich_workshop` (`MaLich`, `MaWS`, `NgayToChuc`, `GioBatDau`, `GioKetThuc`, `DiaDiem`, `SoChoToiDa`, `GiaThamGia`, `TrangThai`) VALUES
(1, 1, '2026-12-10', '09:00:00', '11:00:00', NULL, 10, 250000, 'MO_DANG_KY'),
(2, 3, '2026-12-18', '14:00:00', '15:30:00', 'Phong Workshop B - Atelier', 10, 300000, 'MO_DANG_KY'),
(3, 4, '2026-12-21', '09:00:00', '11:30:00', 'Bep Workshop - Atelier', 10, 380000, 'MO_DANG_KY'),
(4, 5, '2026-12-17', '09:00:00', '11:00:00', 'Phong Workshop A - Atelier', 12, 350000, 'MO_DANG_KY'),
(5, 6, '2026-12-19', '09:00:00', '10:30:00', 'Phong Workshop A - Atelier', 8, 280000, 'MO_DANG_KY'),
(6, 7, '2026-12-22', '14:00:00', '16:00:00', 'Phong Workshop A - Atelier', 10, 260000, 'MO_DANG_KY'),
(7, 8, '2026-12-20', '14:00:00', '16:00:00', 'Phong Workshop B - Atelier', 15, 320000, 'MO_DANG_KY');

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

INSERT INTO `sanpham_khach` (`MaSPK`, `MaDatLich`, `TenSP`, `HinhAnh`, `NgayTiepNhan`, `TrangThaiXuLy`, `NgayHenNhan`, `NgayBanGiao`, `GhiChu`) VALUES
(1, 3, 'Bình gốm thủ công #3', '../assets/img/binhgom3.jpg', '2026-12-10 11:55:04', 'HOAN_THANH', NULL, NULL, 'DEMO: thành phẩm mẫu đã hoàn thiện (chỉ dùng local)'),
(2, 5, 'Bình gốm thủ công #5', '../assets/img/binhgom5.jpg', '2026-12-10 11:55:04', 'HOAN_THANH', NULL, NULL, 'DEMO: thành phẩm mẫu đã hoàn thiện (chỉ dùng local)'),
-- thêm sp mới (đợt 1)
(3, 3, 'Nến thơm xương rồng & hoa hồng', '../assets/img/Nen1_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
(4, 3, 'Nến thơm hoa oải hương hũ thủy tinh', '../assets/img/Nen2_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
(5, 3, 'Tranh hoa anh đào trên nền xanh', '../assets/img/tranh1_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
(6, 3, 'Tranh bướm sắc màu & hoa nổi', '../assets/img/tranh2_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
(7, 3, 'Tranh thêu tay chú hươu trong rừng hoa', '../assets/img/theu1_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
(8, 3, 'Tranh thêu tay phong cảnh núi & suối hoa', '../assets/img/theu2_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
(9, 3, 'Bát gốm thủ công hình gấu dưa hấu', '../assets/img/gom3_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
-- thêm sp mới (đợt 2)
(10, 3, 'Bát gốm thủ công men xanh loang có vòi rót', '../assets/img/gom4_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
(11, 3, 'Bình gốm mini hình chân mèo', '../assets/img/gom5_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
(12, 3, 'Bình gốm mộc dáng tròn cổ loe', '../assets/img/gom6_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
(13, 3, 'Túi rút vải thêu hoa thủ công', '../assets/img/theu3_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
(14, 3, 'Tranh thêu tay thỏ & chim trên khung gỗ', '../assets/img/theu4_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
(15, 3, 'Kẹp sách kim loại đính hoa thêu mini', '../assets/img/theu5_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
(16, 3, 'Nến thơm hương đại dương tạo hình vỏ sò', '../assets/img/nen3_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
(17, 3, 'Nến thơm cốc sứ trắng tối giản', '../assets/img/nen4_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
(18, 3, 'Nến thơm gel đỏ hũ thủy tinh', '../assets/img/nen5_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
(19, 3, 'Tranh khung gỗ đèn LED hoa & bướm', '../assets/img/tranh3_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện'),
(20, 3, 'Tranh đính đá chú rùa biển khung trắng', '../assets/img/tranh4_spKyGui.jpg', NOW(), 'HOAN_THANH', NULL, NULL, 'Sản phẩm ký gửi hoàn thiện');


INSERT INTO `kygui` (`MaKyGui`, `MaSPK`, `MaNV`, `NgayYeuCau`, `KenhTiepNhan`, `ThongTin`, `GiaDeXuat`, `GiaBanCongKhai`, `TyLeHoaHong`, `TrangThai`, `NgayKhachXacNhan`, `NgayDangBan`, `NgayBan`, `GhiChu`) VALUES
(1, 1, NULL, '2026-12-10 11:55:04', 'TAI_QUAY', 'Kích thước & cân nặng: Chiều cao 17.5 cm | Đường kính miệng 4.5 cm | Đường kính bụng 15.5 cm | Đường kính đáy 8 cm | Khối lượng 640g (Dung tích ước lượng: ~850ml).\n\nCông năng & lưu ý sử dụng: Phù hợp cắm hoa cành ngắn hoặc trưng bày bàn trà. Cốt sứ men trắng giữ nước tốt; sản phẩm mang tính mỹ thuật trang trí, không phù hợp đựng thực phẩm hoặc đồ uống nóng.\n\nBảo quản & đặc trưng thủ công: Vệ sinh bằng nước ấm và khăn mềm để giữ họa tiết vẽ tay bền màu. Tránh va đập hoặc thay đổi nhiệt độ đột ngột. Họa tiết hoa vẽ thủ công hoàn toàn nên nét cọ và sắc độ trên từng sản phẩm sẽ có nét riêng biệt, không trùng lặp.', 180000, 2000, 10.00, 'DANG_BAN', '2026-12-10 11:55:04', '2026-12-10 11:55:04', NULL, 'DEMO: sản phẩm được đăng bán mẫu tại quầy'),
(2, 2, NULL, '2026-12-10 11:55:04', 'TAI_QUAY', 'Kích thước & cân nặng: Chiều cao 21 cm | Đường kính miệng 7.5 cm | Đường kính bụng 13.5 cm | Đường kính đáy 8.5 cm | Khối lượng 780g (Dung tích ước lượng: ~950ml).\n\nCông năng & lưu ý sử dụng: Phù hợp cắm hoa tươi cành cao hoặc trang trí kệ gỗ. Cốt gốm nung men rạn giữ nước tốt, không thấm rỉ; sản phẩm chỉ dùng để cắm hoa/trưng bày, không dùng đựng thực phẩm hay đồ uống.\n\nBảo quản & đặc trưng thủ công: Lau rửa nhẹ bằng khăn mềm với nước sạch, tránh dùng búi sắt. Tránh va đập mạnh và sốc nhiệt đột ngột. Lớp men xanh ngọc rạn tự nhiên được tráng tay nên độ loang màu và vân rạn có sắc thái độc bản, không đồng đều tuyệt đối.', 180000, 3000, 10.00, 'DANG_BAN', '2026-12-10 11:55:04', '2026-12-10 11:55:04', NULL, 'DEMO: sản phẩm được đăng bán mẫu tại quầy'),
-- thêm sp mới cần bán (đợt 1)
(3, 3, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Cao 8 cm, đường kính 7 cm, nặng 220g.\nCông năng: Đốt tạo hương thơm thư giãn, trang trí bàn học/phòng ngủ.\nBảo quản: Để nơi khô ráo, cắt bấc còn 0.5 cm trước khi đốt; sáp rót tay nên bề mặt có vân tự nhiên.', 5000, 5000, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm nến ký gửi'),
(4, 4, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Cao 11 cm, đường kính 6.5 cm, nặng 300g.\nCông năng: Nến thơm hương lavender giúp thư giãn, có nắp đậy chống bụi.\nBảo quản: Tránh ánh nắng trực tiếp và nhiệt độ cao; hoa khô trang trí thủ công từng hũ.', 6000, 6000, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm nến ký gửi'),
(5, 5, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Khổ A5 (14.8 x 21 cm), giấy mỹ thuật dày 300gsm.\nCông năng: Trưng bày bàn làm việc, kẹp gỗ hoặc đóng khung treo tường.\nBảo quản: Tránh ẩm ướt và ánh nắng gắt; tranh vẽ tay màu acrylic/gouache có nét cọ độc bản.', 7000, 7000, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm tranh ký gửi'),
(6, 6, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Khung canvas 20 x 25 cm (tặng kèm giá gỗ mini).\nCông năng: Trang trí kệ sách, bàn trang điểm hoặc làm quà tặng.\nBảo quản: Lau bụi nhẹ bằng chổi lông mềm, tránh nước; hoa đắp nổi làm thủ công tỉ mỉ.', 8000, 8000, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm tranh ký gửi'),
(7, 7, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Khung tre tròn đường kính 18 cm, vải cotton mộc.\nCông năng: Tranh thêu trang trí tường phòng khách, góc làm việc.\nBảo quản: Hạn chế giặt nước, có thể phủi bụi nhẹ; từng mũi thêu tay mang nét mềm mại riêng.', 8500, 8500, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm thêu ký gửi'),
(8, 8, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Khung tre tròn đường kính 20 cm (kèm đế gỗ đứng).\nCông năng: Trưng bày bàn làm việc, kệ trang trí hoặc quà tặng thủ công.\nBảo quản: Tránh nơi ẩm mốc và va đập mạnh; phối chỉ thêu thủ công nên sắc độ hài hòa tự nhiên.', 9000, 9000, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm thêu ký gửi'),
(9, 9, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Cao 7.5 cm, đường kính miệng 11 cm, nặng 320g, dung tích ~300ml.\nCông năng: Đựng đồ ăn vặt, trái cây nhỏ, tráng miệng hoặc trang trí bàn ăn.\nBảo quản: Rửa nhẹ bằng miếng bọt biển mềm, tránh sốc nhiệt; họa tiết vẽ tay và men nung thủ công độc bản.', 9500, 9500, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm gốm ký gửi'),
-- thêm sp mới cần bán (đợt 2)
(10, 10, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Cao 7 cm, đường kính miệng 12 cm, nặng 340g.\nCông năng: Bát gốm pha matcha hoặc rót sốt, trưng bày bàn trà.\nBảo quản: Rửa nhẹ bằng nước sạch, tránh sốc nhiệt; men xanh loang thủ công độc bản.', 4000, 4000, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm gốm ký gửi'),
(11, 11, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Cao 10 cm, đường kính miệng 5 cm, nặng 210g.\nCông năng: Cắm hoa khô nhỏ hoặc trang trí bàn học.\nBảo quản: Tránh va đập mạnh và ngâm nước lâu; đất nung tạo hình tay tự nhiên.', 3500, 3500, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm gốm ký gửi'),
(12, 12, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Cao 13 cm, đường kính bụng 11 cm, nặng 280g.\nCông năng: Trang trí kệ gỗ tối giản hoặc cắm hoa khô.\nBảo quản: Lau bụi bằng khăn khô, tránh ẩm; bề mặt gốm mộc có vân xoay tay.', 4500, 4500, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm gốm ký gửi'),
(13, 13, NULL, NOW(), 'TAI_QUAY', 'Kích thước: 12 x 16 cm, chất liệu vải linen kèm dây rút.\nCông năng: Đựng trang sức, phụ kiện nhỏ hoặc túi thơm.\nBảo quản: Giặt tay nhẹ nhàng, tránh tẩy mạnh; họa tiết hoa thêu tay tỉ mỉ.', 5500, 5500, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm thêu ký gửi'),
(14, 14, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Khung tre tròn đường kính 16 cm, vải cotton mộc.\nCông năng: Treo tường trang trí phòng ngủ, góc làm việc.\nBảo quản: Phủi bụi nhẹ bằng cọ mềm, tránh ẩm mốc; thêu tay hoàn toàn.', 7500, 7500, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm thêu ký gửi'),
(15, 15, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Dài 10 cm, mặt thêu tròn đường kính 3 cm.\nCông năng: Kẹp sách, sổ tay hoặc làm quà tặng nhỏ xinh.\nBảo quản: Giữ khô ráo, tránh bẻ cong mạnh; mặt vải thêu hoa thủ công.', 3000, 3000, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm thêu ký gửi'),
(16, 16, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Đường kính 7–9 cm, nặng 180g.\nCông năng: Nến thơm hương biển thư giãn, decor bàn làm việc.\nBảo quản: Để nơi thoáng mát, tránh nắng gắt; tạo hình vỏ sò/sao biển thủ công.', 6500, 6500, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm nến ký gửi'),
(17, 17, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Cao 8.5 cm, đường kính 7 cm, nặng 260g.\nCông năng: Tạo hương thơm dịu nhẹ cho phòng ngủ, phòng khách.\nBảo quản: Cắt bấc trước khi đốt, tránh gió lùa; sáp đậu nành rót tay.', 5000, 5000, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm nến ký gửi'),
(18, 18, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Cao 7 cm, đường kính 6.5 cm, nặng 200g.\nCông năng: Trang trí bàn trà, thắp sáng tạo không gian ấm cúng.\nBảo quản: Tránh nhiệt độ cao trực tiếp; màu sáp gel pha thủ công trong suốt.', 4500, 4500, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm nến ký gửi'),
(19, 19, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Khung gỗ 18 x 18 cm (tích hợp đèn LED dây).\nCông năng: Tranh đèn ngủ trang trí bàn học, kệ sách.\nBảo quản: Lau nhẹ mặt kính, thay pin định kỳ; hoa lá sắp đặt thủ công.', 9000, 9000, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm tranh ký gửi'),
(20, 20, NULL, NOW(), 'TAI_QUAY', 'Kích thước: Khung trắng 20 x 20 cm.\nCông năng: Trưng bày phòng bé, góc học tập hoặc làm quà tặng.\nBảo quản: Tránh rơi vỡ và nơi ẩm ướt; đính hạt thủ công tỉ mỉ từng chi tiết.', 8000, 8000, 10.00, 'DANG_BAN', NOW(), NOW(), NULL, 'Sản phẩm tranh ký gửi');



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

INSERT INTO `giucho_kygui` (`MaKyGui`, `MaHD`, `NgayGiu`, `HetHan`) VALUES
(2, 13, '2026-12-10 12:11:24', '2026-12-10 12:26:24');

INSERT INTO `lsthanhtoan` (`MaTT`, `MaHD`, `MaYeuCau`, `NhaCungCap`, `MaGiaoDich`, `LoaiGiaoDich`, `NgayTT`, `SoTien`, `PhuongThuc`, `TrangThai`, `NoiDung`) VALUES
(4, 2, 'TEST-TT-003', NULL, NULL, 'THANH_TOAN', '2026-11-30 15:27:16', 250000, 'TIEN_MAT', 'THANH_CONG', 'Da xac nhan thu tien'),
(5, 3, 'TT-HD3-001', NULL, NULL, 'THANH_TOAN', '2026-12-07 18:10:39', 250000, 'TIEN_MAT', 'THANH_CONG', 'Da xac nhan thu tien'),
(6, 4, 'DEMO-PAY:DEMO-SEAT-04', NULL, NULL, 'THANH_TOAN', '2026-12-10 00:14:52', 600000, 'TIEN_MAT', 'THANH_CONG', 'DEMO: da thu tien'),
(7, 5, 'DEMO-PAY:DEMO-SEAT-05', NULL, NULL, 'THANH_TOAN', '2026-12-10 00:14:52', 300000, 'TIEN_MAT', 'THANH_CONG', 'DEMO: da thu tien'),
(8, 6, 'DEMO-PAY:DEMO-SEAT-01', NULL, NULL, 'THANH_TOAN', '2026-12-10 00:14:52', 700000, 'TIEN_MAT', 'THANH_CONG', 'DEMO: da thu tien'),
(9, 7, 'DEMO-PAY:DEMO-SEAT-02', NULL, NULL, 'THANH_TOAN', '2026-12-10 00:14:52', 1050000, 'TIEN_MAT', 'THANH_CONG', 'DEMO: da thu tien'),
(10, 8, 'DEMO-PAY:DEMO-SEAT-03', NULL, NULL, 'THANH_TOAN', '2026-12-10 00:14:52', 350000, 'TIEN_MAT', 'THANH_CONG', 'DEMO: da thu tien'),
(11, 9, 'DEMO-PAY:DEMO-SEAT-06', NULL, NULL, 'THANH_TOAN', '2026-12-10 00:14:52', 840000, 'TIEN_MAT', 'THANH_CONG', 'DEMO: da thu tien');

COMMIT;