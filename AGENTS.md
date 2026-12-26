# AGENTS.md — Instruksi Codex untuk NoteMe

## 1. Identitas dan tujuan proyek

Nama aplikasi: **NoteMe**  
Judul akademik: **Aplikasi Pengelolaan Catatan Berbasis Web dengan Penerapan RPC, Caching, dan Fault Tolerance**

Bangun aplikasi pengelolaan catatan pribadi berbasis web. Pengguna dapat mendaftar, login, dan mengelola catatan miliknya sendiri. Proyek ini dibuat untuk tugas Sistem Terdistribusi, sehingga penerapan konsep sistem terdistribusi harus benar-benar berjalan, dapat diuji, dan dapat diperagakan saat demo.

Persyaratan utama proyek:

- Website dapat digunakan melalui browser.
- Source code wajib dipisahkan menjadi tepat dua folder utama di root proyek: **`fe-noteme/`** untuk frontend dan **`be-noteme/`** untuk backend.
- Frontend (`fe-noteme/`) hanya menggunakan **HTML, CSS, dan JavaScript Vanilla**; tidak boleh berisi kode PHP atau akses database.
- Backend (`be-noteme/`) menggunakan **PHP Native** dan MySQL; seluruh koneksi database hanya dilakukan oleh backend.
- Minimal dua bahasa pemrograman: **PHP dan JavaScript**.
- Database: **MySQL**.
- Komunikasi browser ke backend: **REST API berbasis HTTP/JSON**.
- Komunikasi antarlayanan: **JSON-RPC 2.0 melalui HTTP**.
- Arsitektur: **Main Server + Note Server** sebagai dua proses layanan yang terpisah.
- Tepat **3 subtopik Sistem Terdistribusi** yang dipilih untuk proyek ini: **Synchronous RPC** (ranah RPC), **Cache-Aside** (ranah Caching), dan **At-Most-Once RPC Fault Tolerance (*Retry Mechanism + Duplicate Filtering & Retention of Results*)** (ranah Fault Tolerance / RPC Reliability). Tidak boleh memperluasnya menjadi subtopik pilihan keempat.
- **Dilarang menggunakan framework maupun library pihak ketiga.**

Jangan menambah, mengganti, atau memperluas tiga subtopik pilihan tersebut tanpa instruksi langsung dari pengguna. Detail implementasi pendukung tidak dihitung sebagai subtopik tambahan.

**Aturan struktur root:** selain file panduan seperti `AGENTS.md`, `DESIGN.md`, `README.md`, dan `.gitignore`, seluruh source code proyek wajib berada di dua folder utama `fe-noteme/` dan `be-noteme/`.


---

## 2. Aturan wajib sebelum mulai mengerjakan

1. **Baca `DESIGN.md` di root proyek sebelum membuat atau mengubah tampilan.** File tersebut adalah sumber kebenaran untuk desain visual NoteMe.
2. Ikuti arahan `DESIGN.md` untuk warna, tipografi, ukuran, spacing, layout, komponen, navigasi, responsivitas, serta keadaan interaksi.
3. Jangan membuat sistem desain baru jika `DESIGN.md` sudah menentukan desainnya. Jangan mengabaikan, menimpa, atau mengganti isi `DESIGN.md`.
4. Jika `DESIGN.md` tidak ditemukan atau ada aturan desain yang tidak jelas, jangan menebak-nebak desain. Laporkan bagian yang belum tersedia dan lanjutkan pekerjaan non-visual yang tidak bergantung pada keputusan tersebut.
5. Sebelum mengubah kode, periksa struktur direktori dan file yang sudah ada. Pertahankan implementasi yang masih benar; jangan menghapus atau menulis ulang proyek secara menyeluruh tanpa alasan teknis.
6. Kerjakan aplikasi secara bertahap. Prioritaskan fungsi, keamanan, dan pembuktian tiga subtopik Sistem Terdistribusi sebelum menambah fitur kosmetik.
7. Jangan mengklaim fitur telah selesai atau diuji jika belum benar-benar dijalankan dan diverifikasi.

---

## 3. Batasan teknologi: Native saja

### Teknologi yang diperbolehkan

- HTML5.
- CSS3 murni.
- JavaScript Vanilla / JavaScript browser native.
- PHP Native.
- MySQL.
- MySQLi dengan prepared statements untuk akses database.
- PHP Session untuk autentikasi.
- PHP built-in server untuk pengembangan lokal.
- Browser Fetch API untuk request REST API.
- HTTP dan JSON untuk komunikasi layanan.
- JSON-RPC 2.0 yang diimplementasikan sendiri menggunakan PHP Native.
- File JSON lokal untuk cache.
- Fitur bawaan PHP, JavaScript, browser, dan MySQL tanpa dependensi eksternal.

### Teknologi yang dilarang

Jangan menambahkan atau menggunakan framework, package manager, atau library pihak ketiga, termasuk tetapi tidak terbatas pada:

- Laravel, CodeIgniter, Symfony, Slim, atau framework PHP lainnya.
- React, Vue, Angular, Next.js, Nuxt, Svelte, atau framework frontend lainnya.
- Express, Fastify, NestJS, atau framework backend JavaScript lainnya.
- Bootstrap, Tailwind CSS, Bulma, atau framework CSS lainnya.
- jQuery, Axios, Alpine.js, atau library JavaScript eksternal.
- Composer packages, NPM packages, CDN library, UI kit, atau template siap pakai.
- Redis atau layanan cache eksternal untuk implementasi Caching proyek ini.

Jangan membuat `composer.json`, `package.json`, atau menambahkan dependensi hanya untuk mempermudah implementasi. Gunakan kemampuan native yang tersedia.

Catatan: HTML dan CSS adalah teknologi markup/styling. Dua bahasa pemrograman utama yang harus tampak digunakan dalam implementasi adalah PHP dan JavaScript.

---

## 4. Arah desain dan pengalaman pengguna

`DESIGN.md` adalah acuan utama untuk seluruh tampilan.

Ketentuan implementasi UI:

- Baca dan ikuti `DESIGN.md` sebelum membangun halaman Login, Register, Dashboard, daftar catatan, editor catatan, atau komponen lain.
- Implementasikan desain menggunakan HTML, CSS, dan JavaScript murni.
- Pastikan layout responsif dan dapat digunakan pada desktop maupun layar ponsel sesuai pedoman `DESIGN.md`.
- Buat interaksi UI yang benar-benar berfungsi; hindari tombol dekoratif yang tidak memiliki aksi.
- Tampilkan loading, empty state, success state, dan error state untuk operasi yang relevan.
- Tampilkan status cache atau gangguan layanan hanya jika berguna untuk pengguna atau demonstrasi; jangan memenuhi UI dengan informasi teknis yang tidak diperlukan.
- Jangan mengambil font, ikon, gambar, atau stylesheet dari CDN. Jika `DESIGN.md` meminta aset tertentu, periksa apakah aset lokal tersedia. Jika tidak tersedia, gunakan alternatif CSS/native yang paling mendekati tanpa memasang library.
- Jangan mengubah ketentuan visual yang ditulis pada `DESIGN.md` hanya karena preferensi pribadi Codex.

---

## 5. Pemisahan folder dan arsitektur sistem

Struktur proyek wajib dipisahkan secara tegas menjadi dua folder utama di root `NoteMe/`:

- **`fe-noteme/`** — seluruh source code frontend: HTML, CSS, dan JavaScript Vanilla.
- **`be-noteme/`** — seluruh source code backend: PHP Native, konfigurasi backend, database SQL, dokumentasi API backend, cache, dan log.

