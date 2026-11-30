<?php

// FILE: backend/core/bootstrap.php
// LÀM GÌ: Nạp lớp backend, chuẩn hóa JSON lỗi và mở session an toàn cho API.
// NHẬN VÀO: Không nhận tham số; chạy một lần ở đầu mỗi endpoint.
// TRẢ RA: Autoload, Content-Type JSON, handler lỗi và session wms_sid sẵn sàng.
// CÓ THỂ BÁO LỖI GÌ: Lỗi PHP chưa xử lý được trả MA_LOI_HE_THONG và ghi log phía server.

ini_set('display_errors', '0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/constants.php';

spl_autoload_register(function (string $className): void {
    $directories = [
        __DIR__,
        __DIR__ . '/../repositories',
        __DIR__ . '/../services',
        __DIR__ . '/../lib',
    ];

    foreach ($directories as $directory) {
        $filePath = $directory . DIRECTORY_SEPARATOR . $className . '.php';
        if (is_file($filePath)) {
            require_once $filePath;
            return;
        }
    }
});

set_exception_handler(function (Throwable $exception): void {
    if ($exception instanceof AppException) {
        Response::fail(
            $exception->errorCode,
            $exception->getMessage(),
            $exception->httpStatus,
            $exception->fields
        );
    }

    $logDirectory = __DIR__ . '/../storage/logs';
    if (!is_dir($logDirectory) && !mkdir($logDirectory, 0775, true) && !is_dir($logDirectory)) {
        error_log('WMS could not create application log directory.');
    }

    $logEntry = sprintf(
        "[%s] %s in %s:%d\n%s\n",
        date('Y-m-d H:i:s'),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        $exception->getTraceAsString()
    );
    $logPath = $logDirectory . '/app.log';
    if (file_put_contents($logPath, $logEntry, FILE_APPEND | LOCK_EX) === false) {
        error_log($logEntry);
    }

    // Không gửi message, SQL hay đường dẫn server về client.
    Response::fail(
        AppConstants::ERROR_SYSTEM,
        'Đã xảy ra lỗi hệ thống.',
        500
    );
});

// Dùng cookie riêng, HttpOnly và SameSite=Lax để JavaScript không đọc session ID trực tiếp.
session_name('wms_sid');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (!session_start()) {
    throw new RuntimeException('Không thể khởi động session.');
}
