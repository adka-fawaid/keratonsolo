# Sistem Administrasi & Keuangan Keraton Solo

Aplikasi web internal untuk mengelola penjualan tiket Keraton Solo dan laporan keuangan. Aplikasi memiliki akses admin dan kasir, pencatatan koreksi transaksi, pengaturan tarif, biaya operasional, audit aktivitas, serta laporan penjualan dan setoran.

## Fitur aplikasi

- Kasir mencatat penjualan dan dapat mencari transaksi lama berdasarkan tanggal atau invoice untuk dikoreksi.
- Setiap browser profile menyimpan satu akun aktif. Halaman `/login` bisa dipakai untuk berpindah akun; admin dan kasir yang dipakai bersamaan perlu browser profile atau perangkat terpisah.
- Admin melihat dashboard keuangan yang memperbarui data secara otomatis.
- Laporan penjualan, Setoran Sinuhun, Setoran Sasono Wilopo, dan Setoran KGPH menampilkan total serta mendukung cetak dan ekspor Excel.
- Ekspor semua laporan memakai layout dari workbook contoh.
- Admin mengelola tarif, akun kasir, biaya operasional, transaksi, dan audit aktivitas.

## Persyaratan

- PHP 8.3 atau lebih baru, Composer, Node.js, dan npm.
- MySQL serta ekstensi PHP PDO MySQL.
- Web server untuk production dengan document root diarahkan ke folder `public`.

## Setup lokal di Windows/Laragon

Jalankan PowerShell dari folder proyek:

```powershell
Set-Location C:\laragon\www\keratonsolo
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Buat database kosong `keraton_solo_finance` lewat HeidiSQL atau Laragon. Sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env` jika konfigurasi lokalmu berbeda. Nilai contoh menggunakan `127.0.0.1:3306`, username `root`, dan password kosong.

Siapkan aplikasi dan asset frontend:

```powershell
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
```

Seeder menyiapkan kategori tiket, tarif distribusi, dan nilai awal perhitungan. Pada environment `local`, seeder juga membuat akun percobaan:

| Peran | Username | Password |
| --- | --- | --- |
| Admin | `admin` | `password123` |
| Kasir | `kasir` | `password123` |

Jalankan server lokal:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Buka `http://127.0.0.1:8000/login`.

Untuk hot reload frontend, jalankan `npm run dev` di terminal kedua dan biarkan server Laravel tetap berjalan di terminal pertama.

## Deploy ke production

1. Siapkan database MySQL production dan arahkan virtual host ke folder `public` proyek.
2. Isi environment production di `.env` atau environment server. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` ke domain HTTPS, `APP_KEY` dengan key rahasia, dan nilai koneksi database production. Jangan salin `.env` lokal ke server.
   Pada instalasi baru, jalankan `php artisan key:generate` satu kali setelah `.env` tersedia. Jangan mengganti key pada instalasi yang sudah berjalan.
3. Dari folder proyek, pasang dependency production dan build asset:

   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   ```

4. Jalankan migrasi dan seed tarif awal:

   ```bash
   php artisan migrate --force --seed
   ```

5. Seeder tidak membuat akun admin di production. Buat akun admin pertama lewat SSH interaktif; password diminta secara tersembunyi dan harus minimal 12 karakter:

   ```bash
   php artisan admin:create
   ```

6. Pastikan user web server dapat menulis ke `storage` dan `bootstrap/cache`, lalu siapkan cache aplikasi:

   ```bash
   php artisan optimize
   ```

Jangan jalankan seeder local dengan akun percobaan di production. Untuk deploy berikutnya, jalankan migrasi yang tersedia dan perbarui cache aplikasi sesudah konfigurasi berubah. Workbook `Contoh Laporan Penjualan Tiket Museum.xlsx` harus ikut disertakan di root proyek karena digunakan oleh fitur ekspor semua laporan.

## Konfigurasi waktu

`.env.example` memakai locale Indonesia dan zona waktu `Asia/Jakarta`. Production dapat mengatur `APP_LOCALE`, `APP_FALLBACK_LOCALE`, dan `APP_TIMEZONE` melalui environment server.
