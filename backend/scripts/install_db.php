<?php

// FILE: backend/scripts/install_db.php
// LÀM GÌ: Tạo wms_db, lần lượt cài bảng, dữ liệu mẫu và ba tài khoản thử.
// NHẬN VÀO: Tùy chọn --fresh để xóa riêng wms_db rồi cài lại từ đầu.
// TRẢ RA: Từng bước OK/LOI và dòng tổng số bảng trong cơ sở dữ liệu.
// CÓ THỂ BÁO LỖI GÌ: PDOException nếu MySQL dừng, quyền chưa đủ hoặc SQL không hợp lệ.

require_once __DIR__ . '/../core/Database.php';

/**
 * Tách câu SQL ở dấu chấm phẩy nằm ngoài chuỗi để PDO chạy từng câu an toàn.
 *
 * Đầu vào: Nội dung một file schema hoặc seed.
 * Đầu ra: Danh sách câu SQL; dấu chấm phẩy bên trong chuỗi được giữ nguyên.
 * Lỗi có thể ném: Không chủ động ném lỗi.
 */
function splitSqlStatements(string $sql): array
{
    $statements = [];
    $statement = '';
    $quote = null;
    $lineComment = false;
    $blockComment = false;
    $length = strlen($sql);

    for ($index = 0; $index < $length; $index++) {
        $character = $sql[$index];
        $next = $index + 1 < $length ? $sql[$index + 1] : '';

        if ($lineComment) {
            $statement .= $character;
            if ($character === "\n" || $character === "\r") {
                $lineComment = false;
            }
            continue;
        }

        if ($blockComment) {
            $statement .= $character;
            if ($character === '*' && $next === '/') {
                $statement .= $sql[++$index];
                $blockComment = false;
            }
            continue;
        }

        if ($quote !== null) {
            $statement .= $character;
            if ($character === '\\' && $index + 1 < $length) {
                $statement .= $sql[++$index];
                continue;
            }
            if ($character === $quote) {
                if ($next === $quote) {
                    $statement .= $sql[++$index];
                } else {
                    $quote = null;
                }
            }
            continue;
        }

        if ($character === '-' && $next === '-' && isset($sql[$index + 2]) &&
            (ctype_space($sql[$index + 2]) || ord($sql[$index + 2]) < 32)
        ) {
            $statement .= '--';
            $index++;
            $lineComment = true;
            continue;
        }

        if ($character === '#') {
            $statement .= $character;
            $lineComment = true;
            continue;
        }

        if ($character === '/' && $next === '*') {
            $statement .= '/*';
            $index++;
            $blockComment = true;
            continue;
        }

        if ($character === "'" || $character === '"' || $character === '`') {
            $quote = $character;
            $statement .= $character;
            continue;
        }

        if ($character === ';') {
            if (trim($statement) !== '') {
                $statements[] = trim($statement);
            }
            $statement = '';
            continue;
        }

        $statement .= $character;
    }

    if (trim($statement) !== '') {
        $statements[] = trim($statement);
    }

    return $statements;
}

/**
 * Chạy lần lượt mọi câu trong một file; lỗi nào xảy ra sẽ dừng cài đặt ngay.
 *
 * Đầu vào: Kết nối PDO và đường dẫn file SQL.
 * Đầu ra: Không có; các câu SQL được thực thi trong cơ sở dữ liệu.
 * Lỗi có thể ném: PDOException nếu bất kỳ câu SQL nào bị MySQL từ chối.
 */
function executeSqlFile(PDO $pdo, string $path): void
{
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('Khong doc duoc file: ' . $path);
    }

    foreach (splitSqlStatements($sql) as $statement) {
        $pdo->exec($statement);
    }
}

/**
 * Thêm tài khoản mẫu nếu chưa có; mật khẩu chỉ lưu dưới dạng password_hash.
 *
 * Đầu vào: PDO, tên đăng nhập, mật khẩu ban đầu, họ tên và mã vai trò.
 * Đầu ra: Không có; một tài khoản mới được thêm nếu tên đăng nhập chưa tồn tại.
 * Lỗi có thể ném: PDOException nếu vai trò hoặc câu lệnh SQL không hợp lệ.
 */
