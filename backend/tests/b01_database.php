<?php

// FILE: backend/tests/b01_database.php
// LÀM GÌ: Kiểm tra schema, dữ liệu mẫu, ràng buộc và khả năng cài lại B1.
// NHẬN VÀO: Cơ sở dữ liệu wms_db đã được tạo bởi scripts/install_db.php.
// TRẢ RA: Từng dòng PASS/FAIL và tổng dạng ==== B01: x/y PASS ====.
// CÓ THỂ BÁO LỖI GÌ: Kết nối MySQL hỏng hoặc schema/seed chưa được cài sẽ làm ca kiểm tra thất bại.

require __DIR__ . '/_lib.php';

/**
 * Danh sách cột cần có; giữ tên nhất quán để phần mềm và CSDL trao đổi đúng trường.
 *
 * Đầu vào: Không có.
 * Đầu ra: Mảng tên bảng ánh xạ sang danh sách cột bắt buộc.
 * Lỗi có thể ném: Không chủ động ném lỗi.
 */
function expectedColumns(): array
{
    return [
        'vai_tro' => ['id', 'ma_vai_tro', 'ten_vai_tro'],
        'nguoi_dung' => ['id', 'ten_dang_nhap', 'mat_khau_hash', 'ho_ten', 'vai_tro_id', 'trang_thai', 'tao_luc', 'cap_nhat_luc'],
        'danh_muc' => ['id', 'ten_danh_muc'],
        'san_pham' => ['id', 'ma_san_pham', 'ten_san_pham', 'danh_muc_id', 'size', 'mau_sac', 'trang_thai', 'tao_luc'],
        'ke_kho' => ['id', 'day_ke', 'so_ke'],
        'vi_tri' => ['id', 'ma_vi_tri', 'ke_kho_id', 'tang', 'uu_tien_lay_hang'],
        'ton_kho' => ['id', 'san_pham_id', 'vi_tri_id', 'so_luong', 'cap_nhat_luc'],
        'cong_viec' => ['id', 'ma_cong_viec', 'loai', 'tieu_de', 'ghi_chu', 'danh_muc_id', 'trang_thai', 'nguoi_tao_id', 'tao_luc', 'hoan_thanh_luc'],
        'chi_tiet_cong_viec' => ['id', 'cong_viec_id', 'san_pham_id', 'so_luong_yeu_cau', 'so_luong_da_xu_ly', 'trang_thai'],
        'phan_cong_cong_viec' => ['id', 'cong_viec_id', 'nhan_vien_id', 'nhan_luc'],
        'lich_su_cong_viec' => ['id', 'cong_viec_id', 'trang_thai_cu', 'trang_thai_moi', 'nguoi_thuc_hien_id', 'thoi_gian', 'ghi_chu'],
        'phieu_nhap_kho' => ['id', 'cong_viec_id', 'loai_nhap', 'ghi_chu', 'tao_luc'],
        'chi_tiet_nhap_kho' => ['id', 'phieu_nhap_id', 'san_pham_id', 'vi_tri_id', 'so_luong', 'nguoi_thuc_hien_id', 'tao_luc', 'da_cap_nhat_ton'],
        'phieu_xuat_kho' => ['id', 'cong_viec_id', 'ma_don_hang', 'ghi_chu', 'tao_luc'],
        'chi_tiet_xuat_kho' => ['id', 'phieu_xuat_id', 'san_pham_id', 'vi_tri_id', 'so_luong_yeu_cau', 'so_luong_thuc_nhan', 'nguoi_thuc_hien_id', 'tao_luc', 'da_cap_nhat_ton'],
        'phieu_chuyen_ke' => ['id', 'ma_phieu', 'nguoi_thuc_hien_id', 'tao_luc'],
        'chi_tiet_chuyen_ke' => ['id', 'phieu_chuyen_id', 'san_pham_id', 'vi_tri_nguon_id', 'vi_tri_dich_id', 'so_luong'],
        'lich_su_ton_kho' => ['id', 'san_pham_id', 'loai_giao_dich', 'vi_tri_nguon_id', 'vi_tri_dich_id', 'so_luong_thay_doi', 'nguoi_thuc_hien_id', 'cong_viec_id', 'ghi_chu', 'thoi_gian'],
        'dieu_chinh_ton_kho' => ['id', 'san_pham_id', 'vi_tri_id', 'so_luong_truoc', 'so_luong_sau', 'ly_do', 'nguoi_thuc_hien_id', 'tao_luc'],
    ];
}

