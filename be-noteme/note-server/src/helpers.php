<?php
function nc(): array
{
    static $c;
    if (!$c) {
        $f = __DIR__ . '/../config/config.local.php';
        $c = file_exists($f) ? require $f : require __DIR__ . '/../config/config.example.php';
        foreach (['db_host' => 'NOTEME_DB_HOST', 'db_name' => 'NOTEME_DB_NAME', 'db_user' => 'NOTEME_DB_USER', 'db_password' => 'NOTEME_DB_PASSWORD', 'rpc_secret' => 'NOTEME_RPC_SECRET'] as $k => $e) {
            $v = getenv($e);
            if ($v !== false && $v !== '') $c[$k] = $v;
        }
    }
    return $c;
}
function ndb(): mysqli
{
    static $d;
    if (!$d) {
        $c = nc();
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $d = new mysqli($c['db_host'], $c['db_user'], $c['db_password'], $c['db_name'], $c['db_port'] ?? 3306);
        $d->set_charset('utf8mb4');
    }
    return $d;
}
function nlog(string $s): void
{
    $c = nc();
    $dir = dirname($c['log_file']);
    if (!is_dir($dir)) @mkdir($dir, 0770, true);
    @file_put_contents($c['log_file'], date('c') . ' ' . $s . PHP_EOL, FILE_APPEND | LOCK_EX);
}
function rpc_error($id, int $code, string $message, int $http = 200): never
{
    http_response_code($http);
    header('Content-Type: application/json');
    echo json_encode(['jsonrpc' => '2.0', 'error' => ['code' => $code, 'message' => $message], 'id' => $id]);
    exit;
}
