# Mộc • Cafe POS

Ứng dụng web quản lý bán hàng tại quầy (POS) dành cho quán cà phê quy mô nhỏ, xây dựng bằng PHP thuần (PDO) và MySQL/MariaDB.

## Tính năng chính

- **Xác thực & bảo mật phiên đăng nhập (`view/login.php`, `core/auth.php`)**
  - Đăng nhập theo mã nhân viên (`nhanvien`), mật khẩu mã hóa `bcrypt` (`password_hash` / `password_verify`).
  - Đếm số lần nhập sai theo từng nhân viên; tự động khóa tạm thời **5 phút** nếu nhập sai **5 lần liên tiếp** kèm đồng hồ đếm ngược.
  - Ràng buộc ca làm việc: khi có ca đang mở, chỉ đúng nhân viên phụ trách ca đó mới được đăng nhập tiếp cho đến khi chốt ca.
  - Hỗ trợ đổi mật khẩu ngay trong phiên đăng nhập (`api/password_change.php`).

- **Quản lý ca làm việc & đối chiếu tiền mặt (`view/shift.php`, `api/shift.php`)**
  - Mở ca với số tiền lẻ đầu ca (`TienDauCa`), đảm bảo tại một thời điểm chỉ có tối đa 1 ca đang mở (`DangMo`).
  - Sinh mã ca hiển thị theo định dạng `CA-ddmmyy-XX`.
  - Chặn đóng ca khi còn đơn lưu tạm chưa thanh toán (`ChuaThanhToan`).
  - Tự động tách doanh thu tiền mặt và chuyển khoản, tính **Tiền mặt kỳ vọng** (`TienDauCa + DoanhThuTienMat`) và **Chênh lệch** (`TienCuoiCa - TienKyVong`), sau đó tự động đăng xuất để bàn giao ca.
  - Tra cứu lịch sử 10 ca đã đóng gần nhất.

- **Bán hàng tại quầy & hóa đơn (`view/main.php`, `api/order.php`, `assets/js/main.js`)**
  - Lọc thực đơn theo danh mục, tìm kiếm nhanh (`F2`), chọn kích cỡ (Size `0 / S / M / L`), thêm topping theo giới hạn `SoLuongToiDa` từng món và ghi chú đơn hàng.
  - Tính giá chuẩn theo công thức: `ThanhTien = (DonGia + TienTopping_mỗi_ly) × SoLuongMoiMon`.
  - Tự động chọn chương trình khuyến mại đang hoạt động có mức giảm lớn nhất (`PhanTram` có trần `GiamToiDa` hoặc `CoDinh`).
  - Hỗ trợ **Lưu tạm** (`ChuaThanhToan`), **Hủy đơn** (`DaHuy`), **Thanh toán ngay (`F9`)** bằng Tiền mặt (tính tiền thối) hoặc Chuyển khoản trong giao dịch MySQL Transaction ACID, và **Xem trước / In hóa đơn**.

- **Quản lý thực đơn & khuyến mại có Mã PIN quản lý (`view/menu.php`)**
  - Gồm 3 phân hệ: **Món & Biến thể Size**, **Topping**, và **Khuyến mại** (`api/menu.php`, `api/bienthemon.php`, `api/topping.php`, `api/promotion.php`).
  - Chế độ nhân viên mặc định chỉ cho phép bật/tắt nhanh trạng thái **Còn hàng / Hết hàng** (`DangBan` / `NgungBan`).
  - Các thao tác thêm, sửa, xóa món, giá bán, topping và khuyến mại yêu cầu mở khóa bằng **Mã PIN quản lý** (`api/manager_unlock.php`).

## Công nghệ sử dụng

- **Backend:** PHP 8.x, PDO (`ATTR_EMULATE_PREPARES = false`, `SET time_zone = '+07:00'`)
- **Database:** MySQL / MariaDB (InnoDB, `utf8mb4_unicode_ci`) — 12 bảng chuẩn hóa
- **Frontend:** HTML5, CSS3 (giao diện Dark/Gold), Vanilla JavaScript (Fetch API)
- **Môi trường phát triển:** XAMPP (Apache + MySQL)

## Cấu trúc thư mục

```text
cafe_pos/
├── index.php                  # Điều hướng theo trạng thái đăng nhập và ca làm việc
├── config/
│   ├── app.php                # Cấu hình múi giờ (Asia/Ho_Chi_Minh) & mã băm PIN quản lý
│   └── database.php           # Kết nối PDO MySQL theo mẫu Singleton
├── core/
│   ├── auth.php               # Quản lý session, khóa ca và Mã PIN quản lý
│   ├── query.php              # Hàm trợ giúp truy vấn Prepared Statements
│   └── support.php            # Chuẩn hóa JSON response, format mã ca, escape HTML
├── api/
│   ├── bienthemon.php         # CRUD biến thể món theo size & giá
│   ├── manager_unlock.php     # Xác thực mở/khóa chế độ quản lý bằng Mã PIN
│   ├── menu.php               # Danh sách, chi tiết và CRUD món
│   ├── order.php              # Tạo đơn, lưu tạm, thanh toán, hủy đơn & chi tiết hóa đơn
│   ├── password_change.php    # Đổi mật khẩu tài khoản nhân viên
│   ├── promotion.php          # Tra cứu và CRUD chương trình khuyến mại
│   ├── shift.php              # Mở ca, thống kê ca, đóng ca & đối chiếu tiền mặt
│   └── topping.php            # CRUD topping và trạng thái bán
├── view/
│   ├── login.php              # Màn hình đăng nhập
│   ├── shift.php              # Màn hình quản lý ca làm việc
│   ├── main.php               # Màn hình bán hàng chính (POS)
│   └── menu.php               # Màn hình quản lý thực đơn & khuyến mại
└── assets/
    ├── css/main.css           # Giao diện màn hình bán hàng
    └── js/main.js             # Logic giỏ hàng, thanh toán, phím tắt F2 / F9 / Esc
```

## Hướng dẫn cài đặt và chạy cục bộ

1. **Cài đặt XAMPP** và khởi động **Apache** cùng **MySQL**.
2. **Đặt mã nguồn** vào thư mục `htdocs/cafe_pos` của XAMPP.
3. **Khởi tạo cơ sở dữ liệu:**
   - Mở phpMyAdmin (`http://localhost/phpmyadmin`), tạo cơ sở dữ liệu tên **`cafe_pos`** (`utf8mb4_unicode_ci`).
   - Import tệp SQL khởi tạo cấu trúc 12 bảng và dữ liệu mẫu vào cơ sở dữ liệu `cafe_pos`.
4. **Kiểm tra cấu hình kết nối** tại `config/database.php` (mặc định: `HOST = localhost`, `DBNAME = cafe_pos`, `USERNAME = root`, `PASSWORD = ''`).
5. **Truy cập ứng dụng** tại: `http://localhost/cafe_pos/`

## Thông tin kiểm thử mặc định

| Tài khoản (`MaNV`) | Họ tên | Mật khẩu |
| --- | --- | --- |
| `NV01` | Nguyễn Minh Anh | `123456` |
| `NV02` | Trần Văn Bình | `123456` |

- **Mã PIN mở khóa quản lý thực đơn / khuyến mại:** `1234` *(lưu dạng mã băm bcrypt tại `MANAGER_EDIT_PIN_HASH` trong `config/app.php`, giới hạn tối đa 5 lần nhập sai)*
