<?php

// FILE: backend/core/Database.php
// LÀM GÌ: Tạo và dùng lại một kết nối PDO tới MySQL của WMS.
// NHẬN VÀO: backend/config/config.php chứa host, cổng, tài khoản và tên cơ sở dữ liệu.
// TRẢ RA: Một PDO dùng exception, FETCH_ASSOC và prepared statement thật.
// CÓ THỂ BÁO LỖI GÌ: PDOException nếu MySQL chưa chạy hoặc thông tin kết nối sai.

class Database
{
    private static ?PDO $connection = null;

    /**
     * Lấy duy nhất một kết nối PDO và đặt thời gian MySQL theo múi giờ Việt Nam.
     *
     * Đầu vào: Không có; đọc cấu hình cục bộ.
     * Đầu ra: Kết nối PDO dùng chung trong tiến trình hiện tại.
     * Lỗi có thể ném: PDOException nếu kết nối tới MySQL hoặc đặt múi giờ thất bại.
     */
    public static function pdo(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $config = require __DIR__ . '/../config/config.php';
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        $connection = new PDO($dsn, $config['user'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        // Dùng +07:00 để CURRENT_TIMESTAMP lưu đúng giờ Việt Nam trên phiên kết nối này.
        $connection->exec("SET time_zone = '+07:00'");
        self::$connection = $connection;

        return self::$connection;
    }
}
