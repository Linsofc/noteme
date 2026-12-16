<?php
function cache_get(string $key): ?array
{
    $c = nc();
    $hash = hash('sha256', $key);
    $shortKey = substr($hash, 0, 12);
    $file = rtrim($c['cache_dir'], '/\\') . '/' . $hash . '.json';
    if (!is_file($file)) {
        nlog('cache MISS key=' . $shortKey . ' reason=not_found');
        return null;
    }
    $raw = @file_get_contents($file);
    if ($raw === false) {
        nlog('cache MISS key=' . $shortKey . ' reason=not_found');
        return null;
    }
    $d = json_decode($raw, true);
    if (!is_array($d) || !is_array($d['value'] ?? null) || ($d['expires'] ?? 0) < time()) {
        @unlink($file);
        nlog('cache MISS key=' . $shortKey . ' reason=expired');
        return null;
    }
    nlog('cache HIT key=' . $shortKey);
    return $d['value'];
}
function cache_set(string $key, array $value): void
{
    $c = nc();
    $dir = $c['cache_dir'];
    if (!is_dir($dir)) @mkdir($dir, 0770, true);
    $hash = hash('sha256', $key);
    $file = rtrim($dir, '/\\') . '/' . $hash . '.json';
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $uid = isset($value['user_id']) && is_int($value['user_id']) ? $value['user_id'] : null;
    $data = json_encode([
        'user_id' => $uid,
        'expires' => time() + (int)($c['cache_ttl'] ?? 60),
        'value' => $value
    ], JSON_UNESCAPED_UNICODE);
    if (file_put_contents($tmp, $data, LOCK_EX) !== false) {
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
        }
    } else {
        @unlink($tmp);
    }
}
function cache_invalidate_user(int $uid): void
{
    $c = nc();
    $removed = 0;
    foreach (glob(rtrim($c['cache_dir'], '/\\') . '/*.json') ?: [] as $f) {
        $d = json_decode((string)@file_get_contents($f), true);
        if (!is_array($d)) {
            @unlink($f);
            continue;
        }
        $owner = $d['user_id'] ?? ($d['value']['user_id'] ?? null);
        if ($owner === $uid && @unlink($f)) {
            $removed++;
        }
    }
    nlog('cache INVALIDATE user_id=' . $uid . ' removed=' . $removed);
}
