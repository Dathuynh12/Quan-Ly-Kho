<?php

// FILE: backend/api/admin/users/reset_password.php
// LÀM GÌ: Đặt mật khẩu mới để mật khẩu cũ không đăng nhập được nữa.
// NHẬN VÀO: HTTP POST JSON gồm nguoi_dung_id và mat_khau_moi.
// TRẢ RA: JSON gồm ID và tên đăng nhập đã cập nhật, không có password hash.
// CÓ THỂ BÁO LỖI GÌ: 401/403 quyền, 404 không thấy user, 422 dữ liệu sai.

require_once __DIR__ . '/../../../core/bootstrap.php';

if (Request::method() !== 'POST') {
    Response::fail(
        AppConstants::ERROR_UNSUPPORTED_METHOD,
        'Phương thức HTTP không được hỗ trợ.',
        405
    );
}

// UC-ADM-13: chỉ ADMIN được đặt lại mật khẩu cho tài khoản.
Auth::requireRole(AppConstants::ROLE_ADMIN);
$data = (new UserService())->resetPassword(Request::json());

Response::ok($data, 'Đặt lại mật khẩu thành công.');
