<?php
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$base = isset($_SERVER['HTTP_HOST'])
    ? $scheme . htmlspecialchars($_SERVER['HTTP_HOST'], ENT_QUOTES, 'UTF-8')
    : 'http://127.0.0.1:8000';
$assets = rtrim(config()['frontend_asset_base_url'], '/');
header('Content-Type: text/html; charset=utf-8');

$endpoints = [
    [
        'id' => 'register',
        'group' => 'Authentication',
        'method' => 'POST',
        'path' => '/api/register',
        'curl_path' => '/api/register',
        'title' => 'Mendaftarkan pengguna baru',
        'description' => 'Membuat akun pengguna baru dengan password yang di-hash menggunakan password_hash().',
        'auth' => 'Tidak diperlukan',
        'headers' => ['Content-Type: application/json'],
        'params' => [
            ['name', 'body', 'string', 'Wajib', '2–80 karakter UTF-8 (di-trim)', 'Nama tampilan pengguna.'],
            ['email', 'body', 'string', 'Wajib', 'Format email valid, maks. 190 karakter, unik', 'Alamat email untuk login (disimpan huruf kecil).'],
            ['password', 'body', 'string', 'Wajib', '8–72 karakter', 'Password akun baru.']
        ],
        'request_body' => '{"name":"Ayu Lestari","email":"ayu@example.test","password":"password123"}',
        'success_status' => '201 Created',
        'success_response' => '{"success":true,"message":"Akun berhasil dibuat.","data":null}',
        'error_response' => '{"success":false,"error":{"code":"EMAIL_EXISTS","message":"Email tersebut sudah terdaftar."}}',
        'statuses' => [
            '201 Created — Akun berhasil dibuat.',
            '400 Bad Request — Body bukan JSON yang valid.',
            '409 Conflict — Email sudah terdaftar.',
            '415 Unsupported Media Type — Header Content-Type bukan application/json.',
            '422 Unprocessable Entity — Nama, email, atau password tidak memenuhi aturan validasi.'
        ]
    ],
    [
        'id' => 'login',
        'group' => 'Authentication',
        'method' => 'POST',
        'path' => '/api/login',
        'curl_path' => '/api/login',
        'title' => 'Login pengguna & inisialisasi session',
        'description' => 'Memverifikasi kredensial email/password, meregenerasi session ID PHP, mengeset cookie HttpOnly, dan mengembalikan token CSRF.',
        'auth' => 'Tidak diperlukan',
        'headers' => ['Content-Type: application/json'],
        'params' => [
            ['email', 'body', 'string', 'Wajib', 'Email terdaftar', 'Alamat email akun.'],
            ['password', 'body', 'string', 'Wajib', 'String non-kosong', 'Password akun pengguna.']
        ],
        'request_body' => '{"email":"ayu@example.test","password":"password123"}',
        'success_status' => '200 OK',
        'success_response' => '{"success":true,"message":"Login berhasil.","data":{"user":{"id":1,"name":"Ayu Lestari","email":"ayu@example.test"},"csrf_token":"e8b7c1a9f3d2..."}}',
        'error_response' => '{"success":false,"error":{"code":"INVALID_CREDENTIALS","message":"Email atau password salah."}}',
        'statuses' => [
            '200 OK — Login berhasil, session cookie dibuat dan csrf_token dikembalikan.',
            '401 Unauthorized — Email tidak ditemukan atau password salah.',
            '422 Unprocessable Entity — Field email atau password tidak berupa string.'
        ]
    ],
    [
        'id' => 'logout',
        'group' => 'Authentication',
        'method' => 'POST',
        'path' => '/api/logout',
        'curl_path' => '/api/logout',
        'title' => 'Logout & menghancurkan session aktif',
        'description' => 'Mengakhiri session pengguna yang sedang login setelah memverifikasi session dan token CSRF.',
        'auth' => 'PHP Session + CSRF',
        'headers' => ['Cookie: noteme_session=<session_id>', 'X-CSRF-Token: <csrf_token>'],
        'params' => [],
        'request_body' => null,
        'success_status' => '200 OK',
        'success_response' => '{"success":true,"message":"Logout berhasil.","data":null}',
        'error_response' => '{"success":false,"error":{"code":"CSRF_INVALID","message":"Token keamanan tidak valid. Muat ulang halaman."}}',
        'statuses' => [
            '200 OK — Session berhasil dihapus.',
            '401 Unauthorized — Pengguna belum login.',
            '403 Forbidden — Header X-CSRF-Token kosong atau tidak cocok.'
        ]
    ],
    [
        'id' => 'me',
        'group' => 'User / Profile',
        'method' => 'GET',
        'path' => '/api/me',
        'curl_path' => '/api/me',
        'title' => 'Mengambil profil pengguna aktif & CSRF token',
        'description' => 'Mengembalikan data akun pengguna dari session aktif beserta token CSRF terbaru untuk request mutasi.',
        'auth' => 'PHP Session',
        'headers' => ['Cookie: noteme_session=<session_id>'],
        'params' => [],
        'request_body' => null,
        'success_status' => '200 OK',
        'success_response' => '{"success":true,"message":"OK","data":{"user":{"id":1,"name":"Ayu Lestari","email":"ayu@example.test"},"csrf_token":"e8b7c1a9f3d2..."}}',
        'error_response' => '{"success":false,"error":{"code":"UNAUTHENTICATED","message":"Silakan login terlebih dahulu."}}',
        'statuses' => [
            '200 OK — Mengembalikan profil pengguna aktif dan csrf_token.',
            '401 Unauthorized — Session tidak ditemukan atau sudah berakhir.'
        ]
    ],
    [
        'id' => 'profile-update',
        'group' => 'User / Profile',
        'method' => 'PUT',
        'path' => '/api/me',
        'curl_path' => '/api/me',
        'title' => 'Memperbarui nama tampilan & password pengguna',
        'description' => 'Mengubah nama tampilan pengguna dan secara opsional mengganti password apabila current_password serta new_password disertakan.',
        'auth' => 'PHP Session + CSRF',
        'headers' => ['Content-Type: application/json', 'Cookie: noteme_session=<session_id>', 'X-CSRF-Token: <csrf_token>'],
        'params' => [
            ['name', 'body', 'string', 'Wajib', '2–80 karakter UTF-8', 'Nama tampilan baru pengguna.'],
            ['current_password', 'body', 'string', 'Opsional', 'Wajib bila new_password diisi (maks. 72 karakter)', 'Password saat ini untuk verifikasi perubahan password.'],
            ['new_password', 'body', 'string', 'Opsional', '8–72 karakter', 'Password baru yang diinginkan.']
        ],
        'request_body' => '{"name":"Ayu Pratama","current_password":"password123","new_password":"passwordBaru99"}',
        'success_status' => '200 OK',
        'success_response' => '{"success":true,"message":"Profil diperbarui.","data":{"user":{"id":1,"name":"Ayu Pratama","email":"ayu@example.test"}}}',
        'error_response' => '{"success":false,"error":{"code":"CURRENT_PASSWORD_INVALID","message":"Password saat ini salah."}}',
        'statuses' => [
            '200 OK — Profil (dan password bila diisi) berhasil diperbarui.',
            '401 Unauthorized — Belum login.',
            '403 Forbidden — CSRF token tidak valid.',
            '422 Unprocessable Entity — Nama di luar batas 2–80 karakter, password baru < 8 karakter, atau password saat ini salah.'
        ]
    ],
    [
        'id' => 'list',
        'group' => 'Notes',
        'method' => 'GET',
        'path' => '/api/notes',
        'curl_path' => '/api/notes?q=rpc&category=Belajar',
        'title' => 'Mengambil daftar catatan milik pengguna',
        'description' => 'Meneruskan permintaan ke method RPC notes.list pada Note Server. Mendukung pencarian kata kunci dan filter kategori dengan Cache-Aside (TTL 60 detik) serta Retry Mechanism (maks. 3 percobaan).',
        'auth' => 'PHP Session',
        'headers' => ['Cookie: noteme_session=<session_id>'],
        'params' => [
            ['q', 'query', 'string', 'Opsional', 'Maks. 160 karakter (wildcard LIKE di-escape)', 'Kata kunci pencarian literal pada judul atau isi catatan.'],
            ['category', 'query', 'string', 'Opsional', 'Maks. 60 karakter (mis. Personal, Belajar)', 'Filter nama kategori catatan secara eksak.']
        ],
        'request_body' => null,
        'success_status' => '200 OK',
        'success_response' => '{"success":true,"message":"OK","data":{"notes":[{"id":10,"title":"Ringkasan JSON-RPC","content":"Main Server memanggil Note Server secara sinkron.","category":"Belajar","is_pinned":1,"created_at":"2026-12-16 09:00:00","updated_at":"2026-12-16 09:15:00"}],"count":1,"cache":"HIT","user_id":1}}',
        'error_response' => '{"success":false,"error":{"code":"NOTE_SERVICE_UNAVAILABLE","message":"Layanan catatan sedang tidak tersedia. Coba lagi sebentar."}}',
        'statuses' => [
            '200 OK — Daftar catatan berhasil diambil (dari Cache HIT maupun MySQL Cache MISS).',
            '401 Unauthorized — Belum login.',
            '503 Service Unavailable — Note Server tidak merespons setelah maksimal 3 percobaan Retry Mechanism.'
        ]
    ],
    [
        'id' => 'detail',
        'group' => 'Notes',
        'method' => 'GET',
        'path' => '/api/notes/{id}',
        'curl_path' => '/api/notes/10',
        'title' => 'Mengambil detail satu catatan milik pengguna',
        'description' => 'Meneruskan permintaan ke method RPC notes.get pada Note Server dengan pembatasan user_id pemilik dan dukungan Cache-Aside per detail catatan.',
        'auth' => 'PHP Session',
        'headers' => ['Cookie: noteme_session=<session_id>'],
        'params' => [
            ['id', 'path', 'integer', 'Wajib', 'Integer positif (>= 1)', 'ID catatan milik pengguna aktif.']
        ],
        'request_body' => null,
        'success_status' => '200 OK',
        'success_response' => '{"success":true,"message":"OK","data":{"note":{"id":10,"title":"Ringkasan JSON-RPC","content":"Main Server memanggil Note Server secara sinkron.","category":"Belajar","is_pinned":1,"created_at":"2026-12-16 09:00:00","updated_at":"2026-12-16 09:15:00"},"cache":"MISS","user_id":1}}',
        'error_response' => '{"success":false,"error":{"code":"NOT_FOUND","message":"Catatan tidak ditemukan."}}',
        'statuses' => [
            '200 OK — Detail catatan ditemukan dan dikembalikan.',
            '401 Unauthorized — Belum login.',
            '404 Not Found — Catatan tidak ada atau milik pengguna lain.',
            '503 Service Unavailable — Note Server tidak tersedia.'
        ]
    ],
    [
        'id' => 'create',
        'group' => 'Notes',
        'method' => 'POST',
        'path' => '/api/notes',
        'curl_path' => '/api/notes',
        'title' => 'Membuat catatan baru',
        'description' => 'Membuat catatan baru melalui method RPC notes.create dengan jaminan At-Most-Once (Duplicate Filtering & Retention of Results menggunakan X-Request-Id) serta menginvalidasi cache pengguna.',
        'auth' => 'PHP Session + CSRF',
        'headers' => ['Content-Type: application/json', 'Cookie: noteme_session=<session_id>', 'X-CSRF-Token: <csrf_token>', 'X-Request-Id: <client_seq_id> (opsional, deduplikasi At-Most-Once)'],
        'params' => [
            ['title', 'body', 'string', 'Wajib', '1–160 karakter', 'Judul catatan.'],
            ['content', 'body', 'string', 'Opsional', 'Maksimal 50.000 karakter', 'Isi lengkap catatan (default string kosong).'],
            ['category', 'body', 'string', 'Opsional', 'Maksimal 60 karakter', 'Nama kategori (default "Personal" jika kosong).']
        ],
        'request_body' => '{"title":"Rencana Belajar Pekan Ini","content":"Pelajari alur Cache-Aside dan Duplicate Filtering At-Most-Once.","category":"Belajar"}',
        'success_status' => '201 Created (atau 200 OK bila duplikat tersaring)',
        'success_response' => '{"success":true,"message":"Catatan dibuat.","data":{"id":11,"duplicate_filtered":false,"request_id":"nm-a1b2c3d4-seq-1"}}',
        'error_response' => '{"success":false,"error":{"code":"VALIDATION_ERROR","message":"Data catatan tidak valid"}}',
        'statuses' => [
            '201 Created — Catatan baru berhasil disimpan dan hasil disimpan di non-volatile RPC history.',
            '200 OK — Request duplikat dengan X-Request-Id sama disaring (Duplicate Filtering) dan hasil tersimpan dikembalikan tanpa INSERT ulang.',
            '401 Unauthorized — Belum login.',
            '403 Forbidden — CSRF token tidak valid.',
            '409 Conflict — X-Request-Id yang sama dikirim ulang dengan payload parameter berbeda (REQUEST_ID_CONFLICT).',
            '422 Unprocessable Entity — Judul kosong, panjang field melebihi batas, atau format X-Request-Id tidak valid.',
            '503 Service Unavailable — Note Server tidak dapat dihubungi.'
        ]
    ],
    [
        'id' => 'update',
        'group' => 'Notes',
        'method' => 'PUT',
        'path' => '/api/notes/{id}',
        'curl_path' => '/api/notes/11',
        'title' => 'Memperbarui catatan milik pengguna',
        'description' => 'Memperbarui judul, isi, dan kategori catatan melalui method RPC notes.update dengan deduplikasi At-Most-Once (X-Request-Id). Jika is_pinned tidak dikirim, status pin sebelumnya tetap dipertahankan.',
        'auth' => 'PHP Session + CSRF',
        'headers' => ['Content-Type: application/json', 'Cookie: noteme_session=<session_id>', 'X-CSRF-Token: <csrf_token>', 'X-Request-Id: <client_seq_id> (opsional)'],
        'params' => [
            ['id', 'path', 'integer', 'Wajib', 'Integer positif (>= 1)', 'ID catatan yang akan diubah.'],
            ['title', 'body', 'string', 'Wajib', '1–160 karakter', 'Judul catatan yang diperbarui.'],
            ['content', 'body', 'string', 'Opsional', 'Maksimal 50.000 karakter', 'Isi catatan yang diperbarui.'],
            ['category', 'body', 'string', 'Opsional', 'Maksimal 60 karakter', 'Kategori catatan (default "Personal" bila kosong).'],
            ['is_pinned', 'body', 'boolean', 'Opsional', 'boolean atau 0/1', 'Jika disertakan, mengubah status pin; jika dihilangkan, status pin lama dipertahankan.']
        ],
        'request_body' => '{"title":"Rencana Belajar Pekan Ini (Revisi)","content":"Tambahkan latihan skenario uji dua akun.","category":"Belajar"}',
        'success_status' => '200 OK',
        'success_response' => '{"success":true,"message":"Catatan diperbarui.","data":{"updated":true,"is_pinned":false}}',
        'error_response' => '{"success":false,"error":{"code":"NOT_FOUND","message":"Catatan tidak ditemukan."}}',
        'statuses' => [
            '200 OK — Catatan berhasil diperbarui dan cache user diinvalidasi.',
            '401 Unauthorized — Belum login.',
            '403 Forbidden — CSRF token tidak valid.',
            '404 Not Found — Catatan tidak ada atau milik pengguna lain.',
            '422 Unprocessable Entity — Data catatan tidak valid.',
            '503 Service Unavailable — Note Server tidak tersedia.'
        ]
    ],
    [
        'id' => 'delete',
        'group' => 'Notes',
        'method' => 'DELETE',
        'path' => '/api/notes/{id}',
        'curl_path' => '/api/notes/11',
        'title' => 'Menghapus catatan milik pengguna',
        'description' => 'Menghapus catatan milik pengguna melalui method RPC notes.delete dengan Retention of Results (agar request duplikat mengembalikan hasil sukses tersimpan, bukan gagal 404) dan menginvalidasi cache catatan pengguna.',
        'auth' => 'PHP Session + CSRF',
        'headers' => ['Cookie: noteme_session=<session_id>', 'X-CSRF-Token: <csrf_token>', 'X-Request-Id: <client_seq_id> (opsional)'],
        'params' => [
            ['id', 'path', 'integer', 'Wajib', 'Integer positif (>= 1)', 'ID catatan yang akan dihapus.']
        ],
        'request_body' => null,
        'success_status' => '200 OK',
        'success_response' => '{"success":true,"message":"Catatan dihapus.","data":{"deleted":true}}',
        'error_response' => '{"success":false,"error":{"code":"NOT_FOUND","message":"Catatan tidak ditemukan."}}',
        'statuses' => [
            '200 OK — Catatan berhasil dihapus dan cache user diinvalidasi.',
            '401 Unauthorized — Belum login.',
            '403 Forbidden — CSRF token tidak valid.',
            '404 Not Found — Catatan tidak ada atau bukan milik pengguna aktif.',
            '503 Service Unavailable — Note Server tidak tersedia.'
        ]
    ],
    [
        'id' => 'pin',
        'group' => 'Notes',
        'method' => 'POST',
        'path' => '/api/notes/{id}/pin',
        'curl_path' => '/api/notes/10/pin',
        'title' => 'Menyematkan atau melepas pin catatan',
        'description' => 'Membalik (toggle) status is_pinned catatan milik pengguna melalui method RPC notes.togglePin sekali saja per X-Request-Id (At-Most-Once) dan menginvalidasi cache pengguna.',
        'auth' => 'PHP Session + CSRF',
        'headers' => ['Cookie: noteme_session=<session_id>', 'X-CSRF-Token: <csrf_token>', 'X-Request-Id: <client_seq_id> (opsional)'],
        'params' => [
            ['id', 'path', 'integer', 'Wajib', 'Integer positif (>= 1)', 'ID catatan yang akan diubah status pin-nya.']
        ],
        'request_body' => null,
        'success_status' => '200 OK',
        'success_response' => '{"success":true,"message":"Status pin diperbarui.","data":{"is_pinned":true}}',
        'error_response' => '{"success":false,"error":{"code":"NOT_FOUND","message":"Catatan tidak ditemukan."}}',
        'statuses' => [
            '200 OK — Status pin berhasil diubah.',
            '401 Unauthorized — Belum login.',
            '403 Forbidden — CSRF token tidak valid.',
            '404 Not Found — Catatan tidak ditemukan atau milik pengguna lain.',
            '503 Service Unavailable — Note Server tidak tersedia.'
        ]
    ]
];

