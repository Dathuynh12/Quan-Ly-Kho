<?php

// FILE: backend/services/AuthService.php
// LÀM GÌ: Xác minh dữ liệu đăng nhập, mật khẩu và trạng thái tài khoản.
// NHẬN VÀO: ten_dang_nhap và mat_khau từ JSON request.
// TRẢ RA: Chỉ các trường công khai id, ten_dang_nhap, ho_ten và vai_tro.
// CÓ THỂ BÁO LỖI GÌ: AppException 422 cho dữ liệu sai, 401 cho thông tin sai, 403 cho tài khoản khóa.

class AuthService
{
    private UserRepository $users;

    /**
     * Nhận repository để service không tự viết SQL.
     *
     * Đầu vào: UserRepository tùy chọn; nếu bỏ trống service tự lấy repository mặc định.
     * Đầu ra: Không có.
     * Lỗi có thể ném: PDOException nếu tạo repository không mở được kết nối.
     */
    public function __construct(?UserRepository $users = null)
    {
        $this->users = $users ?? new UserRepository();
    }

    /**
     * Xác minh đăng nhập nhưng không bao giờ trả password hash cho endpoint.
     *
     * Đầu vào: Mảng JSON có ten_dang_nhap và mat_khau.
     * Đầu ra: Mảng thông tin an toàn gồm id, ten_dang_nhap, ho_ten, vai_tro.
     * Lỗi có thể ném: AppException 422, 401 hoặc 403 theo dữ liệu và trạng thái tài khoản.
     */
    public function authenticate(array $input): array
    {
        Validator::validate($input, [
            'ten_dang_nhap' => [
                'required' => true,
                'string' => true,
                'min_length' => 1,
                'max_length' => 50,
            ],
            'mat_khau' => [
                'required' => true,
                'string' => true,
                'min_length' => 1,
                'max_length' => 255,
            ],
        ]);

        $user = $this->users->findByLogin($input['ten_dang_nhap']);
        // password_verify so sánh mật khẩu nhập với hash một chiều; hash không được giải mã ngược.
        // UC-ADM-01/UC-STF-01: tên không tồn tại và mật khẩu sai cùng nhận một lỗi 401.
        if ($user === null || !password_verify($input['mat_khau'], $user['mat_khau_hash'])) {
            throw new AppException(
                AppConstants::ERROR_INVALID_CREDENTIALS,
                'Tên đăng nhập hoặc mật khẩu không đúng.',
                401
            );
        }

        // UC-ADM-01/UC-STF-01: chỉ báo tài khoản khóa sau khi mật khẩu đã được xác minh đúng.
        if ((int) $user['trang_thai'] !== 1) {
            throw new AppException(
                AppConstants::ERROR_ACCOUNT_DISABLED,
                'Tài khoản đã bị khóa.',
                403
            );
        }

        // Chỉ tạo payload công khai; mat_khau_hash không thể lọt vào JSON hoặc session.
        return [
            'id' => (int) $user['id'],
            'ten_dang_nhap' => $user['ten_dang_nhap'],
            'ho_ten' => $user['ho_ten'],
            'vai_tro' => $user['vai_tro'],
        ];
    }
}
