<?php

// FILE: backend/api/admin/users/set_role.php
// LÀM GÌ: Đổi vai trò tài khoản nhưng vẫn giữ lại ít nhất một Admin hoạt động.
// NHẬN VÀO: HTTP POST JSON gồm nguoi_dung_id và vai_tro.
// TRẢ RA: JSON thông tin công khai sau khi cập nhật vai trò.
// CÓ THỂ BÁO LỖI GÌ: 401/403 quyền, 404 user thiếu, 409 vi phạm quy tắc Admin, 422 dữ liệu sai.

require_once __DIR__ . '/../../../core/bootstrap.php';

if (Request::method() !== 'POST') {
    Response::fail(
        AppConstants::ERROR_UNSUPPORTED_METHOD,
        'Phương thức HTTP không được hỗ trợ.',
        405
    );
}

// UC-ADM-14: chỉ ADMIN được đổi vai trò tài khoản.
$admin = Auth::requireRole(AppConstants::ROLE_ADMIN);
$data = (new UserService())->setRole(Request::json(), $admin);

Response::ok($data, 'Cập nhật vai trò thành công.');
