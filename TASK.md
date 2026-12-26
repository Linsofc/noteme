# EXECUTION PROMPT — FULL DEVELOPMENT NOTEME

Bertindaklah sebagai **Senior Fullstack Developer, Backend Engineer, Frontend Engineer, dan System Architect** yang berpengalaman dalam PHP Native, JavaScript Vanilla, MySQL, REST API, JSON-RPC, dan Sistem Terdistribusi.

Saya ingin kamu membangun aplikasi bernama **NoteMe** dari awal hingga siap dijalankan, diuji, dan didemonstrasikan.

Judul akademik proyek:

**Aplikasi Pengelolaan Catatan Berbasis Web dengan Penerapan RPC, Caching, dan Fault Tolerance.**

## 1. LANGKAH PERTAMA: BACA SELURUH PANDUAN

Sebelum melakukan coding:

1. Baca seluruh isi `AGENTS.md`.
2. Baca seluruh isi `DESIGN.md`.
3. Periksa struktur repository dan file yang sudah tersedia.
4. Pahami semua aturan teknologi, desain, arsitektur, keamanan, dan pengujian.

Kedua file tersebut merupakan sumber utama pengembangan.

**AGENTS.md** mengatur:
- Struktur proyek.
- Pembagian frontend dan backend.
- Teknologi yang diperbolehkan.
- Arsitektur Main Server dan Note Server.
- Implementasi tiga subtopik Sistem Terdistribusi.
- REST API dan JSON-RPC.
- Database dan keamanan.
- Dokumentasi API manual.
- Pengujian.

**DESIGN.md** mengatur:
- Identitas visual NoteMe.
- Warna.
- Typography.
- Layout.
- Komponen UI.
- Navigasi.
- Responsive design.
- Interaksi dan animasi.

Jangan membuat desain baru yang bertentangan dengan DESIGN.md.

Jangan mengubah aturan teknis yang sudah ditentukan dalam AGENTS.md.

## 2. STRUKTUR PROYEK WAJIB

Gunakan dua folder utama berikut di root repository:

```text
NoteMe/
│
├── AGENTS.md
├── DESIGN.md
├── README.md
├── .gitignore
│
├── fe-noteme/
│   ├── index.html
│   ├── login.html
│   ├── register.html
│   ├── dashboard.html
│   ├── notes.html
│   ├── profile.html
│   │
│   ├── assets/
│   │   └── images/
│   │
│   ├── css/
│   │   ├── style.css
│   │   └── api-docs.css
│   │
│   └── js/
│       ├── config.js
│       ├── api.js
│       ├── auth.js
│       ├── app.js
│       └── api-docs.js
│
└── be-noteme/
    │
    ├── main-server/
    │   ├── public/
    │   │   └── index.php
    │   ├── config/
    │   ├── api/
    │   │   ├── auth.php
    │   │   └── notes.php
    │   ├── services/
    │   │   ├── rpc_client.php
    │   │   └── fault_handler.php
    │   └── src/
    │       ├── database.php
    │       ├── helpers.php
    │       └── api_docs.php
    │
    ├── note-server/
    │   ├── public/
    │   │   └── index.php
    │   ├── config/
    │   └── src/
    │       ├── database.php
    │       ├── rpc_dispatcher.php
    │       ├── note_service.php
    │       ├── cache.php
    │       └── helpers.php
    │
    ├── database/
    │   └── noteme.sql
    │
    ├── storage/
    │   ├── cache/
    │   └── logs/
    │
    └── docs/
        ├── API.md
        └── DEMO-TESTING.md
```

Struktur boleh dikembangkan sesuai kebutuhan, tetapi jangan menghilangkan pemisahan utama `fe-noteme/` dan `be-noteme/`.

Jangan meletakkan source code frontend di backend atau sebaliknya.

Seluruh HTML, CSS, dan JavaScript frontend berada di `fe-noteme/`.

Seluruh PHP, konfigurasi backend, SQL, cache, log, dan dokumentasi backend berada di `be-noteme/`.

## 3. BATASAN TEKNOLOGI

WAJIB Native Programming.

