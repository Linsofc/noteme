# NoteMe

**Judul Akademik:** *Aplikasi Pengelolaan Catatan Berbasis Web dengan Penerapan RPC, Caching, dan Fault Tolerance*

NoteMe adalah aplikasi web pengelolaan catatan pribadi bergaya buku sketsa (*Hand-Drawn Sketch-Note*) yang dibangun **100% Native** menggunakan **HTML5, CSS3, JavaScript Vanilla, PHP Native, dan MySQL (MySQLi)** tanpa framework, package manager, CDN, maupun library pihak ketiga.

---

## 1. Arsitektur Layanan & Alur Komunikasi

Source code dipisahkan secara tegas menjadi dua folder utama (`fe-noteme/` dan `be-noteme/`) dan dijalankan sebagai **tiga proses terpisah**:

```text
+-------------------------------+
| Browser — Frontend Statis     |  HTML5, CSS3, Vanilla JS
| fe-noteme/ (127.0.0.1:5500)   |  Fetch API + credentials: "include"
+---------------+---------------+
                |
                |  REST API over HTTP/JSON (Session Cookie + X-CSRF-Token)
                v
+---------------+---------------+
| Main Server (PHP Native)      |  Auth/Session, CSRF, CORS, Manual Docs (/docs/api)
| be-noteme/main-server (:8000) |  RPC Client + Retry Mechanism (maks. 3 percobaan)
+---------------+---------------+
                |
                |  Synchronous JSON-RPC 2.0 over HTTP (HMAC-SHA256 + Timestamp)
                v
+---------------+---------------+
| Note Server (PHP Native)      |  JSON-RPC Server, Validasi Ownership user_id
| be-noteme/note-server (:8001) |  Cache-Aside File JSON (TTL 60s) + MySQLi Notes
+-------+---------------+-------+
        |               |
        v               v
+-------+-------+ +-----+--------------------+
| Cache JSON    | | MySQL Database (InnoDB)  |
| storage/cache | | users & notes (utf8mb4)  |
+---------------+ +--------------------------+
```

- **Frontend (`fe-noteme/`)** hanya berkomunikasi dengan REST API pada **Main Server**; tidak pernah mengakses MySQL maupun Note Server secara langsung.
- **Main Server (`be-noteme/main-server/`)** menangani autentikasi tabel `users`, session, CSRF, CORS, halaman dokumentasi manual `GET /docs/api`, dan meneruskan seluruh operasi catatan ke Note Server.
- **Note Server (`be-noteme/note-server/`)** memverifikasi signature internal HMAC-SHA256 dari Main Server, mengelola cache file JSON, serta mengeksekusi query prepared statement MySQLi pada tabel `notes`.

---

## 2. Tiga Subtopik Sistem Terdistribusi yang Diterapkan

Proyek ini menerapkan **tepat tiga subtopik** sesuai rancangan akademik:

| No. | Ranah Materi | Subtopik Terpilih | Implementasi pada NoteMe |
|---:|---|---|---|
| 1 | **RPC** | **Synchronous RPC (Request-Response)** | Main Server memanggil `POST /rpc` pada Note Server menggunakan JSON-RPC 2.0 melalui HTTP cURL dan menunggu hasil sebelum menyelesaikan respons REST ke browser. |
| 2 | **Caching** | **Cache-Aside Pattern** | Note Server memeriksa file cache JSON di `be-noteme/storage/cache/` terlebih dahulu (`HIT`); saat tidak ada/kedaluwarsa (`MISS`), membaca MySQL lalu menyimpan hasilnya dengan TTL 60 detik, serta melakukan invalidasi khusus milik user terkait saat mutasi. |
| 3 | **Fault Tolerance** | **Retry Mechanism** | Main Server menetapkan timeout koneksi/respons dan mengulang request pembacaan RPC yang mengalami kegagalan jaringan sementara/HTTP `502`/`503`/`504` maksimal 3 percobaan total dengan backoff, lalu mengembalikan HTTP `503` terkontrol tanpa fallback cache. |

> Detail pendukung seperti JSON encoding/decoding, signature HMAC-SHA256, TTL, invalidasi cache, timeout, dan logging merupakan mekanisme teknis pendukung dari ketiga subtopik di atas, bukan subtopik tambahan.

---

## 3. Struktur Direktori

