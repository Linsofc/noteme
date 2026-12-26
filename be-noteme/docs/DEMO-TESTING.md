# Skenario Demo dan Pengujian NoteMe

Dokumen ini memandu langkah demonstrasi berurutan untuk membuktikan **tepat tiga subtopik Sistem Terdistribusi** yang dipilih pada NoteMe:
1. **Synchronous RPC (Request-Response)**
2. **Cache-Aside Pattern**
3. **At-Most-Once RPC Fault Tolerance (*Retry Mechanism + Duplicate Filtering & Retention of Results*)**

---

## 1. Persiapan Lingkungan Lokal

1. Pastikan **PHP 8.1+** (dengan ekstensi `mysqli`, `curl`, `json`, `mbstring`) dan **MySQL** aktif.
2. Impor skema database `be-noteme/database/noteme.sql` ke MySQL (melalui phpMyAdmin, PowerShell `mysql -h 127.0.0.1 -u root -e "source be-noteme/database/noteme.sql"`, atau CMD/Bash `mysql -u root < be-noteme/database/noteme.sql`).
3. Pastikan file konfigurasi lokal tersedia:
   - `be-noteme/main-server/config/config.local.php` (disalin dari `config.example.php`)
   - `be-noteme/note-server/config/config.local.php` (disalin dari `config.example.php`)
   - Nilai `rpc_secret` pada kedua file harus berupa string acak yang **sama persis**. Kedua file `config.local.php` otomatis diabaikan oleh Git.
4. Jalankan **3 terminal terpisah** dari root proyek `NoteMe/`:
   - **Terminal 1 — Frontend Statis (`:5500`):**
     ```powershell
     php -S 127.0.0.1:5500 -t fe-noteme
     ```
   - **Terminal 2 — Main Server (`:8000`):**
     ```powershell
     php -S 127.0.0.1:8000 -t be-noteme/main-server/public be-noteme/main-server/public/index.php
     ```
   - **Terminal 3 — Note Server (`:8001`):**
     ```powershell
     php -S 127.0.0.1:8001 -t be-noteme/note-server/public be-noteme/note-server/public/index.php
     ```
5. Buka aplikasi di browser pada `http://127.0.0.1:5500` dan halaman dokumentasi API manual pada `http://127.0.0.1:8000/docs/api`.

---

## 2. Demo Subtopik 1 — Synchronous RPC (JSON-RPC 2.0 over HTTP)

1. Daftar akun baru di `register.html`, lalu masuk melalui `login.html`.
2. Buka **Network Tab** pada Browser DevTools (F12), lalu buat satu catatan baru dan klik **"Baca detail"** pada kartu catatan tersebut.
3. Tunjukkan bahwa:
   - Browser **hanya** mengirim request REST API (`POST /api/notes`, `GET /api/notes`, `GET /api/notes/{id}`) ke **Main Server (`127.0.0.1:8000`)**.
   - Main Server meneruskan operasi catatan secara sinkron melalui HTTP `POST /rpc` ke **Note Server (`127.0.0.1:8001`)** dan menunggu respons Note Server sebelum mengembalikan JSON REST ke browser.
4. Periksa `be-noteme/storage/logs/note.log`:
   - Tercatat baris eksekusi RPC seperti `rpc method=notes.create id=... status=ok` dan `rpc method=notes.get id=... status=ok`.
5. Uji keamanan internal RPC (tanpa signature HMAC valid):
   ```powershell
   curl.exe -i -X POST http://127.0.0.1:8001/rpc -H "Content-Type: application/json" -d "{\"jsonrpc\":\"2.0\",\"method\":\"notes.list\",\"params\":{\"user_id\":1},\"id\":\"1\"}"
   ```
   Note Server langsung menolak request dengan HTTP `401` dan JSON-RPC error `-32001` (`Unauthorized`).

---

## 3. Demo Subtopik 2 — Cache-Aside Pattern (File JSON Lokal)

1. Saat daftar catatan atau detail catatan dibaca pertama kali (ketika cache kosong), periksa tab **Network → Response** atau `be-noteme/storage/logs/note.log`:
   - Payload menunjukkan `"cache": "MISS"` dan log mencatat `cache MISS key=<hash> reason=not_found`.
   - Note Server mengambil data dari MySQL lalu menulis file JSON cache di `be-noteme/storage/cache/`.
