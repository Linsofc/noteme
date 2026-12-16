<?php
require_once __DIR__ . '/cache.php';
function note_dispatch(string $method, array $p): array
{
    $uid = filter_var($p['user_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$uid || $uid < 1) throw new InvalidArgumentException('user_id tidak valid');
    $db = ndb();
    if ($method === 'notes.list') {
        $q = $p['q'] ?? '';
        $cat = $p['category'] ?? '';
        if (!is_string($q) || !is_string($cat)) throw new InvalidArgumentException('Filter tidak valid');
        $q = trim($q);
        $cat = trim($cat);
        if (mb_strlen($q) > 160 || mb_strlen($cat) > 60) throw new InvalidArgumentException('Filter pencarian terlalu panjang');
        $key = 'list:' . $uid . ':' . hash('sha256', $q . '|' . $cat);
        $hit = cache_get($key);
        if ($hit !== null) {
            $hit['cache'] = 'HIT';
            return $hit;
        }
        $escapedQ = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q);
        $like = '%' . $escapedQ . '%';
        $stmt = $db->prepare("SELECT id,title,content,category,is_pinned,created_at,updated_at FROM notes WHERE user_id=? AND (?='' OR title LIKE ? ESCAPE '!' OR content LIKE ? ESCAPE '!') AND (?='' OR category=?) ORDER BY is_pinned DESC,updated_at DESC");
        $stmt->bind_param('isssss', $uid, $q, $like, $like, $cat, $cat);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $data = ['notes' => $rows, 'count' => count($rows), 'cache' => 'MISS', 'user_id' => $uid];
        cache_set($key, $data);
        return $data;
    }
    if ($method === 'notes.get') {
        $id = filter_var($p['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) throw new InvalidArgumentException('ID catatan tidak valid');
        $key = 'detail:' . $uid . ':' . $id;
        $hit = cache_get($key);
        if ($hit !== null) {
            $hit['cache'] = 'HIT';
            return $hit;
        }
        $s = $db->prepare('SELECT id,title,content,category,is_pinned,created_at,updated_at FROM notes WHERE id=? AND user_id=?');
        $s->bind_param('ii', $id, $uid);
        $s->execute();
        $row = $s->get_result()->fetch_assoc();
        if (!$row) throw new OutOfBoundsException('Catatan tidak ditemukan');
        $data = ['note' => $row, 'cache' => 'MISS', 'user_id' => $uid];
        cache_set($key, $data);
        return $data;
    }
    if ($method === 'notes.create') {
        $title = $p['title'] ?? null;
        $content = $p['content'] ?? '';
        $category = $p['category'] ?? 'Personal';
        if (!is_string($title) || !is_string($content) || !is_string($category)) throw new InvalidArgumentException('Data catatan tidak valid');
        $title = trim($title);
        $content = trim($content);
        $category = trim($category);
        if ($category === '') $category = 'Personal';
        if ($title === '' || mb_strlen($title) > 160 || mb_strlen($content) > 50000 || mb_strlen($category) > 60) throw new InvalidArgumentException('Data catatan tidak valid');
        $s = $db->prepare('INSERT INTO notes(user_id,title,content,category) VALUES(?,?,?,?)');
        $s->bind_param('isss', $uid, $title, $content, $category);
        $s->execute();
        cache_invalidate_user($uid);
        return ['id' => $s->insert_id];
    }
    if ($method === 'notes.update') {
        $id = filter_var($p['id'] ?? null, FILTER_VALIDATE_INT);
        $title = $p['title'] ?? null;
        $content = $p['content'] ?? '';
        $category = $p['category'] ?? 'Personal';
        if (!is_string($title) || !is_string($content) || !is_string($category)) throw new InvalidArgumentException('Data catatan tidak valid');
        $title = trim($title);
        $content = trim($content);
        $category = trim($category);
        if ($category === '') $category = 'Personal';
        if (!$id || $id < 1 || $title === '' || mb_strlen($title) > 160 || mb_strlen($content) > 50000 || mb_strlen($category) > 60) throw new InvalidArgumentException('Data catatan tidak valid');
        if (array_key_exists('is_pinned', $p) && $p['is_pinned'] !== null) {
            if (!is_bool($p['is_pinned']) && !in_array($p['is_pinned'], [0, 1, '0', '1'], true)) {
                throw new InvalidArgumentException('Status pin tidak valid');
            }
            $pin = !empty($p['is_pinned']) ? 1 : 0;
            $s = $db->prepare('UPDATE notes SET title=?,content=?,category=?,is_pinned=? WHERE id=? AND user_id=?');
            $s->bind_param('sssiii', $title, $content, $category, $pin, $id, $uid);
        } else {
            $s = $db->prepare('UPDATE notes SET title=?,content=?,category=? WHERE id=? AND user_id=?');
            $s->bind_param('sssii', $title, $content, $category, $id, $uid);
        }
        $s->execute();
        $check = $db->prepare('SELECT id,is_pinned FROM notes WHERE id=? AND user_id=?');
        $check->bind_param('ii', $id, $uid);
        $check->execute();
        $row = $check->get_result()->fetch_assoc();
        if (!$row) throw new OutOfBoundsException('Catatan tidak ditemukan');
        cache_invalidate_user($uid);
        return ['updated' => true, 'is_pinned' => (bool)$row['is_pinned']];
    }
    if ($method === 'notes.delete') {
        $id = filter_var($p['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) throw new InvalidArgumentException('ID catatan tidak valid');
        $s = $db->prepare('DELETE FROM notes WHERE id=? AND user_id=?');
        $s->bind_param('ii', $id, $uid);
        $s->execute();
        if (!$s->affected_rows) throw new OutOfBoundsException('Catatan tidak ditemukan');
        cache_invalidate_user($uid);
        return ['deleted' => true];
    }
    if ($method === 'notes.togglePin') {
        $id = filter_var($p['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) throw new InvalidArgumentException('ID catatan tidak valid');
        $s = $db->prepare('UPDATE notes SET is_pinned=1-is_pinned WHERE id=? AND user_id=?');
        $s->bind_param('ii', $id, $uid);
        $s->execute();
        if (!$s->affected_rows) throw new OutOfBoundsException('Catatan tidak ditemukan');
        $check = $db->prepare('SELECT is_pinned FROM notes WHERE id=? AND user_id=?');
        $check->bind_param('ii', $id, $uid);
        $check->execute();
        $row = $check->get_result()->fetch_assoc();
        cache_invalidate_user($uid);
        return ['is_pinned' => (bool)$row['is_pinned']];
    }
    throw new BadMethodCallException('Method tidak ditemukan');
}