Frontend:
- HTML5.
- CSS3.
- JavaScript Vanilla.

Backend:
- PHP Native.
- MySQL.
- MySQLi Prepared Statements.
- PHP Session.
- HTTP dan JSON.
- JSON-RPC 2.0 Native.

DILARANG:
- Laravel.
- CodeIgniter.
- Symfony.
- React.
- Vue.
- Angular.
- Next.js.
- Express.
- Bootstrap.
- Tailwind CSS.
- jQuery.
- Axios.
- Scramble.
- Swagger UI.
- Composer packages.
- NPM packages.
- Library pihak ketiga.
- CDN eksternal.

Jangan membuat aplikasi bergantung pada framework atau library pihak ketiga.

Gunakan kemampuan bawaan PHP, browser, JavaScript, dan MySQL.

## 4. IDENTITAS APLIKASI NOTEME

NoteMe merupakan aplikasi pengelolaan catatan pribadi berbasis website.

Pengguna dapat:
- Membuat akun.
- Login dan logout.
- Membuat catatan.
- Melihat catatan.
- Mengedit catatan.
- Menghapus catatan.
- Mencari catatan.
- Mengelompokkan catatan berdasarkan kategori.
- Menyematkan catatan penting.
- Mengelola profil.

Setiap pengguna hanya dapat mengakses catatan miliknya sendiri.

Jangan membuat aplikasi ini sebagai website CRUD generik. Utamakan kemudahan mencatat, mencari, membaca, dan mengelola catatan.

## 5. TIGA SUBTOPIK SISTEM TERDISTRIBUSI

PERHATIAN: Hanya ada TIGA subtopik yang harus diterapkan secara keseluruhan.

| No. | Topik | Subtopik pilihan |
|---|---|---|
| 1 | RPC | Synchronous RPC (Request-Response) |
| 2 | Caching | Cache-Aside Pattern |
| 3 | Fault Tolerance / RPC Reliability | Duplicate Filtering & Retention of Results (At-Most-Once RPC) |

Jangan menambahkan subtopik pilihan keempat.

### A. Synchronous RPC

Implementasikan komunikasi Main Server dan Note Server menggunakan JSON-RPC 2.0 melalui HTTP.

Main Server bertindak sebagai client RPC.

Note Server bertindak sebagai server RPC.

Method minimum:
- `notes.list`
- `notes.get`
- `notes.create`
- `notes.update`
- `notes.delete`
- `notes.togglePin` jika fitur pin tersedia.

Alur:
1. Frontend mengirim REST API request ke Main Server.
2. Main Server memeriksa session dan otorisasi pengguna.
3. Main Server mengirim request JSON-RPC ke Note Server.
4. Note Server memproses request.
5. Note Server mengirim response.
6. Main Server mengirim hasil kepada frontend.

Komunikasi harus benar-benar melewati HTTP dan dua proses server berbeda.

Jangan membuat RPC hanya sebagai pemanggilan fungsi PHP lokal.

### B. Cache-Aside Pattern

Implementasikan caching menggunakan file JSON dengan PHP Native.

Alur:
1. Periksa cache.
2. Jika cache tersedia dan valid, ambil data dari cache.
3. Jika tidak tersedia atau expired, ambil data dari MySQL.
4. Simpan hasil database ke file cache.
5. Kembalikan data kepada pemanggil.

Ketentuan:
- TTL awal 60 detik.
- Cache HIT dan Cache MISS harus dapat dibuktikan.
- Cache harus dipisahkan berdasarkan pengguna.
- Cache key mempertimbangkan parameter pencarian dan filter.
- Cache disimpan di luar direktori publik.
- Lakukan invalidasi ketika data catatan berubah.
- Jangan menyimpan informasi autentikasi di cache.

### C. Duplicate Filtering & Retention of Results (At-Most-Once RPC)

Implementasikan Duplicate Filtering & Retention of Results pada Note Server untuk operasi RPC non-idempoten (`notes.create`, `notes.update`, `notes.delete`, `notes.togglePin`).

