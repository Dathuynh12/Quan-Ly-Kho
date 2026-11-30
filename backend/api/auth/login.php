<?php

// FILE: backend/api/auth/login.php
// LÀM GÌ: Xác minh tên đăng nhập/mật khẩu và bắt đầu session an toàn.
// NHẬN VÀO: HTTP POST với JSON gồm ten_dang_nhap và mat_khau.
// TRẢ RA: JSON chỉ có id, ten_dang_nhap, ho_ten và vai_tro.
// CÓ THỂ BÁO LỖI GÌ: 400 JSON sai, 422 thiếu trường, 401 sai thông tin, 403 tài khoản khóa.

require_once __DIR__ . '/../../core/bootstrap.php';

if (Request::method() !== 'POST') {
    Response::fail(
        AppConstants::ERROR_UNSUPPORTED_METHOD,
        'Phương thức HTTP không được hỗ trợ.',
        405
    );
}

$input = Request::json();
$user = (new AuthService())->authenticate($input);
Auth::login($user);

Response::ok($user, 'Đăng nhập thành công.');