Jangan membuat folder lama `frontend/`, `backend/`, `main-server/`, atau `note-server/` langsung di root. Folder `be-noteme/main-server/` dan `be-noteme/note-server/` harus berada di dalam `be-noteme/`. Folder `fe-noteme/` dan `be-noteme/` memang harus berada langsung di root.

### 5.1 Frontend — `fe-noteme/`

Frontend adalah aplikasi statis yang hanya menggunakan HTML, CSS, dan JavaScript Vanilla.

Tanggung jawab frontend:

- Menyediakan halaman Landing Page, Login, Register, Dashboard, daftar catatan, editor catatan, detail catatan, dan profil jika fitur profil dibuat.
- Mengatur tampilan dan interaksi pengguna menggunakan CSS dan JavaScript Vanilla.
- Mengirim request ke REST API Main Server menggunakan Fetch API.
- Menampilkan loading, empty, success, dan error state.
- Menyimpan konfigurasi alamat API publik pada satu file konfigurasi frontend, misalnya `fe-noteme/js/config.js`, yang berisi `API_BASE_URL` dan `FRONTEND_ASSET_BASE_URL` tanpa secret.

Batasan frontend:

- Tidak boleh berisi file PHP.
- Tidak boleh mengakses MySQL secara langsung.
- Tidak boleh mengakses Note Server atau endpoint JSON-RPC internal secara langsung.
- Tidak boleh menyimpan credential database, secret RPC, HMAC key, atau token internal.
- Semua operasi data harus melalui REST API Main Server.
- Jangan menanam alamat API atau alamat aset frontend di banyak file. Gunakan satu konfigurasi `API_BASE_URL` dan `FRONTEND_ASSET_BASE_URL` agar mudah diubah.

### 5.2 Backend — `be-noteme/`

Backend menggunakan PHP Native dan MySQL. Di dalam `be-noteme/` terdapat dua proses layanan backend yang terpisah:

1. `be-noteme/main-server/` — Main Server untuk REST API publik, autentikasi, session, dokumentasi API manual, dan RPC client.
2. `be-noteme/note-server/` — Note Server untuk JSON-RPC internal, operasi data catatan, koneksi MySQL untuk catatan, dan Cache-Aside.

Seluruh query ke MySQL dilakukan dari backend. Frontend tidak pernah terhubung langsung ke database.

### 5.3 Main Server — `be-noteme/main-server/`

Tanggung jawab Main Server:

- Menyediakan REST API untuk browser.
- Menyediakan halaman dokumentasi API manual pada route `GET /docs/api` (bukan endpoint JSON REST).
- Menangani Register, Login, Logout, session, CSRF, dan validasi autentikasi.
- Memastikan pengguna sudah login sebelum mengakses data privat.
- Memvalidasi dan mengotorisasi setiap request yang masuk dari frontend.
- Menjadi perantara komunikasi antara frontend dan Note Server.
- Mengirim permintaan internal ke Note Server menggunakan JSON-RPC 2.0.
- Meneruskan header identitas request (`X-Request-Id`) ke `id` JSON-RPC serta menangani timeout dan Retry Mechanism (maks. 3 percobaan dengan ID request yang sama) yang berpasangan dengan Duplicate Filtering & Retention of Results di Note Server untuk jaminan *At-Most-Once RPC*.
- Mengelola akses ke tabel `users` untuk autentikasi jika diperlukan.
- Tidak melakukan operasi CRUD catatan secara langsung dengan melewati Note Server.
- Tidak menyajikan source code frontend; frontend tetap berada dan dikelola di `fe-noteme/`.

### 5.4 Note Server — `be-noteme/note-server/`

Tanggung jawab Note Server:

- Menyediakan endpoint internal JSON-RPC 2.0.
- Menjalankan operasi data catatan: list, detail, create, update, delete, pencarian, dan pin jika fitur pin dibuat.
- Mengakses tabel catatan pada MySQL menggunakan MySQLi dan prepared statements.
- Memastikan setiap operasi catatan dibatasi berdasarkan `user_id` yang telah diverifikasi melalui signature/token internal dari Main Server.
- Mengelola cache data catatan menggunakan Cache-Aside dan file JSON.
- Mengembalikan respons JSON-RPC sesuai spesifikasi.
- Menolak request yang tidak memiliki autentikasi internal yang valid.

### 5.5 Pemisahan proses dan alamat lokal

Untuk pengembangan dan demonstrasi awal, jalankan frontend, Main Server, dan Note Server sebagai layanan/proses terpisah. Contoh alamat lokal:

- Frontend statis: `http://127.0.0.1:5500`.
- Main Server: `http://127.0.0.1:8000`.
- Note Server: `http://127.0.0.1:8001`.

Frontend dapat disajikan menggunakan web server statis. Untuk pengembangan lokal, PHP built-in server boleh digunakan hanya untuk menyajikan file statis dari `fe-noteme/`, misalnya `php -S 127.0.0.1:5500 -t fe-noteme`. Perintah tersebut tidak berarti frontend menggunakan PHP; isi `fe-noteme/` tetap hanya HTML, CSS, dan JavaScript.

Main Server dan Note Server wajib berjalan sebagai dua proses PHP yang berbeda dan menggunakan port berbeda. Contoh:

- Main Server document root: `be-noteme/main-server/public`, port `8000`.
- Note Server document root: `be-noteme/note-server/public`, port `8001`.

Jangan menyatukan kedua server menjadi satu endpoint/proses hanya demi menyederhanakan kode. Buat alamat dan port Note Server dapat dikonfigurasi melalui environment variable atau file konfigurasi lokal yang tidak di-commit.

Penggunaan dua port pada satu komputer belum tentu memenuhi ketentuan dosen apabila dosen mewajibkan perangkat fisik berbeda. Jangan mengklaim dua proses pada satu komputer sebagai dua mesin fisik. Buat konfigurasi agar Note Server dapat dipindahkan ke host lain tanpa mengubah logika bisnis.

### 5.6 Komunikasi frontend ke Main Server (CORS dan session)

Karena frontend dan Main Server dapat berjalan pada port berbeda, atur komunikasi lintas origin dengan aman:

- Simpan `API_BASE_URL` di satu file konfigurasi frontend, dengan nilai lokal awal `http://127.0.0.1:8000`.
- Main Server hanya mengizinkan origin frontend yang ditentukan melalui konfigurasi, misalnya `http://127.0.0.1:5500`.
- Jangan menggunakan `Access-Control-Allow-Origin: *` ketika request menggunakan cookie/session.
- Jika autentikasi menggunakan PHP Session, frontend harus mengirim Fetch API dengan `credentials: "include"`.
- Main Server harus mengembalikan `Access-Control-Allow-Credentials: true` dan origin spesifik yang diizinkan.
- Tangani preflight `OPTIONS` untuk method dan header yang digunakan.
- Batasi `Access-Control-Allow-Methods` dan `Access-Control-Allow-Headers` hanya pada kebutuhan aplikasi.
- Terapkan CSRF token untuk request yang mengubah data.
- Gunakan host yang konsisten selama pengembangan lokal, misalnya selalu `127.0.0.1`, jangan mencampur `localhost` dan `127.0.0.1` tanpa alasan.
- Jangan menganggap CORS sebagai pengganti autentikasi, otorisasi, atau CSRF protection.

### 5.7 Alur komunikasi utama

Alur untuk membaca catatan:

