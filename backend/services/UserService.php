<?php

// FILE: backend/services/UserService.php
// LÀM GÌ: Áp dụng luật tạo, tìm kiếm và quản lý tài khoản ADMIN/STAFF.
// NHẬN VÀO: Dữ liệu JSON hoặc query đã đọc từ API và người quản trị hiện tại.
// TRẢ RA: Thông tin tài khoản an toàn, không bao gồm mat_khau_hash.
// CÓ THỂ BÁO LỖI GÌ: AppException 404/409/422 hoặc PDOException nếu DB gặp lỗi.

class UserService
{
    private PDO $pdo;
    private UserRepository $users;

    /**
     * Dùng cùng một PDO cho service và repository để transaction bao trùm cập nhật.
     *
     * Đầu vào: UserRepository và PDO tùy chọn để phục vụ kiểm thử.
     * Đầu ra: Không có.
     * Lỗi có thể ném: PDOException nếu không mở được kết nối cơ sở dữ liệu.
     */
    public function __construct(?UserRepository $users = null, ?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
        $this->users = $users ?? new UserRepository($this->pdo);
    }

    /**
     * Tìm tài khoản theo bộ lọc và trả kết quả phân trang.
     *
     * Đầu vào: Query q, vai_tro, trang_thai, page và per_page.
     * Đầu ra: items, tong, trang và per_page; mỗi item không có trường mật khẩu.
     * Lỗi có thể ném: AppException DU_LIEU_KHONG_HOP_LE nếu filter không đúng.
     */
    public function listUsers(array $query): array
    {
        $q = $query['q'] ?? '';
        $role = $query['vai_tro'] ?? null;
        $status = $query['trang_thai'] ?? null;
        $pageInput = $query['page'] ?? 1;
        $perPageInput = $query['per_page'] ?? 20;

        if ($role === '') {
            $role = null;
        }
        if ($status === '') {
            $status = null;
        }

        Validator::validate([
            'q' => $q,
            'vai_tro' => $role,
            'trang_thai' => $status,
            'page' => $pageInput,
            'per_page' => $perPageInput,
        ], [
            'q' => [
                'string' => true,
                'min_length' => 0,
                'max_length' => 150,
            ],
            'vai_tro' => [
                'string' => true,
                'allowed' => [AppConstants::ROLE_ADMIN, AppConstants::ROLE_STAFF],
            ],
            'trang_thai' => [
                'allowed' => ['0', '1', 0, 1],
            ],
            'page' => [
                'required' => true,
                'positive_integer' => true,
            ],
            'per_page' => [
                'required' => true,
                'positive_integer' => true,
            ],
        ]);

        $page = (int) $pageInput;
        $perPage = min((int) $perPageInput, 100);
        if ($page > intdiv(PHP_INT_MAX, $perPage)) {
            // UC-ADM-12: từ chối offset vượt giới hạn số nguyên thay vì tạo truy vấn sai.
            throw new AppException(
                AppConstants::ERROR_INVALID_DATA,
                'Giá trị page quá lớn.',
                422,
                ['page' => ['Giá trị page vượt giới hạn cho phép.']]
            );
        }

        $filters = [
            'q' => $q,
            'vai_tro' => $role,
            'trang_thai' => $status === null ? null : (int) $status,
        ];
        $result = $this->users->listManagedUsers($filters, $page, $perPage);

        return [
            'items' => $result['items'],
            'tong' => $result['tong'],
            'trang' => $page,
            'per_page' => $perPage,
        ];
    }

