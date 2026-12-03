# NoteMe

Aplikasi pengelolaan catatan berbasis web untuk tugas **Aplikasi Pengelolaan Catatan Berbasis Web dengan Penerapan RPC, Caching, dan Fault Tolerance**. Frontend memakai HTML/CSS/JavaScript Vanilla; backend memakai PHP Native dan MySQLi. Tidak ada framework atau library pihak ketiga.

## Arsitektur

```text
Browser (fe-noteme, :5500) -- REST/JSON + session --> Main Server (:8000)
Main Server -- synchronous JSON-RPC 2.0 over HTTP --> Note Server (:8001) --> MySQL
                                                          └── JSON file Cache-Aside
```

Main Server menjalankan autentikasi/session dan REST API. Semua CRUD catatan diteruskan melalui RPC; Note Server memverifikasi signature internal dan menerapkan pembatasan user. Pilihan sistem terdistribusi tepat tiga: **Synchronous RPC**, **Cache-Aside**, dan **Retry Mechanism**. Retry dibatasi tiga percobaan untuk pembacaan; operasi tulis tidak diulang ketika hasil request tidak pasti.

## Struktur utama

- `fe-noteme/`: HTML, CSS, JavaScript statis.
- `be-noteme/main-server/`: REST API, autentikasi, RPC client, halaman `/docs/api`.
- `be-noteme/note-server/`: JSON-RPC, operasi catatan, cache file JSON.
- `be-noteme/database/noteme.sql`: skema users/notes.
- `be-noteme/storage/`: cache dan log di luar document root.

## Menjalankan lokal

Persyaratan: PHP 8.1+ dengan `mysqli`, `curl`, `json`, `mbstring`; MySQL. Import `be-noteme/database/noteme.sql`. Salin masing-masing `config.example.php` menjadi `config.local.php`; atur database dan masukkan nilai `rpc_secret` acak yang sama pada kedua server. Config lokal di-ignore Git. Pastikan origin frontend `http://127.0.0.1:5500` dan alamat Note Server `http://127.0.0.1:8001`.

Jalankan dari root pada tiga terminal:

```sh
php -S 127.0.0.1:5500 -t fe-noteme
php -S 127.0.0.1:8000 -t be-noteme/main-server/public be-noteme/main-server/public/index.php
php -S 127.0.0.1:8001 -t be-noteme/note-server/public be-noteme/note-server/public/index.php
```

Buka `http://127.0.0.1:5500`. Konfigurasi URL API publik ada di `fe-noteme/js/config.js`. API reference manual: `http://127.0.0.1:8000/docs/api`.

## REST API

| Method | Path | Auth | Ringkasan |
|---|---|---|---|
| POST | `/api/register` | Tidak | `name` (2–80), `email`, `password` (minimal 8). 201/409/422. |
| POST | `/api/login` | Tidak | `email`, `password`; response memberi `csrf_token`. 200/401. |
| POST | `/api/logout` | Session + CSRF | Mengakhiri session. 200/401/403. |
| GET | `/api/me` | Session | `user`, `csrf_token`. 200/401. |
| PUT | `/api/me` | Session + CSRF | Ubah nama; opsional `current_password`, `new_password` min. 8. 200/401/403/422. |
| GET | `/api/notes` | Session | Query opsional `q`, `category`. 200/401/503. |
| GET | `/api/notes/{id}` | Session | Detail catatan milik user. 200/401/404. |
| POST | `/api/notes` | Session + CSRF | `title`, `content`, `category`. 201/401/403/422/503. |
| PUT | `/api/notes/{id}` | Session + CSRF | Memperbarui isi/kategori/status pin. 200/401/403/404/422. |
| DELETE | `/api/notes/{id}` | Session + CSRF | Menghapus catatan milik user. 200/401/403/404. |
| POST | `/api/notes/{id}/pin` | Session + CSRF | Toggle status pin. 200/401/403/404. |

Response memakai envelope `{success,message,data}` atau `{success,error:{code,message}}`. Mutasi meminta `X-CSRF-Token`; frontend otomatis menyertakan cookie session. Detail, contoh JSON/cURL, status, dan RPC tersedia di `be-noteme/docs/API.md` serta halaman `/docs/api`.

## JSON-RPC internal

Method Note Server yang tersedia: `notes.list`, `notes.get`, `notes.create`, `notes.update`, `notes.delete`, `notes.togglePin`. Main Server menandatangani body dengan HMAC-SHA256 dan timestamp; Note Server hanya mengizinkan signature yang valid. Browser tidak mengakses port Note Server. Contoh request: `{"jsonrpc":"2.0","method":"notes.list","params":{"user_id":12,"q":"","category":""},"id":"demo-1"}`.

## Demo dan pemeriksaan

Lihat [`be-noteme/docs/DEMO-TESTING.md`](be-noteme/docs/DEMO-TESTING.md) untuk urutan demo ketiga subtopik, uji ownership dua akun, dan bukti Cache HIT/MISS serta retry. Pemeriksaan sesi pengerjaan: `php -l` pada seluruh 12 file PHP dan `node --check` pada empat file JavaScript lolos; route `/docs/api` mengembalikan HTTP 200; smoke test memakai MySQL lokal mencakup register/login, CRUD, pin, profil/ganti password, ownership dua akun, Cache MISS/HIT, serta Retry sampai 503 lalu pulih. Pemeriksaan visual manual pada browser dan ukuran mobile belum dilakukan.
