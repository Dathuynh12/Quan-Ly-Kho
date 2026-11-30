<?php

// FILE: backend/tests/b02_auth.php
// LÀM GÌ: Kiểm tra login, cookie session, quyền API và khóa tài khoản qua HTTP thật.
// NHẬN VÀO: Apache/API đang chạy, wms_db đã cài từ B1 và cURL/PDO có sẵn.
// TRẢ RA: Từng dòng PASS/FAIL và tổng dạng ==== B02: x/y PASS ====.
// CÓ THỂ BÁO LỖI GÌ: Kết nối API/MySQL lỗi sẽ hiện trong ca test thay vì bị bỏ qua.

require __DIR__ . '/_lib.php';

$responses = [];

/**
 * Gửi HTTP request qua helper và lưu header để kiểm tra mọi response đều là JSON.
 *
 * Đầu vào: Method, path API, body tùy chọn, cookie jar và tùy chọn request.
 * Đầu ra: Mảng status/json/raw/headers giống httpRequest().
 * Lỗi có thể ném: Không ném ra ngoài; lỗi request được chuyển thành response status 0 để test báo FAIL.
 */
function recordedRequest($method, $path, $body = null, $cookieJar = null, $opts = [])
{
    global $responses;

    try {
        $response = httpRequest($method, $path, $body, $cookieJar, $opts);
    } catch (Throwable $exception) {
        $response = [0, null, $exception->getMessage(), []];
    }

    $responses[] = $response;
    return $response;
}

$cookieFiles = [];
foreach (['admin', 'staff', 'locked', 'anonymous'] as $cookieName) {
    $cookiePath = tempnam(sys_get_temp_dir(), 'wms_b02_' . $cookieName . '_');
    if ($cookiePath === false) {
        check('Tạo cookie jar tạm ' . $cookieName, false, 'tempnam thất bại');
        $cookiePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'wms_b02_' . $cookieName . '.cookie';
    }
    $cookieFiles[$cookieName] = $cookiePath;
}

$testLogin = 'TEST_khoa';
$testPassword = 'TestKhoa@123';
$testUserCreated = false;
$pdo = null;

try {
    $pdo = db();
    // Dấu ? giữ mã vai trò là dữ liệu riêng, không nối input vào câu SQL.
    $roleQuery = $pdo->prepare('SELECT id FROM vai_tro WHERE ma_vai_tro = ?');
    $roleQuery->execute(['STAFF']);
    $staffRoleId = (int) $roleQuery->fetchColumn();

    // Dấu ? xóa đúng user TEST_ cũ của bài này nếu lần chạy trước bị ngắt giữa chừng.
    $deleteOld = $pdo->prepare('DELETE FROM nguoi_dung WHERE ten_dang_nhap = ?');
    $deleteOld->execute([$testLogin]);

    // Dấu ? giữ các giá trị TEST_ tách khỏi SQL; password_hash không lưu mật khẩu rõ.
    $insertTestUser = $pdo->prepare(
        'INSERT INTO nguoi_dung (ten_dang_nhap, mat_khau_hash, ho_ten, vai_tro_id, trang_thai) VALUES (?, ?, ?, ?, 0)'
    );
    $insertTestUser->execute([
        $testLogin,
        password_hash($testPassword, PASSWORD_DEFAULT),
        'TEST tài khoản khóa B02',
        $staffRoleId,
    ]);
    $testUserCreated = true;
    check('Tạo tài khoản test TEST_khoa', true);
} catch (Throwable $exception) {
    check('Tạo tài khoản test TEST_khoa', false, $exception->getMessage());
}

