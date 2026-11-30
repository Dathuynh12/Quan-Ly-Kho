<?php

// FILE: backend/tests/b00_structure.php
// LÀM GÌ: Kiểm tra khung thư mục và các file bắt buộc của bước B00.
// NHẬN VÀO: Không nhận tham số; đường dẫn gốc được tính từ vị trí file test.
// TRẢ RA: Từng dòng PASS/FAIL và tổng kết; thoát mã 1 nếu có lỗi.
// CÓ THỂ BÁO LỖI GÌ: Thiếu thư mục, file khởi tạo hoặc có file thừa trong frontend sẽ bị báo FAIL.

require __DIR__ . '/_lib.php';

// Gốc dự án là hai cấp phía trên backend/tests; nhờ vậy chạy test từ thư mục nào cũng được.
$root = dirname(__DIR__, 2);
// Danh sách này là khung tối thiểu B00 cần tạo, chưa chứa các phần nghiệp vụ B01 trở đi.
$directories = [
    'frontend',
    'docs/api',
    'database/schema',
    'database/seed',
    'backend/config',
    'backend/core',
    'backend/repositories',
    'backend/services',
    'backend/lib',
    'backend/api',
    'backend/scripts',
    'backend/tests/fixtures',
    'backend/storage/logs',
    'frontend/shared/css',
    'frontend/shared/js',
    'frontend/shared/img',
    'frontend/mock',
    'frontend/admin/css',
    'frontend/admin/js',
    'frontend/staff/css',
    'frontend/staff/js',
];
// File đặc tả phải có mặt trong docs/ để các bước sau triển khai theo đúng nghiệp vụ.
$files = [
    'README.md',
    'AGENTS.md',
    '.gitignore',
    '.github/copilot-instructions.md',
    '.github/CODEOWNERS',
    'docs/DAC_TA_NGHIEP_VU.docx',
    'docs/QUYET_DINH_NGHIEP_VU.md',
    'docs/PHAN_CONG.md',
    'docs/api/CHANGELOG.md',
    'backend/config/config.php',
    'backend/tests/_lib.php',
    'backend/tests/b00_structure.php',
    'database/schema/.gitkeep',
    'database/seed/.gitkeep',
    'backend/core/.gitkeep',
    'backend/repositories/.gitkeep',
    'backend/services/.gitkeep',
    'backend/lib/.gitkeep',
    'backend/api/.gitkeep',
    'backend/scripts/.gitkeep',
    'backend/tests/fixtures/.gitkeep',
    'backend/storage/logs/.gitkeep',
    'frontend/shared/css/.gitkeep',
    'frontend/shared/js/.gitkeep',
    'frontend/shared/img/.gitkeep',
    'frontend/mock/.gitkeep',
    'frontend/admin/css/.gitkeep',
    'frontend/admin/js/.gitkeep',
    'frontend/staff/css/.gitkeep',
    'frontend/staff/js/.gitkeep',
    'frontend/README_FRONTEND.md',
    'frontend/YEU_CAU_BACKEND.md',
];

// Kiểm tra riêng từng đường dẫn để người mới nhìn thấy chính xác chỗ đang thiếu.
foreach ($directories as $directory) {
    check('Thu muc ' . $directory, is_dir($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $directory)));
}

// Những file được ghi rõ trong danh sách phải tồn tại sau khi dựng khung B00.
foreach ($files as $file) {
    check('Tep ' . $file, is_file($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file)));
}

// B0 chỉ tạo hai file hướng dẫn frontend; quy tắc này giúp backend không lấn sang phần của bạn frontend.
$allowedFrontendFiles = [
    'README_FRONTEND.md' => true,
    'YEU_CAU_BACKEND.md' => true,
];
$frontendRoot = $root . DIRECTORY_SEPARATOR . 'frontend';
$unexpectedFrontendFiles = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($frontendRoot, FilesystemIterator::SKIP_DOTS)
);
// Duyệt cả thư mục con vì file đặt sâu bên trong frontend cũng phải đúng phạm vi B00.
foreach ($iterator as $item) {
    if (!$item->isFile()) {
        continue;
    }

    $relative = substr($item->getPathname(), strlen($frontendRoot) + 1);
    $name = basename($relative);
    if ($name !== '.gitkeep' && !isset($allowedFrontendFiles[$relative])) {
        $unexpectedFrontendFiles[] = $relative;
    }
}
check('Frontend chỉ có file khởi tạo và .gitkeep', count($unexpectedFrontendFiles) === 0, implode(', ', $unexpectedFrontendFiles));

// Kết thúc bằng một tổng duy nhất để biết có thể sang bước tiếp theo hay chưa.
summary('B00');
