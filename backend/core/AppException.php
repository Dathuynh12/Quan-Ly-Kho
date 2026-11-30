<?php

// FILE: backend/core/AppException.php
// LÀM GÌ: Mang mã, thông báo, HTTP status và lỗi theo từng trường qua các lớp backend.
// NHẬN VÀO: Mã lỗi, câu thông báo, status HTTP, fields tùy chọn và exception gốc nếu có.
// TRẢ RA: Exception có dữ liệu an toàn để bootstrap trả JSON.
// CÓ THỂ BÁO LỖI GÌ: Không chủ động ném lỗi; lỗi này được ném khi nghiệp vụ cần báo client.

class AppException extends RuntimeException
{
    public string $errorCode;
    public int $httpStatus;
    public ?array $fields;

    /**
     * Lưu thông tin lỗi nghiệp vụ mà API được phép trả cho client.
     *
     * Đầu vào: Mã lỗi, thông báo, mã HTTP, danh sách lỗi theo trường và lỗi gốc tùy chọn.
     * Đầu ra: AppException có thể được bootstrap chuyển thành JSON chuẩn.
     * Lỗi có thể ném: Không chủ động ném lỗi.
     */
    public function __construct(
        string $errorCode,
        string $message,
        int $httpStatus = 400,
        ?array $fields = null,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
        $this->errorCode = $errorCode;
        $this->httpStatus = $httpStatus;
        $this->fields = $fields;
    }
}
