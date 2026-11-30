<?php

// FILE: backend/core/Request.php
// LÀM GÌ: Đọc method, JSON body, query string và file upload theo một cách thống nhất.
// NHẬN VÀO: Dữ liệu HTTP đã được PHP đặt trong $_SERVER, $_GET, $_FILES và php://input.
// TRẢ RA: Giá trị request; JSON sai định dạng được chuyển thành lỗi API 400.
// CÓ THỂ BÁO LỖI GÌ: AppException JSON_KHONG_HOP_LE nếu body không phải một object JSON hợp lệ.

class Request
{
    /**
     * Trả về method viết hoa để endpoint so sánh chính xác.
     *
     * Đầu vào: Không có; đọc $_SERVER.
     * Đầu ra: Chuỗi như GET hoặc POST.
     * Lỗi có thể ném: Không chủ động ném lỗi.
     */
    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /**
     * Đọc JSON object; bắt lỗi sớm để service không phải đoán body hỏng nghĩa là gì.
     *
     * Đầu vào: Body HTTP từ php://input.
     * Đầu ra: Mảng kết hợp key/value của JSON object.
     * Lỗi có thể ném: AppException JSON_KHONG_HOP_LE, HTTP 400, nếu JSON sai hoặc không phải object.
     */
    public static function json(): array
    {
        $rawBody = file_get_contents('php://input');
        if ($rawBody === false) {
            $rawBody = '';
        }

        try {
            $decodedObject = json_decode($rawBody, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            // UC-ADM-01/UC-STF-01: body không đọc được không được diễn giải thành dữ liệu đăng nhập.
            throw new AppException(
                AppConstants::ERROR_INVALID_JSON,
                'Nội dung JSON không hợp lệ.',
                400,
                null,
                $exception
            );
        }

        if (!$decodedObject instanceof stdClass) {
            // UC-ADM-01/UC-STF-01: endpoint nhận object JSON, không nhận chuỗi hay mảng JSON.
            throw new AppException(
                AppConstants::ERROR_INVALID_JSON,
                'Nội dung JSON phải là một object.',
                400
            );
        }

        return json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Đọc một query parameter hoặc trả toàn bộ query nếu không truyền tên.
     *
     * Đầu vào: Tên parameter tùy chọn và giá trị mặc định.
     * Đầu ra: Một giá trị query hoặc toàn bộ mảng $_GET.
     * Lỗi có thể ném: Không chủ động ném lỗi.
     */
    public static function query(?string $name = null, $default = null)
    {
        if ($name === null) {
            return $_GET;
        }

        return $_GET[$name] ?? $default;
    }

    /**
     * Trả file upload theo tên trường mà không tự xử lý nghiệp vụ file.
     *
     * Đầu vào: Tên trường trong multipart/form-data.
     * Đầu ra: Mảng metadata file hoặc null nếu trường không tồn tại.
     * Lỗi có thể ném: Không chủ động ném lỗi.
     */
    public static function file(string $name): ?array
    {
        return isset($_FILES[$name]) && is_array($_FILES[$name]) ? $_FILES[$name] : null;
    }
}
