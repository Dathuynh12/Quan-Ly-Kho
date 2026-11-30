<?php

// FILE: backend/api/admin/users/create.php
// LÀM GÌ: Tạo tài khoản ADMIN hoặc STAFF với mật khẩu được băm.
// NHẬN VÀO: HTTP POST JSON gồm ten_dang_nhap, mat_khau, ho_ten và vai_tro.
// TRẢ RA: JSON thông tin công khai của tài khoản mới với HTTP 201.
// CÓ THỂ BÁO LỖI GÌ: 401/403 quyền, 409 tên trùng, 422 dữ liệu không hợp lệ.

require_once __DIR__ . '/../../../core/bootstrap.php';

if (Request::method() !== 'POST') {
    Response::fail(
        AppConstants::ERROR_UNSUPPORTED_METHOD,
        'Phương thức HTTP không được hỗ trợ.',
        405
    );
}

// UC-ADM-12: chỉ ADMIN được tạo tài khoản.
Auth::requireRole(AppConstants::ROLE_ADMIN);
$user = (new UserService())->createUser(Request::json());

Response::ok($user, 'Tạo tài khoản thành công.', 201);
