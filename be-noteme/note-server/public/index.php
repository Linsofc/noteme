<?php
ini_set('display_errors', '0');
require __DIR__ . '/../src/helpers.php';

$rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (PHP_SAPI === 'cli-server' && $rawPath !== '/' && is_file(__DIR__ . $rawPath)) {
    return false;
}
$path = $rawPath !== '/' ? rtrim($rawPath, '/') : '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

header('X-Content-Type-Options: nosniff');
if ($path === '/rpc') {
    if ($method !== 'POST') {
        header('Allow: POST');
        rpc_error(null, -32600, 'Method Not Allowed', 405);
    }
    require __DIR__ . '/../src/rpc_dispatcher.php';
    exit;
}
http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo '{"error":"not found"}';
