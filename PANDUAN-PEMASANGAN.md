# Panduan Pemasangan PASSETRA (server lokal sekolah, XAMPP)

## 1. Prasyarat
- XAMPP dengan PHP 8.2+ dan MariaDB 10.4+ (ekstensi PHP: `pdo_mysql`, `mbstring`, `gd`, `zip`, `bcmath`, `intl`).
- Composer. Node.js **hanya** dibutuhkan di PC pengembang untuk `npm run build`; server cukup menerima folder `public/build`.

## 2. Salin aplikasi & pasang dependensi
```
cd C:\xampp\htdocs\passetra
composer install --no-dev --optimize-autoloader
```

## 3. Basis data
Buat basis data `passetra` (utf8mb4_unicode_ci), lalu salin `.env.example` → `.env` dan isi:
- `APP_KEY` (jalankan `php artisan key:generate`), `APP_ENV=production`, `APP_DEBUG=false`
- `APP_URL=http://<alamat-server>:8080`
- `DB_*`
- `PASSETRA_NAMA_SEKOLAH`, `PASSETRA_ALAMAT_SEKOLAH`, `PASSETRA_TELEPON_SEKOLAH`, `PASSETRA_KOTA_SEKOLAH`
- `PASSETRA_SARPRAS_*` dan `PASSETRA_KEPSEK_*` (nama, username, kata sandi awal ≥ 8 karakter)

```
php artisan migrate --seed
php artisan storage:link
```
Setelah berhasil, **kosongkan kembali** `PASSETRA_*_PASSWORD` di `.env`, lalu `php artisan config:cache`.
Kedua akun wajib mengganti kata sandi saat login pertama.

> Jangan menjalankan `DemoSeeder` di server sekolah — datanya fiktif.

## 4. Apache: arahkan langsung ke folder `public/`
Tambahkan ke `C:\xampp\apache\conf\extra\httpd-vhosts.conf`, lalu restart Apache dari XAMPP Control Panel:
```
Listen 8080
<VirtualHost *:8080>
    DocumentRoot "C:/xampp/htdocs/passetra/public"
    <Directory "C:/xampp/htdocs/passetra/public">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```
Alasan: (1) Livewire tidak berjalan bila aplikasi dibuka dari subfolder `/passetra/public`;
(2) berkas di luar `public/` (termasuk `.env`) tidak boleh terjangkau browser. `.htaccess` di akar
proyek sudah menolak akses tersebut sebagai pengaman tambahan.

## 5. Logo kop laporan (opsional)
Simpan logo sekolah sebagai `storage/app/public/kop/logo.png`. Tanpa logo, kop memakai garis merah.

## 6. Penyusutan otomatis bulanan
Buat tugas di **Windows Task Scheduler** yang berjalan setiap 1 menit:
```
C:\xampp\php\php.exe C:\xampp\htdocs\passetra\artisan schedule:run
```
Penyusutan bulan lalu dijalankan tiap tanggal 1 pukul 01.00 (atur di `config/passetra.php`).
Bila server mati saat jadwal, jalankan dari menu Transaksi → Penyusutan atau `php artisan passetra:penyusutan`.

## 7. Cadangan data
Cadangkan basis data secara berkala, mis. harian:
```
C:\xampp\mysql\bin\mysqldump.exe -uroot passetra > D:\cadangan\passetra-%DATE%.sql
```
Simpan juga `.env` dan folder `storage/app` di lokasi terpisah.

## 8. Urutan pengisian data awal (setelah login Sarpras)
Akun (COA) → Sumber dana (+ akun bank & saldo) → Kategori aset (+ umur ekonomis & akun jurnal)
→ Ruangan → Peminjam (impor Excel tersedia) → Aset lama (impor Excel tersedia).
Dasbor menampilkan daftar periksa langkah-langkah ini sampai semuanya terisi.
