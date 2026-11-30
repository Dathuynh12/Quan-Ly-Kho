<?php

// FILE: backend/tests/b03_users.php
// LÀM GÌ: Kiểm tra API quản lý tài khoản và ràng buộc bảo vệ Admin cuối cùng.
// NHẬN VÀO: Apache, MySQL và dữ liệu B1/B2 đang hoạt động.
// TRẢ RA: Từng dòng PASS/FAIL và tổng dạng ==== B03: x/y PASS ====.
// CÓ THỂ BÁO LỖI GÌ: Lỗi API/DB sẽ hiện trong ca kiểm tra tương ứng.

require __DIR__ . '/_lib.php';

$responses = [];

/**
 * Gửi request quản lý user và giữ response để kiểm tra status, fields và dữ liệu nhạy cảm.
 *
 * Đầu vào: Method, API path, JSON tùy chọn và cookie jar tùy chọn.
 * Đầu ra: Mảng status/json/raw/headers giống httpRequest().
 * Lỗi có thể ném: Không ném ra ngoài; lỗi kết nối trở thành response status 0.
 */
function b03Request($method, $path, $body = null, $cookieJar = null)
{
    global $responses;

    try {
        $response = httpRequest($method, $path, $body, $cookieJar);
    } catch (Throwable $exception) {
        $response = [0, null, $exception->getMessage(), []];
    }

    $responses[] = $response;
    return $response;
}

$cookieFiles = [];
foreach (['admin', 'staff', 'anonymous', 'user_old', 'user_current', 'user_locked', 'user_admin'] as $name) {
    $cookiePath = tempnam(sys_get_temp_dir(), 'wms_b03_' . $name . '_');
    if ($cookiePath === false) {
        check('Tạo cookie jar tạm ' . $name, false, 'tempnam thất bại');
        $cookiePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'wms_b03_' . $name . '.cookie';
    }
    $cookieFiles[$name] = $cookiePath;
}

$suffix = bin2hex(random_bytes(4));
$testLogin = 'test_b03_' . $suffix;
$loginInput = strtoupper($testLogin);
$initialPassword = 'StaffTest@123';
$newPassword = 'NewStaffTest@123';
$fullName = 'TEST_B03 User ' . $suffix;
$testUserId = 0;
$pdo = null;
$savedAdmin = null;