1. Pengguna membuka frontend NoteMe dari `fe-noteme/`.
2. JavaScript mengirim request REST API ke Main Server melalui `API_BASE_URL`.
3. Main Server memeriksa session, CSRF bila relevan, dan otorisasi pengguna.
4. Main Server mengirim request JSON-RPC melalui HTTP ke Note Server.
5. Note Server memverifikasi autentikasi internal, kemudian memeriksa cache.
6. Jika cache valid, Note Server mengembalikan data dari cache.
7. Jika cache tidak tersedia/kedaluwarsa, Note Server membaca MySQL, menyimpan hasil ke cache, lalu mengirim respons.
8. Main Server mengubah hasil RPC menjadi respons REST API.
9. JavaScript menampilkan data kepada pengguna.

Alur tersebut berlaku juga untuk operasi tulis; Main Server tidak boleh melewati Note Server untuk melakukan CRUD catatan langsung.
---

## 6. Tiga subtopik Sistem Terdistribusi yang dipilih

**Persyaratan tugas adalah menerapkan tepat 3 subtopik secara total.** Untuk NoteMe, pilihannya ditetapkan sebagai berikut: satu subtopik dari ranah RPC, satu subtopik dari ranah Caching, dan satu subtopik dari ranah Fault Tolerance.

| No. | Ranah/topik materi | Satu subtopik yang dipilih | Penerapan pada NoteMe |
|---:|---|---|---|
| 1 | RPC | **Synchronous RPC (Request-Response)** | Main Server mengirim permintaan ke Note Server dan menunggu hasil sebelum mengirim respons REST ke frontend. |
| 2 | Caching | **Cache-Aside Pattern** | Note Server memeriksa cache lebih dahulu; jika tidak ada/expired, baca MySQL lalu simpan hasil ke cache. |
| 3 | Fault Tolerance / RPC Reliability | **At-Most-Once RPC (*Retry + Duplicate Filtering & Retention of Results*)** | Main Server me-retry kegagalan komunikasi sementara maks. 3x memakai ID request tetap, sementara Note Server menyaring pesan operasi tulis duplikat dan mengembalikan hasil tersimpan dari *non-volatile RPC history* tanpa eksekusi ulang. |

**Jangan salah menghitung jumlah subtopik:** tiga baris pada tabel di atas adalah keseluruhan pilihan subtopik proyek. Jangan memilih atau mengimplementasikan Asynchronous RPC, Write-Through Cache, Write-Behind Cache, Circuit Breaker, Failover, Replication, atau Load Balancing sebagai subtopik pilihan tambahan.

Beberapa mekanisme teknis tetap diperlukan agar tiga subtopik terpilih dapat bekerja. Contohnya JSON encoding/decoding untuk mengirim pesan RPC, TTL dan invalidasi untuk menjaga Cache-Aside, serta nomor urut `X-Request-Id`, file locking, dan penyimpanan riwayat hasil untuk mendukung Duplicate Filtering & Retention of Results. Mekanisme tersebut adalah detail implementasi dari subtopik terpilih, **bukan subtopik keempat, kelima, atau seterusnya**.

### 6.1 Subtopik 1 — Synchronous RPC (Request-Response)

Gunakan **JSON-RPC 2.0 melalui HTTP** sebagai format/protokol pesan untuk menerapkan Synchronous RPC antara Main Server dan Note Server.

Konsep yang wajib tampak:

- Main Server bertindak sebagai pemanggil/client RPC.
- Note Server bertindak sebagai penerima/server RPC.
- Main Server mengirim satu request dan menunggu response Note Server sebelum menyelesaikan request REST yang sedang diproses.
- Request membawa nama method, parameter, dan ID request.
- Note Server menjalankan method yang diminta lalu mengembalikan hasil atau error.
- Komunikasi benar-benar melalui HTTP antarproses server, bukan pemanggilan fungsi lokal dalam proses PHP yang sama.

Method RPC minimum yang diperlukan untuk fitur catatan:

- `notes.list` — mengambil daftar catatan milik pengguna.
- `notes.get` — mengambil detail catatan milik pengguna.
- `notes.create` — membuat catatan.
- `notes.update` — memperbarui catatan.
- `notes.delete` — menghapus catatan.
- `notes.togglePin` — hanya jika fitur pin diimplementasikan.

Aturan teknis pendukung:

- Gunakan struktur request JSON-RPC 2.0: `jsonrpc`, `method`, `params`, dan `id`.
- Gunakan `result` untuk respons sukses atau `error` untuk respons gagal sesuai JSON-RPC 2.0.
- Validasi versi, method, parameter, dan request ID.
- JSON encoding/decoding, pemetaan method, dan pembentukan response adalah mekanisme implementasi Synchronous RPC, bukan subtopik tambahan.
- Jangan mengirim password pengguna atau PHP session ID ke Note Server.
- Jangan membiarkan browser menghubungi Note Server secara langsung.
- Validasi semua parameter di Note Server.
- Setiap operasi catatan wajib dibatasi berdasarkan `user_id` yang telah diverifikasi oleh Main Server.

Keamanan komunikasi internal:

- Note Server hanya menerima request internal yang memiliki signature/token rahasia dari Main Server.
- Gunakan HMAC SHA-256 dengan `hash_hmac()` dan `hash_equals()` atau mekanisme autentikasi internal native lain yang setara.
- Simpan secret di environment variable atau konfigurasi lokal yang tidak masuk Git.
- Sertakan timestamp pada signature dan batasi masa berlakunya untuk mengurangi risiko replay request.
- Jangan mengirim atau menampilkan secret pada frontend, respons API publik, atau log.
- Jangan pernah mempercayai `user_id` yang dikirim langsung oleh browser.

### 6.2 Subtopik 2 — Cache-Aside Pattern

Terapkan **satu pola caching, yaitu Cache-Aside**, menggunakan file JSON lokal pada Note Server. Jangan menambahkan pola caching lain.

Alur Cache-Aside:

1. Note Server menerima permintaan baca.
2. Note Server memeriksa apakah cache untuk key yang diminta tersedia dan belum kedaluwarsa.
3. Jika tersedia, Note Server mengembalikan data dari cache (**Cache HIT**).
4. Jika tidak tersedia atau sudah kedaluwarsa (**Cache MISS**), Note Server membaca data dari MySQL.
5. Setelah pembacaan database berhasil, Note Server menyimpan hasil ke cache dan mengembalikan data.

Ketentuan implementasi:

- Gunakan file JSON lokal, tanpa Redis dan tanpa library cache eksternal.
- Terapkan Cache-Aside untuk daftar catatan dan, bila sesuai, detail catatan.
- Gunakan TTL awal 60 detik yang dapat dikonfigurasi.
- Cache key wajib menyertakan identitas pengguna dan parameter pencarian/filter/paginasi yang memengaruhi hasil.
- Simpan cache di luar direktori publik agar file tidak dapat diakses langsung melalui browser.
- Gunakan nama file/key yang aman, misalnya hash dari cache key.
- Gunakan penulisan file yang aman, seperti file sementara lalu `rename()`, dan file locking bila diperlukan.
- Jangan menyimpan password, token, session ID, secret, atau data autentikasi ke cache.
- Jangan cache respons error atau data yang gagal diambil.
- Setelah create, update, delete, atau perubahan pin berhasil, invalidasi cache yang relevan untuk pengguna tersebut.
- TTL dan invalidasi adalah mekanisme pendukung Cache-Aside, bukan subtopik tambahan.
- Jangan menerapkan Write-Through, Write-Behind, Refresh-Ahead, atau pola caching lain.

Perilaku yang harus dapat dibuktikan:

- Request baca pertama tanpa cache valid menghasilkan `CACHE MISS`, mengambil data dari MySQL, lalu menyimpan hasilnya.
- Request baca berikutnya selama TTL menghasilkan `CACHE HIT`.
- Setelah data berubah, cache terkait dihapus/diinvalidasi sehingga pembacaan berikutnya mengambil data terbaru dari MySQL.
- Setelah TTL habis, data diambil kembali dari MySQL.

