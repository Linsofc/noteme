<?php
function cache_get(string $key): ?array
{
    $c = nc();
    $file = rtrim($c['cache_dir'], '/\\') . '/' . hash('sha256', $key) . '.json';
    if (!is_file($file)) return null;
    $d = json_decode((string)@file_get_contents($file), true);
    if (!is_array($d) || ($d['expires'] ?? 0) < time()) {
        @unlink($file);
        return null;
    }
    nlog('cache HIT key=' . substr(hash('sha256', $key), 0, 12));
    return $d['value'];
}
function cache_set(string $key, array $value): void
{
    $c = nc();
    $dir = $c['cache_dir'];
    if (!is_dir($dir)) @mkdir($dir, 0770, true);
    $file = rtrim($dir, '/\\') . '/' . hash('sha256', $key) . '.json';
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $data = json_encode(['expires' => time() + (int)($c['cache_ttl'] ?? 60), 'value' => $value], JSON_UNESCAPED_UNICODE);
    if (file_put_contents($tmp, $data, LOCK_EX) !== false) @rename($tmp, $file);
}
function cache_invalidate_user(int $uid): void
{
    $c = nc();
    foreach (glob(rtrim($c['cache_dir'], '/\\') . '/*.json') ?: [] as $f) {
        $d = json_decode((string)@file_get_contents($f), true);
        if (($d['user_id'] ?? null) === $uid || !isset($d['user_id'])) @unlink($f);
    }
}
