# Week 12 - File Storage & File Upload

Fitur upload gambar program MotoCare terintegrasi dengan aplikasi Laravel di `laravel-app`. File kode tetap berada di struktur standar Laravel agar fitur berjalan bersama CRUD yang sudah ada.

## Implementasi

- Migration `image` nullable: `laravel-app/database/migrations/2026_12_02_000000_add_image_to_programs_table.php`.
- Model mengizinkan penyimpanan path gambar: `laravel-app/app/Models/Program.php`.
- Controller menerima upload, memvalidasi gambar maksimal 2048 KB, menyimpannya ke disk `public`, serta membersihkan gambar saat diganti atau program dihapus: `laravel-app/app/Http/Controllers/ProgramController.php`.
- Form tambah dan ubah serta tampilan gambar: `laravel-app/resources/views/programs/`.
- Pengujian upload, validasi, tampilan, penggantian, dan penghapusan: `laravel-app/tests/Feature/ProgramCrudTest.php`.

## Menjalankan

Jalankan dari folder `laravel-app`:

```powershell
php artisan migrate
php artisan storage:link
php artisan serve
```

Gambar disimpan di `storage/app/public/programs`; database hanya menyimpan path. Form tambah mewajibkan gambar, sedangkan form ubah menerima gambar baru secara opsional.

Jalankan pengujian dengan `php artisan test --filter=ProgramCrudTest`. Pengujian memerlukan ekstensi PDO SQLite pada PHP yang digunakan.
