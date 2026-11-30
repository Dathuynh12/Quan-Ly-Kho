<?php

// FILE: backend/core/Validator.php
// LÀM GÌ: Kiểm tra dữ liệu request và gom lỗi theo đúng tên từng trường.
// NHẬN VÀO: Mảng dữ liệu cùng các quy tắc cần áp dụng cho từng trường.
// TRẢ RA: Không có lỗi nếu hợp lệ; nếu sai thì báo 422 DU_LIEU_KHONG_HOP_LE.
// CÓ THỂ BÁO LỖI GÌ: AppException 422 với fields mô tả từng giá trị không hợp lệ.

class Validator
{
    /**
     * Kiểm tra giá trị có mặt và không phải chuỗi rỗng.
     *
     * Đầu vào: Giá trị của một trường.
     * Đầu ra: true nếu trường có giá trị, false nếu thiếu hoặc rỗng.
     * Lỗi có thể ném: Không chủ động ném lỗi.
     */
    public static function required($value): bool
    {
        return $value !== null && !(is_string($value) && trim($value) === '');
    }

    /**
     * Kiểm tra độ dài chuỗi trong giới hạn đã chọn.
     *
     * Đầu vào: Chuỗi, độ dài tối thiểu và tối đa.
     * Đầu ra: true nếu chuỗi nằm trong giới hạn.
     * Lỗi có thể ném: Không chủ động ném lỗi.
     */
    public static function length(string $value, int $minimum, int $maximum): bool
    {
        $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
        return $length >= $minimum && $length <= $maximum;
    }

    /**
     * Kiểm tra số nguyên dương, chấp nhận cả chuỗi số từ JSON/form.
     *
     * Đầu vào: Giá trị cần dùng làm số nguyên dương.
     * Đầu ra: true nếu dạng số là nguyên và lớn hơn 0.
     * Lỗi có thể ném: Không chủ động ném lỗi.
     */
    public static function positiveInteger($value): bool
    {
        return (is_int($value) && $value > 0) ||
            (is_string($value) && preg_match('/^[1-9][0-9]*$/', $value) === 1);
    }

    /**
     * Kiểm tra giá trị có nằm trong danh sách cho phép.
     *
     * Đầu vào: Giá trị và danh sách hợp lệ.
     * Đầu ra: true nếu có phần tử khớp tuyệt đối.
     * Lỗi có thể ném: Không chủ động ném lỗi.
     */
    public static function inList($value, array $allowed): bool
    {
        return in_array($value, $allowed, true);
    }

    /**
     * Kiểm tra chuỗi theo biểu thức chính quy.
     *
     * Đầu vào: Chuỗi và pattern PCRE.
     * Đầu ra: true nếu pattern khớp.
     * Lỗi có thể ném: Không chủ động ném lỗi.
     */
    public static function regex(string $value, string $pattern): bool
    {
        return preg_match($pattern, $value) === 1;
    }

    /**
     * Chạy nhiều quy tắc và trả tất cả lỗi trong một lần để frontend hiển thị cạnh trường.
     *
     * Đầu vào: Mảng dữ liệu và map quy tắc, ví dụ required/string/min_length/max_length.
     * Đầu ra: Không có nếu hợp lệ.
     * Lỗi có thể ném: AppException DU_LIEU_KHONG_HOP_LE, HTTP 422, kèm fields theo trường.
     */
    public static function validate(array $data, array $rules): void
    {
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            if (!empty($fieldRules['required']) && !self::required($value)) {
                $errors[$field][] = 'Trường này là bắt buộc.';
                continue;
            }
            if ($value === null) {
                continue;
            }

            if (!empty($fieldRules['string']) && !is_string($value)) {
                $errors[$field][] = 'Giá trị phải là chuỗi.';
                continue;
            }
            if (is_string($value) && isset($fieldRules['min_length'], $fieldRules['max_length']) &&
                !self::length($value, (int) $fieldRules['min_length'], (int) $fieldRules['max_length'])
            ) {
                $errors[$field][] = 'Độ dài phải từ ' . $fieldRules['min_length'] . ' đến ' . $fieldRules['max_length'] . ' ký tự.';
            }
            if (!empty($fieldRules['positive_integer']) && !self::positiveInteger($value)) {
                $errors[$field][] = 'Giá trị phải là số nguyên dương.';
            }
            if (isset($fieldRules['allowed']) && !self::inList($value, $fieldRules['allowed'])) {
                $errors[$field][] = 'Giá trị không nằm trong danh sách cho phép.';
            }
            if (isset($fieldRules['regex']) && is_string($value) && !self::regex($value, $fieldRules['regex'])) {
                $errors[$field][] = 'Giá trị không đúng định dạng.';
            }
        }

        if ($errors !== []) {
            // UC-ADM-01/UC-STF-01: client cần biết trường nào thiếu hoặc không đúng dạng đăng nhập.
            throw new AppException(
                AppConstants::ERROR_INVALID_DATA,
                'Dữ liệu gửi lên không hợp lệ.',
                422,
                $errors
            );
        }
    }
}