$errorCatalog = [
    ['400', 'INVALID_JSON', 'Body request bukan JSON objek yang valid.'],
    ['401', 'UNAUTHENTICATED', 'Endpoint privat dipanggil tanpa session login yang aktif.'],
    ['401', 'INVALID_CREDENTIALS', 'Email atau password salah saat proses login.'],
    ['403', 'CSRF_INVALID', 'Header X-CSRF-Token tidak ada atau tidak sesuai session.'],
    ['404', 'NOT_FOUND', 'Endpoint atau ID catatan milik pengguna tidak ditemukan.'],
    ['405', 'METHOD_NOT_ALLOWED', 'Method HTTP tidak diizinkan pada path tersebut.'],
    ['409', 'EMAIL_EXISTS', 'Registrasi menggunakan alamat email yang sudah terdaftar.'],
    ['409', 'REQUEST_ID_CONFLICT', 'Header X-Request-Id yang sama dikirim ulang dengan payload parameter berbeda.'],
    ['415', 'UNSUPPORTED_MEDIA_TYPE', 'Request ber-body tidak menggunakan Content-Type: application/json.'],
    ['422', 'VALIDATION_ERROR', 'Input gagal melewati validasi tipe data atau batas panjang karakter.'],
    ['422', 'CURRENT_PASSWORD_INVALID', 'Password saat ini salah ketika mencoba mengganti password profil.'],
    ['500', 'INTERNAL_ERROR / RPC_ERROR', 'Kesalahan internal server yang ditangani secara aman tanpa membocorkan stack trace.'],
    ['503', 'NOTE_SERVICE_UNAVAILABLE', 'Komunikasi HTTP ke Note Server gagal setelah batas maksimal 3 percobaan Retry Mechanism tercapai.']
];

