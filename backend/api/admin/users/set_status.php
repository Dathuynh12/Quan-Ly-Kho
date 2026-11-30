<?php

// FILE: backend/api/admin/users/set_status.php
// LÀM GÌ: Bật hoặc khóa tài khoản để giữ lại lịch sử thay vì xóa.
// NHẬN VÀO: HTTP POST JSON gồm nguoi_dung_id và trang_thai 0 hoặc 1.
// TRẢ RA: JSON thông tin công khai sau khi cập nhật trạng thái.
// CÓ THỂ BÁO LỖI GÌ: 401/403 quyền, 404 user thiếu, 409 vi phạm quy tắc Admin, 422 dữ liệu sai.

require_once __DIR__ . '/../../../core/bootstrap.php';

if (Request::method() !== 'POST') {
    Response::fail(
        AppConstants::ERROR_UNSUPPORTED_METHOD,
        'Phương thức HTTP không được hỗ trợ.',
        405
    );
}

// UC-ADM-14: chỉ ADMIN được bật hoặc khóa tài khoản.
$admin = Auth::requireRole(AppConstants::ROLE_ADMIN);
$data = (new UserService())->setStatus(Request::json(), $admin);

Response::ok($data, 'Cập nhật trạng thái tài khoản thành công.');
