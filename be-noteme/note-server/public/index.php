<?php
require __DIR__ . '/../src/helpers.php';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($path === '/rpc' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require __DIR__ . '/../src/rpc_dispatcher.php';
    exit;
}
http_response_code(404);
header('Content-Type: application/json');
echo '{"error":"not found"}';
