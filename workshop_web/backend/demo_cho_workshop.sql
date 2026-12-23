-- DU LIEU DEMO CHO CON TRONG / DA DAT / HOA DON
-- Chay SAU khi da import workshop_db.sql + backend_php/stored_procedures.sql.
-- Chi dung de demo trong DB local; khong chay tren du lieu that.
-- KHONG DROP/TRUNCATE bang. Chay lai trong cung ngay khong tao trung cac dat lich mau.
USE workshop_db;

-- Dia diem cho tung CA workshop (khac dia chi cua hang).
ALTER TABLE lich_workshop ADD COLUMN IF NOT EXISTS DiaDiem VARCHAR(255) NULL AFTER GioKetThuc;

-- 1. Danh muc con thieu (khong thay doi nhung danh muc da co).
INSERT INTO danhmuc_workshop (TenDM, MoTa)
SELECT 'Làm bánh', 'Workshop lam banh thu cong' WHERE NOT EXISTS
 (SELECT 1 FROM danhmuc_workshop WHERE TenDM='Làm bánh');
INSERT INTO danhmuc_workshop (TenDM, MoTa)
SELECT 'Theu', 'Workshop theu thu cong' WHERE NOT EXISTS
 (SELECT 1 FROM danhmuc_workshop WHERE TenDM='Theu');

-- 2. Loai workshop (6 dich vu; moi loai co the co nhieu lich/ca).
INSERT INTO workshop(MaDM,TenWS,MoTa,HinhAnh,GiaThamKhao,ThoiLuong,CanHoanThien,ChoPhepKyGuiOnline,TrangThai)
SELECT dm.MaDM, s.TenWS,s.MoTa,NULL,s.Gia,s.ThoiLuong,0,0,'DANG_MO'
FROM (
 SELECT 'Làm gốm' AS TenWS,'Nan va trang tri gom thu cong' AS MoTa,350000 AS Gia,120 AS ThoiLuong,'Làm gốm' AS DanhMuc
 UNION ALL SELECT 'Cắm hoa','Tu tay cam hoa va phoi mau',300000,90,'Cắm hoa'
 UNION ALL SELECT 'Làm nến','Làm nến thom thu cong',280000,90,'Làm nến'
 UNION ALL SELECT 'Vẽ tranh','Vẽ tranh acrylic cho nguoi moi',320000,120,'Vẽ tranh'
 UNION ALL SELECT 'Làm bánh','Lam va trang tri banh ngot',380000,150,'Làm bánh'
 UNION ALL SELECT 'Thêu tay','Thêu tay co ban',260000,120,'Theu'
) s JOIN danhmuc_workshop dm ON dm.TenDM=s.DanhMuc
WHERE NOT EXISTS (SELECT 1 FROM workshop w WHERE w.TenWS=s.TenWS);

-- 3. Tao 6 CA sap toi: suc chua la SoChoToiDa trong lich_workshop.
-- GiaThamGia, ngay gio, dia diem la thuoc tinh cua CA, khong phai ct_hoadon.
INSERT INTO lich_workshop(MaWS,NgayToChuc,GioBatDau,GioKetThuc,DiaDiem,SoChoToiDa,GiaThamGia,TrangThai)
SELECT w.MaWS, DATE_ADD(CURDATE(), INTERVAL x.Ngay DAY), x.BatDau,x.KetThuc,
       x.DiaDiem,x.SucChua,x.Gia,'MO_DANG_KY'
FROM (
 SELECT 'Làm gốm' AS TenWS,7 AS Ngay,'09:00:00' AS BatDau,'11:00:00' AS KetThuc,12 AS SucChua,350000 AS Gia,'Phong Workshop A - Atelier' AS DiaDiem
 UNION ALL SELECT 'Cắm hoa',8,'14:00:00','15:30:00',10,300000,'Phong Workshop B - Atelier'
 UNION ALL SELECT 'Làm nến',9,'09:00:00','10:30:00',8,280000,'Phong Workshop A - Atelier'
 UNION ALL SELECT 'Vẽ tranh',10,'14:00:00','16:00:00',15,320000,'Phong Workshop B - Atelier'
 UNION ALL SELECT 'Làm bánh',11,'09:00:00','11:30:00',10,380000,'Bep Workshop - Atelier'
 UNION ALL SELECT 'Thêu tay',12,'14:00:00','16:00:00',10,260000,'Phong Workshop A - Atelier'
) x JOIN workshop w ON w.TenWS=x.TenWS
WHERE NOT EXISTS (
 SELECT 1 FROM lich_workshop l WHERE l.MaWS=w.MaWS
 AND l.NgayToChuc=DATE_ADD(CURDATE(), INTERVAL x.Ngay DAY) AND l.GioBatDau=x.BatDau
);