    /**
     * Tạo tài khoản mới và chỉ trả lại các trường công khai.
     *
     * Đầu vào: ten_dang_nhap, mat_khau, ho_ten và vai_tro.
     * Đầu ra: User mới gồm ID, tên đăng nhập, họ tên, vai trò, trạng thái và thời điểm tạo.
     * Lỗi có thể ném: AppException 409 tên trùng hoặc 422 dữ liệu sai; PDOException khi DB lỗi.
     */
    public function createUser(array $input): array
    {
        if (isset($input['ten_dang_nhap']) && is_string($input['ten_dang_nhap'])) {
            $input['ten_dang_nhap'] = strtolower($input['ten_dang_nhap']);
        }

        Validator::validate($input, [
            'ten_dang_nhap' => [
                'required' => true,
                'string' => true,
                'min_length' => 3,
                'max_length' => 30,
                'regex' => '/^[a-z0-9_.]+$/D',
            ],
            'mat_khau' => [
                'required' => true,
                'string' => true,
                'min_length' => 8,
                'max_length' => 255,
            ],
            'ho_ten' => [
                'required' => true,
                'string' => true,
                'min_length' => 1,
                'max_length' => 150,
            ],
            'vai_tro' => [
                'required' => true,
                'string' => true,
                'allowed' => [AppConstants::ROLE_ADMIN, AppConstants::ROLE_STAFF],
            ],
        ]);

        $login = $input['ten_dang_nhap'];
        if ($this->users->usernameExists($login)) {
            // UC-ADM-12: tên đăng nhập là duy nhất; báo 409 thay vì tạo tài khoản sai.
            throw new AppException(
                AppConstants::ERROR_DUPLICATE_USERNAME,
                'Tên đăng nhập đã được sử dụng.',
                409
            );
        }

        $roleId = $this->users->findRoleId($input['vai_tro']);
        if ($roleId === null) {
            throw new RuntimeException('Không tìm thấy mã vai trò trong bảng vai_tro.');
        }

        // password_hash tạo hash một chiều để DB không lưu mật khẩu rõ.
        $passwordHash = password_hash($input['mat_khau'], PASSWORD_DEFAULT);
        try {
            $userId = $this->users->createManagedUser(
                $login,
                $passwordHash,
                $input['ho_ten'],
                $roleId
            );
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                // UC-ADM-12: unique index xử lý an toàn cả hai request tạo cùng lúc.
                throw new AppException(
                    AppConstants::ERROR_DUPLICATE_USERNAME,
                    'Tên đăng nhập đã được sử dụng.',
                    409,
                    null,
                    $exception
                );
            }
            throw $exception;
        }

        $user = $this->users->findManagedUserById($userId);
        if ($user === null) {
            throw new RuntimeException('Không đọc lại được tài khoản vừa tạo.');
        }