### 6.3 Subtopik 3 — Duplicate Filtering & Retention of Results (*At-Most-Once RPC Semantics*)

Untuk ranah Fault Tolerance / keandalan RPC, terapkan **Duplicate Filtering & Retention of Results** pada Note Server sesuai konsep *At-Most-Once Call Semantics* (tanpa menerapkan Retry Mechanism, Circuit Breaker, Failover, Replication, atau Load Balancing).

Ketentuan implementasi:

- Bedakan operasi **idempoten** (`notes.list`, `notes.get`) dari operasi **non-idempoten** (`notes.create`, `notes.update`, `notes.delete`, `notes.togglePin`).
- Frontend mengirim header `X-Request-Id` berisi nomor urut monotonik per sesi klien (misalnya `nm-<clientId>-seq-<N>`), yang diteruskan Main Server sebagai `id` pada request JSON-RPC 2.0.
- Untuk operasi non-idempoten, Note Server memeriksa apakah `(user_id, method, request_id)` sudah pernah dieksekusi sebelumnya di penyimpanan riwayat non-volatil (`be-noteme/storage/rpc-history/`).
- Jika belum pernah dieksekusi: jalankan operasi database, simpan hasil output secara atomik (`.tmp` + `LOCK_EX` + `rename()`) ke riwayat non-volatil dengan masa simpan (TTL, mis. 300 detik), lalu kembalikan hasil dengan `"duplicate_filtered": false`.
- Jika request duplikat diterima dengan parameter yang sama: **saring duplikat (*Duplicate Filtering*)**, jangan eksekusi ulang query tulis ke MySQL, dan **kembalikan hasil yang telah disimpan (*Retention of Results*)** dengan `"duplicate_filtered": true`.
- Jika `X-Request-Id` yang sama dikirim ulang dengan payload parameter yang berbeda: tolak secara aman dengan konflik HTTP `409` (`REQUEST_ID_CONFLICT`).
- Ruang kunci deduplikasi wajib diisolasi berdasarkan `user_id` dan tidak boleh menyimpan password, token, session ID, secret, atau isi catatan sensitif dalam teks biasa.

Skenario demonstrasi:

1. Jalankan Frontend, Main Server, dan Note Server.
2. Buat atau sematkan catatan dari frontend sambil mengamati header `X-Request-Id` di DevTools Network.
3. Tunjukkan hasil pertama (`"duplicate_filtered": false`) serta file riwayat di `be-noteme/storage/rpc-history/` dan log `dedup RETAIN` pada `note.log`.
4. Kirim ulang request yang persis sama (misalnya *Copy as fetch* di DevTools Console atau `curl` dengan `X-Request-Id` yang sama).
5. Tunjukkan respons mengembalikan hasil tersimpan (`"duplicate_filtered": true`), log `dedup DUPLICATE_FILTERED` pada `note.log`, dan data di MySQL terbukti tidak terduplikasi (*At-Most-Once*).

### 6.4 Batas ruang lingkup tiga subtopik

Untuk menjaga kepatuhan terhadap instruksi tugas dosen:

- Jumlah pilihan subtopik tetap **tepat tiga**: Synchronous RPC, Cache-Aside, dan Duplicate Filtering & Retention of Results (*At-Most-Once RPC*).
- Jangan menambahkan subtopik pilihan lain di laporan, kode, dokumentasi, atau materi demo tanpa persetujuan pengguna.
- Detail teknis pendukung boleh digunakan seperlunya, tetapi jelaskan sebagai bagian dari implementasi salah satu dari tiga subtopik terpilih.
- Jangan menyatakan JSON-RPC, TTL, cache invalidation, timeout, logging, atau error response sebagai pilihan subtopik terpisah.
- Jika materi resmi dosen menggunakan istilah atau pembagian berbeda, minta pengguna menyesuaikan nama pilihan berdasarkan materi tersebut; jangan mengarang bahwa istilah pilihan proyek ini pasti sama dengan nomenklatur resmi dosen.

---

## 7. Ruang lingkup fitur NoteMe

### 7.1 Fitur wajib

1. **Register**: pengguna membuat akun dengan nama, email, dan password.
2. **Login**: pengguna masuk menggunakan email dan password.
3. **Logout**: mengakhiri session.
4. **Session protection**: halaman dan endpoint privat hanya dapat digunakan pengguna yang sudah login.
5. **Dashboard**: menampilkan ringkasan dan catatan terbaru milik pengguna.
6. **Create Note**: membuat catatan baru.
7. **Read Note**: melihat daftar dan detail catatan.
8. **Update Note**: mengedit catatan.
9. **Delete Note**: menghapus catatan dengan konfirmasi yang sesuai.
10. **Search Note**: mencari catatan berdasarkan judul dan/atau isi.
11. **Category**: mengelompokkan catatan menggunakan kategori sederhana.
12. **REST API**: semua operasi browser terhadap data dilakukan melalui endpoint API Main Server.

### 7.2 Fitur tambahan jika waktu dan kebutuhan memungkinkan

- Pin/unpin catatan.
- Filter kategori.
- Pengurutan catatan berdasarkan tanggal dibuat atau diperbarui.
- Profil pengguna sederhana.
- Dark mode hanya jika sesuai `DESIGN.md`.

Jangan menambahkan fitur tambahan sebelum seluruh fitur wajib, API, RPC, Caching, dan Fault Tolerance berjalan baik.

### 7.3 Batasan data pengguna

- Setiap catatan wajib memiliki `user_id` pemilik.
- Pengguna hanya dapat melihat, mengubah, atau menghapus catatannya sendiri.
- Semua query detail/update/delete wajib menyertakan pembatas `user_id`.
- Jangan mengandalkan penyembunyian tombol di frontend sebagai kontrol keamanan.
- Uji akses silang menggunakan dua akun yang berbeda.

---

## 8. REST API publik

REST API disediakan oleh Main Server dan digunakan oleh frontend. Gunakan JSON untuk request dan response, serta HTTP status code yang sesuai.

Endpoint minimum:

| Method | Endpoint | Kegunaan |
|---|---|---|
| `POST` | `/api/register` | Mendaftarkan pengguna |
| `POST` | `/api/login` | Login pengguna |
| `POST` | `/api/logout` | Logout pengguna |
| `GET` | `/api/me` | Mendapatkan informasi pengguna aktif |
| `GET` | `/api/notes` | Mengambil daftar catatan |
| `GET` | `/api/notes/{id}` | Mengambil detail catatan |
| `POST` | `/api/notes` | Membuat catatan |
| `PUT` | `/api/notes/{id}` | Memperbarui catatan |
| `DELETE` | `/api/notes/{id}` | Menghapus catatan |

Endpoint tambahan untuk kategori, pin, atau statistik boleh dibuat jika memang diperlukan.

Ketentuan REST API:

- Validasi method HTTP, URL, content type, dan JSON body.
- Gunakan status HTTP yang sesuai, misalnya 200, 201, 400, 401, 403, 404, 405, 409, 422, 429 jika diperlukan, dan 500/503 untuk kegagalan server/layanan.
- Format respons konsisten, misalnya `{ "success": true, "message": "...", "data": ... }`.
- Untuk error, berikan kode dan pesan yang aman serta mudah dipahami.
- Jangan mengirim stack trace, query SQL, path server, secret, atau detail internal pada respons publik.
- Pastikan frontend menampilkan pesan error dari API secara aman.
- Jangan membuat endpoint CRUD catatan yang langsung mengakses database dari Main Server; jalurkan operasi catatan ke Note Server melalui RPC.
- Dokumentasikan endpoint, method, parameter, autentikasi, dan contoh respons pada `be-noteme/docs/API.md` serta halaman dokumentasi backend `GET /docs/api`. Dokumentasi harus selalu sesuai dengan implementasi aktual.

