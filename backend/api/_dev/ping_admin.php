<?php

// FILE: backend/api/_dev/ping_admin.php
// LÀM GÌ: Kiểm tra guard có chỉ cho tài khoản ADMIN qua endpoint hay không.
// NHẬN VÀO: Chỉ nhận HTTP GET và session đăng nhập.
// TRẢ RA: JSON success với pong=true khi user có vai trò ADMIN.
// CÓ THỂ BÁO LỖI GÌ: 405 nếu sai method, 401 nếu chưa đăng nhập, 403 nếu không phải ADMIN.

require_once __DIR__ . '/../../core/bootstrap.php';

if (Request::method() !== 'GET') {
    Response::fail(
        AppConstants::ERROR_UNSUPPORTED_METHOD,
        'Phương thức HTTP không được hỗ trợ.',
        405
    );
}

// requireRole kiểm tra lại trạng thái tài khoản trong DB trước khi cho phép endpoint chạy.
Auth::requireRole(AppConstants::ROLE_ADMIN);
Response::ok(['pong' => true], 'Quyền ADMIN hợp lệ.');