/**
 * Chụp hình số bảng/cột để so trước và sau lần cài --fresh thứ hai.
 *
 * Đầu vào: PDO đang kết nối wms_db.
 * Đầu ra: Mảng tên bảng cùng danh sách cột theo thứ tự tên.
 * Lỗi có thể ném: PDOException nếu MySQL không đọc được information_schema.
 */
function readSchemaShape(PDO $pdo): array
{
    $rows = $pdo->query(
        'SELECT table_name, column_name FROM information_schema.columns WHERE table_schema = DATABASE() ORDER BY table_name, ordinal_position'
    )->fetchAll();
    $shape = [];
    foreach ($rows as $row) {
        $shape[$row['table_name']][] = $row['column_name'];
    }

    return $shape;
}

/**
 * Kiểm tra đủ bảng, cột và khóa chính theo danh sách của B1.
 *
 * Đầu vào: PDO và danh sách cột mong đợi.
 * Đầu ra: Hình dạng schema thực tế, đồng thời ghi từng ca vào báo cáo test.
 * Lỗi có thể ném: PDOException nếu truy vấn metadata thất bại.
 */
function checkTablesAndColumns(PDO $pdo, array $columns): array
{
    $tableRows = $pdo->query(
        "SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' ORDER BY table_name"
    )->fetchAll(PDO::FETCH_COLUMN);
    $tableNames = array_map('strval', $tableRows);
    sort($tableNames, SORT_STRING);
    $expectedNames = array_keys($columns);
    sort($expectedNames, SORT_STRING);

    check('Có đúng 19 bảng theo schema B1', count($tableNames) === 19, 'thực tế ' . count($tableNames));
    $tableSettings = $pdo->query(
        'SELECT engine, table_collation FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = \'BASE TABLE\''
    )->fetchAll();
    $allTablesUseRequiredSettings = count($tableSettings) === 19;
    foreach ($tableSettings as $tableSetting) {
        $allTablesUseRequiredSettings = $allTablesUseRequiredSettings &&
            $tableSetting['engine'] === 'InnoDB' &&
            $tableSetting['table_collation'] === 'utf8mb4_unicode_ci';
    }
    check('Mọi bảng dùng InnoDB và utf8mb4_unicode_ci', $allTablesUseRequiredSettings);

    foreach ($expectedNames as $tableName) {
        check('Bảng ' . $tableName . ' tồn tại', in_array($tableName, $tableNames, true));

        // Dấu ? truyền tên bảng như dữ liệu để kiểm tra cột mà không nối đầu vào vào SQL.
        $columnQuery = $pdo->prepare(
            'SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? ORDER BY ordinal_position'
        );
        $columnQuery->execute([$tableName]);
        $actualColumns = array_map('strval', $columnQuery->fetchAll(PDO::FETCH_COLUMN));
        $missingColumns = array_values(array_diff($columns[$tableName], $actualColumns));
        echo 'Bang ' . $tableName . ': ' . (count($columns[$tableName]) - count($missingColumns)) .
            '/' . count($columns[$tableName]) . ' cot';
        if ($missingColumns !== []) {
            echo '; thieu: ' . implode(', ', $missingColumns);
        }
        echo "\n";
        check('Bảng ' . $tableName . ' có đủ cột', $missingColumns === [], implode(', ', $missingColumns));

        // Dấu ? chọn đúng bảng; khóa chính phải là id theo quy ước B1.
        $primaryQuery = $pdo->prepare(
            "SELECT column_name FROM information_schema.key_column_usage WHERE table_schema = DATABASE() AND table_name = ? AND constraint_name = 'PRIMARY' ORDER BY ordinal_position"
        );
        $primaryQuery->execute([$tableName]);
        $primaryColumns = array_map('strval', $primaryQuery->fetchAll(PDO::FETCH_COLUMN));
        check('Khóa chính bảng ' . $tableName . ' là id', $primaryColumns === ['id'], implode(', ', $primaryColumns));
    }

    return readSchemaShape($pdo);
}

