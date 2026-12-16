# Dokumentasi Pengerjaan NoteMe — `task2.md`

Dokumen ini merangkum seluruh bagian aplikasi **NoteMe** (*Aplikasi Pengelolaan Catatan Berbasis Web dengan Penerapan RPC, Caching, dan Fault Tolerance*) yang sudah selesai dibangun, detail perbaikan bug kritis backend (**Poin 1**), hasil verifikasi pengujian, serta catatan serah-terima (*handoff*) untuk pengerjaan lanjutan di sisi frontend.

---

## 1. Gambaran Umum Bagian yang Sudah Berjalan

Aplikasi NoteMe telah dibangun secara **100% Native** (HTML5, CSS3, JavaScript Vanilla, PHP Native, dan MySQLi tanpa framework/library pihak ketiga) dengan pemisahan dua folder utama sesuai `AGENTS.md`:

1. **Database (`be-noteme/database/noteme.sql`)**
   - Skema MySQL InnoDB (`utf8mb4`) untuk tabel `users` dan `notes` lengkap dengan *foreign key* `ON DELETE CASCADE`, constraint `UNIQUE` pada `email`, serta index pencarian/pengurutan `(user_id, updated_at)` dan `(user_id, category)`.
2. **Main Server (`be-noteme/main-server/` — Port `8000`)**
   - Menyediakan REST API publik:
     - `POST /api/register`, `POST /api/login`, `POST /api/logout`
     - `GET /api/me`, `PUT /api/me`
     - `GET /api/notes`, `GET /api/notes/{id}`, `POST /api/notes`, `PUT /api/notes/{id}`, `DELETE /api/notes/{id}`, `POST /api/notes/{id}/pin`
   - Mengelola autentikasi PHP Session (`HttpOnly`, `SameSite=Lax`, `session_regenerate_id`), validasi CSRF (`X-CSRF-Token`), CORS origin spesifik (`credentials: "include"`), halaman dokumentasi manual `GET /docs/api`, serta bertindak sebagai **JSON-RPC Client**.
   - Tidak mengakses tabel `notes` secara langsung; seluruh operasi catatan diteruskan ke Note Server.
3. **Note Server (`be-noteme/note-server/` — Port `8001`)**
   - Menyediakan endpoint internal `POST /rpc` menggunakan **JSON-RPC 2.0** yang diamankan dengan verifikasi signature **HMAC-SHA256 + timestamp** (`hash_hmac` & `hash_equals`).
   - Menangani 6 method RPC: `notes.list`, `notes.get`, `notes.create`, `notes.update`, `notes.delete`, dan `notes.togglePin` dengan pembatasan ketat berdasarkan `user_id`.
4. **Tepat 3 Subtopik Sistem Terdistribusi**
   - **Synchronous RPC (Request-Response):** Komunikasi HTTP JSON-RPC 2.0 sinkron antarproses dari Main Server ke Note Server.
   - **Cache-Aside Pattern:** Penyimpanan cache file JSON lokal di `be-noteme/storage/cache/` dengan TTL 60 detik, pencatatan `HIT`/`MISS`, serta invalidasi per pengguna saat mutasi data.
   - **Retry Mechanism:** Pengulangan otomatis maksimal 3 percobaan dengan *timeout* dan *backoff* pada Main Server khusus untuk kegagalan transportasi sementara / HTTP `502`/`503`/`504`, tanpa mengulang operasi tulis yang hasilnya tidak pasti dan tanpa fallback cache saat Note Server mati (mengembalikan HTTP `503` terkontrol).
5. **Frontend Dasar (`fe-noteme/` — Port `5500`)**
   - Enam halaman utama (`index.html`, `login.html`, `register.html`, `dashboard.html`, `notes.html`, `profile.html`) dengan tema *Hand-Drawn Sketch-Note* sudah terhubung ke REST API Main Server melalui Fetch API.

---

## 2. Detail Perbaikan Bug Kritis Backend & Integrasi (Poin 1)

