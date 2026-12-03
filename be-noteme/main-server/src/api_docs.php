<?php
$base = (isset($_SERVER['HTTP_HOST']) ? 'http://' . htmlspecialchars($_SERVER['HTTP_HOST'], ENT_QUOTES, 'UTF-8') : 'http://127.0.0.1:8000');
$assets = rtrim(config()['frontend_asset_base_url'], '/');
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>API docs — NoteMe</title>
    <link rel="stylesheet" href="<?= htmlspecialchars($assets) ?>/css/api-docs.css">
</head>

<body>
    <header><a href="<?= htmlspecialchars($assets) ?>/index.html" class="brand">NoteMe <span>API</span></a>
        <div><small>Manual API Reference</small>
            <h1>Dokumentasi API</h1>
        </div><span class="version">HTTP · JSON</span>
    </header>
    <div class="layout">
        <aside><b>OVERVIEW</b><a href="#overview">Informasi API</a><b>AUTHENTICATION</b><a href="#register">POST /api/register</a><a href="#login">POST /api/login</a><a href="#logout">POST /api/logout</a><b>USER</b><a href="#me">GET /api/me</a><b>NOTES</b><a href="#list">GET /api/notes</a><a href="#detail">GET /api/notes/{id}</a><a href="#create">POST /api/notes</a><a href="#update">PUT /api/notes/{id}</a><a href="#delete">DELETE /api/notes/{id}</a><b>INTERNAL</b><a href="#rpc">JSON-RPC internal</a></aside>
        <main>
            <section id="overview" class="panel">
                <p class="eyebrow">NOTEME · API REFERENCE</p>
                <h2>Informasi API</h2>
                <p>REST API NoteMe mengelola autentikasi dan catatan pribadi. Format request dan response adalah HTTP/JSON.</p>
                <dl>
                    <dt>Base URL</dt>
                    <dd><code><?= $base ?></code></dd>
                    <dt>Auth</dt>
                    <dd>PHP Session cookie (credentials include). Request mutasi memerlukan header <code>X-CSRF-Token</code>, token diperoleh dari <code>GET /api/me</code> atau response login.</dd>
                    <dt>Alur catatan</dt>
                    <dd>Main Server meneruskan operasi catatan ke Note Server melalui JSON-RPC internal.</dd>
                </dl>
                <p>Respons sukses: <code>{"success":true,"message":"...","data":{...}}</code>. Error: <code>{"success":false,"error":{"code":"...","message":"..."}}</code>.</p><label class="filter-label">Cari endpoint <input id="filter" placeholder="mis. notes atau login"></label>
            </section>
            <?php $items = [
                ['register', 'Authentication', 'POST', '/api/register', 'Membuat akun.', 'Tidak', 'JSON: name (string, 2–80), email (valid), password (min. 8).', '{"name":"Ayu","email":"ayu@example.test","password":"password123"}', '201 akun dibuat; 409 email dipakai; 422 validasi.'],
                ['login', 'Authentication', 'POST', '/api/login', 'Login dan membuat session.', 'Tidak', 'JSON: email, password.', '{"email":"ayu@example.test","password":"password123"}', '200 memuat user dan csrf_token; 401 kredensial salah.'],
                ['logout', 'Authentication', 'POST', '/api/logout', 'Mengakhiri session.', 'Ya + CSRF', 'Header X-CSRF-Token; body JSON kosong.', '{}', '200 logout; 401 belum login; 403 CSRF invalid.'],
                ['me', 'User', 'GET', '/api/me', 'Informasi pengguna aktif dan token CSRF.', 'Ya', 'Tanpa parameter.', '—', '200 user dan csrf_token; 401 belum login.'],
                ['profile-update', 'User', 'PUT', '/api/me', 'Memperbarui nama dan opsional password pengguna.', 'Ya + CSRF', 'JSON name (2–80); opsional current_password dan new_password (min 8).', '{"name":"Ayu baru"}', '200 profil diperbarui; 401/403/422.'],
                ['list', 'Notes', 'GET', '/api/notes', 'Daftar catatan milik pengguna; mendukung pencarian.', 'Ya', 'Query q (opsional, string), category (opsional, string).', '—', '200 daftar; 401 belum login; 503 Note Server tidak tersedia.'],
                ['detail', 'Notes', 'GET', '/api/notes/{id}', 'Detail catatan milik pengguna.', 'Ya', 'Path id integer positif.', '—', '200 detail; 404 tidak ditemukan; 503 layanan tidak tersedia.'],
                ['create', 'Notes', 'POST', '/api/notes', 'Membuat catatan baru.', 'Ya + CSRF', 'JSON: title (wajib, maks 160), content (opsional, maks 50000), category (opsional, maks 60).', '{"title":"Ide baru","content":"Catatan saya","category":"Personal"}', '201 dibuat; 401/403; 422 validasi; 503 layanan tidak tersedia.'],
                ['update', 'Notes', 'PUT', '/api/notes/{id}', 'Memperbarui catatan milik pengguna.', 'Ya + CSRF', 'Path id; JSON title, content, category, is_pinned (opsional boolean).', '{"title":"Judul baru","content":"Isi","category":"Belajar"}', '200 diperbarui; 404 tidak ditemukan; 422 validasi.'],
                ['delete', 'Notes', 'DELETE', '/api/notes/{id}', 'Menghapus catatan milik pengguna.', 'Ya + CSRF', 'Path id integer positif; body kosong.', '—', '200 dihapus; 404 tidak ditemukan; 503 layanan tidak tersedia.'],
                ['pin', 'Notes', 'POST', '/api/notes/{id}/pin', 'Menyematkan atau melepas pin catatan milik pengguna.', 'Ya + CSRF', 'Path id integer positif; body JSON kosong.', '{}', '200 status pin berubah; 401/403; 404 tidak ditemukan; 503 layanan tidak tersedia.']
            ];
            foreach ($items as $i) {
                [$id, $group, $verb, $path, $desc, $auth, $params, $example, $status] = $i;
                $curl = "curl -i -X $verb '" . $base . $path . "' -H 'Content-Type: application/json'" . ($example !== '—' ? " -d '$example'" : ''); ?><article id="<?= $id ?>" class="endpoint" data-search="<?= htmlspecialchars(strtolower($group . ' ' . $verb . ' ' . $path . ' ' . $desc)) ?>">
                    <div class="endpoint-head"><span class="method <?= strtolower($verb) ?>"><?= $verb ?></span><code><?= $path ?></code><span class="auth"><?= $auth ?></span></div>
                    <p class="eyebrow"><?= $group ?></p>
                    <h2><?= $desc ?></h2>
                    <h3>Parameter & validasi</h3>
                    <p><?= htmlspecialchars($params) ?></p>
                    <h3>Contoh request JSON</h3>
                    <div class="code"><button class="copy">Salin</button>
                        <pre><?= htmlspecialchars($example) ?></pre>
                    </div>
                    <h3>Contoh cURL</h3>
                    <div class="code"><button class="copy">Salin</button>
                        <pre><?= htmlspecialchars($curl) ?></pre>
                    </div>
                    <h3>Status dan contoh response</h3>
                    <p><?= htmlspecialchars($status) ?></p>
                    <div class="code">
                        <pre><?= str_contains($status, '401') ? '{"success":false,"error":{"code":"UNAUTHENTICATED","message":"Silakan login terlebih dahulu."}}' : '{"success":true,"message":"OK","data":{}}' ?></pre>
                    </div>
                </article><?php } ?>
            <article id="rpc" class="endpoint">
                <p class="eyebrow">INTERNAL JSON-RPC (MAIN SERVER → NOTE SERVER)</p>
                <h2>Komunikasi internal, bukan API browser</h2>
                <p>Note Server menerima JSON-RPC 2.0 pada <code>POST /rpc</code>, dilindungi HMAC-SHA256 bertimestamp. Browser tidak boleh memanggil endpoint ini.</p>
                <p>Method tersedia: <code>notes.list</code> (user_id, q, category), <code>notes.get</code> (user_id, id), <code>notes.create</code> (user_id, title, content, category), <code>notes.update</code> (user_id, id, title, content, category, is_pinned), <code>notes.delete</code> (user_id, id). Main Server menunggu response sinkron.</p>
                <div class="code">
                    <pre>{"jsonrpc":"2.0","method":"notes.list","params":{"user_id":12,"q":"","category":""},"id":"demo-001"}</pre>
                </div>
                <div class="code">
                    <pre>{"jsonrpc":"2.0","result":{"notes":[],"count":0,"cache":"MISS"},"id":"demo-001"}</pre>
                </div>
                <p>Error RPC umum: -32600 request invalid, -32601 method tidak dikenal, -32602 parameter tidak valid, -32001 autentikasi internal gagal, -32004 catatan tidak ditemukan, -32603 internal error.</p>
            </article>
        </main>
    </div>
    <script src="<?= htmlspecialchars($assets) ?>/js/api-docs.js"></script>
</body>

</html>