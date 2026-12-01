# ART WORKSHOP MANAGEMENT SYSTEM

**Hệ thống quản lý cửa hàng và đặt lịch Workshop nghệ thuật**

## 1. Giới thiệu dự án

Dự án xây dựng website quản lý hoạt động của cửa hàng workshop nghệ thuật, hỗ trợ khách hàng tìm hiểu dịch vụ, đặt lịch tham gia workshop, quản lý sản phẩm và tương tác với cửa hàng.

Hệ thống kết hợp giao diện website, PHP Backend và cơ sở dữ liệu MariaDB. Các nghiệp vụ chính được xử lý bằng Stored Procedure, Stored Function, Trigger và các ràng buộc toàn vẹn dữ liệu.

## 2. Công nghệ sử dụng

| Công nghệ | Mục đích |
|---|---|
| HTML, CSS, JavaScript | Xây dựng giao diện website |
| PHP | Xử lý Backend |
| MariaDB | Quản lý cơ sở dữ liệu |
| PDO | Kết nối PHP với MariaDB |
| Stored Procedure | Xử lý nghiệp vụ |
| Stored Function | Tính toán dữ liệu |
| Trigger | Kiểm tra và tự động cập nhật dữ liệu |
| XAMPP | Chạy website trên localhost |
| GitHub | Quản lý và chia sẻ source code |

## 3. Các chức năng của hệ thống

### Khách hàng
- Đăng ký và đăng nhập tài khoản.
- Xem danh sách workshop và lịch tổ chức.
- Đặt hoặc hủy lịch workshop theo điều kiện nghiệp vụ.
- Theo dõi lịch đã đặt và trạng thái thanh toán.
- Xem hóa đơn.
- Quản lý sản phẩm được tạo trong workshop.
- Gửi yêu cầu ký gửi sản phẩm.
- Đánh giá workshop sau khi tham gia.
- Sử dụng chatbox để nhận hỗ trợ.

### Nhân viên
- Quản lý các lượt đặt workshop.
- Lập hóa đơn và ghi nhận thanh toán.
- Check-in khách tham gia workshop.
- Cập nhật trạng thái sản phẩm khách hàng.
- Xử lý yêu cầu ký gửi.
- Xem báo cáo doanh thu và lượt đăng ký.
- Tiếp nhận và trả lời yêu cầu hỗ trợ.

## 4. Cấu trúc dự án

```text
art-workshop-management/
│
├── backend_php/
│   ├── auth.php
│   ├── bootstrap.php
│   ├── actions.php
│   ├── forms.php
│   ├── login.php
│   ├── dangky.php
│   ├── datlich.php
│   ├── huylich.php
│   ├── laphoadon.php
│   ├── thanhtoan.php
│   ├── quanly_nghiepvu.php
│   ├── baocao.php
│   ├── hoadon_in.php
│   ├── danhgia.php
│   ├── chatbox.php
│   ├── stored_procedures.sql
│   └── phuong_bosung.sql
│
├── workshop_web/
│   └── assets/
│
├── workshop_db.sql
└── README.md
```

*Lưu ý: Sơ đồ chỉ thể hiện những file tiêu biểu, không phải toàn bộ source code.*

## 5. Hướng dẫn cài đặt

### Bước 1. Tải source code

Truy cập:

https://github.com/24521419-sketch/art-workshop-management

Chọn nhánh `main`, sau đó nhấn **Code → Download ZIP** và giải nén.

### Bước 2. Chuẩn bị XAMPP

Cài đặt XAMPP có hỗ trợ PHP và MariaDB.

Mở XAMPP Control Panel, khởi động:
- Apache
- MySQL/MariaDB

### Bước 3. Copy source code

Copy thư mục `workshop_web` và `backend_php` vào:

```text
C:\xampp\htdocs\
```

Có thể đổi tên thư mục `backend_php` thành `workshop` khi sử dụng các đường dẫn Backend được hướng dẫn trong môi trường thử nghiệm.

### Bước 4. Tạo và import cơ sở dữ liệu

Mở phpMyAdmin:

```text
http://localhost:8080/phpmyadmin
```

Tạo database tên:

