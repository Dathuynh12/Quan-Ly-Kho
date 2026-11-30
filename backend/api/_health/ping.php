<?php

// FILE: backend/api/_health/ping.php
// LÀM GÌ: Cho phép kiểm tra nhanh API có trả được JSON hay không.
// NHẬN VÀO: Chỉ nhận HTTP GET.
// TRẢ RA: JSON success với data.pong=true.
// CÓ THỂ BÁO LỖI GÌ: HTTP 405 nếu dùng method khác GET.

require_once __DIR__ . '/../../core/bootstrap.php';

if (Request::method() !== 'GET') {
    Response::fail(
        AppConstants::ERROR_UNSUPPORTED_METHOD,
        'Phương thức HTTP không được hỗ trợ.',
        405
    );
}

Response::ok(['pong' => true], 'API đang hoạt động.');
