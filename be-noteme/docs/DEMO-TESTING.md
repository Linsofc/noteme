# Skenario demo dan pengujian NoteMe

## Persiapan

1. Pastikan PHP 8.1+ dengan ekstensi `mysqli`, `curl`, `json`, dan `mbstring`, serta MySQL aktif.
2. Import `be-noteme/database/noteme.sql` melalui phpMyAdmin.
3. Salin `config.example.php` menjadi `config.local.php` pada kedua folder config. Isi akses DB yang sama, lalu set `rpc_secret` menjadi string acak identik di kedua file. Atur `frontend_origin`, `frontend_asset_base_url`, dan `note_server_url` Main Server seperlunya. File `config.local.php` diabaikan Git.
4. Jalankan tiga terminal dari root:
   - Frontend: `php -S 127.0.0.1:5500 -t fe-noteme`
   - Main Server: `php -S 127.0.0.1:8000 -t be-noteme/main-server/public be-noteme/main-server/public/index.php`
   - Note Server: `php -S 127.0.0.1:8001 -t be-noteme/note-server/public be-noteme/note-server/public/index.php`
5. Buka `http://127.0.0.1:5500`, daftar akun, lalu login. API manual: `http://127.0.0.1:8000/docs/api`.

## Synchronous RPC (request-response)

1. Buat catatan dari frontend.
2. Buktikan Main Server mengirim HTTP JSON-RPC secara sinkron ke Note Server; lihat request server PHP dan `be-noteme/storage/logs/note.log` (event cache tersedia di sana).
3. Uji request publik melalui browser DevTools atau `curl`; browser hanya mengakses port Main Server.

## Cache-Aside

1. Buka daftar catatan pertama kali. Note Server membaca MySQL dan mencatat `cache MISS`.
2. Muat daftar yang sama sebelum TTL 60 detik berakhir; log Note Server menunjukkan `cache HIT`.
3. Ubah atau hapus catatan; cache user tersebut diinvalidasi. Pembacaan berikutnya menghasilkan MISS dan data terbaru.
4. File cache berada di `be-noteme/storage/cache`, di luar document root.

## Retry Mechanism

1. Dengan Note Server aktif, jalankan request daftar catatan dan pastikan normal.
2. Hentikan proses Note Server.
3. Jalankan pembacaan catatan melalui aplikasi. Main Server memakai timeout dan maksimal tiga percobaan untuk kegagalan transport; lihat `be-noteme/storage/logs/main.log`.
4. Pastikan REST mengembalikan 503 terkontrol. Operasi tulis tidak diulang setelah kegagalan transport yang hasilnya tidak pasti.
5. Jalankan kembali Note Server dan pastikan pembacaan pulih.

## Batas verifikasi

Lakukan juga uji dua akun untuk memastikan ID catatan lintas pengguna tidak dapat dibaca, diubah, atau dihapus. Hapus cache/log lokal jika diperlukan sebelum demo. Sesuaikan origin jika frontend disajikan dari host/port lain.
