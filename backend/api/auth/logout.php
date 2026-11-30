<?php

// FILE: backend/api/auth/logout.php
// LÀM GÌ: Hủy session hiện tại và làm cookie đăng nhập hết hạn.
// NHẬN VÀO: Chỉ nhận HTTP POST.
// TRẢ RA: JSON thành công sau khi session bị hủy.
// CÓ THỂ BÁO LỖI GÌ: HTTP 405 nếu dùng method khác POST.

require_once __DIR__ . '/../../core/bootstrap.php';

if (Request::method() !== 'POST') {
    Response::fail(
        AppConstants::ERROR_UNSUPPORTED_METHOD,
        'Phương thức HTTP không được hỗ trợ.',
        405
    );
}

Auth::logout();
Response::ok(null, 'Đăng xuất thành công.');