2. Muat ulang halaman Dashboard/Catatan atau klik kembali **"Baca detail"** sebelum TTL 60 detik berakhir:
   - Payload berubah menjadi `"cache": "HIT"` dan log Note Server menunjukkan `cache HIT key=<hash>`.
3. Edit, sematkan (*pin*), atau hapus salah satu catatan:
   - Muncul log `cache INVALIDATE user_id=<id> removed=<n>` di `be-noteme/storage/logs/note.log` (hanya menghapus cache milik user tersebut).
   - Pembacaan berikutnya kembali mencatat `cache MISS` dan mengambil data terbaru dari MySQL.

---

## 4. Demo Subtopik 3 — At-Most-Once RPC Fault Tolerance (*Retry + Duplicate Filtering & Retention of Results*)

Sesuai tabel **RPC Call Semantics (PPT 03 Slide 51–53)**, jaminan **At-Most-Once** dibentuk oleh kombinasi:
1. **Retransmit Request / Retry Mechanism (Client Side — Main Server):** Timeout 2 detik + maksimal 3 percobaan dengan linear backoff menggunakan `id` request yang sama.
2. **Duplicate Filtering & Retention of Results (Server Side — Note Server):** Menyaring request non-idempoten duplikat berdasarkan `X-Request-Id` / `id` JSON-RPC dan mengembalikan hasil tersimpan dari `be-noteme/storage/rpc-history/`.

### Bagian A — Memperagakan Duplicate Filtering & Retention of Results di Browser:
1. Buka **F12 → tab Network**, lalu buat satu catatan baru melalui tombol **"+ Catatan baru"** (misal judul: `"Uji At-Most-Once"`).
2. Klik request **`POST /api/notes`** di tab Network:
   - Pada tab **Headers**, tunjukkan header `X-Request-Id: nm-...-seq-1`.
   - Pada tab **Response**, tunjukkan status `201 Created` dengan `"duplicate_filtered": false` dan `"id": <ID_CATATAN>`.
   - Tunjukkan file riwayat hasil non-volatil di `be-noteme/storage/rpc-history/*.json` dan log `dedup RETAIN` pada `be-noteme/storage/logs/note.log`.
3. Klik kanan pada request `POST /api/notes` tadi di tab Network Chrome → pilih **Copy → Copy as fetch**, lalu *paste* dan tekan Enter di tab **Console** DevTools (mengirim ulang request dengan `X-Request-Id` identik).
4. Response kedua mengembalikan **`"duplicate_filtered": true`** dengan `id` catatan yang sama persis tanpa `INSERT` ulang ke MySQL (catatan tetap hanya 1), serta mencatat `dedup DUPLICATE_FILTERED ... semantic=at-most-once` di `note.log`.

### Bagian B — Memperagakan Retry Mechanism & Kegagalan Terkontrol Saat Note Server Mati:
1. **Matikan proses Note Server** pada Terminal 3 (`Ctrl + C`).
2. Muat ulang halaman catatan di browser (`GET /api/notes`):
   - Tampak animasi *loading skeleton* selama Main Server melakukan **maksimal 3 percobaan retry** (`attempt=1`, `attempt=2`, `attempt=3`) dengan jeda backoff yang tercatat pada `be-noteme/storage/logs/main.log`.
   - Setelah 3 percobaan gagal, Main Server tidak crash dan mengembalikan HTTP `503` terkontrol (`NOTE_SERVICE_UNAVAILABLE`) beserta tombol **Coba lagi** di UI.
3. **Nyalakan kembali Note Server** pada Terminal 3 lalu klik **Coba lagi**: aplikasi langsung pulih normal (`200 OK`).

---

## 5. Uji Isolasi Data Antar-Pengguna (Ownership)

1. Buat Akun A dan simpan catatan (misal mendapat `id = 1`).
2. Buka jendela *Incognito*, daftar/login menggunakan Akun B.
3. Coba akses, ubah, pin, atau hapus catatan `id = 1` milik Akun A dari sesi Akun B (`GET /api/notes/1`, `PUT /api/notes/1`, `DELETE /api/notes/1`), atau coba kirim ulang `X-Request-Id` milik Akun A dari sesi Akun B.
4. Pastikan akses lintas akun ditolak `404 Not Found` dan ruang deduplikasi `rpc-history` terisolasi penuh berdasarkan `user_id`.
