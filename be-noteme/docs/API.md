# Dokumentasi API NoteMe (`be-noteme/docs/API.md`)

- **Base URL Main Server (Publik):** `http://127.0.0.1:8000`
- **Halaman Dokumentasi Manual Interaktif:** `GET http://127.0.0.1:8000/docs/api` (dirender oleh PHP Native Main Server tanpa Scramble/Swagger/library pihak ketiga)
- **Format Pesan:** `HTTP` & `application/json; charset=utf-8`
- **Autentikasi:** Cookie PHP Session (`HttpOnly`, `SameSite=Lax`). Request dari browser lintas port wajib memakai `credentials: "include"`.
- **Proteksi CSRF:** Setiap request yang mengubah data (`POST /api/logout`, `PUT /api/me`, `POST /api/notes`, `PUT /api/notes/{id}`, `DELETE /api/notes/{id}`, `POST /api/notes/{id}/pin`) wajib menyertakan header `X-CSRF-Token` yang diperoleh dari `POST /api/login` atau `GET /api/me`.
- **Idempotensi & Deduplikasi (`X-Request-Id`):** Pada operasi tulis catatan (`POST`, `PUT`, `DELETE` di `/api/notes*`), klien mengirim header `X-Request-Id` berisi nomor urut monotonik (mis. `nm-a1b2c3d4-seq-1`). Main Server meneruskan ID tersebut sebagai `id` JSON-RPC ke Note Server untuk menjalankan **Duplicate Filtering & Retention of Results (*At-Most-Once RPC Semantics*)**.

## Format Envelope Response

- **Sukses:**
  ```json
  {
    "success": true,
    "message": "OK",
    "data": {}
  }
  ```
- **Error:**
  ```json
  {
    "success": false,
    "error": {
      "code": "KODE_ERROR",
      "message": "Pesan kesalahan yang aman untuk ditampilkan"
    }
  }
  ```

---

## 1. Authentication

### `POST /api/register`
Mendaftarkan akun pengguna baru.
- **Auth:** Tidak diperlukan
- **Header:** `Content-Type: application/json`
- **Body JSON:**
  - `name` (`string`, wajib, 2–80 karakter UTF-8)
  - `email` (`string`, wajib, format email valid, maks. 190 karakter, unik)
  - `password` (`string`, wajib, 8–72 karakter)
- **Contoh Request:**
  ```json
  {"name":"Ayu Lestari","email":"ayu@example.test","password":"password123"}
  ```
- **Contoh Response Sukses (`201 Created`):**
  ```json
  {"success":true,"message":"Akun berhasil dibuat.","data":null}
  ```
- **Contoh Response Error (`409 Conflict`):**
  ```json
  {"success":false,"error":{"code":"EMAIL_EXISTS","message":"Email tersebut sudah terdaftar."}}
  ```
- **Status HTTP:** `201`, `400`, `409`, `415`, `422`

### `POST /api/login`
Autentikasi pengguna, regenerasi session ID, dan pembuatan CSRF token.
- **Auth:** Tidak diperlukan
- **Header:** `Content-Type: application/json`
- **Body JSON:** `email` (`string`, wajib), `password` (`string`, wajib)
- **Contoh Request:**
  ```json
  {"email":"ayu@example.test","password":"password123"}
  ```
- **Contoh Response Sukses (`200 OK`):**
  ```json
  {
    "success": true,
    "message": "Login berhasil.",
    "data": {
      "user": {"id": 1, "name": "Ayu Lestari", "email": "ayu@example.test"},
      "csrf_token": "e8b7c1a9f3d2..."
    }
  }
  ```
- **Contoh Response Error (`401 Unauthorized`):**
  ```json
  {"success":false,"error":{"code":"INVALID_CREDENTIALS","message":"Email atau password salah."}}
  ```
- **Status HTTP:** `200`, `400`, `401`, `415`, `422`

### `POST /api/logout`
Mengakhiri session pengguna aktif dan menghapus cookie session.
- **Auth:** PHP Session + `X-CSRF-Token`
- **Contoh Response Sukses (`200 OK`):**
  ```json
  {"success":true,"message":"Logout berhasil.","data":null}
  ```
- **Status HTTP:** `200`, `401`, `403`

---

## 2. User / Profile

