# LPJU & Rambu Kebumen

Sistem pemantauan aset Lampu Penerangan Jalan Umum (LPJU), rambu lalu lintas, dan Alat Pemberi
Isyarat Lalu Lintas (APIL, lampu simpang tiga warna) milik Dinas Perhubungan Kabupaten Kebumen.

Daftar jenis aset ada di `config/aset.php`. APIL memakai kolom, controller, dan halaman yang sama
dengan LPJU (`ApilController` mewarisi `LpjuController`).

## Fitur

**Untuk warga (tanpa login):**

- Melihat peta aset.
- Mengirim aduan lewat QR code yang tertempel di aset.
- Mengecek status aduan.

**Untuk petugas (operator dan admin):**

- Mengelola data aset.
- Mencetak stiker QR.
- Menindaklanjuti aduan.
- Melihat histori dan laporan pemasangan/perbaikan per kecamatan dan desa.

**Khusus admin:**

- Mengelola pengguna.
- Mengelola master data kecamatan, desa, dan sumber dana.

## Teknologi

- Laravel 13 (PHP 8.4), Sanctum untuk token API, dan MySQL.
- Blade, Alpine.js, dan Tailwind CSS v4, di-build dengan Vite.
- Leaflet + OpenStreetMap untuk peta.
- reCAPTCHA v2 di login dan form aduan.

## Menjalankan di lokal

```bash
composer run setup   # install, .env, key, migrate, storage:link, build aset
composer run dev     # server Laravel + Vite
```

Isi `.env`:

- Koneksi database (`DB_*`).
- `RECAPTCHA_SITE_KEY` dan `RECAPTCHA_SECRET_KEY`. Tanpa keduanya, login dan form aduan tidak bisa dipakai.

Lalu jalankan test:

```bash
php artisan test
```

## Struktur kode

| Folder | Isi |
|---|---|
| `app/Http/Controllers/Web` | Controller untuk halaman panel (login sesi, `routes/web.php`) |
| `app/Http/Controllers/Api` | Controller untuk pemakai API seperti aplikasi mobile (login token, `routes/api.php`) |
| `app/Services` | Aturan bisnis yang dipakai bersama controller Web dan Api |
| `app/Http/Requests` | Aturan validasi yang dipakai bersama controller Web dan Api |
| `app/Rules` | Aturan validasi khusus (verifikasi reCAPTCHA) |
| `resources/views/components` | Komponen Blade reusable (pilihan berpencarian, pagination, modal, stiker QR, dll.) |
| `routes/web.php`, `routes/api.php` | Rute halaman dan rute API |
| `lang/id` | Pesan validasi dan sistem berbahasa Indonesia |

Controller Web melayani halaman, controller Api melayani pemakai API. Logika yang sama tidak ditulis dua
kali: keduanya memanggil Service dan Request yang sama. Master data (`MasterDataService`), aset
LPJU/Rambu/APIL (`AssetService`), aduan (`AduanService`), peta (`AssetMapService`), histori
(`HistoriService`), laporan (`ReportService`), dashboard (`WorkOverviewService`, `AdminOverviewService`),
serta pengguna dan kata sandi (`UserService`) memakai pola ini. Login juga dipisah: halaman panel login
lewat `POST /login` dan hanya membuat sesi, sedangkan `POST /api/login` hanya membuat token (`AuthService`).
Daftar endpoint lengkap ada di [API.md](API.md).

## Deploy

- Jalankan `php artisan migrate` dan `php artisan storage:link` di server.
- Pasang cron `* * * * * php artisan schedule:run` untuk membersihkan token kedaluwarsa.
- Daftarkan domain produksi di konsol reCAPTCHA.
- Cetak stiker QR dari domain produksi, karena QR berisi alamat host yang sedang dipakai.