$rpcMethods = [
    ['notes.list', 'user_id (int), q (string), category (string)', 'Mengambil daftar catatan user (memeriksa Cache-Aside terlebih dahulu, lalu MySQL saat MISS).', '{"notes":[...],"count":1,"cache":"MISS|HIT","user_id":12}'],
    ['notes.get', 'user_id (int), id (int)', 'Mengambil satu detail catatan milik user dengan Cache-Aside per item.', '{"note":{...},"cache":"MISS|HIT","user_id":12}'],
    ['notes.create', 'user_id (int), title (string), content (string), category (string)', 'Non-idempoten (At-Most-Once): menyaring request duplikat berdasarkan ID request, menyimpan catatan ke MySQL, menyimpan hasil di rpc-history, & menginvalidasi cache user.', '{"id":15,"duplicate_filtered":false,"request_id":"..."}'],
    ['notes.update', 'user_id (int), id (int), title (string), content (string), category (string), is_pinned? (bool)', 'Non-idempoten (At-Most-Once): memperbarui catatan milik user (mempertahankan is_pinned bila tidak dikirim), menyimpan hasil di rpc-history, & menginvalidasi cache user.', '{"updated":true,"is_pinned":true,"duplicate_filtered":false,"request_id":"..."}'],
    ['notes.delete', 'user_id (int), id (int)', 'Non-idempoten (At-Most-Once): menghapus catatan milik user, menyimpan hasil di rpc-history (agar duplikat tidak gagal 404), & menginvalidasi cache user.', '{"deleted":true,"duplicate_filtered":false,"request_id":"..."}'],
    ['notes.togglePin', 'user_id (int), id (int)', 'Non-idempoten (At-Most-Once): membalik nilai is_pinned sekali saja untuk request ID yang sama & menginvalidasi cache user.', '{"is_pinned":true,"duplicate_filtered":false,"request_id":"..."}']
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Dokumentasi API — NoteMe</title>
    <link rel="stylesheet" href="<?= htmlspecialchars($assets, ENT_QUOTES, 'UTF-8') ?>/css/api-docs.css">
</head>
<body>
    <header class="docs-header">
        <a href="<?= htmlspecialchars($assets, ENT_QUOTES, 'UTF-8') ?>/index.html" class="brand">
            NoteMe <span>API</span>
        </a>
        <div class="header-title">
            <small>MANUAL BACKEND REFERENCE · NATIVE PHP</small>
            <h1>Dokumentasi REST API &amp; Internal JSON-RPC</h1>
        </div>
        <span class="version">HTTP · JSON · JSON-RPC 2.0</span>
    </header>

    <div class="layout">
        <aside aria-label="Navigasi dokumentasi API">
            <b>PANDUAN UMUM</b>
            <a href="#overview">Informasi API</a>
            <a href="#errors">Format &amp; Kode Error</a>

            <b>AUTHENTICATION</b>
            <a href="#register">POST /api/register</a>
            <a href="#login">POST /api/login</a>
            <a href="#logout">POST /api/logout</a>

            <b>USER / PROFILE</b>
            <a href="#me">GET /api/me</a>
            <a href="#profile-update">PUT /api/me</a>

            <b>NOTES</b>
            <a href="#list">GET /api/notes</a>
            <a href="#detail">GET /api/notes/{id}</a>
            <a href="#create">POST /api/notes</a>
            <a href="#update">PUT /api/notes/{id}</a>
            <a href="#delete">DELETE /api/notes/{id}</a>
            <a href="#pin">POST /api/notes/{id}/pin</a>

            <b>LAYANAN INTERNAL</b>
            <a href="#rpc">Internal JSON-RPC</a>
        </aside>

        <main>
            <section id="overview" class="panel">
                <p class="eyebrow">NOTEME · API OVERVIEW</p>
                <h2>Informasi API</h2>
                <p>
                    REST API publik NoteMe melayani aplikasi frontend untuk registrasi, autentikasi berbasis session,
                    pengelolaan profil, serta pengelolaan catatan pribadi pengguna. Halaman dokumentasi ini dirender langsung
                    secara manual oleh Main Server menggunakan PHP Native tanpa generator atau library pihak ketiga.
                </p>
                <dl class="meta-grid">
                    <dt>Nama Proyek</dt>
                    <dd><strong>NoteMe</strong> — Aplikasi Pengelolaan Catatan Berbasis Web dengan Penerapan RPC, Caching, dan Fault Tolerance</dd>
                    <dt>Base URL Publik</dt>
                    <dd><code><?= $base ?></code></dd>
                    <dt>Format Pesan</dt>
                    <dd>Request &amp; response menggunakan <code>HTTP</code> dan <code>application/json; charset=utf-8</code>.</dd>
                    <dt>Autentikasi &amp; CSRF</dt>
                    <dd>
                        Menggunakan cookie PHP Session (<code>HttpOnly</code>, <code>SameSite=Lax</code>; kirim Fetch dengan <code>credentials: "include"</code>).
                        Setiap operasi yang mengubah data (<code>POST /api/logout</code>, <code>PUT /api/me</code>, serta <code>POST</code>/<code>PUT</code>/<code>DELETE</code> catatan)
                        wajib menyertakan header <code>X-CSRF-Token</code> dari <code>POST /api/login</code> atau <code>GET /api/me</code>.
                    </dd>
                    <dt>Arsitektur Layanan</dt>
                    <dd>
                        Main Server hanya mengelola sesi/tabel <code>users</code> dan bertindak sebagai <strong>RPC Client</strong>.
                        Seluruh operasi CRUD catatan diteruskan secara sinkron melalui <strong>JSON-RPC 2.0 over HTTP</strong> ke <strong>Note Server</strong>
                        dengan <em>Cache-Aside</em> file JSON (TTL 60 detik) serta <em>At-Most-Once RPC Fault Tolerance</em> yang menggabungkan
                        <strong>Retry Mechanism</strong> (maks. 3 percobaan + timeout &amp; backoff di Main Server) dengan
                        <strong>Duplicate Filtering &amp; Retention of Results</strong> (menggunakan <code>X-Request-Id</code> di Note Server).
                    </dd>
                    <dt>Envelope Response</dt>
                    <dd>
                        Sukses: <code>{"success":true,"message":"...","data":...}</code><br>
                        Gagal: <code>{"success":false,"error":{"code":"...","message":"..."}}</code>
                    </dd>
                </dl>

                <label class="filter-label" for="filter">
                    Cari endpoint atau method RPC
                    <input id="filter" type="search" placeholder="Ketik mis. notes, pin, login, atau togglePin…">
                </label>
                <p id="filter-empty" class="filter-empty" hidden>Tidak ada dokumentasi endpoint yang cocok dengan kata kunci tersebut.</p>
            </section>

            <?php foreach ($endpoints as $ep):
                $curlParts = ["curl -i -X {$ep['method']} '{$base}{$ep['curl_path']}'"];
                if (str_contains($ep['auth'], 'Session')) {
                    $curlParts[] = "-b cookies.txt";
                } elseif ($ep['id'] === 'login') {
                    $curlParts[] = "-c cookies.txt";
                }
                foreach ($ep['headers'] as $hdr) {
                    if (!str_starts_with($hdr, 'Cookie:')) {
                        $curlParts[] = "-H '{$hdr}'";
                    }
                }
                if ($ep['request_body'] !== null) {
                    $curlParts[] = "-d '{$ep['request_body']}'";
                }
                $curlCommand = implode(" \\\n  ", $curlParts);
                $searchTokens = strtolower(implode(' ', [
                    $ep['group'], $ep['method'], $ep['path'], $ep['title'], $ep['description'], $ep['auth']
                ]));
            ?>
            <article id="<?= htmlspecialchars($ep['id'], ENT_QUOTES, 'UTF-8') ?>" class="endpoint" data-searchable data-search="<?= htmlspecialchars($searchTokens, ENT_QUOTES, 'UTF-8') ?>">
                <div class="endpoint-head">
                    <span class="method <?= strtolower($ep['method']) ?>"><?= htmlspecialchars($ep['method'], ENT_QUOTES, 'UTF-8') ?></span>
                    <code class="endpoint-path"><?= htmlspecialchars($ep['path'], ENT_QUOTES, 'UTF-8') ?></code>
                    <span class="auth">Auth: <?= htmlspecialchars($ep['auth'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <p class="eyebrow"><?= htmlspecialchars($ep['group'], ENT_QUOTES, 'UTF-8') ?></p>
                <h2><?= htmlspecialchars($ep['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($ep['description'], ENT_QUOTES, 'UTF-8') ?></p>

                <h3>Header yang diperlukan</h3>
                <ul class="compact-list">
                    <?php foreach ($ep['headers'] as $hdr): ?>
                        <li><code><?= htmlspecialchars($hdr, ENT_QUOTES, 'UTF-8') ?></code></li>
                    <?php endforeach; ?>
                </ul>

                <h3>Parameter &amp; aturan validasi</h3>
                <?php if (empty($ep['params'])): ?>
                    <p class="muted">Endpoint ini tidak memerlukan path parameter, query parameter, maupun JSON body.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Lokasi</th>
                                    <th>Tipe</th>
                                    <th>Status</th>
                                    <th>Validasi</th>
                                    <th>Deskripsi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ep['params'] as [$pName, $pLoc, $pType, $pReq, $pRule, $pDesc]): ?>
                                    <tr>
                                        <td><code><?= htmlspecialchars($pName, ENT_QUOTES, 'UTF-8') ?></code></td>
                                        <td><?= htmlspecialchars($pLoc, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><code><?= htmlspecialchars($pType, ENT_QUOTES, 'UTF-8') ?></code></td>
                                        <td><?= htmlspecialchars($pReq, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($pRule, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($pDesc, ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <?php if ($ep['request_body'] !== null): ?>
                    <h3>Contoh request JSON</h3>
                    <div class="code">
                        <button type="button" class="copy">Salin</button>
                        <pre><?= htmlspecialchars($ep['request_body'], ENT_QUOTES, 'UTF-8') ?></pre>
                    </div>
                <?php endif; ?>

                <h3>Contoh perintah cURL</h3>
                <div class="code">
                    <button type="button" class="copy">Salin</button>
                    <pre><?= htmlspecialchars($curlCommand, ENT_QUOTES, 'UTF-8') ?></pre>
                </div>

                <h3>Contoh response sukses (<?= htmlspecialchars($ep['success_status'], ENT_QUOTES, 'UTF-8') ?>)</h3>
                <div class="code">
                    <button type="button" class="copy">Salin</button>
                    <pre><?= htmlspecialchars($ep['success_response'], ENT_QUOTES, 'UTF-8') ?></pre>
                </div>

                <h3>Contoh response error</h3>
                <div class="code">
                    <button type="button" class="copy">Salin</button>
                    <pre><?= htmlspecialchars($ep['error_response'], ENT_QUOTES, 'UTF-8') ?></pre>
                </div>

                <h3>HTTP status code</h3>
                <ul class="compact-list">
                    <?php foreach ($ep['statuses'] as $st): ?>
                        <li><?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </article>
            <?php endforeach; ?>

            <section id="errors" class="panel" data-searchable data-search="error status code unauthenticated csrf_invalid validation_error note_service_unavailable">
                <p class="eyebrow">ERROR HANDLING</p>
                <h2>Format &amp; katalog kode error REST API</h2>
                <p>
                    Seluruh kegagalan REST API menggunakan format konsisten
                    <code>{"success":false,"error":{"code":"KODE_ERROR","message":"Pesan aman untuk pengguna"}}</code>
                    tanpa membocorkan stack trace PHP, query SQL, path server, ataupun secret internal.
                </p>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>HTTP</th>
                                <th>Kode Error</th>
                                <th>Kondisi Penggunaan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($errorCatalog as [$httpCode, $errCode, $errDesc]): ?>
                                <tr>
                                    <td><code><?= htmlspecialchars($httpCode, ENT_QUOTES, 'UTF-8') ?></code></td>
                                    <td><code><?= htmlspecialchars($errCode, ENT_QUOTES, 'UTF-8') ?></code></td>
                                    <td><?= htmlspecialchars($errDesc, ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <article id="rpc" class="endpoint" data-searchable data-search="internal json-rpc note server notes.list notes.get notes.create notes.update notes.delete notes.togglepin hmac">
                <p class="eyebrow">INTERNAL JSON-RPC (MAIN SERVER → NOTE SERVER)</p>
                <h2>Komunikasi internal antar-server (bukan API publik browser)</h2>
                <p class="notice">
                    <strong>Penting:</strong> Endpoint <code>POST /rpc</code> pada Note Server hanya ditujukan untuk panggilan
                    sinkron dari Main Server (RPC Client) ke Note Server (RPC Server). Browser tidak pernah memanggil Note Server
                    secara langsung, dan halaman ini tidak menyediakan tombol <em>Try It</em> ke Note Server.
                </p>
                <p>
                    Setiap request JSON-RPC 2.0 diverifikasi menggunakan header timestamp (<code>X-NoteMe-Timestamp</code>, masa berlaku maks. 60 detik)
                    dan signature <strong>HMAC-SHA256</strong> (<code>X-NoteMe-Signature</code>) dengan <code>hash_hmac()</code> serta <code>hash_equals()</code>.
                    Nilai secret disimpan di konfigurasi lokal server dan tidak pernah diekspos ke publik.
                </p>

                <h3>Daftar method JSON-RPC 2.0 yang tersedia</h3>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Method</th>
                                <th>Parameter (<code>params</code>)</th>
                                <th>Tujuan &amp; Perilaku Cache</th>
                                <th>Bentuk <code>result</code></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rpcMethods as [$mName, $mParams, $mDesc, $mRes]): ?>
                                <tr>
                                    <td><code><?= htmlspecialchars($mName, ENT_QUOTES, 'UTF-8') ?></code></td>
                                    <td><code><?= htmlspecialchars($mParams, ENT_QUOTES, 'UTF-8') ?></code></td>
                                    <td><?= htmlspecialchars($mDesc, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><code><?= htmlspecialchars($mRes, ENT_QUOTES, 'UTF-8') ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <h3>Contoh payload request JSON-RPC 2.0 (data dummy)</h3>
                <div class="code">
                    <button type="button" class="copy">Salin</button>
                    <pre>{"jsonrpc":"2.0","method":"notes.list","params":{"user_id":12,"q":"","category":"Belajar"},"id":"demo-req-01"}</pre>
                </div>

                <h3>Contoh response sukses JSON-RPC 2.0</h3>
                <div class="code">
                    <button type="button" class="copy">Salin</button>
                    <pre>{"jsonrpc":"2.0","result":{"notes":[{"id":4,"title":"Contoh Catatan","content":"Isi ringkas","category":"Belajar","is_pinned":0,"created_at":"2026-12-16 08:30:00","updated_at":"2026-12-16 08:30:00"}],"count":1,"cache":"MISS","user_id":12},"id":"demo-req-01"}</pre>
                </div>

                <h3>Contoh response error JSON-RPC 2.0</h3>
                <div class="code">
                    <button type="button" class="copy">Salin</button>
                    <pre>{"jsonrpc":"2.0","error":{"code":-32004,"message":"Catatan tidak ditemukan"},"id":"demo-req-01"}</pre>
                </div>

                <h3>Kode error JSON-RPC</h3>
                <ul class="compact-list">
                    <li><code>-32600</code> (Invalid Request) — Struktur JSON-RPC 2.0, versi, method, params, atau ID tidak valid.</li>
                    <li><code>-32601</code> (Method Not Found) — Nama method RPC tidak terdaftar pada Note Server.</li>
                    <li><code>-32602</code> (Invalid Params) — Parameter tidak valid (dipetakan Main Server menjadi HTTP <code>422</code>).</li>
                    <li><code>-32001</code> (Unauthorized) — Signature HMAC atau timestamp internal tidak valid (ditolak Note Server dengan HTTP <code>401</code>; dipetakan Main Server sebagai HTTP <code>500 RPC_ERROR</code>).</li>
                    <li><code>-32004</code> (Not Found) — Catatan tidak ditemukan atau bukan milik <code>user_id</code> terkait (dipetakan menjadi HTTP <code>404</code>).</li>
                    <li><code>-32009</code> (Request ID Conflict) — Request ID yang sama digunakan kembali untuk parameter berbeda pada operasi non-idempoten (dipetakan menjadi HTTP <code>409</code>).</li>
                    <li><code>-32603</code> (Internal Error) — Kegagalan internal Note Server saat mengeksekusi operasi.</li>
                </ul>
            </article>
        </main>
    </div>

    <script src="<?= htmlspecialchars($assets, ENT_QUOTES, 'UTF-8') ?>/js/api-docs.js"></script>
</body>
</html>