Ketentuan:
- Nomor urut request monotonik dari klien (`X-Request-Id`) diteruskan ke `id` JSON-RPC.
- Penyimpanan hasil eksekusi pertama secara non-volatil di `be-noteme/storage/rpc-history/`.
- Request duplikat dengan ID dan parameter sama disaring tanpa eksekusi ulang ke MySQL dan mengembalikan hasil tersimpan (`duplicate_filtered: true`).
- Terisolasi per `user_id` dan menolak konflik payload berbeda pada ID yang sama (`409`).
- Logging `dedup RETAIN` dan `dedup DUPLICATE_FILTERED` pada `note.log`.

Uji dengan mengirim request tulis yang sama dua kali berturut-turut menggunakan `X-Request-Id` identik.

Catatan: JSON encoding, TTL, invalidasi cache, timeout, dan logging merupakan mekanisme pendukung, bukan subtopik tambahan.

## 6. IMPLEMENTASI FRONTEND — FE-NOTEME

Bangun seluruh tampilan menggunakan HTML, CSS, dan JavaScript Vanilla.

Baca DESIGN.md sebelum mengembangkan setiap halaman.

Halaman yang harus dibuat:

### A. Landing Page
- Branding NoteMe.
- Deskripsi singkat aplikasi.
- Tombol Login.
- Tombol Register.
- Preview fitur aplikasi.

Landing page harus tetap sederhana dan mengarahkan pengguna menggunakan aplikasi.

### B. Login
- Email.
- Password.
- Validasi input.
- Pesan kesalahan.
- Tombol Login.
- Link Register.

### C. Register
- Nama.
- Email.
- Password.
- Konfirmasi password.
- Validasi input.
- Tombol Register.
- Link Login.

### D. Dashboard
- Sidebar atau navigasi.
- Total catatan.
- Total pinned notes.
- Kategori.
- Recent notes.
- Search.
- Tombol membuat catatan.

### E. Notes
- Daftar catatan.
- Create note.
- Edit note.
- Delete note.
- Search.
- Filter kategori.
- Pin dan unpin.
- Detail catatan.

### F. Profile
- Informasi akun.
- Edit nama.
- Ganti password.
- Logout.

### Ketentuan frontend

- Gunakan Fetch API untuk komunikasi REST API.
- Gunakan satu konfigurasi `API_BASE_URL` di `config.js`.
- Gunakan `credentials: "include"` untuk session lintas origin.
- Tangani loading, success, empty, dan error state.
- Jangan membuat tombol palsu.
- Jangan menggunakan data dummy sebagai pengganti database.
- Gunakan `textContent` untuk menampilkan data pengguna secara aman.
- Jangan mengakses database secara langsung.
- Jangan memanggil Note Server secara langsung.
- Pastikan responsive desktop dan mobile.

Seluruh tampilan harus mengikuti DESIGN.md, termasuk typography, warna, notebook background, sketch detail, dan komponen UI.

## 7. IMPLEMENTASI BACKEND — BE-NOTEME

Pisahkan backend menjadi dua proses server.

### A. Main Server

Lokasi:

`be-noteme/main-server/`

Tanggung jawab:
- Menyediakan REST API.
- Register dan login.
- Logout.
- Session management.
- CSRF protection.
- Validasi request.
- Authorization.
- RPC client.
- Duplicate Filtering & Retention of Results (At-Most-Once RPC).
- Dokumentasi API manual.

Main Server tidak boleh mengakses tabel `notes` secara langsung untuk operasi CRUD.

Semua operasi catatan harus melewati JSON-RPC menuju Note Server.

Main Server dapat menangani tabel `users` untuk autentikasi menggunakan MySQLi.

### B. Note Server

Lokasi:

`be-noteme/note-server/`

Tanggung jawab:
- Menerima JSON-RPC 2.0.
- Memvalidasi request internal.
- Melakukan operasi catatan.
- Mengakses tabel `notes` menggunakan MySQLi.
- Menerapkan Cache-Aside.
- Mengembalikan response JSON-RPC.

Note Server hanya menerima request internal yang autentikasinya valid.

Gunakan HMAC SHA-256 dengan `hash_hmac()` dan `hash_equals()` atau mekanisme native setara sesuai AGENTS.md.