        return $user;
    }

    /**
     * Đặt lại mật khẩu của một tài khoản bằng mật khẩu mới đã được băm.
     *
     * Đầu vào: nguoi_dung_id và mat_khau_moi.
     * Đầu ra: ID và tên đăng nhập của tài khoản được cập nhật.
     * Lỗi có thể ném: AppException 404 nếu không có user, 422 nếu dữ liệu sai.
     */
    public function resetPassword(array $input): array
    {
        Validator::validate($input, [
            'nguoi_dung_id' => [
                'required' => true,
                'positive_integer' => true,
            ],
            'mat_khau_moi' => [
                'required' => true,
                'string' => true,
                'min_length' => 8,
                'max_length' => 255,
            ],
        ]);

        $userId = (int) $input['nguoi_dung_id'];
        $user = $this->users->findManagedUserById($userId);
        if ($user === null) {
            // UC-ADM-13: không báo thành công nếu không tồn tại tài khoản đích.
            throw new AppException(
                AppConstants::ERROR_USER_NOT_FOUND,
                'Không tìm thấy tài khoản.',
                404
            );
        }

        // password_hash thay hash cũ nên mật khẩu cũ không còn xác thực được.
        $this->users->updatePasswordHash($userId, password_hash($input['mat_khau_moi'], PASSWORD_DEFAULT));

        return [
            'nguoi_dung_id' => $userId,
            'ten_dang_nhap' => $user['ten_dang_nhap'],
        ];
    }

    /**
     * Đổi vai trò, khóa Admin hiện hành và giữ lại ít nhất một Admin đang hoạt động.
     *
     * Đầu vào: nguoi_dung_id, vai_tro mới và user ADMIN đang thực hiện request.
     * Đầu ra: Thông tin công khai mới nhất của tài khoản đích.
     * Lỗi có thể ném: AppException 404/409/422; PDOException nếu transaction thất bại.
     */
    public function setRole(array $input, array $actor): array
    {
        Validator::validate($input, [
            'nguoi_dung_id' => [
                'required' => true,
                'positive_integer' => true,
            ],
            'vai_tro' => [
                'required' => true,
                'string' => true,
                'allowed' => [AppConstants::ROLE_ADMIN, AppConstants::ROLE_STAFF],
            ],
        ]);

        $userId = (int) $input['nguoi_dung_id'];
        $newRole = $input['vai_tro'];
        if ($userId === (int) $actor['id'] && $newRole !== AppConstants::ROLE_ADMIN) {
            // UC-ADM-14: Admin không thể tự hạ vai trò của chính mình.
            throw new AppException(
                AppConstants::ERROR_SELF_MANAGEMENT,
                'Bạn không được tự hạ quyền của chính mình.',
                409
            );
        }

        try {
            // Mở transaction để kiểm tra số Admin và cập nhật vai trò như một thao tác nguyên tử.
            $this->pdo->beginTransaction();
            $activeAdminIds = $this->users->lockActiveAdminIds();
            $target = $this->users->findManagedUserByIdForUpdate($userId);
            if ($target === null) {
                // UC-ADM-13: đổi vai trò chỉ áp dụng cho tài khoản đang tồn tại.
                throw new AppException(
                    AppConstants::ERROR_USER_NOT_FOUND,
                    'Không tìm thấy tài khoản.',
                    404
                );
            }

            if ($target['vai_tro'] === AppConstants::ROLE_ADMIN &&
                $target['trang_thai'] === 1 &&
                $newRole !== AppConstants::ROLE_ADMIN &&
                count($activeAdminIds) <= 1
            ) {
                // UC-ADM-14: không để thay đổi này làm hệ thống mất Admin đang hoạt động cuối cùng.
                throw new AppException(
                    AppConstants::ERROR_LAST_ACTIVE_ADMIN,
                    'Hệ thống phải còn ít nhất một Admin đang hoạt động.',
                    409
                );
            }

            $roleId = $this->users->findRoleId($newRole);
            if ($roleId === null) {
                throw new RuntimeException('Không tìm thấy mã vai trò trong bảng vai_tro.');
            }
            $this->users->updateRole($userId, $roleId);
            // Commit giữ thay đổi vai trò sau khi mọi ràng buộc đã được kiểm tra.
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                // Rollback giữ nguyên vai trò cũ nếu validation nghiệp vụ hoặc SQL thất bại.
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        $updatedUser = $this->users->findManagedUserById($userId);
        if ($updatedUser === null) {
            throw new RuntimeException('Không đọc lại được tài khoản sau khi đổi vai trò.');
        }

        return $updatedUser;
    }

    /**
     * Bật/tắt tài khoản mà không xóa dữ liệu lịch sử.
     *
     * Đầu vào: nguoi_dung_id, trang_thai 0/1 và user ADMIN đang thực hiện request.
     * Đầu ra: Thông tin công khai mới nhất của tài khoản đích.
     * Lỗi có thể ném: AppException 404/409/422; PDOException nếu transaction thất bại.
     */
    public function setStatus(array $input, array $actor): array
    {
        Validator::validate($input, [
            'nguoi_dung_id' => [
                'required' => true,
                'positive_integer' => true,
            ],
            'trang_thai' => [
                'required' => true,
                'allowed' => [0, 1, '0', '1'],
            ],
        ]);

        $userId = (int) $input['nguoi_dung_id'];
        $newStatus = (int) $input['trang_thai'];
        if ($userId === (int) $actor['id'] && $newStatus === 0) {
            // UC-ADM-14: Admin không thể tự khóa tài khoản đang dùng để quản trị.
            throw new AppException(
                AppConstants::ERROR_SELF_MANAGEMENT,
                'Bạn không được tự khóa tài khoản của chính mình.',
                409
            );
        }

        try {
            // Mở transaction để lần kiểm tra cuối và lần khóa tài khoản không bị request khác chen vào.
            $this->pdo->beginTransaction();
            $activeAdminIds = $this->users->lockActiveAdminIds();
            $target = $this->users->findManagedUserByIdForUpdate($userId);
            if ($target === null) {
                // UC-ADM-13: chỉ cho bật/tắt tài khoản đã tồn tại.
                throw new AppException(
                    AppConstants::ERROR_USER_NOT_FOUND,
                    'Không tìm thấy tài khoản.',
                    404
                );
            }

            if ($target['vai_tro'] === AppConstants::ROLE_ADMIN &&
                $target['trang_thai'] === 1 &&
                $newStatus === 0 &&
                count($activeAdminIds) <= 1
            ) {
                // UC-ADM-14: khóa Admin cuối sẽ khiến không còn người quản trị hoạt động.
                throw new AppException(
                    AppConstants::ERROR_LAST_ACTIVE_ADMIN,
                    'Hệ thống phải còn ít nhất một Admin đang hoạt động.',
                    409
                );
            }

            $this->users->updateStatus($userId, $newStatus);
            // Commit lưu trạng thái mới sau khi đảm bảo vẫn còn Admin hoạt động.
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                // Rollback ngăn trạng thái tài khoản đổi dở dang nếu có lỗi.
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        $updatedUser = $this->users->findManagedUserById($userId);
        if ($updatedUser === null) {
            throw new RuntimeException('Không đọc lại được tài khoản sau khi đổi trạng thái.');
        }

        return $updatedUser;
    }
}