### 8.1 Dokumentasi API manual di backend (wajib)

Buat halaman dokumentasi API milik NoteMe yang dapat dibuka melalui browser pada:

- `GET /docs/api` — halaman dokumentasi API yang disajikan oleh Main Server.

Halaman ini merupakan dokumentasi manual buatan proyek sendiri, dengan pengalaman penggunaan yang rapi dan mudah dibaca seperti halaman dokumentasi API pada Scramble. **Scramble, Swagger UI, Swagger PHP, OpenAPI UI, atau generator/library dokumentasi API pihak ketiga tetap dilarang.** Jangan memasang package Composer, NPM package, CDN, atau library eksternal untuk menghasilkan halaman dokumentasi.

Implementasikan route dan rendering HTML halaman dokumentasi menggunakan PHP Native di Main Server. File CSS dan JavaScript halaman dokumentasi harus berada di `fe-noteme/` (misalnya `fe-noteme/css/api-docs.css` dan `fe-noteme/js/api-docs.js`) agar pemisahan frontend/backend tetap konsisten. Main Server boleh menyusun HTML melalui template PHP, tetapi jangan menaruh source CSS/JavaScript frontend di `be-noteme/`. Halaman tersebut bukan framework dan tidak boleh mengubah arsitektur REST API. Dokumentasi dapat ditulis manual dalam file PHP atau data PHP/JSON lokal yang dikelola bersama source code backend.

#### Isi minimum halaman `/docs/api`

1. **Informasi API**
   - Nama proyek: NoteMe.
   - Deskripsi singkat API dan tujuan penggunaannya.
   - Base URL Main Server, ditampilkan berdasarkan alamat server yang sedang digunakan atau contoh lokal yang jelas.
   - Format request/response: HTTP dan JSON.
   - Skema autentikasi yang digunakan, termasuk penggunaan PHP Session/cookie dan CSRF token jika berlaku.
   - Keterangan bahwa API catatan publik dilayani oleh Main Server, sedangkan operasi data catatan diteruskan secara internal ke Note Server melalui JSON-RPC.

2. **Pengelompokan endpoint**
   - Authentication: register, login, logout.
   - User/Profile: informasi pengguna aktif (`/api/me`).
   - Notes: list, detail, create, update, delete.
   - Tambahkan group Category, Pin, atau endpoint lain hanya jika endpoint tersebut benar-benar diimplementasikan.

3. **Dokumentasi detail untuk setiap endpoint REST**
   Setiap endpoint wajib memiliki informasi berikut:
   - HTTP method dan path lengkap.
   - Nama/fungsi dan deskripsi endpoint.
   - Apakah autentikasi diperlukan.
   - Header yang diperlukan, termasuk `Content-Type` dan CSRF header jika digunakan.
   - Path parameter, query parameter, dan request body: nama, tipe data, wajib/opsional, batasan/validasi, dan deskripsi.
   - Contoh request JSON yang dapat disalin.
   - Contoh cURL yang dapat disalin dan disesuaikan.
   - Contoh response sukses dalam JSON.
   - Contoh response error dalam JSON.
   - HTTP status code yang mungkin dikembalikan beserta kondisi penggunaannya.

4. **Format response yang konsisten**
   - Dokumentasikan bentuk response sukses dan error yang benar-benar digunakan backend.
   - Jika backend memakai envelope `{ "success": true, "message": "...", "data": ... }`, gunakan bentuk tersebut secara konsisten pada implementasi dan dokumentasi.
   - Jika terjadi perubahan kontrak response, perbarui endpoint terkait, halaman `/docs/api`, dan `be-noteme/docs/API.md` dalam perubahan yang sama.
   - Jangan menampilkan contoh field yang sebenarnya tidak dikirim oleh backend.

5. **Dokumentasi error**
   - Jelaskan format error, kode error aplikasi, pesan, dan HTTP status.
   - Sertakan contoh untuk validasi gagal, belum login, akses ditolak, data tidak ditemukan, konflik data, dan layanan internal tidak tersedia jika kondisi tersebut didukung.
   - Jangan menampilkan stack trace, query SQL, path server, credential, secret, signature, session ID, atau informasi sensitif.

6. **Dokumentasi JSON-RPC internal**
   - Sediakan bagian terpisah berlabel jelas seperti `Internal JSON-RPC (Main Server → Note Server)`.
   - Jelaskan bahwa JSON-RPC bukan API publik untuk dipanggil langsung oleh browser.
   - Dokumentasikan method RPC yang benar-benar tersedia, tujuan, parameter, tipe data, hasil sukses, dan kemungkinan error.
   - Sertakan contoh struktur JSON-RPC 2.0 dengan data dummy yang aman.
   - Jelaskan alur Main Server sebagai RPC client dan Note Server sebagai RPC server.
   - Jangan menampilkan nilai secret, HMAC signature nyata, token internal, credential database, atau instruksi yang dapat membocorkan konfigurasi rahasia.
   - Jangan menyediakan tombol `Try It` publik yang mengirim request langsung ke Note Server atau melewati autentikasi internal.

#### Fitur dan perilaku halaman dokumentasi

- Gunakan layout dokumentasi yang mudah dipindai: navigasi/sidebar kelompok endpoint, daftar endpoint, detail endpoint, blok kode, dan tombol salin jika diperlukan. Markup halaman dirender oleh Main Server, sedangkan CSS/JavaScript dokumentasi diletakkan di `fe-noteme/css/api-docs.css` dan `fe-noteme/js/api-docs.js`.
- Tampilkan method HTTP secara jelas, path endpoint, kebutuhan autentikasi, parameter, request, response, dan status code.
- Sediakan pencarian/filter endpoint jika dapat dibuat sederhana dengan JavaScript Vanilla.
- Sediakan tombol salin untuk contoh cURL dan JSON menggunakan Clipboard API native browser, dengan fallback yang wajar bila Clipboard API tidak tersedia.
- Halaman dokumentasi harus responsif dan mengikuti prinsip visual pada `DESIGN.md`. Main Server harus membangun URL stylesheet dan script menggunakan `FRONTEND_ASSET_BASE_URL` yang dikonfigurasi, misalnya `http://127.0.0.1:5500`. Jika `DESIGN.md` tidak mengatur tampilan halaman dokumentasi developer, gunakan tampilan dokumentasi yang konsisten dengan sistem desain NoteMe tanpa mengubah desain halaman aplikasi utama.
- Halaman dokumentasi boleh dibuka tanpa login untuk keperluan pengembangan dan demonstrasi, tetapi hanya boleh menampilkan informasi teknis yang aman. Jangan tampilkan catatan pengguna, data akun, secret, konfigurasi privat, atau log internal.
- Halaman dokumentasi tidak boleh mengubah data dan jangan mengirim request API otomatis hanya karena halaman dibuka.
- Jika membuat fitur `Try It Out` untuk REST API publik, jalankan hanya setelah pengguna menekan tombol secara eksplisit, gunakan Fetch API native, sertakan cookie/session dan CSRF token sesuai mekanisme backend, serta tampilkan request dan response dengan aman. Fitur ini opsional; jangan mengorbankan keamanan atau implementasi endpoint inti demi membuatnya.

#### Sumber dokumentasi dan pemeliharaan

