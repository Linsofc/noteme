<?php
function config(): array
{
    static $config;
    if (!$config) {
        $file = __DIR__ . '/../config/config.local.php';
        $config = file_exists($file) ? require $file : require __DIR__ . '/../config/config.example.php';
        $environment = [
            'db_host' => 'NOTEME_DB_HOST',
            'db_name' => 'NOTEME_DB_NAME',
            'db_user' => 'NOTEME_DB_USER',
            'db_password' => 'NOTEME_DB_PASSWORD',
            'note_server_url' => 'NOTEME_NOTE_SERVER_URL',
            'rpc_secret' => 'NOTEME_RPC_SECRET',
            'frontend_origin' => 'NOTEME_FRONTEND_ORIGIN',
            'frontend_asset_base_url' => 'NOTEME_FRONTEND_ASSET_BASE_URL'
        ];
        foreach ($environment as $key => $variable) {
            $value = getenv($variable);
            if ($value !== false && $value !== '') $config[$key] = $value;
        }
    }
    return $config;
}

function db(): mysqli
{
    static $connection;
    if (!$connection) {
        $c = config();
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $connection = new mysqli($c['db_host'], $c['db_user'], $c['db_password'], $c['db_name'], $c['db_port'] ?? 3306);
        $connection->set_charset('utf8mb4');
    }
    return $connection;
}

function json_out(int $status, array $body): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function ok($data = null, string $message = 'OK', int $status = 200): never
{
    json_out($status, ['success' => true, 'message' => $message, 'data' => $data]);
}
function fail(int $status, string $code, string $message): never
{
    json_out($status, ['success' => false, 'error' => ['code' => $code, 'message' => $message]]);
}

function body_json(): array
{
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($type !== 'application/json') fail(415, 'UNSUPPORTED_MEDIA_TYPE', 'Gunakan Content-Type: application/json.');
    $raw = trim((string)file_get_contents('php://input'));
    if ($raw === '') return [];
    if (!str_starts_with($raw, '{')) fail(400, 'INVALID_JSON', 'Body harus berupa objek JSON yang valid.');
    $value = json_decode($raw, true);
    if (!is_array($value) || json_last_error() !== JSON_ERROR_NONE) fail(400, 'INVALID_JSON', 'Body harus berupa objek JSON yang valid.');
    return $value;
}

function log_event(string $message): void
{
    $file = config()['log_file'];
    $directory = dirname($file);
    if (!is_dir($directory)) @mkdir($directory, 0770, true);
    @file_put_contents($file, date('c') . ' ' . $message . PHP_EOL, FILE_APPEND | LOCK_EX);
}
function csrf(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function require_user(): array
{
    if (empty($_SESSION['user'])) fail(401, 'UNAUTHENTICATED', 'Silakan login terlebih dahulu.');
    return $_SESSION['user'];
}
function require_csrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf'] ?? '', $token)) fail(403, 'CSRF_INVALID', 'Token keamanan tidak valid. Muat ulang halaman.');
}

function client_request_id(): ?string
{
    $raw = $_SERVER['HTTP_X_REQUEST_ID'] ?? null;
    if ($raw === null || trim($raw) === '') return null;
    $id = trim($raw);
    if (!preg_match('/^[A-Za-z0-9._:-]{4,80}$/', $id)) {
        fail(422, 'VALIDATION_ERROR', 'Header X-Request-Id harus 4–80 karakter (huruf, angka, titik, garis bawah, titik dua, atau strip).');
    }
    return $id;
}

function rpc_call(string $method, array $params, ?string $requestId = null): array
{
    $c = config();
    if (($c['rpc_secret'] ?? '') === '' || $c['rpc_secret'] === 'replace-with-a-long-random-secret') {
        fail(503, 'NOTE_SERVICE_UNAVAILABLE', 'Konfigurasi layanan internal belum siap.');
    }
    // Gunakan satu ID request tetap di seluruh percobaan retry agar Note Server
    // dapat melakukan Duplicate Filtering & Retention of Results (At-Most-Once RPC)
    $id = $requestId ?? ('srv-' . bin2hex(random_bytes(8)));
    $payload = json_encode(['jsonrpc' => '2.0', 'method' => $method, 'params' => $params, 'id' => $id]);
    $attempts = max(1, (int)($c['retry_attempts'] ?? 3));

    for ($attempt = 1; $attempt <= $attempts; $attempt++) {
        $timestamp = (string)time();
        $signature = hash_hmac('sha256', $timestamp . '.' . $payload, $c['rpc_secret']);

        $handle = curl_init(rtrim($c['note_server_url'], '/') . '/rpc');
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 1,
            CURLOPT_TIMEOUT => (int)($c['rpc_timeout_seconds'] ?? 2),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-NoteMe-Timestamp: ' . $timestamp,
                'X-NoteMe-Signature: ' . $signature
            ]
        ]);
        $raw = curl_exec($handle);
        $errno = curl_errno($handle);
        $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        $retryable = $errno !== 0 || in_array($status, [502, 503, 504], true);
        if (!$retryable && $raw !== false) {
            $response = json_decode($raw, true);
            if (is_array($response) && isset($response['error'])) {
                $error = $response['error'];
                $errCode = (int)($error['code'] ?? 0);
                if ($errCode === -32602) fail(422, 'VALIDATION_ERROR', $error['message'] ?? 'Parameter tidak valid.');
                if ($errCode === -32004) fail(404, 'NOT_FOUND', 'Catatan tidak ditemukan.');
                if ($errCode === -32009) fail(409, 'REQUEST_ID_CONFLICT', $error['message'] ?? 'X-Request-Id sudah digunakan untuk parameter berbeda.');
                if ($errCode === -32001) {
                    log_event('rpc internal_auth_failed method=' . $method);
                    fail(500, 'RPC_ERROR', 'Autentikasi layanan internal gagal.');
                }
                fail(500, 'RPC_ERROR', 'Permintaan catatan gagal diproses.');
            }
            if (is_array($response) && (string)($response['id'] ?? '') === $id && array_key_exists('result', $response)) {
                return $response['result'];
            }
            $retryable = true;
        }

        log_event('rpc method=' . $method . ' id=' . $id . ' attempt=' . $attempt . ' failure=' . ($errno ? 'transport_' . $errno : 'http_' . $status));
        if (!$retryable) break;
        if ($attempt < $attempts) {
            usleep((int)($c['retry_delay_ms'] ?? 150) * 1000 * $attempt);
        }
    }

    fail(503, 'NOTE_SERVICE_UNAVAILABLE', 'Layanan catatan sedang tidak tersedia. Coba lagi sebentar.');
}
