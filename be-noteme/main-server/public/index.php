<?php
require __DIR__ . '/../src/helpers.php';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$c = config();
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin === $c['frontend_origin']) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}
if ($path === '/docs/api' && $method === 'GET') {
    require __DIR__ . '/../src/api_docs.php';
    exit;
}
$allowedMethods = [
    '/api/register' => ['POST'],
    '/api/login' => ['POST'],
    '/api/logout' => ['POST'],
    '/api/me' => ['GET', 'PUT'],
    '/api/notes' => ['GET', 'POST']
];
if (preg_match('#^/api/notes/\d+$#', $path)) $allowedMethods[$path] = ['GET', 'PUT', 'DELETE'];
if (preg_match('#^/api/notes/\d+/pin$#', $path)) $allowedMethods[$path] = ['POST'];
if (isset($allowedMethods[$path]) && !in_array($method, $allowedMethods[$path], true)) {
    header('Allow: ' . implode(', ', $allowedMethods[$path]));
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => ['code' => 'METHOD_NOT_ALLOWED', 'message' => 'Method HTTP tidak didukung untuk endpoint ini.']]);
    exit;
}
$sessionDir = __DIR__ . '/../../storage/sessions';
if (!is_dir($sessionDir)) @mkdir($sessionDir, 0770, true);
session_save_path($sessionDir);
session_name($c['session_name'] ?? 'noteme_session');
session_set_cookie_params(['httponly' => true, 'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'), 'samesite' => 'Lax', 'path' => '/']);
session_start();
try {
    if ($path === '/api/register' && $method === 'POST') {
        $b = body_json();
        if (!is_string($b['name'] ?? null) || !is_string($b['email'] ?? null) || !is_string($b['password'] ?? null)) fail(422, 'VALIDATION_ERROR', 'Nama, email, atau password tidak valid.');
        $name = trim($b['name']);
        $email = strtolower(trim($b['email']));
        $pass = $b['password'];
        if (strlen($name) < 2 || strlen($name) > 80 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) fail(422, 'VALIDATION_ERROR', 'Nama, email, atau password tidak memenuhi ketentuan.');
        $q = db()->prepare('INSERT INTO users(name,email,password) VALUES(?,?,?)');
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        try {
            $q->bind_param('sss', $name, $email, $hash);
            $q->execute();
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) fail(409, 'EMAIL_EXISTS', 'Email tersebut sudah terdaftar.');
            throw $e;
        }
        ok(null, 'Akun berhasil dibuat.', 201);
    }
    if ($path === '/api/login' && $method === 'POST') {
        $b = body_json();
        if (!is_string($b['email'] ?? null) || !is_string($b['password'] ?? null)) fail(422, 'VALIDATION_ERROR', 'Email atau password tidak valid.');
        $email = strtolower(trim($b['email']));
        $pass = $b['password'];
        $q = db()->prepare('SELECT id,name,email,password FROM users WHERE email=?');
        $q->bind_param('s', $email);
        $q->execute();
        $u = $q->get_result()->fetch_assoc();
        if (!$u || !password_verify($pass, $u['password'])) fail(401, 'INVALID_CREDENTIALS', 'Email atau password salah.');
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email']];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        ok(['user' => $_SESSION['user'], 'csrf_token' => $_SESSION['csrf']], 'Login berhasil.');
    }
    if ($path === '/api/logout' && $method === 'POST') {
        require_user();
        require_csrf();
        $_SESSION = [];
        session_destroy();
        ok(null, 'Logout berhasil.');
    }
    if ($path === '/api/me' && $method === 'GET') {
        $u = require_user();
        ok(['user' => $u, 'csrf_token' => csrf()]);
    }
    if ($path === '/api/me' && $method === 'PUT') {
        $u = require_user();
        require_csrf();
        $b = body_json();
        if (!is_string($b['name'] ?? null) || !is_string($b['current_password'] ?? '') || !is_string($b['new_password'] ?? '')) fail(422, 'VALIDATION_ERROR', 'Data profil tidak valid.');
        $name = trim($b['name']);
        $current = $b['current_password'] ?? '';
        $next = $b['new_password'] ?? '';
        if (strlen($name) < 2 || strlen($name) > 80) fail(422, 'VALIDATION_ERROR', 'Nama harus terdiri dari 2 sampai 80 karakter.');
        if ($next !== '' && (strlen($next) < 8 || $current === '')) fail(422, 'VALIDATION_ERROR', 'Password baru minimal 8 karakter dan memerlukan password saat ini.');
        $db = db();
        if ($next !== '') {
            $s = $db->prepare('SELECT password FROM users WHERE id=?');
            $s->bind_param('i', $u['id']);
            $s->execute();
            $row = $s->get_result()->fetch_assoc();
            if (!$row || !password_verify($current, $row['password'])) fail(422, 'CURRENT_PASSWORD_INVALID', 'Password saat ini salah.');
            $hash = password_hash($next, PASSWORD_DEFAULT);
            $s = $db->prepare('UPDATE users SET name=?,password=? WHERE id=?');
            $s->bind_param('ssi', $name, $hash, $u['id']);
        } else {
            $s = $db->prepare('UPDATE users SET name=? WHERE id=?');
            $s->bind_param('si', $name, $u['id']);
        }
        $s->execute();
        $_SESSION['user']['name'] = $name;
        ok(['user' => $_SESSION['user']], 'Profil diperbarui.');
    }
    if (str_starts_with($path, '/api/notes')) {
        $u = require_user();
        $base = ['user_id' => $u['id']];
        if ($method === 'GET' && $path === '/api/notes') {
            $params = $base + ['q' => trim($_GET['q'] ?? ''), 'category' => trim($_GET['category'] ?? '')];
            ok(rpc_call('notes.list', $params));
        }
        if (preg_match('#^/api/notes/(\d+)(/pin)?$#', $path, $m)) {
            $id = (int)$m[1];
            if (!empty($m[2]) && $method === 'POST') {
                require_csrf();
                ok(rpc_call('notes.togglePin', $base + ['id' => $id], true), 'Status pin diperbarui.');
            }
            if ($method === 'GET') ok(rpc_call('notes.get', $base + ['id' => $id]));
            if ($method === 'PUT') {
                require_csrf();
                $b = body_json();
                ok(rpc_call('notes.update', ['user_id' => $u['id'], 'id' => $id] + $b, true), 'Catatan diperbarui.');
            }
            if ($method === 'DELETE') {
                require_csrf();
                ok(rpc_call('notes.delete', $base + ['id' => $id], true), 'Catatan dihapus.');
            }
        }
        if ($path === '/api/notes' && $method === 'POST') {
            require_csrf();
            $b = body_json();
            ok(rpc_call('notes.create', $base + $b, true), 'Catatan dibuat.', 201);
        }
    }
    fail(404, 'NOT_FOUND', 'Endpoint tidak ditemukan.');
} catch (Throwable $e) {
    log_event('error type=' . get_class($e));
    fail(500, 'INTERNAL_ERROR', 'Terjadi kesalahan pada server.');
}