- `be-noteme/docs/API.md` adalah dokumentasi tekstual/Markdown yang dapat dibaca di repository.
- `/docs/api` adalah halaman dokumentasi interaktif/manual yang disajikan oleh Main Server untuk browser.
- Keduanya wajib konsisten dan diperbarui setiap kali endpoint, parameter, autentikasi, response, status code, atau method RPC berubah.
- Dokumentasi harus ditulis berdasarkan implementasi aktual. Jangan mendokumentasikan endpoint atau method RPC yang belum tersedia.
- Bila memungkinkan, simpan definisi endpoint dalam struktur data PHP sederhana agar halaman dokumentasi lebih mudah dirawat, tetapi jangan membuat generator otomatis yang membutuhkan framework/library.
- Dokumentasi bukan pengganti validasi backend. Jangan mengandalkan keterangan di halaman dokumentasi sebagai kontrol keamanan.

#### Lokasi file yang disarankan

Gunakan struktur sederhana berikut dan sesuaikan dengan router yang dibuat:

```text
fe-noteme/
├── css/
│   └── api-docs.css           # styling halaman dokumentasi manual
└── js/
    └── api-docs.js           # pencarian, navigasi, copy code, optional try-out

be-noteme/
├── main-server/
│   ├── public/
│   │   └── index.php          # front controller, route GET /docs/api
│   └── src/
│       └── api_docs.php       # render halaman dokumentasi manual
└── docs/
    └── API.md                # dokumentasi endpoint dalam Markdown
```

Nama file boleh disesuaikan dengan struktur repository yang sudah ada, tetapi route `GET /docs/api` pada Main Server dan dokumentasi Markdown `be-noteme/docs/API.md` harus tersedia. Halaman dokumentasi API adalah bagian backend, bukan frontend utama di `fe-noteme/`. Jangan membuat file atau route dokumentasi duplikat yang membingungkan.

---

## 9. Database dan aturan akses data

Gunakan MySQL dan MySQLi. Semua query yang menerima input harus menggunakan prepared statements.

Skema awal minimum:

### Tabel `users`

- `id` — primary key, auto increment.
- `name` — nama pengguna.
- `email` — unik.
- `password` — password hash.
- `created_at` — waktu pembuatan akun.
- `updated_at` — waktu perubahan data jika diperlukan.

### Tabel `notes`

- `id` — primary key, auto increment.
- `user_id` — foreign key ke `users.id`.
- `title` — judul catatan.
- `content` — isi catatan.
- `category` — kategori catatan; dapat berupa string sederhana.
- `is_pinned` — status pin, default false.
- `created_at` — waktu pembuatan.
- `updated_at` — waktu pembaruan.

Buat file SQL untuk membuat database/tabel, index yang diperlukan, foreign key, dan data contoh secukupnya jika berguna untuk demo.

Aturan database:

- Gunakan InnoDB dan `utf8mb4`.
- Berikan unique constraint pada email.
- Berikan index pada `notes.user_id` dan kolom yang memang digunakan untuk pencarian/pengurutan.
- Gunakan transaksi database ketika satu operasi terdiri dari beberapa perubahan yang harus atomik.
- Tangani kegagalan query dan koneksi dengan benar.
- Jangan merangkai input pengguna langsung ke SQL.
- Pastikan penghapusan akun/catatan memiliki perilaku relasi yang ditentukan dengan jelas.
- Jangan simpan password dalam bentuk plaintext.

---

## 10. Autentikasi dan keamanan

- Gunakan `password_hash()` dan `password_verify()`.
- Regenerasi session ID setelah login berhasil.
- Terapkan cookie session dengan `HttpOnly`; gunakan `Secure` pada HTTPS; atur `SameSite` dengan tepat.
- Terapkan perlindungan CSRF untuk operasi yang mengubah data apabila autentikasi menggunakan cookie/session.
- Validasi dan normalisasi input di server; validasi JavaScript hanya untuk kenyamanan pengguna, bukan pengganti validasi backend.
- Escape output yang ditampilkan sebagai HTML untuk mencegah XSS. Jangan masukkan isi catatan mentah ke DOM menggunakan `innerHTML` tanpa sanitasi yang benar; utamakan `textContent`.
- Batasi panjang input dan validasi tipe data.
- Cegah SQL injection dengan MySQLi prepared statements.
- Jangan mempercayai `user_id`, role, atau status autentikasi yang dikirim dari browser.
- Jangan menyimpan kredensial database atau secret internal ke repository publik.
- Jangan menampilkan stack trace atau error PHP ke pengguna.
- Jangan mencatat isi catatan, password, cookie, token, atau secret pada log.
- Batasi akses Note Server dengan autentikasi internal. Jangan mengandalkan fakta bahwa port-nya tidak ditampilkan di UI.

---

## 11. Struktur direktori yang wajib digunakan

Periksa struktur proyek yang sudah ada terlebih dahulu. Arah akhir pemisahan source code harus menggunakan **dua folder utama saja** di root proyek: `fe-noteme/` dan `be-noteme/`. Jangan menaruh source code frontend atau backend di luar kedua folder tersebut.

Struktur yang disarankan:

```text
NoteMe/
├── AGENTS.md
├── DESIGN.md
├── README.md
├── .gitignore
│
├── fe-noteme/                       # FRONTEND: HTML, CSS, JavaScript saja
│   ├── index.html
│   ├── login.html
│   ├── register.html
│   ├── dashboard.html
│   ├── notes.html
│   ├── profile.html                 # jika fitur profil dibuat
│   ├── assets/
│   │   └── images/                  # aset lokal jika diperlukan
│   ├── css/
│   │   ├── style.css
│   │   └── api-docs.css             # styling dokumentasi API backend
│   └── js/
│       ├── config.js                # API_BASE_URL dan FRONTEND_ASSET_BASE_URL
│       ├── api.js                   # helper Fetch API
│       ├── auth.js
│       ├── app.js
│       └── api-docs.js              # pencarian dan tombol salin dokumentasi API
│
└── be-noteme/                       # BACKEND: PHP Native dan file backend
    ├── main-server/                 # PHP: REST API, auth, docs renderer, RPC client
    │   ├── public/
    │   │   └── index.php             # front controller; route REST dan GET /docs/api
    │   ├── config/
    │   │   └── config.example.php
    │   ├── api/
    │   │   ├── auth.php
    │   │   └── notes.php
    │   ├── services/
    │   │   ├── rpc_client.php
    │   │   └── fault_handler.php
    │   └── src/
    │       ├── database.php           # koneksi users bila diperlukan
    │       ├── helpers.php
    │       └── api_docs.php           # render dokumentasi manual
    │
    ├── note-server/                  # PHP: JSON-RPC, operasi catatan, Cache-Aside
    │   ├── public/
    │   │   └── index.php              # endpoint internal JSON-RPC
    │   ├── config/
    │   │   └── config.example.php
    │   └── src/
    │       ├── database.php
    │       ├── rpc_dispatcher.php
    │       ├── note_service.php
    │       ├── cache.php
    │       └── helpers.php
    │
    ├── database/
    │   └── noteme.sql
    ├── storage/
    │   ├── cache/
    │   └── logs/
    └── docs/
        ├── API.md
        └── DEMO-TESTING.md
```

Aturan struktur:

