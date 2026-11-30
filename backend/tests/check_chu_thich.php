<?php

// FILE: backend/tests/check_chu_thich.php
// LÀM GÌ: So sánh code PHP và SQL hiện tại với bản sao lưu, bỏ qua phần chú thích.
// NHẬN VÀO: Đường dẫn thư mục sao lưu có hai thư mục con backend/ và database/.
// TRẢ RA: Một dòng PASS/FAIL cho từng file cũ và tổng số file giữ nguyên code.
// CÓ THỂ BÁO LỖI GÌ: Thiếu đường dẫn sao lưu hoặc file gốc sẽ làm lần kiểm tra tương ứng FAIL.

/**
 * Lấy các token PHP nhưng bỏ chú thích và khoảng trắng để chỉ so phần thực thi.
 *
 * Đầu vào: Nội dung của một file PHP.
 * Đầu ra: Danh sách token còn lại, kèm dòng gốc để báo chính xác vị trí khác nhau.
 * Lỗi có thể ném: ParseError nếu token_get_all() không thể đọc nội dung PHP.
 */
function executablePhpTokens($source)
{
    $tokens = [];
    $currentLine = 1;
    $ignored = [T_COMMENT, T_DOC_COMMENT, T_WHITESPACE];

    foreach (token_get_all($source) as $token) {
        if (is_array($token)) {
            $tokenId = $token[0];
            $tokenText = $token[1];
            $tokenLine = $token[2];
            if (!in_array($tokenId, $ignored, true)) {
                $tokens[] = [
                    'text' => $tokenText,
                    'line' => $tokenLine,
                    'name' => token_name($tokenId),
                ];
            }
        } else {
            $tokenText = $token;
            $tokenLine = $currentLine;
            $tokens[] = [
                'text' => $tokenText,
                'line' => $tokenLine,
                'name' => $tokenText,
            ];
        }

        $currentLine += substr_count($tokenText, "\n");
    }

    return $tokens;
}

/**
 * Bỏ chú thích SQL ngoài chuỗi, đồng thời giữ xuống dòng để chẩn đoán vị trí.
 *
 * Đầu vào: Nội dung một file SQL.
 * Đầu ra: Nội dung đã bỏ chú thích một dòng và chú thích nhiều dòng; chuỗi có dấu nháy được giữ nguyên.
 * Lỗi có thể ném: Không chủ động ném lỗi.
 */
function stripSqlComments($source)
{
    $result = '';
    $length = strlen($source);
    $quote = null;

    for ($index = 0; $index < $length; $index++) {
        $character = $source[$index];
        $next = $index + 1 < $length ? $source[$index + 1] : '';

        if ($quote !== null) {
            $result .= $character;
            if ($character === '\\' && $index + 1 < $length) {
                $result .= $source[++$index];
                continue;
            }
            if ($character === $quote) {
                if ($next === $quote) {
                    $result .= $source[++$index];
                } else {
                    $quote = null;
                }
            }
            continue;
        }

        if ($character === "'" || $character === '"' || $character === '`') {
            $quote = $character;
            $result .= $character;
            continue;
        }

        if ($character === '-' && $next === '-') {
            $afterMarker = $index + 2 < $length ? $source[$index + 2] : '';
            if ($afterMarker === '' || ctype_space($afterMarker) || ord($afterMarker) < 32) {
                $index += 2;
                while ($index < $length && $source[$index] !== "\n" && $source[$index] !== "\r") {
                    $result .= ' ';
                    $index++;
                }
                if ($index < $length) {
                    $result .= $source[$index];
                }
                continue;
            }
        }

        if ($character === '/' && $next === '*') {
            $result .= '  ';
            $index += 2;
            while ($index < $length) {
                if ($source[$index] === '*' && $index + 1 < $length && $source[$index + 1] === '/') {
                    $result .= '  ';
                    $index++;
                    break;
                }
                $result .= $source[$index] === "\n" ? "\n" : ' ';
                $index++;
            }
            continue;
        }

        $result .= $character;
    }

    return $result;
}

