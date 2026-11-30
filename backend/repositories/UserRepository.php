<?php

// FILE: backend/repositories/UserRepository.php
// LÀM GÌ: Đọc thông tin tài khoản và vai trò từ các bảng B1.
// NHẬN VÀO: Tên đăng nhập hoặc ID tài khoản.
// TRẢ RA: Dòng user phục vụ đăng nhập, hoặc null nếu không tìm thấy.
// CÓ THỂ BÁO LỖI GÌ: PDOException nếu MySQL không thực hiện được câu truy vấn.

class UserRepository
{
    private PDO $pdo;

    /**
     * Nhận kết nối PDO để mọi câu SQL của repository dùng cùng cấu hình MySQL.
     *
     * Đầu vào: Kết nối PDO.
     * Đầu ra: Không có.
     * Lỗi có thể ném: PDOException nếu không thể lấy kết nối Database::pdo().
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * Tìm tài khoản theo tên đăng nhập để xác minh mật khẩu.
     *
     * Đầu vào: Tên đăng nhập cần tìm.
     * Đầu ra: Các trường cần xác thực, gồm hash nội bộ, trạng thái và mã vai trò; hoặc null.
     * Lỗi có thể ném: PDOException nếu câu SQL thất bại.
     */
    public function findByLogin(string $login): ?array
    {
        // JOIN lấy mã vai trò từ bảng vai_tro để session nhận ADMIN/STAFF thay vì ID nội bộ.
        // Dấu ? truyền tên đăng nhập riêng khỏi SQL, tránh ghép input vào câu truy vấn.
        $statement = $this->pdo->prepare(
            'SELECT u.id, u.ten_dang_nhap, u.mat_khau_hash, u.ho_ten, u.trang_thai, r.ma_vai_tro AS vai_tro
             FROM nguoi_dung AS u
             INNER JOIN vai_tro AS r ON r.id = u.vai_tro_id
             WHERE u.ten_dang_nhap = ?
             LIMIT 1'
        );
        $statement->execute([$login]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    /**
     * Tìm lại tài khoản theo ID để kiểm tra trạng thái mỗi lần API được bảo vệ gọi tới.
     *
     * Đầu vào: ID đã lưu trong session.
     * Đầu ra: Các trường hiện tại của tài khoản và vai trò; hoặc null nếu tài khoản đã bị xóa.
     * Lỗi có thể ném: PDOException nếu câu SQL thất bại.
     */
    public function findById(int $userId): ?array
    {
        // JOIN lấy vai trò mới nhất từ DB để quyền trong session không bị cũ sau khi đổi vai trò.
        // Dấu ? giúp ID session luôn được MySQL xử lý như dữ liệu.
        $statement = $this->pdo->prepare(
            'SELECT u.id, u.ten_dang_nhap, u.mat_khau_hash, u.ho_ten, u.trang_thai, r.ma_vai_tro AS vai_tro
             FROM nguoi_dung AS u
             INNER JOIN vai_tro AS r ON r.id = u.vai_tro_id
             WHERE u.id = ?
             LIMIT 1'
        );
        $statement->execute([$userId]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }
}
