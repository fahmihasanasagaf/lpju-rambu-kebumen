# LPJU & Rambu Kebumen

Sistem informasi aset Lampu Penerangan Jalan Umum (LPJU), rambu lalu lintas, dan Alat Pemberi Isyarat
Lalu Lintas (APIL) milik Disperkimhub Kabupaten Kebumen. Setiap aset punya stiker QR; warga cukup memindai
QR untuk melapor kerusakan, dan aduan langsung terhubung ke data serta titik aset di peta.

Daftar jenis aset ada di `config/aset.php`. APIL memakai kolom, controller, dan halaman yang sama
dengan LPJU (`ApilController` mewarisi `LpjuController`).

## Fitur

**Untuk warga (tanpa login):**

- Melihat peta aset.
- Mengirim aduan lewat QR code yang tertempel di aset.
- Mengecek status aduan dengan kode aduan.

**Untuk petugas (operator dan admin):**

- Mengelola data aset LPJU, rambu, APIL, dan jenis aset tambahan dari master data.
- Menambah banyak aset sekaligus per ruas jalan, dengan titik, data, dan foto per titik.
- Menandai titik di peta (atau dari link Google Maps); desa terisi otomatis dan ruas jalan diketik petugas,
  dengan peringatan bila ada aset lain dalam 10 m.
- Halaman Ambil titik untuk menyimpan lokasi GPS ke aset yang belum punya koordinat.
- Impor dan unduh data aset lewat Excel sesuai template.
- Mencetak stiker QR satu per satu atau sekaligus untuk aset hasil filter.
- Menindaklanjuti aduan hingga selesai.
- Melihat histori serta laporan per kecamatan, desa, dan ruas jalan (bisa diunduh Excel).
- Dashboard dengan antrean aduan dan kelengkapan data aset (titik, ruas jalan, kewenangan, foto).

**Khusus admin:**

- Mengelola pengguna.
- Mengatur kewenangan aset (Kementerian, Provinsi, Kabupaten, Desa).
- Mengelola master data kecamatan, desa, sumber dana, kategori, dan jenis aset.

## Teknologi

- Laravel 13 (PHP 8.4), Sanctum untuk token API, dan MySQL.
- Blade, Alpine.js, dan Tailwind CSS v4, di-build dengan Vite.
- Leaflet + OpenStreetMap untuk peta.
- reCAPTCHA v2 di login dan form aduan.

## Menjalankan di lokal

Butuh PHP 8.3+, Composer, Node.js, dan MySQL (XAMPP cukup).

1. Buat database `db_lpju_rambu` di MySQL. Bila punya salinan data (`.sql`), impor dulu lewat phpMyAdmin.
2. Jalankan `composer run setup` (install, `.env`, key, migrate, storage:link, build aset).
3. Lengkapi `.env`:

   - Koneksi database (`DB_*`) bila berbeda dari bawaan (MySQL lokal, user `root` tanpa kata sandi).
   - `RECAPTCHA_SITE_KEY` dan `RECAPTCHA_SECRET_KEY`. Tanpa keduanya, login dan form aduan tidak bisa dipakai.
     Untuk mencoba di lokal bisa memakai kunci uji Google yang selalu lolos:
     `6LeIxAcTAAAAAJcZVRqyHtdyUnMqUo3YBtjm` (site) dan `6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe` (secret).
     Jangan dipakai di server produksi.
4. Jalankan `composer run dev` (server Laravel + Vite), lalu buka `http://localhost:8000`.

Foto aset dalam jumlah banyak bisa dimasukkan dari satu folder berisi file bernama kode aset
(misalnya `LPJU-0001.jpg`):

```bash
php artisan aset:impor-foto /path/ke/folder
```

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