/**
 * Thử một thao tác vi phạm ràng buộc trong transaction rồi luôn hoàn tác dữ liệu.
 *
 * Đầu vào: PDO và callback thực hiện câu lệnh cần bị từ chối.
 * Đầu ra: true nếu MySQL ném PDOException; transaction được rollback trong mọi trường hợp.
 * Lỗi có thể ném: PDOException được bắt để xác nhận ràng buộc từ chối dữ liệu.
 */
function rejectedInsideTransaction(PDO $pdo, callable $operation): bool
{
    $rejected = false;
    // Mỗi ca cố tình vi phạm chạy trong transaction riêng để rollback giữ nguyên dữ liệu mẫu.
    $pdo->beginTransaction();
    try {
        $operation();
    } catch (PDOException $exception) {
        $rejected = true;
    } finally {
        // Rollback giữ CSDL mẫu nguyên vẹn dù câu thử bị từ chối hay vô tình chạy được.
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }

    return $rejected;
}

/**
 * Chạy toàn bộ kiểm tra schema, kho mẫu, khóa và mật khẩu tài khoản quản trị.
 *
 * Đầu vào: PDO kết nối tới wms_db và danh sách cột theo đặc tả B1.
 * Đầu ra: Snapshot schema để so sánh sau lần cài lại.
 * Lỗi có thể ném: PDOException nếu truy vấn kiểm tra không thực hiện được.
 */
