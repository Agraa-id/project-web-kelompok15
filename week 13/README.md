# Week 13 — CORS & API Integration

Frontend MotoCare ini menghubungkan browser ke REST API Laravel yang sudah ada di `laravel-app`. Aplikasi memakai endpoint login JWT dan operasi CRUD Program, bukan data simulasi.

## Fitur

- Login melalui `POST /api/login`.
- Mengirim JWT sebagai `Authorization: Bearer <token>` untuk endpoint Program.
- Memuat dan menampilkan data dari `GET /api/programs`.
- Membuat, mengubah, dan menghapus program melalui endpoint API.
- Menampilkan pesan validasi/API, menangani sesi kedaluwarsa, dan menggunakan `sessionStorage` agar token tidak tersimpan permanen.

## Menjalankan

1. Pastikan database dan `.env` Laravel sudah disiapkan. Ikuti setup JWT di [Week 11](../Week%2011/README.md) jika belum dilakukan.
   Laravel membutuhkan PHP 8.2 atau yang lebih baru.
2. Dari `laravel-app`, jalankan:

   ```powershell
   php artisan migrate
   php artisan serve --host=localhost --port=8000
   ```

3. Dari folder repository, jalankan server frontend pada origin yang diizinkan:

   ```powershell
   php -S localhost:3000 -t "week 13"
   ```

4. Buka `http://localhost:3000`, masukkan akun Laravel yang sudah terdaftar, lalu uji tambah/edit/hapus program.

API hanya membuka akses program setelah autentikasi. Jika belum ada akun, buat melalui Tinker dari `laravel-app`:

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

## CORS

Laravel membaca origin frontend dari `CORS_ALLOWED_ORIGINS` di `laravel-app/.env`. Default lokalnya `http://localhost:3000`; daftar beberapa origin dapat dipisahkan dengan koma. Tambahkan hanya origin frontend yang dipercaya, tanpa path.

```dotenv
CORS_ALLOWED_ORIGINS=http://localhost:3000
```

Sesudah mengubah `.env`, jalankan `php artisan config:clear`. CORS hanya mengatur izin browser untuk membaca respons lintas origin; autentikasi tetap dilakukan oleh JWT di backend.

## Endpoint yang dipakai

| Aksi | Request | Payload |
| --- | --- | --- |
| Login | `POST /api/login` | `email`, `password` |
| Daftar program | `GET /api/programs` | — |
| Tambah | `POST /api/programs` | `nama`, `deskripsi` |
| Ubah | `PUT /api/programs/{id}` | `nama`, `deskripsi` |
| Hapus | `DELETE /api/programs/{id}` | — |

Semua endpoint Program membutuhkan Bearer token. API mengembalikan validasi dan error dalam JSON.

## Pengujian

Dari folder `laravel-app`:

```powershell
php artisan test --filter='(Cors|JwtAuthentication|ProgramApi)Test'
```

Pengujian CRUD/JWT menggunakan SQLite in-memory; aktifkan ekstensi PDO SQLite pada PHP yang menjalankan test.