- `fe-noteme/` hanya berisi file frontend `.html`, `.css`, `.js`, dan aset statis. Jangan menaruh file `.php`, SQL, konfigurasi database, cache, atau secret di dalam folder ini. CSS/JavaScript untuk halaman dokumentasi API juga ditempatkan di folder ini.
- `be-noteme/` menampung seluruh implementasi PHP, konfigurasi backend, skema database, dokumentasi API, cache, dan log.
- `be-noteme/main-server/` dan `be-noteme/note-server/` harus tetap terpisah.
- Dokumentasi API manual `/docs/api` dirender oleh Main Server; aset CSS/JavaScript dokumentasinya tetap berada di `fe-noteme/css/` dan `fe-noteme/js/`.
- `be-noteme/storage/cache/` dan `be-noteme/storage/logs/` harus berada di luar document root kedua server.
- Konfigurasi contoh backend berada di masing-masing `be-noteme/main-server/config/` dan `be-noteme/note-server/config/`. File konfigurasi lokal atau rahasia tidak boleh di-commit; sediakan `config.example.php` yang tidak berisi credential nyata.
- `be-noteme/database/noteme.sql` adalah sumber skema database untuk instalasi.
- `be-noteme/docs/API.md` dan `be-noteme/docs/DEMO-TESTING.md` adalah dokumentasi backend/proyek.
- Jangan membuat salinan struktur frontend di backend atau menyalin endpoint API ke folder frontend.
- Jika file existing berada di lokasi lama, pindahkan secara terencana ke folder yang sesuai dan perbarui seluruh path/import/reference. Jangan meninggalkan dua versi file yang membingungkan.

Pastikan direktori storage, konfigurasi lokal, log, file cache, dan file berisi secret tidak dapat diakses secara publik dan dimasukkan ke `.gitignore`.
---

## 12. Konfigurasi dan cara menjalankan

Sediakan contoh konfigurasi yang jelas tanpa kredensial nyata.

- Ambil konfigurasi sensitif dari environment variable atau file konfigurasi lokal yang di-ignore Git.
- Jangan menambahkan parser `.env` pihak ketiga. Jika menggunakan environment variable, baca dengan `getenv()`.
- Dokumentasikan kebutuhan PHP extension yang benar-benar diperlukan, misalnya `mysqli` dan `json`.
- Dokumentasikan cara membuat database dari `be-noteme/database/noteme.sql`.
- Dokumentasikan `API_BASE_URL` dan `FRONTEND_ASSET_BASE_URL` pada `fe-noteme/js/config.js`.
- Dokumentasikan origin frontend yang diizinkan oleh CORS pada konfigurasi Main Server.
- Simpan stylesheet dan script halaman dokumentasi API di folder frontend (`fe-noteme/css/` dan `fe-noteme/js/`), sementara route dan rendering HTML dokumentasi tetap di PHP Main Server. Main Server harus membentuk URL aset menggunakan konfigurasi `FRONTEND_ASSET_BASE_URL`, bukan menyalin aset ke backend.
- Pastikan konfigurasi host Note Server dapat diubah tanpa mengubah kode bisnis.
- Jangan menganggap PHP built-in server sebagai server produksi.

Contoh pengembangan lokal menggunakan tiga terminal terpisah dari root `NoteMe/`:

**Terminal 1 — Frontend statis** (file yang disajikan tetap hanya HTML/CSS/JS):

```bash
php -S 127.0.0.1:5500 -t fe-noteme
```

**Terminal 2 — Main Server**:

```bash
php -S 127.0.0.1:8000 -t be-noteme/main-server/public be-noteme/main-server/public/index.php
```

**Terminal 3 — Note Server**:

```bash
php -S 127.0.0.1:8001 -t be-noteme/note-server/public be-noteme/note-server/public/index.php
```

Alamat lokal yang digunakan:

- Frontend: `http://127.0.0.1:5500`.
- REST API dan dokumentasi manual backend: `http://127.0.0.1:8000` dan `http://127.0.0.1:8000/docs/api`.
- Note Server internal: `http://127.0.0.1:8001` (jangan dipanggil langsung oleh browser).

Perintah Main Server dan Note Server di atas menggunakan `index.php` sebagai router/front controller untuk clean URL. Pastikan file router mengarahkan route API, route `GET /docs/api`, serta endpoint JSON-RPC ke handler yang benar, dan mengembalikan `false` untuk file statis yang memang perlu disajikan langsung. Jangan menyalin file CSS/JavaScript frontend ke folder backend.
---

## 13. Pengujian dan kriteria penerimaan

Jangan menyatakan proyek selesai sebelum pengujian penting di bawah ini dilakukan.

### 13.1 Fungsional aplikasi

- Register akun baru berhasil.
- Register email duplikat ditolak.
- Login dengan kredensial benar berhasil.
- Login dengan kredensial salah ditolak.
- Logout mengakhiri session.
- Pengguna yang belum login tidak dapat mengakses endpoint privat.
- Pengguna dapat membuat, membaca, mengubah, dan menghapus catatan.
- Pengguna dapat mencari catatan.
- Pengguna A tidak dapat membaca, mengubah, atau menghapus catatan Pengguna B.

### 13.2 REST API dan dokumentasi backend

- Route `GET /docs/api` dapat dibuka melalui browser dan menampilkan halaman dokumentasi manual.
- Halaman dokumentasi tidak membutuhkan Scramble, Swagger UI, OpenAPI UI, framework, atau library pihak ketiga.
- Semua endpoint REST API publik yang benar-benar tersedia tercantum pada halaman dokumentasi dan `be-noteme/docs/API.md`.
- Setiap dokumentasi endpoint memiliki method, path, autentikasi, parameter, contoh request, contoh response, dan HTTP status code.
- Contoh request/response pada dokumentasi sesuai dengan hasil endpoint aktual.
- Group JSON-RPC internal dibedakan dari REST API publik dan tidak membocorkan secret/signature/token.
- Tombol salin, pencarian, dan fitur dokumentasi lainnya berfungsi jika diimplementasikan.
- Halaman dokumentasi tidak menjalankan request yang mengubah data secara otomatis.
- Endpoint mengembalikan JSON yang valid.
- HTTP method dan status code sesuai.
- Request dengan body invalid ditangani dengan benar.
- Request tanpa autentikasi ke endpoint privat ditolak.
- Frontend pada origin yang diizinkan dapat memanggil REST API dengan cookie/session secara benar.
- CORS tidak menggunakan wildcard bersama credentials dan hanya mengizinkan origin frontend yang dikonfigurasi.
- Error tidak membocorkan detail internal.

### 13.3 RPC

- Main Server benar-benar mengirim request JSON-RPC melalui HTTP ke Note Server.
- Note Server menerima dan memvalidasi format JSON-RPC.
- Request method valid menghasilkan response yang sesuai.
- Method tidak dikenal atau parameter invalid menghasilkan JSON-RPC error.
- Request tanpa signature internal yang benar ditolak.
- Operasi catatan melalui frontend terbukti melewati RPC, bukan query langsung dari Main Server.

### 13.4 Caching

- Request pertama menghasilkan Cache MISS.
- Request berikutnya dalam TTL menghasilkan Cache HIT.
- Cache key memisahkan data antar pengguna.
- Setelah create/update/delete, cache terkait diinvalidasi.
- Setelah TTL habis, data diambil ulang dari MySQL.
- File cache tidak dapat diakses langsung melalui browser.

### 13.5 Fault Tolerance (Duplicate Filtering & Retention of Results)

- Operasi non-idempoten (`create`, `update`, `delete`, `togglePin`) menyimpan hasil eksekusi pertama di `be-noteme/storage/rpc-history/`.
- Pengiriman ulang request dengan `X-Request-Id` dan payload sama disaring oleh Note Server (`"duplicate_filtered": true`) tanpa mengeksekusi perubahan database dua kali.
- Penggunaan ulang `X-Request-Id` yang sama dengan payload berbeda ditolak dengan HTTP `409 Conflict`.
- Riwayat deduplikasi terisolasi antar-pengguna (`user_id`).
- Ketika Note Server mati, Main Server mengembalikan error terkontrol HTTP `503` dalam batas timeout tanpa crash.