-- 4. Tao 4 KHACH MAU BI KHOA (khong dang nhap duoc), khong sua tai khoan nguoi dung that.
-- MatKhau la chuoi gia lap (khong phai mat khau dang nhap hop le).
INSERT INTO taikhoan(HoTen,Email,SDT,MatKhau,VaiTro,TrangThai)
SELECT d.HoTen,d.Email,NULL,'DEMO_DISABLED_NO_LOGIN','KHACH_HANG','BI_KHOA'
FROM (
 SELECT 'Khach demo 01' AS HoTen,'demo-seat-01@example.invalid' AS Email
 UNION ALL SELECT 'Khach demo 02','demo-seat-02@example.invalid'
 UNION ALL SELECT 'Khach demo 03','demo-seat-03@example.invalid'
 UNION ALL SELECT 'Khach demo 04','demo-seat-04@example.invalid'
) d WHERE NOT EXISTS (SELECT 1 FROM taikhoan t WHERE t.Email=d.Email);
INSERT INTO khachhang(MaTK)
SELECT t.MaTK FROM taikhoan t LEFT JOIN khachhang k ON k.MaTK=t.MaTK
WHERE t.Email IN ('demo-seat-01@example.invalid','demo-seat-02@example.invalid',
 'demo-seat-03@example.invalid','demo-seat-04@example.invalid') AND k.MaKH IS NULL;

-- 5. CAC LUOT DAT THANH CONG: dat_lich la nguon su that de tinh cho.
-- 3 luot trong ca Làm gốm = 2 + 3 + 1 = 6 cho; toi da 12 => CON 6.
-- 2 luot trong ca Cắm hoa = 2 + 1 = 3 cho; toi da 10 => CON 7.
-- 1 luot trong ca Làm nến = 3 cho; toi da 8 => CON 5.
INSERT INTO dat_lich(MaXacNhan,MaKH,MaLich,KenhDat,SoNguoi,DonGia,TrangThai,HanThanhToan,GhiChu)
SELECT d.MaXacNhan, k.MaKH,l.MaLich,'WEBSITE',d.SoNguoi,l.GiaThamGia,'DA_XAC_NHAN',NULL,'DEMO: da thanh toan'
FROM (
 SELECT 'DEMO-SEAT-01' AS MaXacNhan,'demo-seat-01@example.invalid' AS Email,'Làm gốm' AS TenWS,7 AS Ngay,'09:00:00' AS BatDau,2 AS SoNguoi
 UNION ALL SELECT 'DEMO-SEAT-02','demo-seat-02@example.invalid','Làm gốm',7,'09:00:00',3
 UNION ALL SELECT 'DEMO-SEAT-03','demo-seat-03@example.invalid','Làm gốm',7,'09:00:00',1
 UNION ALL SELECT 'DEMO-SEAT-04','demo-seat-01@example.invalid','Cắm hoa',8,'14:00:00',2
 UNION ALL SELECT 'DEMO-SEAT-05','demo-seat-04@example.invalid','Cắm hoa',8,'14:00:00',1
 UNION ALL SELECT 'DEMO-SEAT-06','demo-seat-02@example.invalid','Làm nến',9,'09:00:00',3
) d JOIN taikhoan t ON t.Email=d.Email JOIN khachhang k ON k.MaTK=t.MaTK
JOIN workshop w ON w.TenWS=d.TenWS
JOIN lich_workshop l ON l.MaWS=w.MaWS AND l.NgayToChuc=DATE_ADD(CURDATE(), INTERVAL d.Ngay DAY)
 AND l.GioBatDau=d.BatDau
