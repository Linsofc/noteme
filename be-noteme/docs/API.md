# Dokumentasi API NoteMe (`be-noteme/docs/API.md`)

- **Base URL Main Server (Publik):** `http://127.0.0.1:8000`
- **Halaman Dokumentasi Manual Interaktif:** `GET http://127.0.0.1:8000/docs/api` (dirender oleh PHP Native Main Server tanpa Scramble/Swagger/library pihak ketiga)
- **Format Pesan:** `HTTP` & `application/json; charset=utf-8`
- **Autentikasi:** Cookie PHP Session (`HttpOnly`, `SameSite=Lax`). Request dari browser lintas port wajib memakai `credentials: "include"`.
- **Proteksi CSRF:** Setiap request yang mengubah data (`POST /api/logout`, `PUT /api/me`, `POST /api/notes`, `PUT /api/notes/{id}`, `DELETE /api/notes/{id}`, `POST /api/notes/{id}/pin`) wajib menyertakan header `X-CSRF-Token` yang diperoleh dari `POST /api/login` atau `GET /api/me`.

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
Mengakhiri session pengguna aktif.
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
- **Contoh Request:**
  ```json
  {"name":"Ayu Pratama","current_password":"password123","new_password":"passwordBaru99"}
  ```
- **Contoh Response Sukses (`200 OK`):**
  ```json
  {
    "success": true,
    "message": "Profil diperbarui.",
    "data": {"user": {"id": 1, "name": "Ayu Pratama", "email": "ayu@example.test"}}
  }
  ```
- **Status HTTP:** `200`, `401`, `403`, `422` (`VALIDATION_ERROR` / `CURRENT_PASSWORD_INVALID`)

---

## 3. Notes (Diteruskan ke Note Server melalui Synchronous JSON-RPC 2.0)

Main Server tidak pernah mengakses tabel `notes` secara langsung. Setiap endpoint di bawah ini memverifikasi session/CSRF pengguna lalu memanggil Note Server secara sinkron.