Jangan pernah mempercayai `user_id` dari browser tanpa verifikasi Main Server.

## 8. REST API

Implementasikan endpoint REST API Native PHP.

Minimal:

| Method | Endpoint |
|---|---|
| POST | `/api/register` |
| POST | `/api/login` |
| POST | `/api/logout` |
| GET | `/api/me` |
| GET | `/api/notes` |
| GET | `/api/notes/{id}` |
| POST | `/api/notes` |
| PUT | `/api/notes/{id}` |
| DELETE | `/api/notes/{id}` |

Semua endpoint harus benar-benar berfungsi.

Gunakan:
- JSON request dan response.
- HTTP Status Code yang tepat.
- Validasi backend.
- MySQLi prepared statements.
- Session authentication.
- CSRF protection.
- Ownership validation.

Sediakan dokumentasi seluruh endpoint berdasarkan implementasi sebenarnya.

## 9. DOKUMENTASI API MANUAL

Dokumentasi API merupakan bagian wajib dari backend.

Buat halaman:

`http://127.0.0.1:8000/docs/api`

Halaman harus dirender melalui PHP Main Server.

Jangan gunakan Scramble, Swagger, atau library dokumentasi pihak ketiga.

### Isi halaman dokumentasi

- Informasi API.
- Base URL.
- HTTP Method.
- Endpoint.
- Deskripsi.
- Parameter.
- Request body.
- Authentication.
- Contoh request JSON.
- Contoh response JSON.
- Error response.
- HTTP status code.
- Contoh cURL.
- Tombol copy.
- Navigasi endpoint.
- Pencarian endpoint.

Buat kelompok dokumentasi:
1. Authentication.
2. User.
3. Notes.
4. Internal JSON-RPC.

JSON-RPC harus ditandai sebagai komunikasi internal Main Server ke Note Server, bukan API publik.

### Pemisahan aset dokumentasi

- Rendering halaman: PHP pada Main Server.
- CSS: `fe-noteme/css/api-docs.css`.
- JavaScript: `fe-noteme/js/api-docs.js`.
- Dokumentasi Markdown: `be-noteme/docs/API.md`.

Main Server harus menggunakan URL aset frontend melalui konfigurasi `FRONTEND_ASSET_BASE_URL`.

Jangan menggandakan file CSS dan JavaScript frontend ke backend.

Kedua dokumentasi harus selalu sesuai dengan implementasi aktual.

## 10. DATABASE MYSQL

Buat database NoteMe menggunakan MySQL.

Minimal tabel:
- `users`
- `notes`

Relasi:
- Satu pengguna dapat mempunyai banyak catatan.
- Setiap catatan mempunyai `user_id`.
- Pengguna tidak dapat mengakses catatan pengguna lain.

Gunakan:
- Primary Key.
- Foreign Key.
- Unique email.
- Index yang diperlukan.
- InnoDB.
- UTF8MB4.
- Timestamp.

Sediakan:

`be-noteme/database/noteme.sql`

SQL harus dapat diimpor melalui phpMyAdmin.

Gunakan password hashing dan prepared statements.

## 11. CORS DAN KOMUNIKASI FRONTEND-BACKEND

Gunakan konfigurasi lokal sesuai AGENTS.md:

- Frontend: `http://127.0.0.1:5500`.
- Main Server: `http://127.0.0.1:8000`.
- Note Server: `http://127.0.0.1:8001`.

Simpan alamat REST API di:

`fe-noteme/js/config.js`

Contohnya:

`API_BASE_URL = "http://127.0.0.1:8000"`

Gunakan CORS dengan origin spesifik.

Jangan menggunakan `Access-Control-Allow-Origin: *` untuk request dengan session cookie.

Gunakan:
- `credentials: "include"`.
- `Access-Control-Allow-Credentials: true`.
- Origin frontend yang diizinkan.
- Preflight OPTIONS.
- CSRF token untuk request yang mengubah data.

Jangan mencampur `localhost` dan `127.0.0.1` tanpa alasan.