function createSampleUser(PDO $pdo, string $login, string $password, string $fullName, string $roleCode): void
{
    // Placeholder ? giữ dữ liệu tách khỏi SQL; mã vai trò được tìm bằng prepared statement.
    $roleQuery = $pdo->prepare('SELECT id FROM vai_tro WHERE ma_vai_tro = ?');
    $roleQuery->execute([$roleCode]);
    $roleId = $roleQuery->fetchColumn();
    if ($roleId === false) {
        throw new RuntimeException('Khong tim thay vai tro: ' . $roleCode);
    }

    // Dấu ? tra tên đăng nhập chính xác trước để cài lại thường không tạo tài khoản trùng.
    $userQuery = $pdo->prepare('SELECT id FROM nguoi_dung WHERE ten_dang_nhap = ?');
    $userQuery->execute([$login]);
    if ($userQuery->fetchColumn() !== false) {
        return;
    }

    // password_hash tạo chuỗi một chiều; mật khẩu gốc không được ghi vào bảng.
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    // Các dấu ? giữ giá trị người dùng riêng khỏi câu lệnh SQL.
    $insert = $pdo->prepare(
        'INSERT INTO nguoi_dung (ten_dang_nhap, mat_khau_hash, ho_ten, vai_tro_id, trang_thai) VALUES (?, ?, ?, ?, 1)'
    );
    $insert->execute([$login, $passwordHash, $fullName, $roleId]);
}

$config = require __DIR__ . '/../config/config.php';
$databaseName = $config['database'];
$fresh = in_array('--fresh', $argv, true);
$exitCode = 0;
$currentStep = 'Khoi tao';
$pdo = null;

try {
    if (!preg_match('/^[A-Za-z0-9_]+$/', $databaseName)) {
        throw new RuntimeException('Ten co so du lieu khong hop le');
    }

    $serverDsn = sprintf('mysql:host=%s;port=%d;charset=%s', $config['host'], $config['port'], $config['charset']);
    $serverPdo = new PDO($serverDsn, $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    echo "OK: Ket noi MySQL\n";

    if ($fresh) {
        $currentStep = 'Xoa co so du lieu cu';
        $serverPdo->exec('DROP DATABASE IF EXISTS `' . $databaseName . '`');
        echo "OK: Xoa wms_db cu theo --fresh\n";
    }

    $currentStep = 'Tao co so du lieu';
    $serverPdo->exec(
        'CREATE DATABASE IF NOT EXISTS `' . $databaseName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );
    echo "OK: Tao CSDL {$databaseName}\n";

    $currentStep = 'Mo ket noi PDO den CSDL';
    $pdo = Database::pdo();
    echo "OK: Ket noi PDO va dat time_zone +07:00\n";

    $schemaFiles = glob(__DIR__ . '/../../database/schema/*.sql');
    sort($schemaFiles, SORT_STRING);
    foreach ($schemaFiles as $schemaFile) {
        $currentStep = 'Chay schema ' . basename($schemaFile);
        executeSqlFile($pdo, $schemaFile);
        echo 'OK: Schema ' . basename($schemaFile) . "\n";
    }

    $seedFiles = glob(__DIR__ . '/../../database/seed/*.sql');
    sort($seedFiles, SORT_STRING);
    foreach ($seedFiles as $seedFile) {
        $currentStep = 'Chay seed ' . basename($seedFile);
        executeSqlFile($pdo, $seedFile);
        echo 'OK: Seed ' . basename($seedFile) . "\n";
    }

    $currentStep = 'Tao tai khoan mau';
    createSampleUser($pdo, 'admin', 'Admin@123', 'Quản trị viên', 'ADMIN');
    createSampleUser($pdo, 'nv01', 'Staff@123', 'Nhân viên 01', 'STAFF');
    createSampleUser($pdo, 'nv02', 'Staff@123', 'Nhân viên 02', 'STAFF');
    echo "OK: Tai khoan admin, nv01, nv02\n";
} catch (Throwable $exception) {
    $exitCode = 1;
    fwrite(STDERR, 'LOI: ' . $currentStep . ' - ' . $exception->getMessage() . "\n");
}

$tableCount = 0;
try {
    if ($pdo === null) {
        $fallbackDsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $databaseName,
            $config['charset']
        );
        $pdo = new PDO($fallbackDsn, $config['user'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    $tableCount = (int) $pdo->query(
        'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = \'BASE TABLE\''
    )->fetchColumn();
} catch (Throwable $exception) {
    if ($exitCode === 0) {
        $exitCode = 1;
    }
    fwrite(STDERR, 'LOI: Dem so bang - ' . $exception->getMessage() . "\n");
}

echo "Tong so bang: {$tableCount}\n";
exit($exitCode);