Seluruh perbaikan pada tahap ini difokuskan di folder **`be-noteme/`** (commit `2e0dc1c`) tanpa mengubah file di `fe-noteme/` agar tidak menimbulkan konflik Git dengan pengerjaan frontend oleh rekan tim.

### A. Perbaikan Reset Status Pin Saat Edit Catatan
- **File:** `be-noteme/note-server/src/note_service.php`
- **Masalah Sebelumnya:** Pada method RPC `notes.update`, kode selalu mengeksekusi `$pin = !empty($p['is_pinned']) ? 1 : 0;`. Ketika pengguna mengedit judul/isi/kategori catatan melalui modal frontend (`PUT /api/notes/{id}`), frontend tidak mengirim field `is_pinned`, sehingga catatan yang sebelumnya tersemat (*pinned*) otomatis ter-reset menjadi tidak tersemat (`0`).
- **Perbaikan:**
  - Mengecek keberadaan parameter `is_pinned` menggunakan `array_key_exists('is_pinned', $p) && $p['is_pinned'] !== null`.
  - Jika `is_pinned` tidak dikirim, query `UPDATE` hanya memperbarui `title`, `content`, dan `category` sehingga nilai `is_pinned` di MySQL **tetap dipertahankan**.
  - Jika `is_pinned` dikirim secara eksplisit, nilainya divalidasi (boolean atau `0`/`1`) lalu ikut diperbarui sesuai kontrak API.
  - Menyeragamkan validasi `id >= 1` (`FILTER_VALIDATE_INT`) pada `notes.get`, `notes.update`, `notes.delete`, dan `notes.togglePin` agar ID tidak valid langsung ditolak dengan kode JSON-RPC `-32602` (`InvalidArgumentException`).

### B. Perbaikan Isolasi Invalidasi Cache Multi-User
- **File:** `be-noteme/note-server/src/cache.php`
- **Masalah Sebelumnya:** `cache_set()` membungkus data ke dalam struktur `['expires' => ..., 'value' => $value]`, sedangkan `cache_invalidate_user($uid)` memeriksa `($d['user_id'] ?? null) === $uid || !isset($d['user_id'])`. Karena `user_id` berada di dalam `$d['value']['user_id']` (bukan di root JSON), kondisi `!isset($d['user_id'])` selalu bernilai `true` dan menghapus **seluruh file cache milik semua user** setiap kali satu user mengubah catatan.
- **Perbaikan:**
  - Menyimpan field `'user_id'` secara eksplisit di level root metadata file cache JSON pada `cache_set()`.
  - Memperbarui `cache_invalidate_user($uid)` agar membaca `$owner = $d['user_id'] ?? ($d['value']['user_id'] ?? null)` dan **hanya menghapus file cache milik `$uid` tersebut** (serta membersihkan file cache yang korup jika bukan array JSON valid).

### C. Penambahan Logging Bukti Demo (`Cache MISS`, `INVALIDATE`, dan `RPC`)
- **File:** `be-noteme/note-server/src/cache.php` & `be-noteme/note-server/src/rpc_dispatcher.php`
- **Masalah Sebelumnya:** `note.log` hanya mencatat `cache HIT`, tetapi belum mencatat `cache MISS`, `cache INVALIDATE`, maupun eksekusi method RPC yang berhasil—padahal `be-noteme/docs/DEMO-TESTING.md` menjadikannya bukti utama saat demonstrasi.
- **Perbaikan:**
  - Menambahkan log `cache MISS key=<hash12> reason=not_found` dan `reason=expired` pada `cache_get()`.
  - Menambahkan log `cache INVALIDATE user_id=<id> removed=<jumlah>` pada `cache_invalidate_user()`.
  - Menambahkan log `rpc method=<method> id=<request_id> status=ok` pada `rpc_dispatcher.php`.
  - Seluruh log dipastikan aman: tidak menyimpan isi catatan, password, session ID, maupun secret HMAC.

