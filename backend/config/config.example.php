<?php

// FILE: backend/config/config.example.php
// LÀM GÌ: Cung cấp cấu hình mẫu để tạo config.php cho máy XAMPP.
// NHẬN VÀO: Không nhận tham số; các giá trị phù hợp môi trường quanlikho hiện tại.
// TRẢ RA: Mảng thông tin MySQL, múi giờ và URL API.
// CÓ THỂ BÁO LỖI GÌ: Thông tin MySQL trên máy khác có thể cần được chủ máy điều chỉnh.

return [
    'base_url' => 'http://localhost/quanlikho/backend/api',
    'host' => '127.0.0.1',
    'port' => 3306,
    'user' => 'root',
    'password' => '',
    'database' => 'wms_db',
    'charset' => 'utf8mb4',
    'timezone' => 'Asia/Ho_Chi_Minh',
];