try {
    $ping = recordedRequest('GET', '_health/ping.php');
    check(
        'Ping công khai trả HTTP 200',
        $ping[0] === 200 && !empty($ping[1]['success']) && !empty($ping[1]['data']['pong'])
    );

    $missingFields = recordedRequest('POST', 'auth/login.php', ['ten_dang_nhap' => 'admin']);
    check(
        'Login thiếu mật khẩu trả 422 có fields',
        $missingFields[0] === 422 &&
        ($missingFields[1]['error']['code'] ?? null) === 'DU_LIEU_KHONG_HOP_LE' &&
        isset($missingFields[1]['error']['fields']['mat_khau'])
    );

    $wrongPassword = recordedRequest('POST', 'auth/login.php', [
        'ten_dang_nhap' => 'admin',
        'mat_khau' => 'WrongPassword!',
    ], $cookieFiles['anonymous']);
    check(
        'Mật khẩu sai trả 401 SAI_THONG_TIN_DANG_NHAP',
        $wrongPassword[0] === 401 &&
        ($wrongPassword[1]['error']['code'] ?? null) === 'SAI_THONG_TIN_DANG_NHAP'
    );

    $unknownUser = recordedRequest('POST', 'auth/login.php', [
        'ten_dang_nhap' => 'TEST_khong_ton_tai',
        'mat_khau' => 'WrongPassword!',
    ], $cookieFiles['anonymous']);
    check(
        'Tên không tồn tại có cùng lỗi và thông báo với sai mật khẩu',
        $unknownUser[0] === 401 &&
        ($unknownUser[1]['error']['code'] ?? null) === ($wrongPassword[1]['error']['code'] ?? null) &&
        ($unknownUser[1]['error']['message'] ?? null) === ($wrongPassword[1]['error']['message'] ?? null)
    );

    $adminLogin = recordedRequest('POST', 'auth/login.php', [
        'ten_dang_nhap' => 'admin',
        'mat_khau' => 'Admin@123',
    ], $cookieFiles['admin']);
    $adminData = $adminLogin[1]['data'] ?? [];
    check(
        'Admin đăng nhập trả đúng trường công khai',
        $adminLogin[0] === 200 &&
        ($adminData['vai_tro'] ?? null) === 'ADMIN' &&
        array_keys($adminData) === ['id', 'ten_dang_nhap', 'ho_ten', 'vai_tro'] &&
        strpos($adminLogin[2], 'mat_khau') === false
    );
    check(
        'Login trả Set-Cookie wms_sid',
        isset($adminLogin[3]['set-cookie']) &&
        strpos($adminLogin[3]['set-cookie'], 'wms_sid=') === 0
    );

    $adminMe = recordedRequest('GET', 'auth/me.php', null, $cookieFiles['admin']);
    check(
        'Me với session admin trả 200',
        $adminMe[0] === 200 &&
        ($adminMe[1]['data']['ten_dang_nhap'] ?? null) === 'admin' &&
        ($adminMe[1]['data']['vai_tro'] ?? null) === 'ADMIN'
    );

    $anonymousMe = recordedRequest('GET', 'auth/me.php', null, $cookieFiles['anonymous']);
    check(
        'Me chưa đăng nhập trả 401 CHUA_DANG_NHAP',
        $anonymousMe[0] === 401 &&
        ($anonymousMe[1]['error']['code'] ?? null) === 'CHUA_DANG_NHAP'
    );

    $staffLogin = recordedRequest('POST', 'auth/login.php', [
        'ten_dang_nhap' => 'nv01',
        'mat_khau' => 'Staff@123',
    ], $cookieFiles['staff']);
    check('nv01 đăng nhập thành công', $staffLogin[0] === 200 && ($staffLogin[1]['data']['vai_tro'] ?? null) === 'STAFF');

    $staffAdminPing = recordedRequest('GET', '_dev/ping_admin.php', null, $cookieFiles['staff']);
    check(
        'STAFF gọi ping_admin bị 403',
        $staffAdminPing[0] === 403 &&
        ($staffAdminPing[1]['error']['code'] ?? null) === 'KHONG_CO_QUYEN'
    );
    $adminPing = recordedRequest('GET', '_dev/ping_admin.php', null, $cookieFiles['admin']);
    check('ADMIN gọi ping_admin được 200', $adminPing[0] === 200 && !empty($adminPing[1]['data']['pong']));
    $staffPing = recordedRequest('GET', '_dev/ping_staff.php', null, $cookieFiles['staff']);
    check('STAFF gọi ping_staff được 200', $staffPing[0] === 200 && !empty($staffPing[1]['data']['pong']));

    $logout = recordedRequest('POST', 'auth/logout.php', null, $cookieFiles['admin']);
    check('Logout trả 200', $logout[0] === 200 && !empty($logout[1]['success']));
    $meAfterLogout = recordedRequest('GET', 'auth/me.php', null, $cookieFiles['admin']);
    check('Me sau logout trả 401', $meAfterLogout[0] === 401);

    $wrongMethod = recordedRequest('GET', 'auth/login.php');
    check(
        'GET auth/login trả 405',
        $wrongMethod[0] === 405 &&
        ($wrongMethod[1]['error']['code'] ?? null) === 'PHUONG_THUC_KHONG_DUOC_HO_TRO'
    );
    $invalidJson = recordedRequest(
        'POST',
        'auth/login.php',
        '{',
        $cookieFiles['anonymous'],
        ['headers' => ['Content-Type: application/json']]
    );
    check(
        'Body không phải JSON trả 400 JSON_KHONG_HOP_LE',
        $invalidJson[0] === 400 &&
        ($invalidJson[1]['error']['code'] ?? null) === 'JSON_KHONG_HOP_LE'
    );

    $lockedLogin = recordedRequest('POST', 'auth/login.php', [
        'ten_dang_nhap' => $testLogin,
        'mat_khau' => $testPassword,
    ], $cookieFiles['locked']);
    check(
        'Tài khoản TEST_khoa đăng nhập bị từ chối 403',
        $testUserCreated &&
        $lockedLogin[0] === 403 &&
        ($lockedLogin[1]['error']['code'] ?? null) === 'TAI_KHOAN_BI_KHOA'
    );

    $logPath = __DIR__ . '/../storage/logs/app.log';
    $logContent = is_file($logPath) ? file_get_contents($logPath) : '';
    check(
        'app.log không chứa mật khẩu Admin@123',
        $logContent !== false && strpos($logContent, 'Admin@123') === false
    );

    // Mở lại tài khoản test, đăng nhập, rồi khóa từ DB để chứng minh session bị thu hồi tức thì.
    if ($testUserCreated) {
        // Dấu ? chỉ mở khóa tài khoản TEST_khoa để tạo session dùng trong ca kiểm tra này.
        $activate = $pdo->prepare('UPDATE nguoi_dung SET trang_thai = 1 WHERE ten_dang_nhap = ?');
        $activate->execute([$testLogin]);
    }
    $lockedUserSession = recordedRequest('POST', 'auth/login.php', [
        'ten_dang_nhap' => $testLogin,
        'mat_khau' => $testPassword,
    ], $cookieFiles['locked']);
    // Dấu ? khóa lại đúng tài khoản test; request me ngay sau đó phải đọc trạng thái mới.
    $disable = $pdo->prepare('UPDATE nguoi_dung SET trang_thai = 0 WHERE ten_dang_nhap = ?');
    $disable->execute([$testLogin]);
    $meAfterLock = recordedRequest('GET', 'auth/me.php', null, $cookieFiles['locked']);
    check(
        'Session đang đăng nhập bị khóa trả 401 ở lần gọi me kế tiếp',
        $testUserCreated &&
        $lockedUserSession[0] === 200 &&
        $meAfterLock[0] === 401 &&
        ($meAfterLock[1]['error']['code'] ?? null) === 'CHUA_DANG_NHAP'
    );

    $allJson = count($responses) > 0;
    foreach ($responses as $response) {
        $contentType = $response[3]['content-type'] ?? '';
        $allJson = $allJson && stripos($contentType, 'application/json') === 0;
    }
    check('Content-Type của mọi response là application/json', $allJson);
} catch (Throwable $exception) {
    check('Các ca HTTP còn lại chạy được', false, $exception->getMessage());
} finally {
    try {
        $cleanupPdo = $pdo ?? db();
        // Dấu ? chỉ xóa đúng tài khoản TEST_ được bài test tạo.
        $cleanup = $cleanupPdo->prepare('DELETE FROM nguoi_dung WHERE ten_dang_nhap = ?');
        $cleanup->execute([$testLogin]);
        check('Dọn tài khoản test TEST_khoa', true);
    } catch (Throwable $exception) {
        check('Dọn tài khoản test TEST_khoa', false, $exception->getMessage());
    }

    foreach ($cookieFiles as $cookiePath) {
        if (is_file($cookiePath) && !unlink($cookiePath)) {
            check('Dọn cookie jar tạm', false, $cookiePath);
        }
    }
}

summary('B02');
