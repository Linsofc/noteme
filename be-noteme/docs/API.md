# NoteMe REST API

Base URL lokal: `http://127.0.0.1:8000`. Format HTTP/JSON. Session memakai cookie PHP; browser harus menggunakan `credentials: "include"`. Ambil `csrf_token` dari `GET /api/me` atau response login dan sertakan sebagai `X-CSRF-Token` pada logout dan operasi tulis.

Envelope sukses: `{ "success": true, "message": "...", "data": ... }`. Envelope gagal: `{ "success": false, "error": { "code": "...", "message": "..." } }`.

## Authentication

| Method | Path | Auth | Kegunaan/status |
|---|---|---|---|
| POST | `/api/register` | Tidak | Body `name` (2–80), `email`, `password` (min 8). 201, 409 email terpakai, 422 validasi. |
| POST | `/api/login` | Tidak | Body `email`, `password`. 200 dengan user dan csrf_token; 401 kredensial salah. |
| POST | `/api/logout` | Session + CSRF | Header `X-CSRF-Token`. 200; 401/403 jika gagal autentikasi/token. |

Contoh register: `{"name":"Ayu","email":"ayu@example.test","password":"password123"}`.

## User

| Method | Path | Auth | Kegunaan/status |
|---|---|---|---|
| GET | `/api/me` | Session | Mengembalikan user dan csrf_token; 401 belum login. |
| PUT | `/api/me` | Session + CSRF | Body `name` wajib (2–80); opsional `current_password` dan `new_password` (minimal 8). 200, 401, 403, 422. |

## Notes

Semua catatan dibatasi pada pemilik dari session. Main Server meminta Note Server lewat JSON-RPC; tidak melakukan query tabel notes.

| Method | Path | Auth | Parameter/body | Status |
|---|---|---|---|---|
| GET | `/api/notes` | Session | Query `q`, `category` opsional | 200, 401, 503 |
| GET | `/api/notes/{id}` | Session | ID positif | 200, 401, 404, 503 |
| POST | `/api/notes` | Session + CSRF | `title` wajib maks 160, `content` maks 50000, `category` maks 60 | 201, 401, 403, 422, 503 |
| PUT | `/api/notes/{id}` | Session + CSRF | ID; `title`, `content`, `category`, opsional `is_pinned` | 200, 401, 403, 404, 422 |
| DELETE | `/api/notes/{id}` | Session + CSRF | ID positif | 200, 401, 403, 404, 503 |
| POST | `/api/notes/{id}/pin` | Session + CSRF | ID positif; JSON kosong | 200, 401, 403, 404, 503 |

Contoh create/update: `{"title":"Ide baru","content":"Catatan saya","category":"Personal"}`. Mutasi mengirim `Content-Type: application/json` dan `X-CSRF-Token`.

Contoh error validasi: `{"success":false,"error":{"code":"VALIDATION_ERROR","message":"Data catatan tidak valid"}}`. Kode umum lainnya: `UNAUTHENTICATED` (401), `CSRF_INVALID` (403), `NOT_FOUND` (404), `EMAIL_EXISTS` (409), `NOTE_SERVICE_UNAVAILABLE` (503), `INTERNAL_ERROR` (500).

## Internal JSON-RPC (Main Server → Note Server)

Endpoint internal Note Server `POST /rpc` bukan API publik dan tidak dipanggil browser. Setiap request JSON-RPC 2.0 ditandatangani HMAC-SHA256 dengan timestamp, dikirim secara sinkron melalui HTTP.

Method yang tersedia: `notes.list` (`user_id`, `q`, `category`), `notes.get` (`user_id`, `id`), `notes.create` (`user_id`, `title`, `content`, `category`), `notes.update` (`user_id`, `id`, `title`, `content`, `category`, `is_pinned`), `notes.delete` (`user_id`, `id`), `notes.togglePin` (`user_id`, `id`).

```json
{"jsonrpc":"2.0","method":"notes.list","params":{"user_id":12,"q":"","category":""},"id":"demo-001"}
```

```json
{"jsonrpc":"2.0","result":{"notes":[],"count":0,"cache":"MISS","user_id":12},"id":"demo-001"}
```

Error JSON-RPC memakai kode standar `-32600`, `-32601`, `-32602`, serta kode aplikasi `-32001`, `-32004`, `-32603`. Detail endpoint dan contoh cURL tersedia pada `GET /docs/api`.