/**
 * Gộp khoảng trắng của SQL nhưng giữ lại dòng nguồn cho thông báo khác biệt.
 *
 * Đầu vào: SQL đã bỏ chú thích.
 * Đầu ra: Chuỗi SQL chuẩn hóa và mảng số dòng tương ứng từng ký tự.
 * Lỗi có thể ném: Không chủ động ném lỗi.
 */
function normalizedSql($source)
{
    $text = '';
    $lines = [];
    $line = 1;
    $inWhitespace = false;
    $length = strlen($source);

    for ($index = 0; $index < $length; $index++) {
        $character = $source[$index];
        if (ctype_space($character)) {
            if (!$inWhitespace && $text !== '') {
                $text .= ' ';
                $lines[] = $line;
            }
            $inWhitespace = true;
            if ($character === "\n") {
                $line++;
            }
            continue;
        }

        $text .= $character;
        $lines[] = $line;
        $inWhitespace = false;
    }

    return [$text, $lines];
}

/**
 * Tìm ký tự đầu tiên không giống nhau để báo nơi cần xem lại.
 *
 * Đầu vào: Hai chuỗi đã chuẩn hóa và hai bản đồ dòng tương ứng.
 * Đầu ra: Vị trí lệch đầu tiên và số dòng cũ/mới.
 * Lỗi có thể ném: Không chủ động ném lỗi.
 */
function firstDifference($oldText, $newText, $oldLines, $newLines)
{
    $limit = min(strlen($oldText), strlen($newText));
    for ($index = 0; $index < $limit; $index++) {
        if ($oldText[$index] !== $newText[$index]) {
            return [
                'index' => $index,
                'old_line' => isset($oldLines[$index]) ? $oldLines[$index] : 1,
                'new_line' => isset($newLines[$index]) ? $newLines[$index] : 1,
            ];
        }
    }

    return [
        'index' => $limit,
        'old_line' => isset($oldLines[$limit]) ? $oldLines[$limit] : 1,
        'new_line' => isset($newLines[$limit]) ? $newLines[$limit] : 1,
    ];
}

/**
 * Lấy nguyên một dòng từ source để người mới nhìn thấy chính xác chỗ lệch.
 *
 * Đầu vào: Nội dung file và số dòng bắt đầu từ 1.
 * Đầu ra: Dòng source tương ứng, hoặc <EOF> nếu số dòng nằm ngoài file.
 * Lỗi có thể ném: Không chủ động ném lỗi.
 */
function sourceLine($source, $line)
{
    $lines = preg_split('/\r\n|\r|\n/', $source);
    return isset($lines[$line - 1]) ? trim($lines[$line - 1]) : '<EOF>';
}

/**
 * In kết quả một file, tăng tổng và số file đạt.
 *
 * Đầu vào: Đường dẫn tương đối, trạng thái và thông tin sai khác nếu có.
 * Đầu ra: Một dòng PASS hoặc FAIL; cập nhật bộ đếm dùng cho tổng cuối.
 * Lỗi có thể ném: Không chủ động ném lỗi.
 */
function reportFile($path, $passed, $detail = '')
{
    global $fileCount, $passCount;

    $fileCount++;
    if ($passed) {
        $passCount++;
        echo "[PASS] {$path}\n";
        return;
    }

    echo "[FAIL] {$path} - {$detail}\n";
}

$backupRoot = isset($argv[1]) ? rtrim($argv[1], "\\/") : '';
if ($backupRoot === '' || !is_dir($backupRoot . DIRECTORY_SEPARATOR . 'backend') || !is_dir($backupRoot . DIRECTORY_SEPARATOR . 'database')) {
    fwrite(STDERR, "Cach dung: php backend/tests/check_chu_thich.php <thu_muc_sao_luu>\n");
    exit(2);
}

$projectRoot = dirname(__DIR__, 2);
$fileCount = 0;
$passCount = 0;
$fileGroups = [
    ['current' => $projectRoot . DIRECTORY_SEPARATOR . 'backend', 'prefix' => 'backend'],
    ['current' => $projectRoot . DIRECTORY_SEPARATOR . 'database', 'prefix' => 'database'],
];

