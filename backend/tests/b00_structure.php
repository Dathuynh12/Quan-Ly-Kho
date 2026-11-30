<?php

require __DIR__ . '/_lib.php';

$root = dirname(__DIR__, 2);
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

foreach ($directories as $directory) {
    check('Thu muc ' . $directory, is_dir($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $directory)));
}

foreach ($files as $file) {
    check('Tep ' . $file, is_file($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file)));
}

$allowedFrontendFiles = [
    'README_FRONTEND.md' => true,
    'YEU_CAU_BACKEND.md' => true,
];
$frontendRoot = $root . DIRECTORY_SEPARATOR . 'frontend';
$unexpectedFrontendFiles = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($frontendRoot, FilesystemIterator::SKIP_DOTS)
);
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

summary('B00');
