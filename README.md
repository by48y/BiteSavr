# BiteSavr

[![Automated tests](https://github.com/by48y/BiteSavr/actions/workflows/tests.yml/badge.svg)](https://github.com/by48y/BiteSavr/actions/workflows/tests.yml)

BiteSavr adalah marketplace komersial makanan surplus berdiskon untuk Pekanbaru. Konsumen memesan dan membayar secara online, lalu mengambil pesanan sendiri di kasir mitra. **BiteSavr tidak menyediakan donasi maupun kurir.**

## Tangkapan layar

| Beranda | Katalog |
| --- | --- |
| ![Beranda BiteSavr](docs/screenshots/home.png) | ![Katalog BiteSavr](docs/screenshots/katalog.png) |

## Fitur menurut aktor

- **Tamu:** melihat deal aktif, mencari dan menyaring katalog, serta melihat lokasi mitra.
- **Konsumen:** checkout dengan stok terkunci, pembayaran simulasi QRIS/transfer/e-wallet, riwayat dan struk QR, pembatalan sebelum dibayar, serta notifikasi pesanan siap diambil.
- **Mitra manager/staff:** mengelola produk surplus, memproses transaksi, memvalidasi QR/kode di kasir, melihat laporan dan ekspor CSV, serta menerima notifikasi pesanan baru.
- **Admin:** mengelola pengguna dan mitra, memverifikasi mitra, serta memantau statistik dan transaksi platform.

## Arsitektur singkat

Laravel menangani autentikasi berbasis role, validasi, kebijakan akses, transaksi database, dan query katalog. Blade merender halaman, sedangkan JavaScript native menangani interaksi katalog, peta, dan countdown. Pembayaran saat ini berupa simulasi dua langkah melalui `PaymentService`, sehingga integrasi gateway dapat menggantikan layanan tersebut tanpa mengubah proses checkout.

```mermaid
erDiagram
    MITRA_PROFILES ||--o{ USERS : memiliki
    MITRA_PROFILES ||--o{ PRODUCTS : menawarkan
    USERS ||--o{ TRANSACTIONS : membuat
    PRODUCTS ||--o{ TRANSACTIONS : dipesan
```

```mermaid
sequenceDiagram
    actor Konsumen
    participant App as BiteSavr
    participant DB as MySQL
    actor Mitra
    Konsumen->>App: Checkout produk dan jumlah
    App->>DB: Kunci produk, validasi mitra/stok, cadangkan stok
    App->>DB: Simpan transaksi pending (batas bayar 10 menit)
    App-->>Konsumen: Tampilkan pilihan metode pembayaran
    Konsumen->>App: Simulasikan pembayaran
    App->>DB: Tandai paid dan simpan metode
    App-->>Konsumen: Struk/QR untuk pengambilan
    Mitra->>App: Verifikasi QR/kode di kasir
    App->>DB: Catat pesanan sudah diambil
```

Produk kedaluwarsa dan pembayaran tertunda diproses oleh command `bitesavr:expire`, yang dijadwalkan setiap menit.

## Teknologi

- Laravel 13, PHP 8.3, Blade, Eloquent.
- MySQL/MariaDB untuk aplikasi; SQLite dan MySQL 8.0 untuk tes otomatis.
- JavaScript native, CSS, dan Vite.
- Laravel Socialite untuk Google OAuth opsional.
- Leaflet/OpenStreetMap untuk peta mitra.

## Instalasi lokal

Prasyarat: PHP 8.3 beserta ekstensi PDO MySQL/SQLite dan GD-WebP, Composer, Node.js 22, npm, serta MySQL/MariaDB. Buat database MySQL kosong, lalu clone repository:

```powershell
git clone https://github.com/by48y/BiteSavr.git
cd BiteSavr
Copy-Item .env.example .env
notepad .env
```

Atur `DB_*`, `APP_URL`, dan `DEMO_PASSWORD` di `.env`. `DEMO_PASSWORD` harus berupa kata sandi lokal minimal 16 karakter; jangan masukkan kredensial sungguhan ke README atau repository. Setelah database tersedia, jalankan setup sekali:

```powershell
composer setup
```

`composer setup` memasang dependency, membuat application key, menjalankan migrasi dan seeder demo, membuat `storage:link`, memasang dependency frontend, dan membangun aset Vite. Seeder demo hanya berjalan di lingkungan non-production.

Jalankan server pengembangan:

```powershell
php artisan serve
```

Buka `http://localhost:8000`. Untuk hot reload saat mengembangkan frontend, jalankan `npm run dev` di terminal terpisah. Untuk mengulang database demo dari awal, gunakan `php artisan migrate:fresh --seed` **hanya pada database lokal**; perintah ini menghapus seluruh data.

### Akun demo

Seeder membuat akun demo berikut. Semuanya menggunakan nilai `DEMO_PASSWORD` yang Anda atur sendiri di `.env` lokal.

| Role | Email |
| --- | --- |
| Admin | `admin@bitesavr.id` |
| Mitra manager 1–5 | `mitra1@bitesavr.id` – `mitra5@bitesavr.id` |
| Konsumen | `pelanggan@bitesavr.id` |

Akun pengunjung untuk mencoba checkout lokal/demo: `demo@bitesavr.id` dengan kata sandi `BiteSavr-Pengunjung-2026!`. Akun ini hanya berperan sebagai konsumen.

## Google OAuth (opsional)

Buat OAuth client jenis Web application di Google Cloud Console, lalu tambahkan callback `https://domain-anda/auth/google/callback` ke daftar Authorized redirect URIs dan isi `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, serta `GOOGLE_REDIRECT_URI` di `.env`. Setelah mengubah konfigurasi, jalankan `php artisan config:clear`.

## Tes otomatis

```powershell
php artisan test
npm test
```

Feature test mencakup login/throttle, akses role, checkout dan perebutan stok terakhir, produk kedaluwarsa, kasir/QR, serta command expiry. Unit test mencakup persentase diskon dan jarak Haversine. GitHub Actions menjalankan tes pada setiap push dan pull request menggunakan PHP 8.3, SQLite, dan MySQL 8.0.

## Deploy shared hosting atau VPS

1. Arahkan document root domain ke direktori `public/`; jangan paparkan root repository atau `.env` ke web.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`, kredensial database production, dan `SESSION_SECURE_COOKIE=true`. Pasang sertifikat TLS/HTTPS.
3. Build aset pada pipeline/development machine (`npm ci && npm run build`), lalu deploy source dan `public/build`.
4. Di server, jalankan:

   ```sh
   composer install --no-dev --prefer-dist --optimize-autoloader
   php artisan migrate --force
   php artisan storage:link
   php artisan optimize
   ```

   Jangan jalankan `composer setup` atau seeder demo di production.
5. Beri user PHP-FPM/web server hak tulis pada `storage/` dan `bootstrap/cache/`. Contoh VPS (sesuaikan user/group hosting; jangan gunakan permission `777`):

   ```sh
   chown -R deploy:www-data storage bootstrap/cache
   chmod -R ug+rwX storage bootstrap/cache
   ```

6. Jalankan scheduler setiap menit dengan cron:

   ```cron
   * * * * * cd /var/www/bitesavr && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
   ```

   Untuk pengembangan lokal, gunakan `php artisan schedule:work`.
7. `.env.example` memakai queue database. Jika memakai driver tersebut di production, jalankan worker persisten di VPS melalui Supervisor/systemd:

   ```sh
   php artisan queue:work --sleep=3 --tries=3 --timeout=90
   ```

   Hosting yang tidak mendukung worker dapat menggunakan `QUEUE_CONNECTION=sync` selama pekerjaan asynchronous tidak diperlukan. Setelah deploy kode baru, jalankan `php artisan queue:restart` untuk worker yang dikelola Supervisor.

Setelah memperbarui `.env` atau rute di production, gunakan `php artisan optimize:clear` sebelum membangun ulang cache dengan `php artisan optimize`. Pastikan backup database dan sertifikat HTTPS aktif.

## Deploy demo gratis di Render

Repository ini menyertakan `Dockerfile` dan `render.yaml` untuk membuat demo di region Singapura. Hubungkan repo GitHub ke Render, pilih **New > Blueprint**, lalu gunakan `render.yaml`. Build membuat database SQLite berisi data seeder; setelah build pertama, akun pengunjungnya adalah `demo@bitesavr.id` / `BiteSavr-Pengunjung-2026!`.

Konfigurasi Free ditujukan untuk demo/preview. Service tidur setelah 15 menit tanpa trafik dan perlu waktu untuk bangun kembali. SQLite tersimpan di filesystem sementara, jadi perubahan data akan kembali ke data demo saat service restart atau redeploy. Jangan masukkan transaksi maupun data pelanggan sungguhan ke deployment ini.

## Struktur repository

```text
app/
  Http/Controllers/{Admin,Auth,Mitra}/   Controller per peran
  Models/                                User, MitraProfile, Product, Transaction
  Policies/                              Otorisasi model
  Services/                              Pembayaran dan alur transaksi
database/
  factories/                             Factory model untuk pengujian
  migrations/                            Skema database
  seeders/                               Data demo lokal
resources/
  css/                                   Design system dan CSS per halaman
  js/                                    Modul interaksi native
  views/                                 Blade publik, admin, dan mitra
routes/                                  Rute web dan scheduler
tests/                                   Feature dan unit test PHP/JavaScript
docs/screenshots/                        Tangkapan layar README
```
