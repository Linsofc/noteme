# NoteMe

**Judul Akademik:** *Aplikasi Pengelolaan Catatan Berbasis Web dengan Penerapan Synchronous RPC, Cache-Aside, dan Duplicate Filtering (At-Most-Once RPC)*

NoteMe adalah aplikasi web pengelolaan catatan pribadi bergaya buku sketsa (*Hand-Drawn Sketch-Note*) yang dibangun **100% Native** menggunakan **HTML5, CSS3, JavaScript Vanilla, PHP Native, dan MySQL (MySQLi)** tanpa framework, package manager, CDN, maupun library pihak ketiga.

---

## 1. Arsitektur Layanan & Alur Komunikasi

Source code dipisahkan secara tegas menjadi dua folder utama (`fe-noteme/` dan `be-noteme/`) dan dijalankan sebagai **tiga proses terpisah**:

```text
+-----------------------------------+
| Browser — Frontend Statis         |  HTML5, CSS3, Vanilla JS
| fe-noteme/ (127.0.0.1:5500)       |  Fetch API + Cookie + CSRF + X-Request-Id (Seq)
+-----------------+-----------------+
                  |
                  |  REST API over HTTP/JSON
                  v
+-----------------+-----------------+
| Main Server (PHP Native)          |  Auth/Session, CSRF, CORS, Manual Docs (/docs/api)
| be-noteme/main-server (:8000)     |  Synchronous JSON-RPC Client + Retry (Max 3x)
+-----------------+-----------------+
                  |
                  |  Synchronous JSON-RPC 2.0 over HTTP (HMAC-SHA256 + Timestamp)
                  v
+-----------------+-----------------+
| Note Server (PHP Native)          |  JSON-RPC Server, Validasi Ownership user_id
| be-noteme/note-server (:8001)     |  Cache-Aside + Duplicate Filtering & Result Retention
+-----+-----------+-----------+-----+
      |                       |
      v                       v
+-----+---------------+ +-----+--------------------+
| storage/cache &     | | MySQL Database (InnoDB)  |
| storage/rpc-history | | users & notes (utf8mb4)  |
+---------------------+ +--------------------------+
```

- **Frontend (`fe-noteme/`)** hanya berkomunikasi dengan REST API pada **Main Server** dan membubuhkan nomor urut request monotonik (`X-Request-Id: nm-<clientId>-seq-<N>`) pada setiap operasi tulis catatan.
- **Main Server (`be-noteme/main-server/`)** menangani autentikasi tabel `users`, session, CSRF, CORS, halaman dokumentasi manual `GET /docs/api`, dan meneruskan seluruh operasi catatan ke Note Server secara sinkron.
- **Note Server (`be-noteme/note-server/`)** memverifikasi signature internal HMAC-SHA256 dari Main Server, menyaring request tulis duplikat menggunakan riwayat hasil non-volatil (*At-Most-Once RPC*), mengelola *Cache-Aside* file JSON untuk operasi baca, serta mengeksekusi query MySQLi prepared statement pada tabel `notes`.

---

## 2. Tiga Subtopik Sistem Terdistribusi yang Diterapkan

Proyek ini menerapkan **tepat tiga subtopik** Sistem Terdistribusi:

| No. | Ranah Materi | Subtopik Terpilih | Implementasi pada NoteMe |
|---:|---|---|---|
| 1 | **RPC** | **Synchronous RPC (Request-Response)** | Main Server memanggil `POST /rpc` pada Note Server menggunakan JSON-RPC 2.0 melalui HTTP cURL dan menunggu hasil sebelum menyelesaikan respons REST ke browser. |
| 2 | **Caching** | **Cache-Aside Pattern** | Note Server memeriksa file cache JSON di `be-noteme/storage/cache/` terlebih dahulu (`HIT`); saat tidak ada/kedaluwarsa (`MISS`), membaca MySQL lalu menyimpan hasilnya dengan TTL 60 detik, serta melakukan invalidasi khusus milik user terkait saat mutasi. |
| 3 | **Fault Tolerance / RPC Reliability** | **At-Most-Once RPC (*Retry Request + Duplicate Filtering & Retention of Results*)** | Main Server melakukan *retransmit/retry* maksimal 3 percobaan dengan timeout & backoff menggunakan ID request yang sama (`X-Request-Id`), sementara Note Server menyaring request tulis duplikat dan mengembalikan hasil tersimpan dari `be-noteme/storage/rpc-history/` tanpa eksekusi ulang ke MySQL. |

