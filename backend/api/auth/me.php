<?php

// FILE: backend/api/auth/me.php
// LÀM GÌ: Trả thông tin an toàn của tài khoản đang đăng nhập.
// NHẬN VÀO: Chỉ nhận HTTP GET và cookie session.
// TRẢ RA: JSON user hiện tại, không bao giờ có mat_khau_hash.
// CÓ THỂ BÁO LỖI GÌ: HTTP 405 nếu sai method hoặc 401 nếu session không còn hợp lệ.

require_once __DIR__ . '/../../core/bootstrap.php';

if (Request::method() !== 'GET') {
    Response::fail(
        AppConstants::ERROR_UNSUPPORTED_METHOD,
        'Phương thức HTTP không được hỗ trợ.',
        405
    );
}

// requireLogin đọc lại trang_thai trong DB nên tài khoản vừa bị khóa sẽ mất quyền ngay.
$user = Auth::requireLogin();
Response::ok($user, 'Thông tin tài khoản hiện tại.');