foreach ($fileGroups as $group) {
    $directoryIterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($group['current'], FilesystemIterator::SKIP_DOTS)
    );

    foreach ($directoryIterator as $file) {
        if (!$file->isFile()) {
            continue;
        }

        $extension = strtolower($file->getExtension());
        if (($group['prefix'] === 'backend' && $extension !== 'php') || ($group['prefix'] === 'database' && $extension !== 'sql')) {
            continue;
        }

        $relativeWithinGroup = substr($file->getPathname(), strlen($group['current']) + 1);
        $relativePath = $group['prefix'] . '/' . str_replace(DIRECTORY_SEPARATOR, '/', $relativeWithinGroup);

        // Đây là script mới được tạo để kiểm tra, nên không có phiên bản tương ứng trong bản sao lưu.
        if ($relativePath === 'backend/tests/check_chu_thich.php') {
            continue;
        }

        $oldPath = $backupRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        if (!is_file($oldPath)) {
            reportFile($relativePath, false, 'không tìm thấy file trong bản sao lưu');
            continue;
        }

        $oldSource = file_get_contents($oldPath);
        $newSource = file_get_contents($file->getPathname());
        if ($oldSource === false || $newSource === false) {
            reportFile($relativePath, false, 'không đọc được nội dung file');
            continue;
        }

        if ($extension === 'php') {
            $oldTokens = executablePhpTokens($oldSource);
            $newTokens = executablePhpTokens($newSource);
            $limit = max(count($oldTokens), count($newTokens));
            $difference = null;
            for ($index = 0; $index < $limit; $index++) {
                $oldToken = isset($oldTokens[$index]) ? $oldTokens[$index] : null;
                $newToken = isset($newTokens[$index]) ? $newTokens[$index] : null;
                if ($oldToken === null || $newToken === null || $oldToken['text'] !== $newToken['text']) {
                    $difference = [
                        'old_line' => $oldToken !== null ? $oldToken['line'] : 1,
                        'new_line' => $newToken !== null ? $newToken['line'] : 1,
                    ];
                    break;
                }
            }
        } else {
            list($oldNormalized, $oldLines) = normalizedSql(stripSqlComments($oldSource));
            list($newNormalized, $newLines) = normalizedSql(stripSqlComments($newSource));
            $difference = null;
            if ($oldNormalized !== $newNormalized) {
                $first = firstDifference($oldNormalized, $newNormalized, $oldLines, $newLines);
                $difference = [
                    'old_line' => $first['old_line'],
                    'new_line' => $first['new_line'],
                ];
            }
        }

        if ($difference === null) {
            reportFile($relativePath, true);
        } else {
            reportFile(
                $relativePath,
                false,
                'khác nhau ở dòng cũ ' . $difference['old_line'] .
                ', dòng mới ' . $difference['new_line'] .
                '; dòng cũ: ' . sourceLine($oldSource, $difference['old_line']) .
                '; dòng mới: ' . sourceLine($newSource, $difference['new_line'])
            );
        }
    }
}

// Báo FAIL nếu file PHP/SQL có trong bản sao lưu nhưng đã bị xóa khỏi workspace.
foreach ($fileGroups as $group) {
    $backupDirectory = $backupRoot . DIRECTORY_SEPARATOR . $group['prefix'];
    $directoryIterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($backupDirectory, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($directoryIterator as $file) {
        if (!$file->isFile()) {
            continue;
        }

        $extension = strtolower($file->getExtension());
        if (($group['prefix'] === 'backend' && $extension !== 'php') || ($group['prefix'] === 'database' && $extension !== 'sql')) {
            continue;
        }

        $relativeWithinGroup = substr($file->getPathname(), strlen($backupDirectory) + 1);
        $relativePath = $group['prefix'] . '/' . str_replace(DIRECTORY_SEPARATOR, '/', $relativeWithinGroup);
        if ($relativePath === 'backend/tests/check_chu_thich.php') {
            continue;
        }

        $currentPath = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        if (!is_file($currentPath)) {
            reportFile($relativePath, false, 'file trong bản sao lưu đã bị xóa khỏi workspace');
        }
    }
}

echo "==== CHU THICH: {$passCount}/{$fileCount} file giu nguyen code ====\n";
exit($passCount === $fileCount ? 0 : 1);