### 13.6 Pemeriksaan kode

- Jalankan `php -l` untuk file PHP yang dibuat/diubah.
- Periksa console browser untuk error JavaScript.
- Periksa request/response API melalui browser DevTools atau `curl`.
- Periksa log Main Server dan Note Server untuk membuktikan Synchronous RPC, Cache HIT/MISS pada Cache-Aside, serta `dedup RETAIN` / `dedup DUPLICATE_FILTERED` pada Duplicate Filtering & Retention of Results.
- Uji tampilan pada ukuran desktop dan mobile sesuai `DESIGN.md`.

Jika pengujian tidak dapat dijalankan karena lingkungan tidak tersedia, sebutkan secara eksplisit apa yang belum diuji. Jangan mengarang hasil.

---

## 14. Dokumentasi yang harus dibuat

Buat atau perbarui `README.md` yang menjelaskan:

- Deskripsi dan tujuan NoteMe.
- Judul akademik proyek.
- Teknologi yang digunakan dan penegasan bahwa aplikasi dibuat Native tanpa framework.
- Arsitektur Main Server dan Note Server.
- Diagram/alur komunikasi REST API dan JSON-RPC.
- Penjelasan penerapan tepat tiga subtopik pilihan: Synchronous RPC, Cache-Aside, dan Duplicate Filtering & Retention of Results (*At-Most-Once RPC*).
- Struktur direktori yang memisahkan `fe-noteme/` (HTML/CSS/JavaScript) dan `be-noteme/` (PHP/MySQL).
- Peran Main Server dan Note Server di dalam `be-noteme/`.
- Persyaratan instalasi dan konfigurasi frontend, Main Server, dan Note Server.
- Cara membuat database dan menjalankan dua server.
- Daftar endpoint REST API beserta method, path, autentikasi, parameter, contoh request/response, dan HTTP status code.
- Penjelasan bahwa halaman dokumentasi manual backend tersedia pada `GET /docs/api` tanpa Scramble/Swagger UI/library pihak ketiga.
- Dokumentasi method JSON-RPC internal, contoh request/response, dan batasan akses Main Server → Note Server.
- Contoh request/response JSON-RPC.
- Skenario pengujian dan cara mendemonstrasikan tepat tiga subtopik pilihan: Synchronous RPC, Cache-Aside, dan Duplicate Filtering & Retention of Results (*At-Most-Once RPC*).

Buat `be-noteme/docs/DEMO-TESTING.md` berisi langkah demo berurutan untuk tepat tiga subtopik: menunjukkan Synchronous RPC request-response, Cache-Aside melalui Cache HIT/MISS dan invalidasi, serta Duplicate Filtering & Retention of Results dengan mengirim request tulis duplikat ber-`X-Request-Id` sama dan membuktikan eksekusi *At-Most-Once*. Jangan menambahkan demo Retry Mechanism, Circuit Breaker, Failover, Replication, atau strategi lain sebagai subtopik tambahan.

---

## 15. Cara Codex bekerja pada repository ini

Saat menerima tugas pengembangan:

1. Baca `AGENTS.md` ini dan `DESIGN.md`.
2. Periksa struktur proyek, file yang sudah ada, dan implementasi saat ini.
3. Pastikan source code frontend berada di `fe-noteme/` dan source code backend berada di `be-noteme/`.
4. Identifikasi tujuan tugas dan bagian yang terdampak.
5. Buat perubahan sekecil mungkin tetapi lengkap; jangan merusak fitur yang sudah berjalan.
6. Jaga pemisahan `fe-noteme/`, `be-noteme/main-server/`, dan `be-noteme/note-server/`.
7. Pastikan seluruh request data dari frontend menuju REST API Main Server; frontend tidak boleh mengakses Note Server atau MySQL secara langsung.
8. Pastikan semua operasi catatan dari Main Server menuju Note Server lewat JSON-RPC.
9. Pastikan Caching dan Fault Tolerance benar-benar terhubung ke alur aplikasi, bukan hanya contoh kode yang tidak dipakai.
10. Jalankan pemeriksaan sintaks dan pengujian yang relevan setelah perubahan.
11. Perbarui dokumentasi bila endpoint, konfigurasi, arsitektur, atau cara menjalankan berubah.
12. Di akhir pekerjaan, rangkum file yang diubah, fitur yang selesai, pengujian yang dijalankan, hasilnya, dan hal yang masih belum selesai.

Jangan:

- Mengganti teknologi menjadi framework.
- Menghapus atau mengabaikan `DESIGN.md`.
- Membuat mockup tombol/fitur yang tidak berfungsi lalu menganggapnya selesai.
- Membuat RPC palsu yang sebenarnya hanya memanggil fungsi lokal di proses yang sama.
- Membuat Caching yang tidak digunakan oleh request aplikasi.
- Membuat deduplikasi palsu yang tetap mengeksekusi query `INSERT`/`UPDATE` dua kali ke database.
- Mengambil jalan pintas dengan membuat Main Server mengakses tabel `notes` secara langsung.
- Mengorbankan keamanan pemisahan data pengguna demi mempermudah demo.
- Mengklaim dua server berjalan di mesin berbeda jika kenyataannya hanya dua proses pada satu komputer.

---

## 16. Definisi selesai (Definition of Done)

NoteMe dapat dianggap memenuhi rancangan tugas apabila:

- Source code terpisah tegas: `fe-noteme/` berisi HTML/CSS/JavaScript saja dan `be-noteme/` berisi PHP Native/backend saja.
- Aplikasi berjalan dengan PHP Native dan JavaScript Vanilla tanpa framework/library pihak ketiga.
- Register, Login, Logout, Dashboard, dan CRUD catatan berfungsi.
- MySQL menyimpan data pengguna dan catatan dengan relasi yang benar.
- Frontend statis pada `fe-noteme/` menggunakan REST API pada Main Server di `be-noteme/`.
- Main Server tidak menyimpan atau menjadi lokasi source code frontend.
- Halaman dokumentasi API manual dapat dibuka melalui `GET /docs/api` dan dibangun hanya dengan PHP/HTML/CSS/JavaScript Native.
- Dokumentasi REST API dan JSON-RPC tersedia di halaman backend serta `be-noteme/docs/API.md`, lengkap dan sesuai implementasi aktual.
- Main Server dan Note Server berjalan sebagai dua proses layanan terpisah.
- Main Server memanggil Note Server menggunakan JSON-RPC 2.0 melalui HTTP.
- Note Server menjalankan operasi catatan dan membatasi data berdasarkan pemilik.
- Caching file JSON menunjukkan Cache HIT, Cache MISS, TTL, dan invalidasi.
- Tepat tiga subtopik pilihan telah diterapkan: Synchronous RPC, Cache-Aside, dan Duplicate Filtering & Retention of Results (*At-Most-Once RPC*).
- Duplicate Filtering & Retention of Results menyaring request non-idempoten duplikat menggunakan riwayat non-volatil tanpa eksekusi ganda; tidak ada strategi Fault Tolerance tambahan seperti Retry Mechanism.
- Kegagalan operasi tulis tidak pernah dilaporkan sebagai keberhasilan.
- Pengujian dan skenario demonstrasi RPC, Caching, serta Fault Tolerance terdokumentasi.
- Seluruh tampilan mengikuti `DESIGN.md`.

**Prioritas tertinggi:** Native technology, keamanan data pengguna, pemisahan Main Server dan Note Server, serta implementasi nyata RPC, Caching, dan Fault Tolerance. Fitur tambahan hanya dikerjakan setelah kriteria utama terpenuhi.
