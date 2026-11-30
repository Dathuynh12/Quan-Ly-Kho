<?php

$testCount = 0;
$passCount = 0;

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

    $url = rtrim($config['base_url'], '/') . '/' . ltrim($path, '/');
    $headers = isset($opts['headers']) ? $opts['headers'] : [];
    $responseHeaders = [];
    $curl = curl_init($url);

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
        $error = curl_error($curl);
        curl_close($curl);
        throw new RuntimeException('API request failed: ' . $error);
    }

    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    $json = json_decode($raw, true);

    return [$status, is_array($json) ? $json : null, $raw, $responseHeaders];
}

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

    return new PDO($dsn, $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function summary($buoc)
{
    global $testCount, $passCount;

    echo "==== {$buoc}: {$passCount}/{$testCount} PASS ====\n";
    exit($testCount === $passCount ? 0 : 1);
}

function cleanupTestData()
{
}