try {
    $adminLogin = b03Request('POST', 'auth/login.php', [
        'ten_dang_nhap' => 'admin',
        'mat_khau' => 'Admin@123',
    ], $cookieFiles['admin']);
    $adminId = (int) ($adminLogin[1]['data']['id'] ?? 0);
    check('Tài khoản admin đăng nhập để chạy kiểm tra B03', $adminLogin[0] === 200 && $adminId > 0);

    $staffLogin = b03Request('POST', 'auth/login.php', [
        'ten_dang_nhap' => 'nv01',
        'mat_khau' => 'Staff@123',
    ], $cookieFiles['staff']);
    check('nv01 đăng nhập để kiểm tra bị chặn quyền', $staffLogin[0] === 200);

    $protectedEndpoints = [
        ['GET', 'admin/users/list.php', null],
        ['POST', 'admin/users/create.php', [
            'ten_dang_nhap' => $loginInput,
            'mat_khau' => $initialPassword,
            'ho_ten' => $fullName,
            'vai_tro' => 'STAFF',
        ]],
        ['POST', 'admin/users/reset_password.php', ['nguoi_dung_id' => 1, 'mat_khau_moi' => $newPassword]],
        ['POST', 'admin/users/set_role.php', ['nguoi_dung_id' => 1, 'vai_tro' => 'STAFF']],
        ['POST', 'admin/users/set_status.php', ['nguoi_dung_id' => 1, 'trang_thai' => 0]],
    ];
    foreach ($protectedEndpoints as $endpoint) {
        $response = b03Request($endpoint[0], $endpoint[1], $endpoint[2], $cookieFiles['staff']);
        check('nv01 bị từ chối ' . $endpoint[1], $response[0] === 403);
    }

    foreach ($protectedEndpoints as $endpoint) {
        $response = b03Request($endpoint[0], $endpoint[1], $endpoint[2], $cookieFiles['anonymous']);
        check('Chưa đăng nhập bị từ chối ' . $endpoint[1], $response[0] === 401);
    }

    $createBody = [
        'ten_dang_nhap' => $loginInput,
        'mat_khau' => $initialPassword,
        'ho_ten' => $fullName,
        'vai_tro' => 'STAFF',
    ];
    $created = b03Request('POST', 'admin/users/create.php', $createBody, $cookieFiles['admin']);
    $createdData = $created[1]['data'] ?? [];
    $testUserId = (int) ($createdData['id'] ?? 0);
    check(
        'Tạo tài khoản hợp lệ trả 201 và chuẩn hóa tên thường',
        $created[0] === 201 &&
        $testUserId > 0 &&
        ($createdData['ten_dang_nhap'] ?? null) === $testLogin &&
        ($createdData['vai_tro'] ?? null) === 'STAFF'
    );

    $duplicate = b03Request('POST', 'admin/users/create.php', $createBody, $cookieFiles['admin']);
    check(
        'Tạo trùng tên đăng nhập trả 409',
        $duplicate[0] === 409 &&
        ($duplicate[1]['error']['code'] ?? null) === 'TRUNG_TEN_DANG_NHAP'
    );

    $missingPassword = $createBody;
    unset($missingPassword['mat_khau']);
    $missingPasswordResponse = b03Request('POST', 'admin/users/create.php', $missingPassword, $cookieFiles['admin']);
    check(
        'Tạo thiếu mật khẩu trả 422 có fields.mat_khau',
        $missingPasswordResponse[0] === 422 &&
        isset($missingPasswordResponse[1]['error']['fields']['mat_khau'])
    );

    $shortPassword = $createBody;
    $shortPassword['ten_dang_nhap'] = 'test_b03_short_' . $suffix;
    $shortPassword['mat_khau'] = '12345';
    $shortPasswordResponse = b03Request('POST', 'admin/users/create.php', $shortPassword, $cookieFiles['admin']);
    check(
        'Mật khẩu 5 ký tự trả 422 có fields.mat_khau',
        $shortPasswordResponse[0] === 422 &&
        isset($shortPasswordResponse[1]['error']['fields']['mat_khau'])
    );

    $invalidLogin = $createBody;
    $invalidLogin['ten_dang_nhap'] = 'test bad ' . $suffix;
    $invalidLoginResponse = b03Request('POST', 'admin/users/create.php', $invalidLogin, $cookieFiles['admin']);
    check(
        'Tên đăng nhập có dấu cách trả 422 có fields.ten_dang_nhap',
        $invalidLoginResponse[0] === 422 &&
        isset($invalidLoginResponse[1]['error']['fields']['ten_dang_nhap'])
    );

    $userLogin = b03Request('POST', 'auth/login.php', [
        'ten_dang_nhap' => $testLogin,
        'mat_khau' => $initialPassword,
    ], $cookieFiles['user_old']);
    check('Tài khoản mới đăng nhập được', $userLogin[0] === 200);

    $list = b03Request(
        'GET',
        'admin/users/list.php?q=' . rawurlencode($testLogin) . '&page=1&per_page=20',
        null,
        $cookieFiles['admin']
    );
    $listData = $list[1]['data'] ?? [];
    $listItems = $listData['items'] ?? [];
    check(
        'List tìm q trả đúng một tài khoản và không có trường mật khẩu',
        $list[0] === 200 &&
        ($listData['tong'] ?? null) === 1 &&
        count($listItems) === 1 &&
        ($listItems[0]['ten_dang_nhap'] ?? null) === $testLogin &&
        !array_key_exists('mat_khau', $listItems[0] ?? []) &&
        !array_key_exists('mat_khau_hash', $listItems[0] ?? [])
    );

    $reset = b03Request('POST', 'admin/users/reset_password.php', [
        'nguoi_dung_id' => $testUserId,
        'mat_khau_moi' => $newPassword,
    ], $cookieFiles['admin']);
    check('Admin đặt lại mật khẩu thành công', $testUserId > 0 && $reset[0] === 200);

    $oldPasswordLogin = b03Request('POST', 'auth/login.php', [
        'ten_dang_nhap' => $testLogin,
        'mat_khau' => $initialPassword,
    ], $cookieFiles['anonymous']);
    check(
        'Mật khẩu cũ sau reset trả 401',
        $oldPasswordLogin[0] === 401 &&
        ($oldPasswordLogin[1]['error']['code'] ?? null) === 'SAI_THONG_TIN_DANG_NHAP'
    );

    $currentUserLogin = b03Request('POST', 'auth/login.php', [
        'ten_dang_nhap' => $testLogin,
        'mat_khau' => $newPassword,
    ], $cookieFiles['user_current']);
    check('Mật khẩu mới sau reset đăng nhập được', $currentUserLogin[0] === 200);

    $disableUser = b03Request('POST', 'admin/users/set_status.php', [
        'nguoi_dung_id' => $testUserId,
        'trang_thai' => 0,
    ], $cookieFiles['admin']);
    $currentUserMe = b03Request('GET', 'auth/me.php', null, $cookieFiles['user_current']);
    $lockedUserLogin = b03Request('POST', 'auth/login.php', [
        'ten_dang_nhap' => $testLogin,
        'mat_khau' => $newPassword,
    ], $cookieFiles['user_locked']);
    check(
        'Khóa user làm session hiện tại trả 401 và login lại trả 403',
        $disableUser[0] === 200 &&
        $currentUserMe[0] === 401 &&
        $lockedUserLogin[0] === 403 &&
        ($lockedUserLogin[1]['error']['code'] ?? null) === 'TAI_KHOAN_BI_KHOA'
    );

    $enableUser = b03Request('POST', 'admin/users/set_status.php', [
        'nguoi_dung_id' => $testUserId,
        'trang_thai' => 1,
    ], $cookieFiles['admin']);
    $promote = b03Request('POST', 'admin/users/set_role.php', [
        'nguoi_dung_id' => $testUserId,
        'vai_tro' => 'ADMIN',
    ], $cookieFiles['admin']);
    $testAdminLogin = b03Request('POST', 'auth/login.php', [
        'ten_dang_nhap' => $testLogin,
        'mat_khau' => $newPassword,
    ], $cookieFiles['user_admin']);
    $testAdminPing = b03Request('GET', '_dev/ping_admin.php', null, $cookieFiles['user_admin']);
    check(
        'Đổi vai trò sang ADMIN cho phép gọi ping_admin',
        $enableUser[0] === 200 &&
        $promote[0] === 200 &&
        $testAdminLogin[0] === 200 &&
        $testAdminPing[0] === 200
    );

    $selfLock = b03Request('POST', 'admin/users/set_status.php', [
        'nguoi_dung_id' => $adminId,
        'trang_thai' => 0,
    ], $cookieFiles['admin']);
    check(
        'Admin tự khóa mình bị từ chối 409',
        $selfLock[0] === 409 &&
        ($selfLock[1]['error']['code'] ?? null) === 'KHONG_DUOC_TU_THAO_TAC'
    );

    $selfDemote = b03Request('POST', 'admin/users/set_role.php', [
        'nguoi_dung_id' => $adminId,
        'vai_tro' => 'STAFF',
    ], $cookieFiles['admin']);
    check(
        'Admin tự hạ quyền mình bị từ chối 409',
        $selfDemote[0] === 409 &&
        ($selfDemote[1]['error']['code'] ?? null) === 'KHONG_DUOC_TU_THAO_TAC'
    );

    $pdo = db();
    // Dấu ? lấy đúng admin mẫu trước khi tạm tạo tình huống chỉ còn một Admin hoạt động.
    $adminQuery = $pdo->prepare(
        'SELECT u.id, u.trang_thai
         FROM nguoi_dung AS u
         INNER JOIN vai_tro AS r ON r.id = u.vai_tro_id
         WHERE u.ten_dang_nhap = ? AND r.ma_vai_tro = ?
         LIMIT 1'
    );
    $adminQuery->execute(['admin', 'ADMIN']);
    $savedAdmin = $adminQuery->fetch();

    $lastAdminBlocked = false;
    if ($testUserId > 0 && $savedAdmin !== false && ($testAdminLogin[0] ?? 0) === 200) {
        // Dấu ? chỉ tạm khóa admin mẫu; finally sẽ khôi phục đúng trạng thái ban đầu.
        $deactivateSampleAdmin = $pdo->prepare('UPDATE nguoi_dung SET trang_thai = 0 WHERE id = ?');
        $deactivateSampleAdmin->execute([(int) $savedAdmin['id']]);

        require_once __DIR__ . '/../config/constants.php';
        require_once __DIR__ . '/../core/AppException.php';
        require_once __DIR__ . '/../core/Database.php';
        require_once __DIR__ . '/../core/Validator.php';
        require_once __DIR__ . '/../repositories/UserRepository.php';
        require_once __DIR__ . '/../services/UserService.php';

        try {
            // Mô phỏng một actor khác để kiểm tra riêng luật không hạ Admin cuối trong service.
            (new UserService())->setRole(
                ['nguoi_dung_id' => $testUserId, 'vai_tro' => 'STAFF'],
                ['id' => 0]
            );
        } catch (AppException $exception) {
            $lastAdminBlocked =
                $exception->errorCode === 'PHAI_CON_IT_NHAT_MOT_ADMIN' &&
                $exception->httpStatus === 409;
        }
    }
    check('Không thể hạ quyền Admin hoạt động cuối cùng trả 409', $lastAdminBlocked);

    $everyResponseHidesHash = count($responses) > 0;
    foreach ($responses as $response) {
        $everyResponseHidesHash = $everyResponseHidesHash &&
            strpos($response[2], 'mat_khau_hash') === false;
    }
    check('Không response API nào chứa mat_khau_hash', $everyResponseHidesHash);
} catch (Throwable $exception) {
    check('Các kiểm tra B03 còn lại chạy được', false, $exception->getMessage());
} finally {
    try {
        $cleanupPdo = $pdo ?? db();
        if ($savedAdmin !== null && $savedAdmin !== false) {
            // Dấu ? khôi phục trạng thái admin mẫu để test không làm thay đổi tài khoản có sẵn.
            $restoreAdmin = $cleanupPdo->prepare('UPDATE nguoi_dung SET trang_thai = ? WHERE id = ?');
            $restoreAdmin->execute([(int) $savedAdmin['trang_thai'], (int) $savedAdmin['id']]);
        }
        if ($testLogin !== '') {
            // Dấu ? chỉ xóa đúng user TEST_ được bài test này tạo.
            $deleteTestUser = $cleanupPdo->prepare('DELETE FROM nguoi_dung WHERE ten_dang_nhap = ?');
            $deleteTestUser->execute([$testLogin]);
        }
        check('Dọn tài khoản TEST_ và khôi phục admin mẫu', true);
    } catch (Throwable $exception) {
        check('Dọn tài khoản TEST_ và khôi phục admin mẫu', false, $exception->getMessage());
    }

    foreach ($cookieFiles as $cookiePath) {
        if (is_file($cookiePath) && !unlink($cookiePath)) {
            check('Dọn cookie jar tạm', false, $cookiePath);
        }
    }
}

summary('B03');
