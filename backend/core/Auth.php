<?php

// FILE: backend/core/Auth.php
// LÀM GÌ: Quản lý session đăng nhập và kiểm tra quyền từ trạng thái hiện tại trong DB.
// NHẬN VÀO: Dữ liệu user an toàn, session hiện tại và vai trò endpoint yêu cầu.
// TRẢ RA: User đang đăng nhập; lỗi 401/403 nếu chưa có quyền.
// CÓ THỂ BÁO LỖI GÌ: AppException CHUA_DANG_NHAP hoặc KHONG_CO_QUYEN.

class Auth
{
    /**
     * Tạo session mới sau khi thông tin đăng nhập đã được AuthService xác minh.
     *
     * Đầu vào: User array chỉ chứa id, ten_dang_nhap, ho_ten và vai_tro.
     * Đầu ra: Session ID mới và dữ liệu user an toàn trong session.
     * Lỗi có thể ném: RuntimeException nếu PHP không thể đổi session ID.
     */
    public static function login(array $user): void
    {
        // Đổi session ID sau đăng nhập để session cũ không thể bị dùng lại.
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Không thể tạo session đăng nhập mới.');
        }

        $_SESSION = [
            'user_id' => (int) $user['id'],
            'user' => [
                'id' => (int) $user['id'],
                'ten_dang_nhap' => $user['ten_dang_nhap'],
                'ho_ten' => $user['ho_ten'],
                'vai_tro' => $user['vai_tro'],
            ],
        ];
    }

    /**
     * Hủy dữ liệu session và gửi cookie hết hạn về trình duyệt.
     *
     * Đầu vào: Session đã được bootstrap khởi động.
     * Đầu ra: Session không còn đăng nhập.
     * Lỗi có thể ném: RuntimeException nếu PHP không hủy được session phía server.
     */
    public static function logout(): void
    {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        $cookieOptions = [
            'expires' => time() - 42000,
            'path' => $cookie['path'] !== '' ? $cookie['path'] : '/',
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'] !== '' ? $cookie['samesite'] : 'Lax',
        ];
        if ($cookie['domain'] !== '') {
            $cookieOptions['domain'] = $cookie['domain'];
        }
        setcookie(session_name(), '', $cookieOptions);

        if (!session_destroy()) {
            throw new RuntimeException('Không thể hủy session đăng nhập.');
        }
    }

    /**
     * Trả user đã lưu trong session mà không truy vấn DB.
     *
     * Đầu vào: Session hiện tại.
     * Đầu ra: User an toàn hoặc null nếu session chưa đăng nhập.
     * Lỗi có thể ném: Không chủ động ném lỗi.
     */
    public static function user(): ?array
    {
        return isset($_SESSION['user']) && is_array($_SESSION['user'])
            ? $_SESSION['user']
            : null;
    }

    /**
     * Xác nhận session còn hợp lệ bằng cách đọc lại trang_thai trong DB ở mỗi request.
     *
     * Đầu vào: Session hiện tại và dữ liệu tài khoản mới nhất từ UserRepository.
     * Đầu ra: User hiện hành sau khi đồng bộ vai trò mới nhất.
     * Lỗi có thể ném: AppException CHUA_DANG_NHAP nếu session mất, user không còn hoặc bị khóa.
     */
    public static function requireLogin(): array
    {
        $sessionUser = self::user();
        if ($sessionUser === null || !isset($_SESSION['user_id'])) {
            // UC-ADM-01/UC-STF-01: request không có session đăng nhập bị chặn bằng 401.
            throw new AppException(
                AppConstants::ERROR_NOT_AUTHENTICATED,
                'Bạn cần đăng nhập để tiếp tục.',
                401
            );
        }

        $user = (new UserRepository())->findById((int) $_SESSION['user_id']);
        if ($user === null || (int) $user['trang_thai'] !== 1) {
            self::logout();
            // UC-ADM-01/UC-STF-01: khóa tài khoản có hiệu lực ngay ở request tiếp theo.
            throw new AppException(
                AppConstants::ERROR_NOT_AUTHENTICATED,
                'Phiên đăng nhập không còn hợp lệ.',
                401
            );
        }

        $safeUser = [
            'id' => (int) $user['id'],
            'ten_dang_nhap' => $user['ten_dang_nhap'],
            'ho_ten' => $user['ho_ten'],
            'vai_tro' => $user['vai_tro'],
        ];
        $_SESSION['user_id'] = $safeUser['id'];
        $_SESSION['user'] = $safeUser;

        return $safeUser;
    }

    /**
     * Chặn endpoint nếu user đã đăng nhập nhưng vai trò không đúng.
     *
     * Đầu vào: Mã vai trò cần có, ví dụ ADMIN hoặc STAFF.
     * Đầu ra: User có quyền để endpoint tiếp tục xử lý.
     * Lỗi có thể ném: AppException 401 nếu chưa đăng nhập, 403 nếu sai vai trò.
     */
    public static function requireRole(string $role): array
    {
        $user = self::requireLogin();
        if ($user['vai_tro'] !== $role) {
            // UC-ADM-01/UC-STF-01: mỗi endpoint chỉ cho đúng nhóm vai trò đã quy định.
            throw new AppException(
                AppConstants::ERROR_FORBIDDEN,
                'Bạn không có quyền thực hiện thao tác này.',
                403
            );
        }

        return $user;
    }
}