### D. Proteksi Parameter Path `id` pada Router Main Server & Direktori Cache
- **File:** `be-noteme/main-server/public/index.php` & `be-noteme/storage/cache/.gitkeep`
- **Masalah Sebelumnya:** Pada `PUT /api/notes/{id}`, penggabungan array menggunakan `$base + $b + ['id' => $id]`. Di PHP, operator `+` bersifat *left-associative* sehingga jika body JSON `$b` menyertakan key `"id"`, nilai `$id` dari URL path akan tertimpa oleh `"id"` dari body JSON.
- **Perbaikan:**
  - Mengubah urutan penggabungan menjadi `['user_id' => $u['id'], 'id' => $id] + $b` agar `user_id` dari session dan `id` dari URL selalu menjadi prioritas utama.
  - Menambahkan `be-noteme/storage/cache/.gitkeep` agar struktur folder cache sesuai `.gitignore` dan panduan proyek.

---

## 3. Pengujian yang Telah Dijalankan

| Pengujian | Cakupan | Hasil |
|---|---|---|
| **Syntax Check (`php -l`)** | Seluruh 10 file PHP di `be-noteme/main-server/` dan `be-noteme/note-server/` (PHP 8.3.30) | **Lolos** (0 syntax error) |
| **Unit Test Cache-Aside** | `cache_get` (MISS awal), `cache_set`, `cache_get` (HIT), dan format log di `note.log` | **Lolos** (`cache MISS` & `cache HIT` tercatat akurat) |
| **Uji Isolasi Multi-User Cache** | Simpan cache User 1 & User 2 → panggil `cache_invalidate_user(1)` | **Lolos** (2 file cache User 1 terhapus, cache User 2 tetap `HIT`) |
| **Uji `notes.update` & Pin** | Update tanpa `is_pinned` pada catatan tersemat vs update dengan `is_pinned: false` eksplisit | **Lolos** (status pin tidak hilang saat edit biasa, berubah saat dikirim eksplisit) |
| **Uji Validasi ID RPC** | Pemanggilan `notes.get` dengan `id = 0` | **Lolos** (melempar `InvalidArgumentException` / JSON-RPC `-32602`) |

---

## 4. Catatan Serah-Terima (Sisa Pekerjaan Lanjutan)

Bagian berikut sengaja belum diubah agar pembagian tugas tim tetap rapi:

1. **Bagian Frontend (`fe-noteme/`) — Untuk Rekan Tim (Poin 2):**
   - Menambahkan tampilan/modal **Detail Catatan** yang memanggil `GET /api/notes/{id}` (karena saat ini kartu catatan baru memotong isi hingga 160 karakter tanpa aksi baca penuh).
   - Melengkapi **Dashboard** (`fe-noteme/dashboard.html`) dengan ringkasan kategori dan pembatasan tampilan *recent notes* sesuai `TASK.md`.
   - Menyelaraskan atribut `maxlength` input (`register.html` nama maks `80`, `dashboard.html` judul maks `160`) dan menambahkan link `Dokumentasi API` pada sidebar `profile.html`.
   - Menyempurnakan kepatuhan visual `DESIGN.md`: *skeleton shimmer* saat memuat catatan, mengganti karakter simbol teks (`✳`, `✎`) dengan *inline SVG icon*, serta menggunakan `min-height: 100dvh`.
2. **Pelengkapan Dokumentasi `/docs/api` & Persiapan Demo Lokal:**
   - Melengkapi link navigasi sidebar (`PUT /api/me`, `POST /api/notes/{id}/pin`), pencantuman `notes.togglePin`, serta pemisahan contoh JSON response sukses & error per endpoint pada `be-noteme/main-server/src/api_docs.php`.
   - Menyalin `config.example.php` menjadi `config.local.php` di Main Server dan Note Server dengan `rpc_secret` acak yang identik serta mengimpor `be-noteme/database/noteme.sql` saat menjalankan demo penuh.