### `GET /api/notes`
Mengambil daftar catatan milik pengguna aktif (mendukung pencarian & filter kategori, Cache-Aside TTL 60 detik, dan Retry Mechanism maksimal 3 percobaan).
- **Auth:** PHP Session
- **Query Parameter Opsional:** `q` (`string`, maks. 160 karakter, pencarian literal pada judul/isi dengan wildcard `LIKE` ter-escape), `category` (`string`, maks. 60 karakter, filter kategori eksak)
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
          "created_at": "2026-12-16 09:00:00",
          "updated_at": "2026-12-16 09:15:00"
        }
      ],
      "count": 1,
      "cache": "HIT",
      "user_id": 1
    }
  }
  ```
- **Status HTTP:** `200`, `401`, `503` (`NOTE_SERVICE_UNAVAILABLE`)

### `GET /api/notes/{id}`
Mengambil detail satu catatan milik pengguna aktif (menggunakan Cache-Aside detail per catatan).
- **Auth:** PHP Session
- **Path Parameter:** `id` (`integer >= 1`)
- **Contoh Response Sukses (`200 OK`):**
  ```json
  {
    "success": true,
    "message": "OK",
    "data": {
      "note": {
        "id": 10,
        "title": "Ringkasan JSON-RPC",
        "content": "Main Server memanggil Note Server secara sinkron.",
        "category": "Belajar",
        "is_pinned": 1,
        "created_at": "2026-12-16 09:00:00",
        "updated_at": "2026-12-16 09:15:00"
      },
      "cache": "MISS",
      "user_id": 1
    }
  }
  ```
- **Contoh Response Error (`404 Not Found`):**
  ```json
  {"success":false,"error":{"code":"NOT_FOUND","message":"Catatan tidak ditemukan."}}
  ```
- **Status HTTP:** `200`, `401`, `404`, `503`

### `POST /api/notes`
Membuat catatan baru dan menginvalidasi cache milik pengguna aktif.
- **Auth:** PHP Session + `X-CSRF-Token`
- **Header:** `Content-Type: application/json`, `X-CSRF-Token`
- **Body JSON:** `title` (`string`, wajib, 1–160 karakter), `content` (`string`, opsional, maks 50.000 karakter), `category` (`string`, opsional, maks 60 karakter, default `"Personal"`)
- **Contoh Request:**
  ```json
  {"title":"Ide Proyek","content":"Catat skenario pengujian sistem terdistribusi.","category":"Ide"}
  ```
- **Contoh Response Sukses (`201 Created`):**
  ```json
  {"success":true,"message":"Catatan dibuat.","data":{"id":11}}
  ```
- **Status HTTP:** `201`, `400`, `401`, `403`, `415`, `422`, `503`

### `PUT /api/notes/{id}`
Memperbarui catatan milik pengguna aktif dan menginvalidasi cache pengguna. Apabila `is_pinned` tidak dikirim, nilai `is_pinned` sebelumnya di database tetap dipertahankan.
- **Auth:** PHP Session + `X-CSRF-Token`
- **Header:** `Content-Type: application/json`, `X-CSRF-Token`
- **Body JSON:** `title` (wajib, maks 160), `content` (opsional, maks 50.000), `category` (opsional, maks 60), `is_pinned` (opsional, boolean atau `0`/`1`)
- **Contoh Request:**
  ```json
  {"title":"Ide Proyek (Final)","content":"Tambahkan uji dua akun.","category":"Ide"}
  ```
- **Contoh Response Sukses (`200 OK`):**
  ```json
  {"success":true,"message":"Catatan diperbarui.","data":{"updated":true,"is_pinned":true}}
  ```
- **Status HTTP:** `200`, `400`, `401`, `403`, `404`, `415`, `422`, `503`

### `DELETE /api/notes/{id}`
Menghapus catatan milik pengguna aktif dan menginvalidasi cache pengguna.
- **Auth:** PHP Session + `X-CSRF-Token`
- **Contoh Response Sukses (`200 OK`):**
  ```json
  {"success":true,"message":"Catatan dihapus.","data":{"deleted":true}}
  ```
- **Status HTTP:** `200`, `401`, `403`, `404`, `503`

### `POST /api/notes/{id}/pin`
Membalik (*toggle*) status `is_pinned` pada catatan milik pengguna aktif dan menginvalidasi cache pengguna.
- **Auth:** PHP Session + `X-CSRF-Token`
- **Contoh Response Sukses (`200 OK`):**
  ```json
  {"success":true,"message":"Status pin diperbarui.","data":{"is_pinned":true}}
  ```
- **Status HTTP:** `200`, `401`, `403`, `404`, `503`

---

## 4. Internal JSON-RPC (Main Server → Note Server)

Endpoint `POST http://127.0.0.1:8001/rpc` **bukan API publik** dan tidak boleh dipanggil langsung oleh browser. Setiap request ditandatangani oleh Main Server menggunakan header `X-NoteMe-Timestamp` (berlaku maks. 60 detik) dan `X-NoteMe-Signature` (`HMAC-SHA256` atas `<timestamp>.<raw_json_body>`).

| Method RPC | Parameter (`params`) | Hasil (`result`) |
|---|---|---|
| `notes.list` | `user_id` (int), `q` (string), `category` (string) | `{"notes":[...],"count":N,"cache":"MISS\|HIT","user_id":id}` |
| `notes.get` | `user_id` (int), `id` (int) | `{"note":{...},"cache":"MISS\|HIT","user_id":id}` |
| `notes.create` | `user_id` (int), `title` (string), `content` (string), `category` (string) | `{"id":newId}` |
| `notes.update` | `user_id` (int), `id` (int), `title` (string), `content` (string), `category` (string), `is_pinned`? (bool) | `{"updated":true,"is_pinned":bool}` |
| `notes.delete` | `user_id` (int), `id` (int) | `{"deleted":true}` |
| `notes.togglePin` | `user_id` (int), `id` (int) | `{"is_pinned":bool}` |

Contoh Request JSON-RPC 2.0:
```json
{"jsonrpc":"2.0","method":"notes.get","params":{"user_id":12,"id":4},"id":"demo-001"}
```

Contoh Response JSON-RPC 2.0:
```json
{"jsonrpc":"2.0","result":{"note":{"id":4,"title":"Contoh","content":"Isi","category":"Personal","is_pinned":0,"created_at":"2026-12-16 08:00:00","updated_at":"2026-12-16 08:00:00"},"cache":"MISS","user_id":12},"id":"demo-001"}
```

Kode Error JSON-RPC: `-32600` (Invalid Request), `-32601` (Method Not Found), `-32602` (Invalid Params), `-32001` (Unauthorized Signature/Timestamp), `-32004` (Note Not Found), `-32603` (Internal Error).
