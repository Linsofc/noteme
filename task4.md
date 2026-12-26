# Dokumentasi Pembaruan Subtopik 3 — `task4.md`

Dokumen ini mencatat penyempurnaan **Subtopik ke-3 Sistem Terdistribusi (Ranah Fault Tolerance / RPC Reliability)** pada proyek **NoteMe** agar sesuai penuh dengan materi perkuliahan **`IF2228` PPT 03: Remote Procedure Calls (Slide 44–45 & 51–53)**:

Sesuai tabel **RPC Call Semantics (PPT 03 Slide 51–52)**, gabungan ketiga komponen tersebut membentuk satu kesatuan mekanisme **At-Most-Once RPC Fault Tolerance**:
- *Retransmit Request Message (Client-Side Retry)* = **Yes**
- *Duplicate Filtering (Server-Side)* = **Yes**
- *Retransmit Reply / Retention of Results (Server-Side Non-Volatile History)* = **Yes**
- **Hasil Call Semantics = `At-Most-Once`**!

Dengan demikian, baik skenario demo **Retry Mechanism** (mematikan Note Server untuk melihat 3x percobaan retry di `main.log` + animasi skeleton + error 503 terkontrol) **maupun** skenario demo **Duplicate Filtering & Retention of Results** (mengirim ulang request tulis dengan `X-Request-Id` yang sama tanpa menyebabkan data ganda di MySQL) **keduanya berfungsi penuh pada aplikasi**.

---

## Ringkasan File yang Berperan

1. **Main Server — Retry Request Service + Penerusan `X-Request-Id`**
   - `be-noteme/main-server/config/config.example.php` & `config.local.php`: `retry_attempts = 3`, `rpc_timeout_seconds = 2`, `retry_delay_ms = 150`.
   - `be-noteme/main-server/src/helpers.php`: fungsi `rpc_call()` mempertahankan `$id` (`X-Request-Id` dari klien atau ID server) yang **sama** di sepanjang maksimal 3 percobaan retry, sehingga jika percobaan pertama sebenarnya sudah masuk ke Note Server tetapi balasannya terputus, percobaan ulang ke-2/ke-3 otomatis disaring oleh Note Server tanpa menduplikasi data tulis!
   - `be-noteme/main-server/public/index.php`: mengizinkan header CORS `X-Request-Id` dan meneruskannya ke `rpc_call()`.
2. **Note Server — Duplicate Filtering & Retention of Results**
   - `be-noteme/note-server/src/dedup.php` & `be-noteme/storage/rpc-history/`: memeriksa operasi non-idempoten (`notes.create`, `notes.update`, `notes.delete`, `notes.togglePin`), menyimpan hasil eksekusi pertama secara atomik (`.tmp` + `LOCK_EX` + `rename` + `flock`) dengan TTL 300 detik terisolasi per `user_id`, menyaring request duplikat (`"duplicate_filtered": true`), serta menolak konflik parameter berbeda pada ID yang sama (`409 REQUEST_ID_CONFLICT`).
   - `be-noteme/note-server/src/rpc_dispatcher.php`: mengintegrasikan `dedup_execute_at_most_once()` dan mencatat `dedup RETAIN` / `dedup DUPLICATE_FILTERED` ke `be-noteme/storage/logs/note.log`.
3. **Front-End — Monotonic Sequence Number (`X-Request-Id`)**
   - `fe-noteme/js/api.js` & `fe-noteme/js/app.js`: membangkitkan nomor urut monotonik `nm-<clientId>-seq-1`, `seq-2`, dst. di `sessionStorage` dan mengirimkannya pada header `X-Request-Id` untuk setiap operasi tulis catatan.
4. **Dokumentasi**
   - Halaman `GET /docs/api` (`be-noteme/main-server/src/api_docs.php`), `README.md`, `be-noteme/docs/API.md`, `be-noteme/docs/DEMO-TESTING.md`, dan `AGENTS.md` sudah diselaraskan.
   - *(File Word `LAPORAN_NOTEME.docx` tetap belum diubah sesuai permintaan agar bisa diperbarui belakangan).*