### `GET /api/me`
Mengambil informasi pengguna yang sedang login beserta `csrf_token`.
- **Auth:** PHP Session
- **Contoh Response Sukses (`200 OK`):**
  ```json
  {
    "success": true,
    "message": "OK",
    "data": {
      "user": {"id": 1, "name": "Ayu Lestari", "email": "ayu@example.test"},
      "csrf_token": "e8b7c1a9f3d2..."
    }
  }
  ```
- **Status HTTP:** `200`, `401`

### `PUT /api/me`
Memperbarui nama pengguna dan secara opsional mengganti password.
- **Auth:** PHP Session + `X-CSRF-Token`
- **Header:** `Content-Type: application/json`, `X-CSRF-Token`
- **Body JSON:**
  - `name` (`string`, wajib, 2–80 karakter UTF-8)
  - `current_password` (`string`, opsional, wajib diisi jika `new_password` diisi, maks. 72 karakter)
  - `new_password` (`string`, opsional, 8–72 karakter)
- **Status HTTP:** `200`, `401`, `403`, `422` (`VALIDATION_ERROR` / `CURRENT_PASSWORD_INVALID`)

---

## 3. Notes (Diteruskan ke Note Server melalui Synchronous JSON-RPC 2.0)

Main Server tidak pernah mengakses tabel `notes` secara langsung. Setiap endpoint di bawah ini memverifikasi session/CSRF pengguna lalu memanggil Note Server secara sinkron.

### `GET /api/notes` *(Operasi Idempoten — Cache-Aside)*
Mengambil daftar catatan milik pengguna aktif dengan dukungan Cache-Aside (TTL 60 detik).
- **Auth:** PHP Session
- **Query Parameter Opsional:** `q` (`string`, maks. 160 karakter, pencarian literal dengan wildcard `LIKE` ter-escape), `category` (`string`, maks. 60 karakter, filter kategori eksak)
- **Contoh Response Sukses (`200 OK`):**
  ```json
  {
    "success": true,
    "message": "OK",
    "data": {
      "notes": [
        {
          "id": 10,
          "title": "Ringkasan JSON-RPC",
          "content": "Main Server memanggil Note Server secara sinkron.",
          "category": "Belajar",
          "is_pinned": 1,
          "created_at": "2026-12-27 09:00:00",
          "updated_at": "2026-12-27 09:15:00"
        }
      ],
      "count": 1,
      "cache": "HIT",
      "user_id": 1
    }
  }
  ```
- **Status HTTP:** `200`, `401`, `422`, `503` (`NOTE_SERVICE_UNAVAILABLE`)

### `GET /api/notes/{id}` *(Operasi Idempoten — Cache-Aside)*
Mengambil detail satu catatan milik pengguna aktif.
- **Auth:** PHP Session
- **Path Parameter:** `id` (`integer >= 1`)
- **Status HTTP:** `200`, `401`, `404`, `503`

### `POST /api/notes` *(Operasi Non-Idempoten — At-Most-Once Deduplication)*
Membuat catatan baru, menyimpan output di *non-volatile RPC history* (`be-noteme/storage/rpc-history/`), dan menginvalidasi cache milik pengguna aktif. Jika request dengan `X-Request-Id` dan payload yang sama dikirim ulang, Note Server menyaring duplikat (*Duplicate Filtering*) dan mengembalikan hasil tersimpan (*Retention of Results*) tanpa mengeksekusi `INSERT` kedua kali.
- **Auth:** PHP Session + `X-CSRF-Token`
- **Header:** `Content-Type: application/json`, `X-CSRF-Token`, `X-Request-Id` (opsional, 4–80 karakter `[A-Za-z0-9._:-]`)
- **Body JSON:** `title` (`string`, wajib, 1–160 karakter), `content` (`string`, opsional, maks 50.000 karakter), `category` (`string`, opsional, maks 60 karakter, default `"Personal"`)
- **Contoh Response Eksekusi Pertama (`201 Created`):**
  ```json
  {
    "success": true,
    "message": "Catatan dibuat.",
    "data": {"id": 11, "duplicate_filtered": false, "request_id": "nm-a1b2c3d4-seq-1"}
  }
  ```