function runDatabaseChecks(PDO $pdo, array $columns): array
{
    $schemaBefore = checkTablesAndColumns($pdo, $columns);

    $foreignKeyCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND constraint_type = 'FOREIGN KEY'"
    )->fetchColumn();
    check('Có đủ 36 khóa ngoại', $foreignKeyCount === 36, 'thực tế ' . $foreignKeyCount);

    $expectedRows = [
        'vai_tro' => 2,
        'nguoi_dung' => 3,
        'danh_muc' => 4,
        'san_pham' => 7,
        'ke_kho' => 9,
        'vi_tri' => 27,
        'ton_kho' => 7,
        'cong_viec' => 0,
        'chi_tiet_cong_viec' => 0,
        'phan_cong_cong_viec' => 0,
        'lich_su_cong_viec' => 0,
        'phieu_nhap_kho' => 0,
        'chi_tiet_nhap_kho' => 0,
        'phieu_xuat_kho' => 0,
        'chi_tiet_xuat_kho' => 0,
        'phieu_chuyen_ke' => 0,
        'chi_tiet_chuyen_ke' => 0,
        'lich_su_ton_kho' => 0,
        'dieu_chinh_ton_kho' => 0,
    ];
    foreach ($expectedRows as $tableName => $expectedCount) {
        $rowQuery = $pdo->query('SELECT COUNT(*) FROM `' . $tableName . '`');
        $actualCount = (int) $rowQuery->fetchColumn();
        check(
            'Số dòng mẫu bảng ' . $tableName,
            $actualCount === $expectedCount,
            'mong đợi ' . $expectedCount . ', thực tế ' . $actualCount
        );
    }

    check('Kệ kho có đúng 9 kệ', (int) $pdo->query('SELECT COUNT(*) FROM ke_kho')->fetchColumn() === 9);
    check('Kho có đúng 27 vị trí', (int) $pdo->query('SELECT COUNT(*) FROM vi_tri')->fetchColumn() === 27);

    // Dấu ? tra từng mã kệ cụ thể, gồm cả mã phải không tồn tại.
    $locationQuery = $pdo->prepare('SELECT id FROM vi_tri WHERE ma_vi_tri = ?');
    foreach (['A-01-01', 'B-02-03', 'C-03-03'] as $locationCode) {
        $locationQuery->execute([$locationCode]);
        check('Vị trí ' . $locationCode . ' tồn tại', $locationQuery->fetchColumn() !== false);
    }
    $locationQuery->execute(['D-01-01']);
    check('Vị trí D-01-01 không tồn tại', $locationQuery->fetchColumn() === false);

    // Dấu ? tra cờ ưu tiên của một vị trí mà không nối chuỗi mã vào SQL.
    $priorityQuery = $pdo->prepare('SELECT uu_tien_lay_hang FROM vi_tri WHERE ma_vi_tri = ?');
    $priorityQuery->execute(['A-01-01']);
    check('A-01-01 có ưu tiên lấy hàng', (int) $priorityQuery->fetchColumn() === 1);
    $otherPriorityCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM vi_tri WHERE ma_vi_tri <> 'A-01-01' AND uu_tien_lay_hang <> 0"
    )->fetchColumn();
    check('Các vị trí khác không có ưu tiên', $otherPriorityCount === 0);

    // Dấu ? tra ID sản phẩm dùng cho các phép kiểm tồn phía dưới.
    $productQuery = $pdo->prepare('SELECT id FROM san_pham WHERE ma_san_pham = ?');
    $productQuery->execute(['MULE39D']);
    $muleId = (int) $productQuery->fetchColumn();
    // Dấu ? giới hạn tồn theo một mã sản phẩm, tránh cộng nhầm tồn của hàng khác.
    $stockQuery = $pdo->prepare('SELECT vi_tri_id, so_luong FROM ton_kho WHERE san_pham_id = ? ORDER BY vi_tri_id');
    $stockQuery->execute([$muleId]);
    $muleStock = $stockQuery->fetchAll();
    // Cộng 20 + 19 ở hai kệ để xác nhận tổng tồn MULE39D bằng 39.
    $muleTotal = array_sum(array_map('intval', array_column($muleStock, 'so_luong')));
    check('MULE39D có tổng tồn 39', $muleTotal === 39, 'thực tế ' . $muleTotal);
    check('MULE39D nằm đúng 2 vị trí', count($muleStock) === 2);

    $positionById = [];
    foreach ($pdo->query('SELECT id, ma_vi_tri FROM vi_tri')->fetchAll() as $position) {
        $positionById[(int) $position['id']] = $position['ma_vi_tri'];
    }
    $muleLocations = [];
    foreach ($muleStock as $stock) {
        $muleLocations[$positionById[(int) $stock['vi_tri_id']]] = (int) $stock['so_luong'];
    }
    check(
        'MULE39D có 20 ở A-01-01 và 19 ở A-03-01',
        $muleLocations === ['A-01-01' => 20, 'A-03-01' => 19],
        json_encode($muleLocations, JSON_UNESCAPED_UNICODE)
    );

    $productQuery->execute(['BALOA1']);
    $baloId = (int) $productQuery->fetchColumn();
    // SUM tính tổng thật; COALESCE đổi kết quả rỗng thành 0 cho BALOA1 chưa có dòng tồn.
    $baloStockQuery = $pdo->prepare('SELECT COALESCE(SUM(so_luong), 0) FROM ton_kho WHERE san_pham_id = ?');
    $baloStockQuery->execute([$baloId]);
    check('BALOA1 có tổng tồn bằng 0', (int) $baloStockQuery->fetchColumn() === 0);

    $duplicateProductRejected = rejectedInsideTransaction($pdo, function () use ($pdo): void {
        // Dấu ? giữ mã và tên TEST_ tách khỏi SQL; mã đã tồn tại phải bị UNIQUE từ chối.
        $insert = $pdo->prepare(
            'INSERT INTO san_pham (ma_san_pham, ten_san_pham, danh_muc_id) VALUES (?, ?, ?)'
        );
        $insert->execute(['MULE39D', 'TEST sản phẩm trùng mã', 2]);
    });
    check('Từ chối mã sản phẩm trùng MULE39D', $duplicateProductRejected);

    $duplicateStockRejected = rejectedInsideTransaction($pdo, function () use ($pdo, $muleId): void {
        // Dấu ? lấy ID vị trí hiện có để thử UNIQUE trên cặp sản phẩm/vị trí.
        $location = $pdo->prepare('SELECT id FROM vi_tri WHERE ma_vi_tri = ?');
        $location->execute(['A-01-01']);
        // Ba dấu ? nhận ID sản phẩm, ID vị trí và số lượng thử trong transaction.
        $insert = $pdo->prepare('INSERT INTO ton_kho (san_pham_id, vi_tri_id, so_luong) VALUES (?, ?, ?)');
        $insert->execute([$muleId, $location->fetchColumn(), 1]);
    });
    check('Từ chối cặp sản phẩm/vị trí tồn kho bị trùng', $duplicateStockRejected);

    // Hai dấu ? tìm đúng dòng MULE39D tại A-01-01 để thử cập nhật tồn âm.
    $muleStockIdQuery = $pdo->prepare(
        'SELECT id FROM ton_kho WHERE san_pham_id = ? AND vi_tri_id = (SELECT id FROM vi_tri WHERE ma_vi_tri = ?)'
    );
    $muleStockIdQuery->execute([$muleId, 'A-01-01']);
    $muleStockId = (int) $muleStockIdQuery->fetchColumn();
    $negativeStockRejected = rejectedInsideTransaction($pdo, function () use ($pdo, $muleStockId): void {
        // Dấu ? đặt lượng thử và chọn đúng dòng tồn; CHECK phải từ chối -1.
        $update = $pdo->prepare('UPDATE ton_kho SET so_luong = ? WHERE id = ?');
        $update->execute([-1, $muleStockId]);
    });
    check('BR-06: từ chối tồn kho âm rồi rollback', $negativeStockRejected);

    $invalidForeignKeyRejected = rejectedInsideTransaction($pdo, function () use ($pdo): void {
        // Dấu ? dùng mã TEST_ và danh mục giả để xác nhận khóa ngoại đang hoạt động.
        $insert = $pdo->prepare(
            'INSERT INTO san_pham (ma_san_pham, ten_san_pham, danh_muc_id) VALUES (?, ?, ?)'
        );
        $insert->execute(['TEST_FK_INVALID', 'TEST danh mục không tồn tại', 999999]);
    });
    check('Từ chối sản phẩm tham chiếu danh mục không tồn tại', $invalidForeignKeyRejected);

    // Dấu ? tìm đúng admin; test không lấy mật khẩu dạng chữ thường từ CSDL.
    $adminQuery = $pdo->prepare(
        'SELECT mat_khau_hash FROM nguoi_dung WHERE ten_dang_nhap = ?'
    );
    $adminQuery->execute(['admin']);
    $adminHash = (string) $adminQuery->fetchColumn();
    check('Mật khẩu admin đã băm dạng bcrypt', strpos($adminHash, '$2y$') === 0);
    // password_verify xác nhận mật khẩu mẫu khớp hash mà không lưu mật khẩu rõ trong DB.
    check('password_verify chấp nhận Admin@123', password_verify('Admin@123', $adminHash));

    return $schemaBefore;
}