## 12. KONFIGURASI DAN CARA MENJALANKAN

Buat konfigurasi contoh untuk kedua server tanpa credential nyata.

Pastikan semua file rahasia masuk `.gitignore`.

Sediakan dokumentasi cara menjalankan aplikasi dari root NoteMe.

Contoh tiga terminal:

**Terminal 1 — Frontend**

```bash
php -S 127.0.0.1:5500 -t fe-noteme
```

**Terminal 2 — Main Server**

```bash
php -S 127.0.0.1:8000 -t be-noteme/main-server/public be-noteme/main-server/public/index.php
```

**Terminal 3 — Note Server**

```bash
php -S 127.0.0.1:8001 -t be-noteme/note-server/public be-noteme/note-server/public/index.php
```

Pastikan routing bekerja dengan benar, termasuk route REST API, `/docs/api`, dan JSON-RPC internal.

Jangan meletakkan cache, log, dan konfigurasi rahasia di document root.

## 13. TAHAPAN EKSEKUSI

Kerjakan dengan urutan berikut.

**FASE 1 — Repository Inspection**
- Baca AGENTS.md.
- Baca DESIGN.md.
- Periksa struktur repository.
- Identifikasi file yang sudah ada.
- Periksa apakah ada kode yang bisa dipertahankan.
- Pastikan struktur folder fe-noteme dan be-noteme.

**FASE 2 — Backend Foundation**
- Buat konfigurasi PHP.
- Buat database.
- Buat koneksi MySQLi.
- Buat helper dan routing.
- Buat konfigurasi Main Server dan Note Server.

**FASE 3 — Authentication**
- Implementasikan register.
- Implementasikan login.
- Implementasikan logout.
- Implementasikan session dan CSRF.
- Uji seluruh proses autentikasi.

**FASE 4 — REST API**
- Implementasikan endpoint.
- Pastikan JSON response konsisten.
- Implementasikan validasi dan authorization.
- Uji endpoint menggunakan cURL.

**FASE 5 — RPC**
- Implementasikan JSON-RPC 2.0.
- Hubungkan Main Server dan Note Server.
- Terapkan Synchronous Request-Response.
- Uji komunikasi antarlayanan.

**FASE 6 — Caching**
- Implementasikan Cache-Aside.
- Implementasikan Cache HIT dan MISS.
- Implementasikan TTL.
- Implementasikan invalidasi cache.
- Uji konsistensi database dan cache.

**FASE 7 — Fault Tolerance (At-Most-Once Deduplication)**
- Implementasikan nomor urut `X-Request-Id` di frontend & Main Server.
- Implementasikan Duplicate Filtering & Retention of Results di Note Server.
- Implementasikan isolasi per user dan deteksi konflik payload (`409`).
- Uji pengiriman request tulis duplikat.

**FASE 8 — Frontend**
- Buat Landing Page.
- Buat Login dan Register.
- Buat Dashboard.
- Buat Notes Management.
- Buat Profile.
- Integrasikan semua halaman dengan REST API.
- Ikuti DESIGN.md secara konsisten.

**FASE 9 — Dokumentasi**
- Buat `/docs/api`.
- Buat `be-noteme/docs/API.md`.
- Buat `be-noteme/docs/DEMO-TESTING.md`.
- Buat atau perbarui README.md.

**FASE 10 — Testing dan Finalization**
- Uji seluruh fitur.
- Uji keamanan akses pengguna.
- Uji seluruh REST API.
- Uji JSON-RPC.
- Uji Cache HIT/MISS.
- Uji Duplicate Filtering & Retention of Results (At-Most-Once RPC).
- Uji tampilan desktop dan mobile.
- Perbaiki bug.
- Pastikan tidak ada framework atau library pihak ketiga.

Jangan melanjutkan dengan menganggap suatu fase selesai sebelum pengujian yang relevan dilakukan.

## 14. PRIORITAS PENGERJAAN

Urutan prioritas:

1. Arsitektur frontend dan backend yang benar.
2. Database dan autentikasi.
3. REST API yang berfungsi.
4. RPC yang benar-benar berjalan.
5. Caching yang dapat dibuktikan.
6. Duplicate Filtering & Retention of Results yang dapat dibuktikan.
7. Integrasi frontend.
8. Dokumentasi API.
9. Penyempurnaan tampilan berdasarkan DESIGN.md.
10. Pengujian menyeluruh.

Jangan mengorbankan implementasi Sistem Terdistribusi demi mempercantik tampilan.

Sebaliknya, jangan membuat backend yang benar tetapi frontend hanya berupa halaman statis.

Keduanya harus benar-benar terintegrasi.

## 15. KRITERIA SELESAI

NoteMe dinyatakan selesai apabila:

- Seluruh source frontend berada di `fe-noteme/`.
- Seluruh source backend berada di `be-noteme/`.
- Frontend hanya menggunakan HTML, CSS, dan JavaScript.
- Backend menggunakan PHP Native.
- Database menggunakan MySQL.
- Login dan Register berfungsi.
- CRUD catatan berfungsi.
- Data pengguna terisolasi dengan benar.
- REST API berfungsi.
- Dokumentasi manual tersedia di `/docs/api`.
- Main Server dan Note Server berjalan sebagai dua proses berbeda.
- Synchronous RPC berhasil.
- Cache-Aside berhasil dan dapat menunjukkan Cache HIT/MISS.
- Duplicate Filtering & Retention of Results mencegah eksekusi ganda pada operasi tulis duplikat.
- Ketiga subtopik dapat didemonstrasikan.
- Tampilan mengikuti DESIGN.md.
- Tidak menggunakan framework atau library pihak ketiga.
- README dan dokumentasi pengujian tersedia.

## 16. INSTRUKSI EKSEKUSI TERAKHIR

**SEKARANG MULAI KERJAKAN PROYEK.**

Jangan berhenti hanya dengan memberikan analisis, rencana, atau daftar file.

Lakukan hal berikut:

1. Baca semua panduan.
2. Periksa repository.
3. Buat atau rapikan struktur folder sesuai AGENTS.md.
4. Implementasikan backend dan database.
5. Implementasikan komunikasi RPC, Caching, dan Duplicate Filtering & Retention of Results.
6. Implementasikan frontend sesuai DESIGN.md.
7. Hubungkan frontend dengan backend.
8. Buat dokumentasi API manual.
9. Jalankan aplikasi dan pengujian.
10. Perbaiki error yang ditemukan.

Jangan meminta persetujuan untuk keputusan teknis kecil. Gunakan keputusan engineering yang masuk akal selama tidak melanggar AGENTS.md dan DESIGN.md.

Jika menemukan kode lama, jangan menghapusnya secara membabi buta. Evaluasi, pertahankan bagian yang masih benar, dan migrasikan dengan aman.

Jika ada keterbatasan lingkungan yang membuat suatu pengujian tidak dapat dilakukan, jelaskan secara jujur dan jangan mengklaim pengujian berhasil.

Di akhir pekerjaan, berikan laporan:
- Struktur folder final.
- Fitur yang berhasil dibuat.
- Endpoint REST API.
- Method JSON-RPC.
- Bukti implementasi tiga subtopik.
- Cara menjalankan ketiga proses.
- Pengujian yang sudah dilakukan dan hasilnya.
- Bug atau pekerjaan yang masih tersisa.

**TARGET AKHIR:**

Bangun NoteMe sebagai aplikasi pengelolaan catatan berbasis web yang benar-benar siap digunakan, dengan pemisahan frontend `fe-noteme/` dan backend `be-noteme/`, menggunakan HTML, CSS, JavaScript Vanilla, PHP Native, dan MySQL.

Implementasikan tepat tiga subtopik Sistem Terdistribusi:

1. Synchronous RPC.
2. Cache-Aside.
3. Duplicate Filtering & Retention of Results (At-Most-Once RPC).

Seluruh tampilan wajib mengikuti DESIGN.md dan seluruh implementasi teknis wajib mengikuti AGENTS.md.

Jangan hanya membuat prototype. Bangun aplikasi yang berfungsi, aman, terintegrasi, teruji, dan siap didemonstrasikan.