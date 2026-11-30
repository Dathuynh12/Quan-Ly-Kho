# WMS - Hệ thống quản lý kho

## Cài đặt

1. Cài XAMPP có Apache, MySQL/MariaDB và PHP từ 8.0 trở lên.
2. Đặt dự án tại `D:\2027\xampp folder\htdocs\quanlikho`.
3. Bật Apache và MySQL trong XAMPP Control Panel.
4. Cấu hình riêng máy trong `backend/config/config.php` (không đưa file này lên Git).

## Chạy kiểm tra

Chạy các test từ thư mục gốc dự án:

```powershell
& "D:\2027\xampp folder\php\php.exe" backend/tests/b00_structure.php
```

URL API của dự án: `http://localhost/quanlikho/backend/api`.