```text
NoteMe/
├── AGENTS.md
├── DESIGN.md
├── README.md
├── TASK.md
├── task2.md
├── task3.md
├── .gitignore
│
├── fe-noteme/                       # FRONTEND (HTML5, CSS3, Vanilla JS)
│   ├── index.html                   # Landing page + asymmetric feature preview
│   ├── login.html                   # Halaman login
│   ├── register.html                # Halaman registrasi
│   ├── dashboard.html               # Ikhtisar statistik, kategori, catatan terbaru, modal detail/editor
│   ├── notes.html                   # Daftar catatan, search, filter kategori, sort, pin, detail, CRUD
│   ├── profile.html                 # Edit nama tampilan, ganti password, logout
│   ├── css/
│   │   ├── style.css                # Sistem desain Hand-Drawn Sketch-Note (DESIGN.md)
│   │   └── api-docs.css             # Styling halaman dokumentasi API manual
│   └── js/
│       ├── config.js                # Konfigurasi tunggal API_BASE_URL & FRONTEND_ASSET_BASE_URL
│       ├── api.js                   # Wrapper Fetch API (credentials include + CSRF)
│       ├── auth.js                  # Modul validasi login/register, session guard, logout
│       ├── app.js                   # Logika dashboard, CRUD catatan, detail modal, skeleton, profil
│       └── api-docs.js              # Filter pencarian endpoint & tombol salin kode dokumentasi API
│
└── be-noteme/                       # BACKEND (PHP Native & MySQL)
    ├── main-server/
    │   ├── config/
    │   │   └── config.example.php   # Contoh konfigurasi Main Server
    │   ├── public/
    │   │   └── index.php            # Front controller REST API & route GET /docs/api
    │   └── src/
    │       ├── helpers.php          # DB users, session, CSRF, RPC client + Retry Mechanism
    │       └── api_docs.php         # Renderer HTML dokumentasi API manual
    ├── note-server/
    │   ├── config/
    │   │   └── config.example.php   # Contoh konfigurasi Note Server
    │   ├── public/
    │   │   └── index.php            # Endpoint internal POST /rpc
    │   └── src/
    │       ├── helpers.php          # Konfigurasi, MySQLi Note Server, logger, error JSON-RPC
    │       ├── rpc_dispatcher.php   # Verifikasi HMAC-SHA256 + validasi protokol JSON-RPC 2.0
    │       ├── note_service.php     # Implementasi 6 method RPC & pembatasan ownership user_id
    │       └── cache.php            # Implementasi Cache-Aside file JSON + invalidasi per user
    ├── database/
    │   └── noteme.sql               # Skema database MySQL (users & notes)
    ├── storage/
    │   ├── cache/                   # File JSON cache (di luar document root)
    │   ├── logs/                    # main.log & note.log (di luar document root)
    │   └── sessions/                # Penyimpanan session PHP lokal
    └── docs/
        ├── API.md                   # Dokumentasi lengkap REST API & JSON-RPC dalam Markdown
        └── DEMO-TESTING.md          # Panduan langkah demo & pengujian 3 subtopik
```

---

## 4. Persyaratan & Cara Menjalankan Secara Lokal

### Persyaratan
- **PHP 8.1+** dengan ekstensi bawaan: `mysqli`, `curl`, `json`, `mbstring`.
- **MySQL / MariaDB** (InnoDB, `utf8mb4`).

### Langkah Instalasi
1. **Buat Database:** Impor `be-noteme/database/noteme.sql` menggunakan phpMyAdmin atau perintah CLI:
   ```sh
   mysql -u root < be-noteme/database/noteme.sql
   ```
2. **Siapkan Konfigurasi Backend:**
   - Salin `be-noteme/main-server/config/config.example.php` menjadi `be-noteme/main-server/config/config.local.php`.
   - Salin `be-noteme/note-server/config/config.example.php` menjadi `be-noteme/note-server/config/config.local.php`.
   - Sesuaikan kredensial MySQL (`db_host`, `db_name`, `db_user`, `db_password`) dan isi `rpc_secret` dengan **string rahasia acak yang sama** pada kedua file tersebut.
   - Pastikan `fe-noteme/js/config.js` mengarah ke `API_BASE_URL: 'http://127.0.0.1:8000'` dan `FRONTEND_ASSET_BASE_URL: 'http://127.0.0.1:5500'`.
3. **Jalankan Tiga Proses Server** pada tiga terminal terpisah dari root `NoteMe/`:

   **Terminal 1 — Frontend Statis:**
   ```sh
   php -S 127.0.0.1:5500 -t fe-noteme
   ```

   **Terminal 2 — Main Server:**
   ```sh
   php -S 127.0.0.1:8000 -t be-noteme/main-server/public be-noteme/main-server/public/index.php
   ```

   **Terminal 3 — Note Server:**
   ```sh
   php -S 127.0.0.1:8001 -t be-noteme/note-server/public be-noteme/note-server/public/index.php
   ```