```sql
CREATE DATABASE IF NOT EXISTS workshop_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Chọn database `workshop_db`, sau đó import:

1. `workshop_db.sql` — cấu trúc cơ sở dữ liệu.
2. `backend_php/stored_procedures.sql` — các Stored Procedure.
3. `backend_php/phuong_bosung.sql` — chức năng đánh giá workshop.

Chỉ chạy bộ lệnh cài đặt trên một database mới hoặc đã được sao lưu. Không import lại vào database đang có dữ liệu thật nếu chưa kiểm tra các câu lệnh tạo/xóa bảng và Procedure.

### Bước 5. Cấu hình kết nối database

Kiểm tra cấu hình kết nối PDO của PHP, bảo đảm các thông tin sau khớp với môi trường XAMPP:

- Host: `127.0.0.1`
- Database: `workshop_db`
- Username và password: Theo cấu hình MariaDB trên từng máy.
- Port: Theo cấu hình MariaDB.

Không đưa mật khẩu thật hoặc file cấu hình chứa thông tin bí mật lên GitHub công khai.

### Bước 6. Chạy website

Nếu Apache sử dụng cổng 8080:

**Giao diện trang chủ:**

```text
http://localhost:8080/workshop_web/
```

**PHP Backend (nếu đã đặt trong thư mục workshop):**

```text
http://localhost:8080/workshop/login.php
```

Nếu Apache sử dụng cổng mặc định 80, bỏ `:8080` khỏi đường dẫn.

## 6. Các Stored Procedure chính

| Stored Procedure | Chức năng |
|---|---|
| SP_DANG_KY_KHACH_HANG | Đăng ký khách hàng |
| SP_DAT_WORKSHOP | Đặt lịch workshop |
| SP_HUY_DAT_LICH | Hủy lịch workshop |
| SP_LAP_HOA_DON_WORKSHOP | Lập hóa đơn |
| SP_GHI_NHAN_THANH_TOAN | Ghi nhận thanh toán |
| SP_CHECKIN_WORKSHOP | Check-in khách hàng |
| SP_CAP_NHAT_TRANG_THAI_SAN_PHAM | Cập nhật trạng thái sản phẩm |
| SP_GUI_DANH_GIA | Gửi đánh giá workshop |

Ngoài ra, dự án còn có các thủ tục phục vụ cập nhật thông tin khách hàng và nghiệp vụ ký gửi sản phẩm.

## 7. Phân chia công việc

| Thành viên | Trách nhiệm |
|---|---|
| TV1 | Ràng buộc toàn vẹn dữ liệu và Trigger |
| TV2 | Stored Procedure và PHP Backend |
| TV3 | Stored Function và giao diện trang chủ |
| TV4 | Kết nối, tích hợp hệ thống, transaction và kiểm thử đồng thời |

## 8. Tình trạng dự án

Dự án đang trong quá trình tích hợp các thành phần Frontend, Backend và Database thành một hệ thống thống nhất.

Các nghiệp vụ đăng ký, đặt lịch, lập hóa đơn và ghi nhận thanh toán đã được kiểm thử cơ bản trên PHP Backend. Các chức năng bổ sung như báo cáo, đánh giá, chatbox và hóa đơn in được đã có source code và cần tiếp tục kiểm tra trên môi trường tích hợp chung.

**Mốc phát triển:**
- 06/12/2026: Hoàn thành bản tích hợp chức năng chính.
- 20/12/2026: Hoàn thiện đồ án.

## 9. Quy định làm việc với GitHub

- `main`: Nhánh chính, lưu phiên bản đã được nhóm kiểm tra và thống nhất.
- Mỗi thành viên phát triển chức năng trên nhánh riêng.
- Tạo Pull Request khi hoàn thành.
- Kiểm tra và thống nhất trước khi merge vào `main`.
- Không commit mật khẩu, thông tin bí mật hoặc file tạo tài khoản thử nghiệm có thể bị lạm dụng.

## 10. Ghi chú

Dự án phục vụ mục đích học tập và thực hành quản lý cơ sở dữ liệu, phát triển website và tích hợp hệ thống.

Các chức năng ghi nhận thanh toán hiện sử dụng nghiệp vụ xác nhận tiền đã thu; không phải cổng thanh toán trực tuyến thực tế.
