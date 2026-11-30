<?php

// FILE: backend/tests/_lib.php
// LÀM GÌ: Cung cấp các hàm chung để test API, cơ sở dữ liệu và tổng kết kết quả.
// NHẬN VÀO: Dữ liệu kiểm tra, thông tin request hoặc cấu hình trong backend/config/config.php.
// TRẢ RA: Kết quả PASS/FAIL, phản hồi HTTP hoặc kết nối PDO.
// CÓ THỂ BÁO LỖI GÌ: Thiếu cấu hình, cURL, MySQL hoặc API đang chạy có thể làm test dừng.

$testCount = 0;
$passCount = 0;

/**
 * Ghi nhận một ca kiểm tra để cuối bài biết đã đạt bao nhiêu ca.
 *
 * Đầu vào: Tên ca, điều kiện đúng/sai và chi tiết tùy chọn khi sai.
 * Đầu ra: In một dòng PASS hoặc FAIL; cập nhật bộ đếm dùng bởi summary().
 * Lỗi có thể ném: Không chủ động ném lỗi.
 */
function check($ten, $dieuKien, $chiTiet = '')
{
    global $testCount, $passCount;

    $testCount++;
    if ($dieuKien) {
        $passCount++;
        echo "[PASS] {$ten}\n";
        return;
    }

    echo "[FAIL] {$ten}";
    if ($chiTiet !== '') {
        echo ": {$chiTiet}";
    }
    echo "\n";
}

/**
 * Gửi một HTTP request tới API đang chạy trên máy này.
 *
 * Đầu vào: Phương thức, đường dẫn API, body tùy chọn, cookie jar và tùy chọn cURL.
 * Đầu ra: Mảng gồm mã HTTP, JSON đã giải mã, nội dung thô và header phản hồi.
 * Lỗi có thể ném: RuntimeException nếu thiếu cấu hình, cURL hoặc request thất bại.
 */
function httpRequest($method, $path, $body = null, $cookieJar = null, $opts = [])
{
    $configPath = __DIR__ . '/../config/config.php';
    if (!is_file($configPath)) {
        throw new RuntimeException('Missing backend/config/config.php');
    }

    $config = require $configPath;
    if (!is_array($config) || empty($config['base_url'])) {
        throw new RuntimeException('backend/config/config.php must define base_url');
    }

    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL extension is required for API tests');
    }

    // Dùng base_url từ cấu hình để đổi tên thư mục dự án mà không phải sửa test.
    $url = rtrim($config['base_url'], '/') . '/' . ltrim($path, '/');
    $headers = isset($opts['headers']) ? $opts['headers'] : [];
    $responseHeaders = [];
    $curl = curl_init($url);

    // Gửi request bằng cURL; callback giữ lại header để test được cookie và Content-Type.
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => false,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_HEADERFUNCTION => function ($curl, $line) use (&$responseHeaders) {
            $length = strlen($line);
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
            }
            return $length;
        },
    ]);

    if ($body !== null) {
        if (is_array($body)) {
            // JSON_UNESCAPED_UNICODE giúp nội dung tiếng Việt gửi đi không bị đổi dạng.
            $body = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $headers[] = 'Content-Type: application/json';
            curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        }
        curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
    }

    if ($cookieJar !== null) {
        curl_setopt($curl, CURLOPT_COOKIEJAR, $cookieJar);
        curl_setopt($curl, CURLOPT_COOKIEFILE, $cookieJar);
    }

    if (isset($opts['timeout'])) {
        curl_setopt($curl, CURLOPT_TIMEOUT, (int) $opts['timeout']);
    }

    $raw = curl_exec($curl);
    if ($raw === false) {
        // Báo rõ lỗi kết nối thay vì trả một response giả làm test có vẻ thành công.
        $error = curl_error($curl);
        curl_close($curl);
        throw new RuntimeException('API request failed: ' . $error);
    }

    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    $json = json_decode($raw, true);

    // Giữ cả JSON và raw để test kiểm tra cấu trúc lẫn nội dung nguyên bản.
    return [$status, is_array($json) ? $json : null, $raw, $responseHeaders];
}

/**
 * Mở kết nối PDO để test có thể kiểm tra dữ liệu trực tiếp trong MySQL.
 *
 * Đầu vào: Cấu hình trong backend/config/config.php.
 * Đầu ra: PDO kết nối tới cơ sở dữ liệu đã cấu hình.
 * Lỗi có thể ném: RuntimeException nếu thiếu cấu hình; PDOException nếu MySQL từ chối kết nối.
 */
function db()
{
    $configPath = __DIR__ . '/../config/config.php';
    if (!is_file($configPath)) {
        throw new RuntimeException('Missing backend/config/config.php');
    }

    $config = require $configPath;
    foreach (['host', 'port', 'user', 'password', 'database', 'charset'] as $key) {
        if (!array_key_exists($key, $config)) {
            throw new RuntimeException('Missing database configuration key: ' . $key);
        }
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['database'],
        $config['charset']
    );

    // Tắt emulate prepares để câu SQL dùng placeholder ? được MySQL xử lý an toàn.
    return new PDO($dsn, $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

/**
 * In tổng số ca đạt và thoát với mã phù hợp cho terminal hoặc script tự động.
 *
 * Đầu vào: Mã bước, ví dụ B00.
 * Đầu ra: Một dòng tổng dạng ==== B00: 54/54 PASS ====.
 * Lỗi có thể ném: Không chủ động ném lỗi; thoát mã 1 nếu có ca FAIL.
 */
function summary($buoc)
{
    global $testCount, $passCount;

    echo "==== {$buoc}: {$passCount}/{$testCount} PASS ====\n";
    exit($testCount === $passCount ? 0 : 1);
}

/**
 * Điểm mở rộng để các bước sau dọn dữ liệu TEST_ theo thứ tự khóa ngoại.
 *
 * Đầu vào: Không có.
 * Đầu ra: Không có; hiện tại B00 chưa tạo dữ liệu test cần dọn.
 * Lỗi có thể ném: Không chủ động ném lỗi.
 */
function cleanupTestData()
{
}