4. **Akses Aplikasi:**
   - Aplikasi Web NoteMe: `http://127.0.0.1:5500`
   - Dokumentasi API Manual Backend: `http://127.0.0.1:8000/docs/api`
   - Endpoint Internal Note Server: `http://127.0.0.1:8001/rpc` *(hanya diakses oleh Main Server)*

> Catatan: Menjalankan dua server backend pada port berbeda (`:8000` dan `:8001`) di satu komputer memisahkan proses layanan untuk pengembangan/demo lokal. Apabila diperlukan penempatan pada dua mesin fisik berbeda, cukup ubah `note_server_url` pada konfigurasi Main Server tanpa mengubah logika bisnis.

---

## 5. Ringkasan Endpoint REST API & Method JSON-RPC

### REST API Publik (Main Server `:8000`)

| Method | Path | Autentikasi | Kegunaan | Status HTTP |
|---|---|---|---|---|
| `POST` | `/api/register` | Tidak | Registrasi akun baru (`name`, `email`, `password`) | `201`, `400`, `409`, `415`, `422` |
| `POST` | `/api/login` | Tidak | Login & pembuatan session + `csrf_token` | `200`, `400`, `401`, `415`, `422` |
| `POST` | `/api/logout` | Session + CSRF | Mengakhiri session aktif | `200`, `401`, `403` |
| `GET` | `/api/me` | Session | Mengambil profil pengguna aktif & `csrf_token` | `200`, `401` |
| `PUT` | `/api/me` | Session + CSRF | Memperbarui nama tampilan & opsional password | `200`, `401`, `403`, `422` |
| `GET` | `/api/notes` | Session | Daftar catatan (`?q=&category=`) | `200`, `401`, `503` |
| `GET` | `/api/notes/{id}` | Session | Detail satu catatan milik pengguna | `200`, `401`, `404`, `503` |
| `POST` | `/api/notes` | Session + CSRF | Membuat catatan baru | `201`, `401`, `403`, `422`, `503` |
| `PUT` | `/api/notes/{id}` | Session + CSRF | Memperbarui catatan milik pengguna | `200`, `401`, `403`, `404`, `422`, `503` |
| `DELETE` | `/api/notes/{id}` | Session + CSRF | Menghapus catatan milik pengguna | `200`, `401`, `403`, `404`, `503` |
| `POST` | `/api/notes/{id}/pin` | Session + CSRF | Menyematkan / melepas pin catatan | `200`, `401`, `403`, `404`, `503` |
| `GET` | `/docs/api` | Tidak | Halaman HTML dokumentasi API manual | `200` |

### Method Internal JSON-RPC 2.0 (Note Server `:8001/rpc`)

- `notes.list` (`user_id`, `q`, `category`)
- `notes.get` (`user_id`, `id`)
- `notes.create` (`user_id`, `title`, `content`, `category`)
- `notes.update` (`user_id`, `id`, `title`, `content`, `category`, opsional `is_pinned`)
- `notes.delete` (`user_id`, `id`)
- `notes.togglePin` (`user_id`, `id`)

Detail parameter, header, contoh JSON request/response, serta contoh perintah `curl` selengkapnya dapat dibaca di [`be-noteme/docs/API.md`](be-noteme/docs/API.md) dan halaman `GET /docs/api`.

---

## 6. Pengujian & Skenario Demonstrasi

Ikuti panduan langkah demi langkah pada [`be-noteme/docs/DEMO-TESTING.md`](be-noteme/docs/DEMO-TESTING.md) untuk mendemonstrasikan:
1. **Synchronous RPC** antara Main Server dan Note Server beserta penolakan akses tanpa HMAC signature.
2. **Cache-Aside** (`cache MISS`, `cache HIT`, TTL 60 detik, dan `cache INVALIDATE` terisolasi per user pada `be-noteme/storage/logs/note.log`).
3. **Retry Mechanism** (mematikan Note Server, mengamati maksimal 3 percobaan pada `be-noteme/storage/logs/main.log`, respons HTTP `503` terkontrol, serta pemulihan otomatis saat Note Server dinyalakan kembali).
4. **Isolasi Ownership Dua Akun** (Akun B ditolak `404` ketika mengakses ID catatan Akun A).