- **Contoh Response Transmisi Duplikat (`200 OK`):**
  ```json
  {
    "success": true,
    "message": "Permintaan duplikat disaring (hasil tersimpan dikembalikan).",
    "data": {"id": 11, "duplicate_filtered": true, "request_id": "nm-a1b2c3d4-seq-1"}
  }
  ```
- **Status HTTP:** `201`, `200` (duplikat tersaring), `400`, `401`, `403`, `409` (`REQUEST_ID_CONFLICT`), `415`, `422`, `503`

### `PUT /api/notes/{id}` *(Operasi Non-Idempoten — At-Most-Once Deduplication)*
Memperbarui catatan milik pengguna aktif (mempertahankan `is_pinned` lama bila tidak dikirim) dengan deduplikasi `X-Request-Id` dan invalidasi cache.
- **Auth:** PHP Session + `X-CSRF-Token`
- **Header:** `Content-Type: application/json`, `X-CSRF-Token`, `X-Request-Id` (opsional)
- **Status HTTP:** `200`, `400`, `401`, `403`, `404`, `409`, `415`, `422`, `503`

### `DELETE /api/notes/{id}` *(Operasi Non-Idempoten — At-Most-Once Deduplication)*
Menghapus catatan milik pengguna aktif. Jika request hapus dengan `X-Request-Id` yang sama diterima ulang, Note Server mengembalikan hasil tersimpan `{"deleted": true, "duplicate_filtered": true}` (`200 OK`) dari *rpc-history* alih-alih gagal `404`.
- **Auth:** PHP Session + `X-CSRF-Token`
- **Header:** `X-CSRF-Token`, `X-Request-Id` (opsional)
- **Status HTTP:** `200`, `401`, `403`, `404`, `409`, `503`

### `POST /api/notes/{id}/pin` *(Operasi Non-Idempoten — At-Most-Once Deduplication)*
Membalik (*toggle*) status `is_pinned` sekali saja untuk `X-Request-Id` yang sama (mencegah pin terbalik dua kali pada klik ganda / retransmisi).
- **Auth:** PHP Session + `X-CSRF-Token`
- **Header:** `X-CSRF-Token`, `X-Request-Id` (opsional)
- **Status HTTP:** `200`, `401`, `403`, `404`, `409`, `503`

---

## 4. Internal JSON-RPC (Main Server → Note Server)

Endpoint `POST http://127.0.0.1:8001/rpc` **bukan API publik** dan tidak boleh dipanggil langsung oleh browser. Setiap request ditandatangani oleh Main Server menggunakan header `X-NoteMe-Timestamp` (berlaku maks. 60 detik) dan `X-NoteMe-Signature` (`HMAC-SHA256` atas `<timestamp>.<raw_json_body>`).

| Method RPC | Sifat Operasi | Parameter (`params`) | Hasil (`result`) |
|---|---|---|---|
| `notes.list` | Idempoten (Cache-Aside) | `user_id`, `q`, `category` | `{"notes":[...],"count":N,"cache":"MISS\|HIT","user_id":id}` |
| `notes.get` | Idempoten (Cache-Aside) | `user_id`, `id` | `{"note":{...},"cache":"MISS\|HIT","user_id":id}` |
| `notes.create` | Non-Idempoten (At-Most-Once) | `user_id`, `title`, `content`, `category` | `{"id":newId,"duplicate_filtered":bool,"request_id":"..."}` |
| `notes.update` | Non-Idempoten (At-Most-Once) | `user_id`, `id`, `title`, `content`, `category`, `is_pinned`? | `{"updated":true,"is_pinned":bool,"duplicate_filtered":bool,"request_id":"..."}` |
| `notes.delete` | Non-Idempoten (At-Most-Once) | `user_id`, `id` | `{"deleted":true,"duplicate_filtered":bool,"request_id":"..."}` |
| `notes.togglePin` | Non-Idempoten (At-Most-Once) | `user_id`, `id` | `{"is_pinned":bool,"duplicate_filtered":bool,"request_id":"..."}` |

Kode Error JSON-RPC: `-32600` (Invalid Request), `-32601` (Method Not Found), `-32602` (Invalid Params), `-32001` (Unauthorized Signature/Timestamp), `-32004` (Note Not Found), `-32009` (Duplicate Request ID Payload Conflict), `-32603` (Internal Error).