$columns = expectedColumns();
try {
    $pdo = db();
    check('Kết nối MySQL thành công', true);
} catch (Throwable $exception) {
    check('Kết nối MySQL thành công', false, $exception->getMessage());
    summary('B01');
}

$schemaBefore = runDatabaseChecks($pdo, $columns);
unset($pdo);

/**
 * Cài lại CSDL bằng PHP_BINARY thay vì ghép lệnh shell để tránh lỗi đường dẫn có dấu cách.
 *
 * Đầu vào: Không có; chạy install_db.php với tùy chọn --fresh.
 * Đầu ra: Mã thoát và toàn bộ nội dung stdout/stderr của trình cài đặt.
 * Lỗi có thể ném: RuntimeException nếu PHP không tạo được tiến trình cài đặt.
 */
function runFreshInstaller(): array
{
    $scriptPath = __DIR__ . '/../scripts/install_db.php';
    $workingDirectory = dirname(__DIR__, 2);
    $pipes = [];
    $process = proc_open(
        [PHP_BINARY, $scriptPath, '--fresh'],
        [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ],
        $pipes,
        $workingDirectory
    );

    if (!is_resource($process)) {
        throw new RuntimeException('Khong chay duoc install_db.php --fresh');
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    return [$exitCode, $stdout . $stderr];
}

try {
    list($installerExitCode, $installerOutput) = runFreshInstaller();
    check(
        'Cài lại install_db.php --fresh lần thứ hai thành công',
        $installerExitCode === 0,
        trim($installerOutput)
    );
} catch (Throwable $exception) {
    check('Cài lại install_db.php --fresh lần thứ hai thành công', false, $exception->getMessage());
}

try {
    $freshPdo = db();
    $schemaAfter = readSchemaShape($freshPdo);
    check('Sau --fresh vẫn có đúng 19 bảng', count($schemaAfter) === 19, 'thực tế ' . count($schemaAfter));
    check('Sau --fresh cấu trúc bảng/cột giống lần đầu', $schemaAfter === $schemaBefore);
    check('Sau --fresh vẫn có 9 kệ', (int) $freshPdo->query('SELECT COUNT(*) FROM ke_kho')->fetchColumn() === 9);
    check('Sau --fresh vẫn có 27 vị trí', (int) $freshPdo->query('SELECT COUNT(*) FROM vi_tri')->fetchColumn() === 27);

    // Dấu ? tra lại sản phẩm sau khi cài mới để so số dòng tồn ở hai kệ.
    $freshProductQuery = $freshPdo->prepare('SELECT id FROM san_pham WHERE ma_san_pham = ?');
    $freshProductQuery->execute(['MULE39D']);
    $freshMuleId = (int) $freshProductQuery->fetchColumn();
    $freshStockQuery = $freshPdo->prepare(
        'SELECT vi_tri_id, so_luong FROM ton_kho WHERE san_pham_id = ? ORDER BY vi_tri_id'
    );
    $freshStockQuery->execute([$freshMuleId]);
    $freshMuleRows = $freshStockQuery->fetchAll();
    $freshPositionById = [];
    foreach ($freshPdo->query('SELECT id, ma_vi_tri FROM vi_tri')->fetchAll() as $position) {
        $freshPositionById[(int) $position['id']] = $position['ma_vi_tri'];
    }
    $freshMuleLocations = [];
    foreach ($freshMuleRows as $stock) {
        $freshMuleLocations[$freshPositionById[(int) $stock['vi_tri_id']]] = (int) $stock['so_luong'];
    }
    check('Sau --fresh MULE39D vẫn nằm đúng 2 vị trí', count($freshMuleRows) === 2);
    check(
        'Sau --fresh MULE39D vẫn có 20 + 19 = 39',
        $freshMuleLocations === ['A-01-01' => 20, 'A-03-01' => 19],
        json_encode($freshMuleLocations, JSON_UNESCAPED_UNICODE)
    );

    // JOIN gắn mã hàng với dòng tồn; SUM xác nhận 20 + 19 vẫn bằng 39 sau khi cài lại.
    check('Sau --fresh MULE39D vẫn có tổng tồn 39', (int) $freshPdo->query(
        "SELECT SUM(t.so_luong) FROM ton_kho t INNER JOIN san_pham p ON p.id = t.san_pham_id WHERE p.ma_san_pham = 'MULE39D'"
    )->fetchColumn() === 39);
} catch (Throwable $exception) {
    check('Kiểm tra kết quả sau --fresh', false, $exception->getMessage());
}

require_once __DIR__ . '/../core/Database.php';
try {
    $singletonConnection = Database::pdo();
    $timezone = $singletonConnection->query('SELECT @@session.time_zone')->fetchColumn();
    check('Database::pdo đặt múi giờ phiên +07:00', $timezone === '+07:00', 'thực tế ' . $timezone);
    check('Database::pdo dùng lại cùng một PDO', Database::pdo() === $singletonConnection);
} catch (Throwable $exception) {
    check('Database::pdo hoạt động sau khi cài B1', false, $exception->getMessage());
}

summary('B01');
