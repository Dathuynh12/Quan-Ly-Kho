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

    /**
     * Lấy danh sách tài khoản an toàn có bộ lọc và phân trang.
     *
     * Đầu vào: Bộ lọc q/vai_tro/trang_thai, số trang và số dòng mỗi trang.
     * Đầu ra: Mảng items không có hash mật khẩu và tổng số dòng khớp.
     * Lỗi có thể ném: PDOException nếu truy vấn MySQL thất bại.
     */
    public function listManagedUsers(array $filters, int $page, int $perPage): array
    {
        $where = ' WHERE 1 = 1';
        $parameters = [];
        if ($filters['q'] !== '') {
            $where .= ' AND (u.ten_dang_nhap LIKE ? OR u.ho_ten LIKE ?)';
            $search = '%' . $filters['q'] . '%';
            $parameters[] = $search;
            $parameters[] = $search;
        }
        if ($filters['vai_tro'] !== null) {
            $where .= ' AND r.ma_vai_tro = ?';
            $parameters[] = $filters['vai_tro'];
        }
        if ($filters['trang_thai'] !== null) {
            $where .= ' AND u.trang_thai = ?';
            $parameters[] = $filters['trang_thai'];
        }

        // JOIN chỉ lấy mã vai trò; SELECT không đưa mat_khau_hash vào danh sách.
        // Mọi giá trị lọc vẫn là dấu ? riêng, không ghép nội dung người dùng vào SQL.
        $countStatement = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM nguoi_dung AS u
             INNER JOIN vai_tro AS r ON r.id = u.vai_tro_id' . $where
        );
        $countStatement->execute($parameters);
        $total = (int) $countStatement->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $listStatement = $this->pdo->prepare(
            'SELECT u.id, u.ten_dang_nhap, u.ho_ten, r.ma_vai_tro AS vai_tro,
                    u.trang_thai, u.tao_luc
             FROM nguoi_dung AS u
             INNER JOIN vai_tro AS r ON r.id = u.vai_tro_id' . $where . '
             ORDER BY u.id DESC
             LIMIT ? OFFSET ?'
        );
        foreach ($parameters as $index => $parameter) {
            $listStatement->bindValue($index + 1, $parameter);
        }
        $listStatement->bindValue(count($parameters) + 1, $perPage, PDO::PARAM_INT);
        $listStatement->bindValue(count($parameters) + 2, $offset, PDO::PARAM_INT);
        $listStatement->execute();

        $items = $listStatement->fetchAll();
        foreach ($items as &$item) {
            $item['id'] = (int) $item['id'];
            $item['trang_thai'] = (int) $item['trang_thai'];
        }
        unset($item);

        return ['items' => $items, 'tong' => $total];
    }

    /**
     * Kiểm tra tên đăng nhập đã được dùng trước khi tạo tài khoản.
     *
     * Đầu vào: Tên đăng nhập đã được chuẩn hóa chữ thường.
     * Đầu ra: true nếu đã có tài khoản, false nếu còn trống.
     * Lỗi có thể ném: PDOException nếu câu truy vấn thất bại.
     */
    public function usernameExists(string $login): bool
    {
        // Dấu ? giữ tên đăng nhập làm dữ liệu; UNIQUE vẫn là lớp bảo vệ cuối khi có request đồng thời.
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM nguoi_dung WHERE ten_dang_nhap = ? LIMIT 1'
        );
        $statement->execute([$login]);

        return $statement->fetchColumn() !== false;
    }

    /**
     * Tìm ID vai trò để lưu quan hệ khóa ngoại đúng với bảng vai_tro.
     *
     * Đầu vào: Mã vai trò ADMIN hoặc STAFF.
     * Đầu ra: ID vai trò hoặc null nếu cấu hình DB thiếu vai trò đó.
     * Lỗi có thể ném: PDOException nếu truy vấn thất bại.
     */
    public function findRoleId(string $role): ?int
    {
        // Dấu ? giữ mã vai trò tách biệt khỏi câu SQL.
        $statement = $this->pdo->prepare('SELECT id FROM vai_tro WHERE ma_vai_tro = ? LIMIT 1');
        $statement->execute([$role]);
        $roleId = $statement->fetchColumn();

        return $roleId === false ? null : (int) $roleId;
    }

    /**
     * Tạo tài khoản mới và trả ID để service lấy lại bản an toàn.
     *
     * Đầu vào: Tên đăng nhập, hash mật khẩu, họ tên và ID vai trò.
     * Đầu ra: ID người dùng vừa tạo.
     * Lỗi có thể ném: PDOException; mã duplicate được service đổi thành HTTP 409.
     */
    public function createManagedUser(string $login, string $passwordHash, string $fullName, int $roleId): int
    {
        // Dấu ? truyền từng giá trị riêng; UNIQUE ten_dang_nhap ngăn trùng cả khi hai request cùng lúc.
        $statement = $this->pdo->prepare(
            'INSERT INTO nguoi_dung (ten_dang_nhap, mat_khau_hash, ho_ten, vai_tro_id, trang_thai)
             VALUES (?, ?, ?, ?, 1)'
        );
        $statement->execute([$login, $passwordHash, $fullName, $roleId]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Trả một tài khoản chỉ với các trường được phép lộ qua API quản trị.
     *
     * Đầu vào: ID người dùng.
     * Đầu ra: Tài khoản không có hash mật khẩu hoặc null nếu không tồn tại.
     * Lỗi có thể ném: PDOException nếu câu truy vấn thất bại.
     */
    public function findManagedUserById(int $userId): ?array
    {
        // JOIN lấy vai_tro để response dùng mã ADMIN/STAFF thay vì ID nội bộ.
        // Dấu ? giữ ID khỏi bị ghép vào SQL; password hash không nằm trong SELECT.
        $statement = $this->pdo->prepare(
            'SELECT u.id, u.ten_dang_nhap, u.ho_ten, r.ma_vai_tro AS vai_tro,
                    u.trang_thai, u.tao_luc
             FROM nguoi_dung AS u
             INNER JOIN vai_tro AS r ON r.id = u.vai_tro_id
             WHERE u.id = ?
             LIMIT 1'
        );
        $statement->execute([$userId]);
        $user = $statement->fetch();

        if ($user === false) {
            return null;
        }
        $user['id'] = (int) $user['id'];
        $user['trang_thai'] = (int) $user['trang_thai'];

        return $user;
    }

    /**
     * Thay mật khẩu của tài khoản bằng hash mới.
     *
     * Đầu vào: ID người dùng và hash mật khẩu mới.
     * Đầu ra: Không có.
     * Lỗi có thể ném: PDOException nếu cập nhật thất bại.
     */
    public function updatePasswordHash(int $userId, string $passwordHash): void
    {
        // Dấu ? bảo đảm ID và hash đều là tham số, không phải một phần cú pháp SQL.
        $statement = $this->pdo->prepare(
            'UPDATE nguoi_dung SET mat_khau_hash = ? WHERE id = ?'
        );
        $statement->execute([$passwordHash, $userId]);
    }

    /**
     * Khóa các Admin đang hoạt động theo thứ tự ID để kiểm tra không mất Admin cuối.
     *
     * Đầu vào: Không có; dùng mã vai trò ADMIN cố định.
     * Đầu ra: Danh sách ID các Admin đang hoạt động đã được khóa trong transaction.
     * Lỗi có thể ném: PDOException nếu transaction hoặc câu truy vấn thất bại.
     */
    public function lockActiveAdminIds(): array
    {
        // JOIN xác định đúng vai trò ADMIN từ bảng chuẩn, không giả định ID vai trò.
        // FOR UPDATE khóa các hàng Admin đang hoạt động đến commit/rollback để hai lần hạ quyền không đua nhau.
        // Dấu ? giữ mã ADMIN làm dữ liệu trong prepared statement.
        $statement = $this->pdo->prepare(
            'SELECT u.id
             FROM nguoi_dung AS u
             INNER JOIN vai_tro AS r ON r.id = u.vai_tro_id
             WHERE r.ma_vai_tro = ? AND u.trang_thai = 1
             ORDER BY u.id
             FOR UPDATE'
        );
        $statement->execute([AppConstants::ROLE_ADMIN]);

        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Lấy và khóa bản ghi đích trong lúc đổi vai trò hoặc trạng thái.
     *
     * Đầu vào: ID người dùng đang được cập nhật.
     * Đầu ra: Trường an toàn gồm ID, vai trò và trạng thái; hoặc null.
     * Lỗi có thể ném: PDOException nếu câu truy vấn thất bại.
     */
    public function findManagedUserByIdForUpdate(int $userId): ?array
    {
        // JOIN lấy tên vai trò; FOR UPDATE giữ bản ghi đích ổn định đến hết transaction.
        // Dấu ? giữ ID là dữ liệu và SELECT không đọc hash mật khẩu.
        $statement = $this->pdo->prepare(
            'SELECT u.id, u.ten_dang_nhap, u.ho_ten, r.ma_vai_tro AS vai_tro,
                    u.vai_tro_id, u.trang_thai, u.tao_luc
             FROM nguoi_dung AS u
             INNER JOIN vai_tro AS r ON r.id = u.vai_tro_id
             WHERE u.id = ?
             LIMIT 1
             FOR UPDATE'
        );
        $statement->execute([$userId]);
        $user = $statement->fetch();

        if ($user === false) {
            return null;
        }
        $user['id'] = (int) $user['id'];
        $user['vai_tro_id'] = (int) $user['vai_tro_id'];
        $user['trang_thai'] = (int) $user['trang_thai'];

        return $user;
    }

    /**
     * Thay vai trò tài khoản đã được service kiểm tra quy tắc Admin.
     *
     * Đầu vào: ID người dùng và ID vai trò đích.
     * Đầu ra: Không có.
     * Lỗi có thể ném: PDOException nếu cập nhật thất bại.
     */
    public function updateRole(int $userId, int $roleId): void
    {
        // Dấu ? truyền ID vai trò và tài khoản an toàn qua prepared statement.
        $statement = $this->pdo->prepare('UPDATE nguoi_dung SET vai_tro_id = ? WHERE id = ?');
        $statement->execute([$roleId, $userId]);
    }

    /**
     * Thay trạng thái tài khoản đã được service kiểm tra quy tắc Admin.
     *
     * Đầu vào: ID người dùng và trạng thái 0 hoặc 1.
     * Đầu ra: Không có.
     * Lỗi có thể ném: PDOException nếu cập nhật thất bại.
     */
    public function updateStatus(int $userId, int $status): void
    {
        // Dấu ? giữ ID và trạng thái là dữ liệu, không ghép trực tiếp vào SQL.
        $statement = $this->pdo->prepare('UPDATE nguoi_dung SET trang_thai = ? WHERE id = ?');
        $statement->execute([$status, $userId]);
    }
}
