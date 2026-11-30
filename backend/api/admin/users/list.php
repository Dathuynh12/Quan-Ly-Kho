<?php

// FILE: backend/api/admin/users/list.php
// LÀM GÌ: Trả danh sách tài khoản có tìm kiếm, lọc và phân trang cho ADMIN.
// NHẬN VÀO: HTTP GET với q, vai_tro, trang_thai, page và per_page tùy chọn.
// TRẢ RA: JSON items/tong/trang/per_page, không có hash mật khẩu.
// CÓ THỂ BÁO LỖI GÌ: 401 chưa đăng nhập, 403 sai vai trò, 405 sai method, 422 filter sai.

require_once __DIR__ . '/../../../core/bootstrap.php';

if (Request::method() !== 'GET') {
    Response::fail(
        AppConstants::ERROR_UNSUPPORTED_METHOD,
        'Phương thức HTTP không được hỗ trợ.',
        405
    );
}

// UC-ADM-12: chỉ ADMIN được xem danh sách tài khoản.
Auth::requireRole(AppConstants::ROLE_ADMIN);
$data = (new UserService())->listUsers(Request::query());

Response::ok($data, 'Lấy danh sách tài khoản thành công.');