> Detail pendukung seperti JSON marshalling (`json_encode`/`json_decode`), signature HMAC-SHA256, TTL, invalidasi cache, file locking (`LOCK_EX`/`flock`), timeout socket, dan logging merupakan mekanisme teknis pendukung dari ketiga subtopik di atas, bukan subtopik tambahan.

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
├── task4.md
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
│       ├── api.js                   # Wrapper Fetch API (Cookie, CSRF, & monotonic X-Request-Id)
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
    │       ├── helpers.php          # DB users, session, CSRF, X-Request-Id validator, RPC client
    │       └── api_docs.php         # Renderer HTML dokumentasi API manual
    ├── note-server/
    │   ├── config/
    │   │   └── config.example.php   # Contoh konfigurasi Note Server
    │   ├── public/
    │   │   └── index.php            # Endpoint internal POST /rpc
    │   └── src/
    │       ├── helpers.php          # Konfigurasi, MySQLi Note Server, logger, error JSON-RPC
    │       ├── rpc_dispatcher.php   # Verifikasi HMAC-SHA256 + routing idempoten vs At-Most-Once
    │       ├── dedup.php            # Duplicate Filtering & Retention of Results (rpc-history)
    │       ├── note_service.php     # Implementasi 6 method RPC & pembatasan ownership user_id
    │       └── cache.php            # Implementasi Cache-Aside file JSON + invalidasi per user
    ├── database/
    │   └── noteme.sql               # Skema database MySQL (users & notes)
    ├── storage/
    │   ├── cache/                   # File JSON Cache-Aside (di luar document root)
    │   ├── rpc-history/             # File JSON Retention of Results At-Most-Once (di luar document root)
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
1. **Buat Database:** Impor `be-noteme/database/noteme.sql`:
   - **PowerShell (Windows):**
     ```powershell
     mysql -h 127.0.0.1 -u root -e "source be-noteme/database/noteme.sql"
     ```
   - **CMD / Bash:**
     ```sh
     mysql -u root < be-noteme/database/noteme.sql
     ```
2. **Siapkan Konfigurasi Backend:**
   - Salin `be-noteme/main-server/config/config.example.php` menjadi `be-noteme/main-server/config/config.local.php`.
   - Salin `be-noteme/note-server/config/config.example.php` menjadi `be-noteme/note-server/config/config.local.php`.
   - Isi kredensial MySQL dan pastikan nilai `rpc_secret` berupa **string rahasia acak yang sama** pada kedua file tersebut.
3. **Jalankan Tiga Proses Server** pada tiga terminal terpisah dari root `NoteMe/`:

   **Terminal 1 — Frontend Statis:**
   ```powershell
   php -S 127.0.0.1:5500 -t fe-noteme
   ```

   **Terminal 2 — Main Server:**
   ```powershell
   php -S 127.0.0.1:8000 -t be-noteme/main-server/public be-noteme/main-server/public/index.php
   ```

   **Terminal 3 — Note Server:**
   ```powershell
   php -S 127.0.0.1:8001 -t be-noteme/note-server/public be-noteme/note-server/public/index.php
   ```

4. **Akses Aplikasi:**
   - Aplikasi Web NoteMe: `http://127.0.0.1:5500`
   - Dokumentasi API Manual Backend: `http://127.0.0.1:8000/docs/api`
   - Endpoint Internal Note Server: `http://127.0.0.1:8001/rpc` *(hanya diakses oleh Main Server)*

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
| `GET` | `/api/notes` | Session | Daftar catatan (`?q=&category=`, Cache-Aside) | `200`, `401`, `422`, `503` |
| `GET` | `/api/notes/{id}` | Session | Detail satu catatan milik pengguna (Cache-Aside) | `200`, `401`, `404`, `503` |
| `POST` | `/api/notes` | Session + CSRF | Membuat catatan baru (At-Most-Once `X-Request-Id`) | `201`, `200`, `401`, `403`, `409`, `422`, `503` |
| `PUT` | `/api/notes/{id}` | Session + CSRF | Memperbarui catatan milik pengguna (At-Most-Once) | `200`, `401`, `403`, `404`, `409`, `422`, `503` |
| `DELETE` | `/api/notes/{id}` | Session + CSRF | Menghapus catatan milik pengguna (At-Most-Once) | `200`, `401`, `403`, `404`, `409`, `503` |
| `POST` | `/api/notes/{id}/pin` | Session + CSRF | Menyematkan / melepas pin catatan (At-Most-Once) | `200`, `401`, `403`, `404`, `409`, `503` |
| `GET` | `/docs/api` | Tidak | Halaman HTML dokumentasi API manual | `200` |

### Method Internal JSON-RPC 2.0 (Note Server `:8001/rpc`)

- **Idempoten (Cache-Aside):** `notes.list` (`user_id`, `q`, `category`), `notes.get` (`user_id`, `id`)
- **Non-Idempoten (At-Most-Once Duplicate Filtering & Result Retention):** `notes.create`, `notes.update`, `notes.delete`, `notes.togglePin`

Detail lengkap dapat dibaca di [`be-noteme/docs/API.md`](be-noteme/docs/API.md) dan [`be-noteme/docs/DEMO-TESTING.md`](be-noteme/docs/DEMO-TESTING.md).
