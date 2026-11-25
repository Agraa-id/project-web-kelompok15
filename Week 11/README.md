# Week 11 — Autentikasi JWT MotoCare

Implementasi ini memakai akun pengguna Laravel dan API Program MotoCare yang sudah ada. Tema, model, dan endpoint tetap milik MotoCare.

## Setup

Jalankan dari folder `laravel-app`. Buat kunci JWT lokal, lalu simpan outputnya ke `.env` sebagai `JWT_SECRET`. Jangan commit nilai rahasia.

```powershell
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Pastikan `.env` memuat nilai berikut:

```dotenv
JWT_SECRET=<kunci-acak-64-karakter>
JWT_TTL=3600
```

Jalankan `php artisan config:clear` setelah mengubah `.env`. Buat akun MotoCare melalui Tinker:

```powershell
php artisan tinker
```

```php
\App\Models\User::create([
    'name' => 'Pemilik MotoCare',
    'email' => 'email-kamu@example.com',
    'password' => 'kata-sandi-pilihanmu',
]);
```

Model User otomatis melakukan hash pada password.

## Endpoint

- `POST /api/login` menerima `email` dan `password`; kredensial valid menghasilkan `access_token`, `token_type`, dan `expires_in`.
- `GET|POST /api/programs` dan `GET|PUT|PATCH|DELETE /api/programs/{id}` memerlukan `Authorization: Bearer <access_token>`.
- Token hilang, tidak valid, kedaluwarsa, atau terkait akun yang sudah dihapus menghasilkan `401`.
- Kredensial login salah menghasilkan `401`; input tidak valid menghasilkan `422`.
- Token memakai HS256, `JWT_SECRET`, issuer aplikasi, dan TTL default 3600 detik.

Contoh login dan akses API dari PowerShell:

```powershell
$login = Invoke-RestMethod -Method Post -Uri http://127.0.0.1:8000/api/login `
  -ContentType 'application/json' `
  -Body '{"email":"email-kamu@example.com","password":"kata-sandi-pilihanmu"}'

Invoke-RestMethod -Uri http://127.0.0.1:8000/api/programs `
  -Headers @{ Authorization = "Bearer $($login.access_token)" }
```

Jalankan test autentikasi dan CRUD API dari folder `laravel-app`:

```powershell
php artisan test --filter='(JwtAuthentication|ProgramApi)Test'
```
