<?php

// FILE: backend/core/Response.php
// LÀM GÌ: Tạo JSON response thành công hoặc lỗi theo hợp đồng API WMS.
// NHẬN VÀO: Dữ liệu, thông báo và HTTP status; hoặc mã lỗi cùng fields tùy chọn.
// TRẢ RA: JSON UTF-8 và kết thúc request để không nối thêm output ngoài hợp đồng.
// CÓ THỂ BÁO LỖI GÌ: Không chủ động ném lỗi; các lời gọi đều kết thúc bằng exit.

class Response
{
    /**
     * Trả JSON thành công với data và message.
     *
     * Đầu vào: Data, thông báo tùy chọn và status HTTP.
     * Đầu ra: JSON dạng success/data/message; hàm tự kết thúc tiến trình request.
     * Lỗi có thể ném: Không chủ động ném lỗi.
     */
    public static function ok($data, string $message = '', int $status = 200): void
    {
        http_response_code($status);
        echo json_encode([
            'success' => true,
            'data' => $data,
            'message' => $message,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    /**
     * Trả JSON lỗi; fields chỉ xuất hiện khi lỗi cần chỉ rõ trường nhập sai.
     *
     * Đầu vào: Mã lỗi, thông báo, status HTTP và fields tùy chọn.
     * Đầu ra: JSON dạng success=false/error; hàm tự kết thúc tiến trình request.
     * Lỗi có thể ném: Không chủ động ném lỗi.
     */
    public static function fail(string $code, string $message, int $status, ?array $fields = null): void
    {
        http_response_code($status);
        $error = [
            'code' => $code,
            'message' => $message,
        ];
        if ($fields !== null) {
            $error['fields'] = $fields;
        }

        echo json_encode([
            'success' => false,
            'error' => $error,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}
