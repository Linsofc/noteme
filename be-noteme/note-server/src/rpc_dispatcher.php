<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/note_service.php';
require_once __DIR__ . '/dedup.php';

$raw = file_get_contents('php://input');
$timestamp = $_SERVER['HTTP_X_NOTEME_TIMESTAMP'] ?? '';
$signature = $_SERVER['HTTP_X_NOTEME_SIGNATURE'] ?? '';
$c = nc();
if (($c['rpc_secret'] ?? '') === '' || $c['rpc_secret'] === 'replace-with-a-long-random-secret'
    || !ctype_digit($timestamp) || abs(time() - (int)$timestamp) > 60
    || !hash_equals(hash_hmac('sha256', $timestamp . '.' . $raw, $c['rpc_secret']), $signature)
) {
    rpc_error(null, -32001, 'Unauthorized', 401);
}

$request = json_decode($raw, true);
if (
    !is_array($request) || ($request['jsonrpc'] ?? '') !== '2.0'
    || !is_string($request['method'] ?? null)
    || !array_key_exists('id', $request)
    || !(is_string($request['id']) || is_int($request['id']))
    || !is_array($request['params'] ?? null)
) {
    rpc_error($request['id'] ?? null, -32600, 'Invalid Request');
}

$reqId = trim((string)$request['id']);
if ($reqId === '' || strlen($reqId) > 80) {
    rpc_error($request['id'], -32600, 'Invalid Request ID');
}

try {
    $method = $request['method'];
    $params = $request['params'];

    if (dedup_is_non_idempotent($method)) {
        $uid = filter_var($params['user_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$uid || $uid < 1) {
            throw new InvalidArgumentException('user_id tidak valid');
        }
        $result = dedup_execute_at_most_once(
            $uid,
            $method,
            $reqId,
            $params,
            static fn(): array => note_dispatch($method, $params)
        );
    } else {
        $result = note_dispatch($method, $params);
    }

    nlog('rpc method=' . $method . ' id=' . $reqId . ' status=ok');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['jsonrpc' => '2.0', 'result' => $result, 'id' => $request['id']], JSON_UNESCAPED_UNICODE);
} catch (DedupConflictException $error) {
    rpc_error($request['id'], -32009, $error->getMessage());
} catch (InvalidArgumentException $error) {
    rpc_error($request['id'], -32602, $error->getMessage());
} catch (OutOfBoundsException $error) {
    rpc_error($request['id'], -32004, $error->getMessage());
} catch (BadMethodCallException $error) {
    rpc_error($request['id'], -32601, $error->getMessage());
} catch (Throwable $error) {
    nlog('rpc internal error ' . get_class($error));
    rpc_error($request['id'], -32603, 'Internal error', 500);
}
