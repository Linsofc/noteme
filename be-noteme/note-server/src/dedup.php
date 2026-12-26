<?php
class DedupConflictException extends RuntimeException {}

function dedup_is_non_idempotent(string $method): bool
{
    return in_array($method, [
        'notes.create',
        'notes.update',
        'notes.delete',
        'notes.togglePin'
    ], true);
}

function dedup_params_hash(array $params): string
{
    ksort($params);
    return hash('sha256', json_encode($params, JSON_UNESCAPED_UNICODE));
}

function dedup_storage_key(int $uid, string $method, string $reqId): string
{
    return hash('sha256', $uid . '|' . $method . '|' . $reqId);
}

function dedup_prune_expired(string $dir): void
{
    // Opportunistic cleanup (~1 in 10 write requests)
    if (random_int(1, 10) !== 1 || !is_dir($dir)) return;
    $now = time();
    foreach (glob(rtrim($dir, '/\\') . '/*.json') ?: [] as $f) {
        $d = json_decode((string)@file_get_contents($f), true);
        if (!is_array($d) || ($d['expires'] ?? 0) < $now) {
            @unlink($f);
        }
    }
}

function dedup_lookup_unlocked(string $file, string $paramsHash, string $method, string $reqId, int $uid): ?array
{
    if (!is_file($file)) return null;
    $raw = @file_get_contents($file);
    if ($raw === false) return null;
    $d = json_decode($raw, true);
    if (!is_array($d) || !is_array($d['result'] ?? null) || ($d['expires'] ?? 0) < time()) {
        @unlink($file);
        return null;
    }
    if (($d['params_hash'] ?? '') !== $paramsHash) {
        nlog('dedup CONFLICT method=' . $method . ' id=' . $reqId . ' user_id=' . $uid);
        throw new DedupConflictException('X-Request-Id yang sama sudah digunakan untuk parameter berbeda.');
    }
    nlog('dedup DUPLICATE_FILTERED method=' . $method . ' id=' . $reqId . ' user_id=' . $uid . ' semantic=at-most-once');
    return $d['result'] + ['duplicate_filtered' => true, 'request_id' => $reqId];
}

function dedup_retain_unlocked(string $file, int $uid, string $method, string $reqId, string $paramsHash, array $result, int $ttl): void
{
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $record = json_encode([
        'user_id' => $uid,
        'method' => $method,
        'request_id' => $reqId,
        'params_hash' => $paramsHash,
        'retained_at' => date('c'),
        'expires' => time() + $ttl,
        'result' => $result
    ], JSON_UNESCAPED_UNICODE);
    if (file_put_contents($tmp, $record, LOCK_EX) !== false) {
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
        }
    } else {
        @unlink($tmp);
    }
    nlog('dedup RETAIN method=' . $method . ' id=' . $reqId . ' user_id=' . $uid . ' ttl=' . $ttl);
}

function dedup_execute_at_most_once(int $uid, string $method, string $reqId, array $params, callable $executor): array
{
    $c = nc();
    $dir = rtrim($c['dedup_dir'] ?? (__DIR__ . '/../../storage/rpc-history'), '/\\');
    if (!is_dir($dir)) @mkdir($dir, 0770, true);
    dedup_prune_expired($dir);

    $ttl = (int)($c['dedup_ttl'] ?? 300);
    $keyHash = dedup_storage_key($uid, $method, $reqId);
    $file = $dir . '/' . $keyHash . '.json';
    $lockFile = $dir . '/' . $keyHash . '.lock';
    $paramsHash = dedup_params_hash($params);

    $lockFp = @fopen($lockFile, 'c+');
    if ($lockFp !== false) {
        @flock($lockFp, LOCK_EX);
    }
    try {
        $retained = dedup_lookup_unlocked($file, $paramsHash, $method, $reqId, $uid);
        if ($retained !== null) {
            return $retained;
        }
        $freshResult = $executor();
        dedup_retain_unlocked($file, $uid, $method, $reqId, $paramsHash, $freshResult, $ttl);
        return $freshResult + ['duplicate_filtered' => false, 'request_id' => $reqId];
    } finally {
        if ($lockFp !== false) {
            @flock($lockFp, LOCK_UN);
            @fclose($lockFp);
            @unlink($lockFile);
        }
    }
}
