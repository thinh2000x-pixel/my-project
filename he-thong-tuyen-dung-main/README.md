# Hệ thống quản lý tuyển dụng

Dự án môn Thực hành làm việc nhóm – xây dựng website quản lý tuyển dụng bằng PHP và MySQL.

## 1. Giới thiệu

Website hỗ trợ ứng viên tìm kiếm việc làm và nhà tuyển dụng đăng, quản lý tin tuyển dụng. Dự án được phát triển phục vụ học tập và thực hành làm việc nhóm.

## 2. Công nghệ sử dụng

- PHP
- MySQL
- HTML, CSS, JavaScript
- XAMPP
- Git và GitHub

## 3. Chức năng chính

- Đăng ký, đăng nhập và đăng xuất.
- Tìm kiếm và xem chi tiết việc làm.
- Chức năng dành cho ứng viên.
- Chức năng dành cho nhà tuyển dụng.
- Quản lý đơn ứng tuyển.
- Chức năng quản trị hệ thống.

## 4. Cấu trúc dự án

```text
he-thong-tuyen-dung-main/
├── assets/
│   └── css/
│       └── style.css
├── config/
│   └── db.php
├── includes/
├── uploads/
├── admin.php
├── applications.php
├── auth.php
├── candidate.php
├── employer.php
├── index.php
├── job_detail.php
├── jobs.php
├── logout.php
├── ql_tuyendung.sql
└── README.md
```

## 5. Hướng dẫn cài đặt

### Yêu cầu

- XAMPP có Apache, PHP và MySQL.
- Trình duyệt web.

### Bước 1: Đưa source code vào XAMPP

Đặt thư mục dự án trong thư mục:

```text
C:\xampp\htdocs\
```

### Bước 2: Khởi động dịch vụ

Mở XAMPP Control Panel, nhấn **Start** tại Apache và MySQL.

### Bước 3: Tạo và import cơ sở dữ liệu

1. Truy cập http://localhost/phpmyadmin.
2. Tạo một cơ sở dữ liệu mới.
3. Chọn cơ sở dữ liệu vừa tạo, mở tab **Import**.
4. Chọn file `ql_tuyendung.sql` trong thư mục dự án và thực hiện import.

**Lưu ý:** Tên cơ sở dữ liệu cần khớp với tên được khai báo trong `config/db.php`.

### Bước 4: Kiểm tra cấu hình kết nối

Mở `config/db.php` và kiểm tra host, username, password và tên database. Với XAMPP mặc định thường dùng host `localhost`, username `root`; mật khẩu cần khớp cấu hình MySQL trên máy.

### Bước 5: Mở website

Nếu thư mục dự án nằm trực tiếp trong `C:\xampp\htdocs\he-thong-tuyen-dung-main\`, truy cập:

http://localhost/he-thong-tuyen-dung-main/

## 6. Kiểm tra sau cài đặt

Thử các chức năng phù hợp với tài khoản và dữ liệu đã tạo: đăng nhập/đăng xuất, tìm kiếm việc làm, xem chi tiết việc làm, thao tác ứng viên, nhà tuyển dụng và đơn ứng tuyển.

## 7. Làm việc với Git

Clone repository:

```bash
git clone https://github.com/thinh2000x-pixel/my-project.git
```

Sau khi thay đổi mã nguồn:

```bash
git add .
git commit -m "Mo ta noi dung thay doi"
git push origin main
```

Xem lịch sử commit:

```bash
git log --oneline
```

Mỗi thành viên nên commit các phần việc thực tế của mình với nội dung commit rõ ràng. Không tạo commit giả để làm tăng số lượng lịch sử.

## 8. Thông tin liên hệ

- Họ tên: Phạm Đức Thịnh
- Email: thinh2000x@gmail.com
- GitHub: https://github.com/thinh2000x-pixel

## 9. Repository

https://github.com/thinh2000x-pixel/my-project
