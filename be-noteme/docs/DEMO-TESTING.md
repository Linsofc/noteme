# Skenario Demo dan Pengujian NoteMe

Dokumen ini memandu langkah demonstrasi berurutan untuk membuktikan **tepat tiga subtopik Sistem Terdistribusi** yang dipilih pada NoteMe:
1. **Synchronous RPC (Request-Response)**
2. **Cache-Aside Pattern**
3. **Retry Mechanism**

---

## 1. Persiapan Lingkungan Lokal

1. Pastikan **PHP 8.1+** (dengan ekstensi `mysqli`, `curl`, `json`, `mbstring`) dan **MySQL** aktif.
2. Impor skema database `be-noteme/database/noteme.sql` ke MySQL (melalui phpMyAdmin atau CLI `mysql -u root < be-noteme/database/noteme.sql`).
3. Pastikan file konfigurasi lokal tersedia:
   - `be-noteme/main-server/config/config.local.php` (disalin dari `config.example.php`)
   - `be-noteme/note-server/config/config.local.php` (disalin dari `config.example.php`)
   - Nilai `rpc_secret` pada kedua file harus berupa string acak yang **sama persis**. Kedua file `config.local.php` otomatis diabaikan oleh Git.
4. Jalankan **3 terminal terpisah** dari root proyek `NoteMe/`:
   - **Terminal 1 — Frontend Statis (`:5500`):**
     ```sh
     php -S 127.0.0.1:5500 -t fe-noteme
     ```
   - **Terminal 2 — Main Server (`:8000`):**
     ```sh
     php -S 127.0.0.1:8000 -t be-noteme/main-server/public be-noteme/main-server/public/index.php
     ```
   - **Terminal 3 — Note Server (`:8001`):**
     ```sh
     php -S 127.0.0.1:8001 -t be-noteme/note-server/public be-noteme/note-server/public/index.php
     ```
5. Buka aplikasi di browser pada `http://127.0.0.1:5500` dan halaman dokumentasi API manual pada `http://127.0.0.1:8000/docs/api`.

---

## 2. Demo Subtopik 1 — Synchronous RPC (JSON-RPC 2.0 over HTTP)

1. Daftar akun baru di `register.html`, lalu masuk melalui `login.html`.
2. Buka **Network Tab** pada Browser DevTools, lalu buat satu catatan baru dan klik **"Baca detail"** pada kartu catatan tersebut.
3. Tunjukkan bahwa:
   - Browser **hanya** mengirim request REST API (`POST /api/notes`, `GET /api/notes`, `GET /api/notes/{id}`) ke **Main Server (`127.0.0.1:8000`)**.
   - Main Server meneruskan operasi catatan secara sinkron melalui HTTP `POST /rpc` ke **Note Server (`127.0.0.1:8001`)** dan menunggu respons Note Server sebelum mengembalikan JSON REST ke browser.
4. Periksa `be-noteme/storage/logs/note.log`:
   - Tercatat baris eksekusi RPC seperti `rpc method=notes.create id=... status=ok`, `rpc method=notes.list id=... status=ok`, dan `rpc method=notes.get id=... status=ok`.
5. Uji keamanan internal RPC (tanpa signature HMAC valid):
   ```sh
   curl -i -X POST http://127.0.0.1:8001/rpc -H "Content-Type: application/json" -d "{\"jsonrpc\":\"2.0\",\"method\":\"notes.list\",\"params\":{\"user_id\":1},\"id\":\"1\"}"
   ```
   Note Server langsung menolak request dengan HTTP `401` dan JSON-RPC error `-32001` (`Unauthorized`).

---

## 3. Demo Subtopik 2 — Cache-Aside Pattern (File JSON Lokal)

1. Saat daftar catatan atau detail catatan dibaca pertama kali (ketika cache kosong), periksa `be-noteme/storage/logs/note.log`:
   - Muncul log `cache MISS key=<hash> reason=not_found`.
   - Note Server mengambil data dari MySQL lalu menulis file JSON cache di `be-noteme/storage/cache/` (di luar `public/` sehingga tidak dapat diakses lewat browser).
2. Muat ulang halaman Dashboard/Catatan atau klik kembali **"Baca detail"** sebelum TTL 60 detik berakhir:
   - Muncul log `cache HIT key=<hash>` di `be-noteme/storage/logs/note.log` (dan field `"cache": "HIT"` pada payload data API).
3. Edit, sematkan (*pin*), atau hapus salah satu catatan:
   - Muncul log `cache INVALIDATE user_id=<id> removed=<n>` di `be-noteme/storage/logs/note.log` (hanya menghapus cache milik user tersebut, cache user lain tetap aman).
   - Pembacaan berikutnya kembali mencatat `cache MISS` dan mengambil data terbaru dari MySQL.
4. Diamkan lebih dari 60 detik (TTL habis) lalu muat ulang:
   - Muncul log `cache MISS key=<hash> reason=expired` dan cache diperbarui kembali dari MySQL.

---

## 4. Demo Subtopik 3 — Retry Mechanism (Fault Tolerance)

1. Pastikan Main Server dan Note Server sama-sama aktif, lalu muat halaman catatan untuk membuktikan kondisi normal berhasil (`200 OK`).
2. **Matikan proses Note Server** pada Terminal 3 (`Ctrl + C`).
3. Muat ulang daftar catatan dari frontend (`GET /api/notes`):
   - Main Server menerapkan timeout koneksi/respons dan melakukan **percobaan ulang hingga maksimal 3 percobaan total** (`attempt=1`, `attempt=2`, `attempt=3`) dengan jeda *backoff*.
   - Periksa `be-noteme/storage/logs/main.log` untuk melihat tiga baris log kegagalan berturut-turut:
     `rpc method=notes.list attempt=1 failure=transport_7` (hingga `attempt=3`).
   - Setelah batas percobaan habis, Main Server **tidak crash** dan **tidak mengambil cache lama sebagai fallback**, melainkan mengembalikan respons terkontrol HTTP `503` (`NOTE_SERVICE_UNAVAILABLE`), sementara frontend menampilkan state error yang rapi beserta tombol **Coba lagi**.
4. Coba simpan catatan baru ketika Note Server mati:
   - Operasi tulis gagal secara jujur (`503`) tanpa dilaporkan berhasil dan tidak di-retry berulang kali secara membabi buta (`attempt=1` saja).
5. **Jalankan kembali Note Server** pada Terminal 3, lalu tekan tombol **Coba lagi** di frontend:
   - Aplikasi langsung pulih normal tanpa perlu me-restart Main Server.

---

## 5. Uji Isolasi Data Antar-Pengguna (Ownership)

1. Buat Akun A dan simpan catatan (misal mendapat `id = 1`).
2. Logout lalu daftar/login menggunakan Akun B.
3. Coba akses, ubah, pin, atau hapus catatan `id = 1` milik Akun A melalui REST API Akun B (`GET /api/notes/1`, `PUT /api/notes/1`, `DELETE /api/notes/1`).
4. Pastikan seluruh percobaan ditolak dengan HTTP `404 Not Found` karena setiap query Note Server membatasi `WHERE id = ? AND user_id = ?` berdasarkan `user_id` terverifikasi dari session Main Server.