WHERE NOT EXISTS (SELECT 1 FROM dat_lich z WHERE z.MaXacNhan=d.MaXacNhan);

-- 6. Tao hoa don/chi tiet va thanh toan DA THANH CONG cho tung luot demo.
-- Khong dung ct_hoadon lam nguon tru cho: no co the chua duoc lap khi cho dang duoc giu.
INSERT INTO hoadon(MaKH,MaNV,KenhBan,HanThanhToan,TongTien,GiamGia,TrangThaiThanhToan,TrangThaiDonHang,GhiChu)
SELECT d.MaKH,NULL,'WEBSITE',NULL,d.TongTien,0,'DA_THANH_TOAN','DA_XAC_NHAN',CONCAT('DEMO-INVOICE:',d.MaXacNhan)
FROM dat_lich d LEFT JOIN ct_hoadon ct ON ct.MaDatLich=d.MaDatLich
WHERE d.MaXacNhan LIKE 'DEMO-SEAT-%' AND ct.MaDatLich IS NULL
AND NOT EXISTS (SELECT 1 FROM hoadon h WHERE h.GhiChu=CONCAT('DEMO-INVOICE:',d.MaXacNhan));

INSERT INTO ct_hoadon(MaHD,MaDatLich,MaKyGui,TenHang,SoLuong,DonGia)
SELECT h.MaHD,d.MaDatLich,NULL,CONCAT('Workshop: ',w.TenWS),d.SoNguoi,d.DonGia
FROM dat_lich d JOIN lich_workshop l ON l.MaLich=d.MaLich
JOIN workshop w ON w.MaWS=l.MaWS
JOIN hoadon h ON h.GhiChu=CONCAT('DEMO-INVOICE:',d.MaXacNhan)
LEFT JOIN ct_hoadon ct ON ct.MaDatLich=d.MaDatLich
WHERE d.MaXacNhan LIKE 'DEMO-SEAT-%' AND ct.MaDatLich IS NULL;

INSERT INTO lsthanhtoan(MaHD,MaYeuCau,LoaiGiaoDich,SoTien,PhuongThuc,TrangThai,NoiDung)
SELECT h.MaHD,CONCAT('DEMO-PAY:',d.MaXacNhan),'THANH_TOAN',h.SoTienPhaiTra,
'TIEN_MAT','THANH_CONG','DEMO: da thu tien'
FROM dat_lich d JOIN hoadon h ON h.GhiChu=CONCAT('DEMO-INVOICE:',d.MaXacNhan)
WHERE d.MaXacNhan LIKE 'DEMO-SEAT-%'
AND NOT EXISTS (SELECT 1 FROM lsthanhtoan t WHERE t.MaYeuCau=CONCAT('DEMO-PAY:',d.MaXacNhan));

-- 7. Truy van kiem chung: gop theo tung MA LICH, khong gop theo loai workshop.
SELECT l.MaLich,w.TenWS,l.NgayToChuc,l.GioBatDau,l.DiaDiem,
       l.SoChoToiDa AS TongCho,
       COALESCE(SUM(CASE WHEN d.TrangThai IN ('DA_XAC_NHAN','HOAN_THANH')
        OR (d.TrangThai='CHO_THANH_TOAN' AND d.HanThanhToan>NOW())
        THEN d.SoNguoi ELSE 0 END),0) AS DaGiuCho,
       l.SoChoToiDa - COALESCE(SUM(CASE WHEN d.TrangThai IN ('DA_XAC_NHAN','HOAN_THANH')
        OR (d.TrangThai='CHO_THANH_TOAN' AND d.HanThanhToan>NOW())
        THEN d.SoNguoi ELSE 0 END),0) AS ChoConLai
FROM lich_workshop l JOIN workshop w ON w.MaWS=l.MaWS
LEFT JOIN dat_lich d ON d.MaLich=l.MaLich
WHERE l.NgayToChuc>=CURDATE()
GROUP BY l.MaLich,w.TenWS,l.NgayToChuc,l.GioBatDau,l.DiaDiem,l.SoChoToiDa
ORDER BY l.NgayToChuc,l.GioBatDau;
