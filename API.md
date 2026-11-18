# Dokumentasi API LPJU & Rambu Kebumen

Semua endpoint berada di bawah prefix `/api`, selalu membalas JSON, dan ditujukan untuk pemakai API
seperti aplikasi mobile (login dengan token). Halaman web panel tidak memakai endpoint ini: halaman
punya rute dan controller sendiri di `routes/web.php` dengan login sesi. Logika yang sama dipakai
keduanya lewat `app/Services`.

## Dasar

### Autentikasi

1. Panggil `POST /api/login` untuk mendapatkan `token`. Login ini tidak membuat sesi browser.
2. Kirim token itu di setiap request yang membutuhkan login:

   ```
   Authorization: Bearer <token>
   Accept: application/json
   ```

3. Token berlaku 12 jam (`SANCTUM_EXPIRATION`, dalam menit, default `720`). Setelah itu API membalas `401` dan pengguna harus login lagi.
4. Bila kata sandi pengguna baru direset admin (`user.must_change_password: true` di respons login), semua endpoint
   selain `PUT /api/password` dan `POST /api/logout` membalas `403` dengan `"must_change_password": true`
   sampai pengguna mengganti kata sandinya.

Peran pengguna:

| Peran | Akses |
|---|---|
| Publik | Tanpa token: peta aset, form aduan, dan cek status aduan |
| `operator` | Mengelola aset dan menindaklanjuti aduan |
| `admin` | Semua akses operator, ditambah menghapus data, mengelola pengguna, dan master data |

### Format balasan

| Kode | Arti | Isi |
|---|---|---|
| `200` / `201` | Berhasil | Data, atau `{ "message": "..." }` untuk aksi hapus |
| `401` | Belum login / token kedaluwarsa | `{ "message": "Sesi login berakhir. Silakan masuk lagi." }` |
| `403` | Peran tidak diizinkan | `{ "message": "..." }` |
| `404` | Data tidak ada | `{ "message": "Data tidak ditemukan." }` |
| `422` | Validasi gagal / aksi ditolak | `{ "message": "...", "errors": { "field": ["pesan"] } }` |
| `429` | Terlalu banyak permintaan | `{ "message": "Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi." }` |

Pesan validasi berbahasa Indonesia, contohnya `"alamat": ["Alamat wajib diisi."]`.

### Pagination

Daftar yang dipaginasi memakai format bawaan Laravel: `data`, `current_page`, `last_page`, `per_page`,
`total`, `from`, `to`, dan link halaman. Pilih halaman dengan `?page=2`, dan atur jumlah per halaman
dengan `per_page` (batasnya tertulis di tiap endpoint).

### Kode tampilan

Kode yang tampil di layar diturunkan dari `id`:

- LPJU: `LPJU-0001`
- Rambu: `RAMBU-0001`
- APIL: `APIL-0001`
- Aduan: `ADUAN-000001`

### Unggah foto

Foto dikirim sebagai `multipart/form-data`: JPG, PNG, atau WEBP, maksimal 2 MB. Saat **edit** aset yang
menyertakan foto, kirim dengan `POST` lalu tambahkan field `_method=PUT`, karena PHP tidak membaca file
dari request `PUT`. Path foto yang dikembalikan relatif terhadap `/storage/`, misalnya
`foto/lpju/abc.jpg` dibuka di `/storage/foto/lpju/abc.jpg`.

---

## Autentikasi

| Metode | Endpoint | Akses | Keterangan |
|---|---|---|---|
| `POST` | `/api/login` | Publik, 5x/menit per username+IP | Masuk dan mendapatkan token |
| `POST` | `/api/logout` | Login | Mencabut token yang sedang dipakai |
| `GET` | `/api/user` | Login | Data pengguna yang sedang login |
| `PUT` | `/api/password` | Admin, operator | Mengganti kata sandi sendiri |

**`POST /api/login`**

| Field | Aturan |
|---|---|
| `captcha_token` | wajib, token reCAPTCHA v2 dari widget |
| `username` | wajib |
| `password` | wajib |

```json
{ "user": { "id": 1, "name": "Admin", "username": "admin", "email": "admin@example.com", "role": "admin" }, "token": "1|abc..." }
```

Username atau kata sandi yang salah dibalas `422` dengan `errors.username`.

**`PUT /api/password`**

| Field | Aturan |
|---|---|
| `current_password` | wajib, harus cocok dengan kata sandi sekarang |
| `password` | wajib, minimal 8 karakter, berbeda dari kata sandi lama |
| `password_confirmation` | wajib, sama dengan `password` |

Setelah berhasil, token lain dan sesi di perangkat lain dicabut. Token yang sedang dipakai tetap berlaku.

---

## Publik (tanpa token)

| Metode | Endpoint | Keterangan |
|---|---|---|
| `GET` | `/api/assets/map` | Penanda peta semua aset yang punya koordinat |
| `GET` | `/api/public/assets` | Daftar aset untuk dipilih di form aduan |
| `GET` | `/api/public/assets/{type}/{id}` | Detail satu aset (`type`: `lpju` / `rambu` / `apil`) |
| `GET` | `/api/lpju`, `/api/rambu`, `/api/apil` | Daftar aset dengan filter (dipakai panel internal) |
| `GET` | `/api/sumber-dana`, `/api/sumber-dana/{id}` | Daftar sumber dana |
| `POST` | `/api/aduan` | Mengirim aduan warga |
| `GET` | `/api/public/aduan/{kode}` | Cek status aduan |

Data aset untuk publik hanya berisi field yang aman: `id`, `qr_code`, `alamat`, `latitude`, `longitude`,
`status`, `foto`, `tahun_anggaran`, `tanggal_diterima`, `tanggal_pasang`, `jenis_rambu` (khusus rambu),
dan `desa` beserta kecamatannya. Petugas dan sumber dana tidak ikut dikirim.

**`GET /api/assets/map`**

Parameter:

- `type`: opsional, `lpju`, `rambu`, atau `apil`.
- `limit`: maksimal dan default 5000.

```json
{
  "data": [{ "id": 1, "jenis": "lpju", "qr_code": "LPJU-0001", "alamat": "...", "latitude": "-7.7", "longitude": "109.6",
             "status": "baik", "aduan_terbuka": 0, "aduan_baru": 0, "desa": { "desa": "...", "kecamatan": "..." } }],
  "total": 12, "total_lpju": 12, "total_rambu": 6, "total_apil": 2, "truncated": false
}
```

**`GET /api/public/assets`**

Parameter:

- `type`: wajib.
- `search`: opsional.
- `per_page`: default 200, maksimal 500.

Hasilnya dipaginasi.

**`GET /api/lpju`, `GET /api/rambu`, `GET /api/apil`**

Parameter:

- `search`: kode, alamat, kecamatan, dan untuk rambu juga jenis.
- `status`: `baik`, `rusak`, atau `perbaikan`.
- `tahun_anggaran`
- `jenis_rambu`: khusus rambu.
- `per_page`: default 15, maksimal 100.

Dengan `?distinct=tahun_anggaran`, endpoint ini hanya membalas daftar tahun yang ada, misalnya
`{ "data": [2026, 2025] }`.

**`POST /api/aduan`** (10 kiriman per menit dan 60 per jam per IP), dikirim sebagai `multipart/form-data`:

| Field | Aturan |
|---|---|
| `jenis_aset` | wajib, `lpju` / `rambu` / `apil` |
| `aset_id` | wajib, id aset yang ada |
| `kategori_aduan` | wajib, `lampu_mati` / `kerusakan_fisik` / `rambu_tidak_jelas` / `lainnya` |
| `nama_pelapor` | wajib, maks. 255 |
| `kontak_pelapor` | opsional, maks. 255 |
| `alamat_kejadian` | wajib, maks. 255 |
| `latitude`, `longitude` | wajib, angka koordinat |
| `deskripsi` | wajib, maks. 5000 |
| `foto` | opsional, gambar maks. 2 MB |
| `captcha_token` | wajib, token reCAPTCHA v2 |

Balasan `201` berisi aduan yang tersimpan beserta `aset` versi publik. Tanggal aduan selalu diisi
server, dan status awalnya `baru`.

**`GET /api/public/aduan/{kode}`** (30 per menit per IP)

`kode` boleh ditulis `ADUAN-000012`, `aduan12`, atau `12`.

```json
{
  "kode": "ADUAN-000012", "status": "diproses", "kategori": "lampu_mati", "tanggal_aduan": "2026-11-04",
  "aset": { "jenis": "lpju", "kode": "LPJU-0003", "alamat": "...", "kecamatan": "Ayah" },
  "tahapan": [{ "status": "baru", "waktu": "2026-11-04T08:00:00+07:00" }, { "status": "dikonfirmasi", "waktu": "..." }]
}
```

Kode yang tidak ditemukan dibalas `404` dengan pesan yang bisa langsung ditampilkan ke warga.

---

## Aset LPJU, Rambu, dan APIL

APIL memakai kolom dan aturan validasi yang sama dengan LPJU.

| Metode | Endpoint | Akses |
|---|---|---|
| `GET` | `/api/lpju/{id}`, `/api/rambu/{id}`, `/api/apil/{id}` | Admin, operator |
| `POST` | `/api/lpju`, `/api/rambu`, `/api/apil` | Admin, operator |
| `POST` | `/api/aset/ruas-jalan` | Admin, operator |
| `PUT` | `/api/lpju/{id}`, `/api/rambu/{id}`, `/api/apil/{id}` | Admin, operator |
| `DELETE` | `/api/lpju/{id}`, `/api/rambu/{id}`, `/api/apil/{id}` | Admin |

Field untuk tambah (`POST`):

| Field | Aturan |
|---|---|
| `desa_id` | wajib, id desa |
| `sumber_dana_id` | wajib, id sumber dana |
| `jenis_lpju`, `jenis_rambu`, `jenis_apil` | nama kategori dari `GET /api/kategori-aset` untuk jenis aset itu; sub-kategori ditulis lengkap dengan induknya, misalnya `Panel surya 3 in 1`; wajib bila jenis aset tersebut sudah punya kategori |
| `alamat` | wajib, maks. 255 |
| `latitude`, `longitude` | opsional, angka koordinat |
| `foto` | opsional, gambar maks. 2 MB |
| `tahun_anggaran` | opsional, angka |
| `tanggal_diterima`, `tanggal_pasang` | opsional, tanggal `Y-m-d` |
| `status` | opsional, `baik` (default) / `rusak` / `perbaikan` |

**`POST /api/aset/ruas-jalan`** (tambah per ruas jalan): beberapa LPJU, rambu, dan APIL di satu ruas jalan sekaligus.
`titik`: daftar 1–100 aset, masing-masing `{ "jenis": "lpju" | "rambu" | "apil", "kategori": "Panel surya 3 in 1", "latitude": ..., "longitude": ... }`
ditambah datanya sendiri bila perlu: `desa_id`, `sumber_dana_id`, `alamat`, `tahun_anggaran`, `tanggal_diterima`, `tanggal_pasang`, `status`,
dan `foto` (gambar maks. 2 MB; kirim sebagai `multipart/form-data`, misalnya `titik[0][foto]`, maksimal 20 foto per permintaan).
Kolom yang sama di luar `titik` adalah data awal, dipakai untuk titik yang tidak mengisinya. Setelah digabung, setiap titik wajib
punya `desa_id`, `sumber_dana_id`, dan `alamat`; `kategori` wajib bila jenis aset itu sudah punya kategori. Setiap titik menjadi
satu aset dengan kode sendiri; bila ada yang tidak valid, tidak ada yang disimpan. Respons `201`: `{ "data": [{ "jenis": "lpju", ...aset }, ...] }`.

Aturan saat edit (`PUT`):

- Semua field boleh dikirim sebagian saja.
- Ada field tambahan `keterangan_histori` (opsional, maks. 255).
- Jika `status` berubah, perubahan itu otomatis dicatat di histori aset bersama keterangan tersebut.
- Jika `status` berubah menjadi `perbaikan`, `penanggung_jawab_id` (id akun operator yang datang memperbaiki) wajib dikirim.
- Foto lama dihapus ketika foto baru diunggah.

Detail aset (`GET /{id}`) berisi semua field ditambah `desa`, `sumber_dana`, `petugas`, `aduan`, dan
`histori`. `qr_code` dibuat otomatis oleh server dari id (`LPJU-0001` / `RAMBU-0001` / `APIL-0001`).

---

## Aduan (panel internal)

| Metode | Endpoint | Akses | Keterangan |
|---|---|---|---|
| `GET` | `/api/aduan` | Admin, operator | Daftar aduan, terbaru di atas |
| `GET` | `/api/aduan/{id}` | Admin, operator | Detail beserta `aset`, `penindak`, `histories` |
| `PUT` | `/api/aduan/{id}` | Admin, operator | Mengubah tahap aduan |
| `DELETE` | `/api/aduan/{id}` | Admin | Menghapus aduan beserta fotonya |
| `GET` | `/api/aduan/summary` | Admin, operator | Jumlah aduan dan persentase selesai (untuk aplikasi mobile) |

**`GET /api/aduan`**

Parameter:

- `status_aduan`
- `jenis_aset`: `lpju`, `rambu`, atau `apil`.
- `aset_id`
- `terbuka=1`: hanya aduan yang belum selesai.
- `from`, `to`: tanggal `Y-m-d`.
- `search`: alamat, deskripsi, atau kode `ADUAN-000012`.
- `per_page`: default 15, maksimal 100.

**`PUT /api/aduan/{id}`**

Field:

- `status_aduan`: wajib.
- `keterangan`: opsional, maks. 2000.
- `penanggung_jawab_id`: id akun operator yang datang memperbaiki; wajib saat tahap berubah menjadi `diproses`.

Tahapan hanya bisa maju, boleh melompati tahap (aturannya di `Aduan::TAHAPAN_BERIKUTNYA`):

| Dari | Boleh ke |
|---|---|
| `baru` | `dikonfirmasi`, `diproses`, `selesai`, `ditolak` |
| `dikonfirmasi` | `diproses`, `selesai`, `ditolak` |
| `diproses` | `selesai` |
| `selesai`, `ditolak` | tidak bisa diubah lagi |

Efek pada status aset:

- `dikonfirmasi`: aset menjadi `rusak`.
- `diproses`: aset menjadi `perbaikan`.
- `selesai`: aset menjadi `baik`, jika tidak ada aduan lain untuk aset itu yang masih dikonfirmasi atau diproses.
- `ditolak`: status aset tidak berubah.

Perpindahan yang tidak diizinkan dibalas `422`. Setiap perubahan dicatat di riwayat aduan dan histori aset.

---

## Dashboard, laporan, dan histori

| Metode | Endpoint | Akses | Keterangan |
|---|---|---|---|
| `GET` | `/api/overview` | Admin, operator | Ringkasan dashboard operator: jumlah aduan dan aset, antrean, aset yang perlu perhatian, aktivitas saya, kinerja |
| `GET` | `/api/overview/queue/{status}` | Admin, operator | Halaman antrean `baru` / `dikonfirmasi` / `diproses`, 3 per halaman, terbaru di atas |
| `GET` | `/api/admin/overview` | Admin | Ringkasan dashboard admin: status aset, tren aduan, kecamatan paling banyak aset rusak, aktivitas, jumlah pengguna |
| `GET` | `/api/summary` | Admin, operator | Angka ringkas: total aset, total aduan, aduan selesai dan yang perlu ditindak, aset baru bulan ini (untuk aplikasi mobile) |
| `GET` | `/api/nama-jalan?lat=…&lng=…` | Admin, operator | Nama jalan dan desa di koordinat itu dari OpenStreetMap: `{ "nama_jalan": "Jalan Arumbinang", "desa_id": 233, "desa": "Kebumen" }`; `null` bila jalan tak bernama atau layanan gagal. Hasil disimpan 30 hari per ±11 m, 60 permintaan/menit |
| `GET` | `/api/reports/installation-repair` | Admin, operator | Laporan pemasangan dan perbaikan per wilayah |
| `GET` | `/api/reports/asset-condition` | Admin, operator | Laporan kondisi aset (baik, rusak, perbaikan) per wilayah |
| `GET` | `/api/histori` | Admin, operator | Gabungan histori aset dan riwayat aduan |
| `GET` | `/api/histori/{id}` | Admin, operator | Satu histori aset |

**`GET /api/reports/installation-repair`**

Parameter:

- `from`, `to`: `Y-m-d`, harus diisi berpasangan.
- `kecamatan`: kode kecamatan.
- `desa`: id desa, hanya bisa dipakai bersama `kecamatan`.

Tanpa `kecamatan`, baris laporan dikelompokkan per kecamatan (`level: "kecamatan"`). Dengan
`kecamatan`, baris dikelompokkan per desa (`level: "desa"`).

```json
{
  "level": "desa", "filters": { "from": "2026-01-01", "to": "2026-10-31", "kecamatan": "01", "desa": null },
  "data": [{ "kode": "12", "nama": "Argopeni", "kecamatan": "Ayah",
             "pemasangan": { "lpju": 2, "rambu": 1, "apil": 0, "total": 3 }, "perbaikan": { "lpju": 1, "rambu": 0, "apil": 0, "total": 1 } }]
}
```

**`GET /api/reports/asset-condition`**

Jumlah aset menurut status saat ini. Parameter `kecamatan` dan `desa` sama seperti laporan di atas;
rentang tanggal tidak dipakai. `total` per jenis memuat semua aset jenis itu, dan `semua` menjumlahkan semua jenis.

```json
{
  "level": "kecamatan", "filters": { "kecamatan": null, "desa": null },
  "data": [{ "kode": "01", "nama": "Ayah", "kecamatan": "Ayah",
             "lpju": { "baik": 10, "rusak": 2, "perbaikan": 1, "total": 13 }, "rambu": { "baik": 4, "rusak": 0, "perbaikan": 0, "total": 4 },
             "apil": { "baik": 1, "rusak": 0, "perbaikan": 0, "total": 1 }, "semua": { "baik": 15, "rusak": 2, "perbaikan": 1, "total": 18 } }],
  "totals": { "lpju": { "baik": 10, "rusak": 2, "perbaikan": 1, "total": 13 }, "...": {} }
}
```

**`GET /api/histori`**

Parameter:

- `source`: `lpju`, `rambu`, `apil`, atau `aduan`.
- `status_baru`
- `search`
- `per_page`: default 25, maksimal 100.

---

## Master data

| Metode | Endpoint | Akses |
|---|---|---|
| `GET` | `/api/kecamatan`, `/api/kecamatan/{id}` | Admin, operator |
| `GET` | `/api/desa`, `/api/desa/{id}` | Admin, operator |
| `POST` / `PUT` / `DELETE` | `/api/kecamatan`, `/api/desa` | Admin |
| `POST` / `PUT` | `/api/sumber-dana` | Admin, operator |
| `DELETE` | `/api/sumber-dana/{id}` | Admin |
| `GET` | `/api/kategori-aset` (opsional `?jenis=lpju`/`rambu`/`apil`) | Admin, operator |
| `POST` / `PUT` / `DELETE` | `/api/kategori-aset`, `/api/kategori-aset/{id}` | Admin |

| Data | Field |
|---|---|
| Kecamatan | `kode` (wajib, maks. 2, unik), `kecamatan` (wajib), `latitude`, `longitude` |
| Desa | `kd_kec` (wajib, kode kecamatan), `desa` (wajib, maks. 64), `kd_desa` (maks. 4), `kec_dtks` (maks. 32), `latitude`, `longitude` |
| Sumber dana | `nama_sumber` (wajib, maks. 255) |
| Kategori aset | `jenis` (wajib, `lpju` / `rambu` / `apil`), `induk_id` (opsional, kategori utama dengan jenis sama, untuk sub-kategori), `nama` (wajib, maks. 100, unik per jenis) |

Penolakan `422` untuk menjaga keutuhan data:

- Kecamatan yang masih punya desa tidak bisa dihapus, dan kodenya tidak bisa diubah.
- Desa yang masih punya aset tidak bisa dihapus.
- Sumber dana yang masih dipakai aset tidak bisa dihapus.
- Kategori aset yang masih dipakai aset tidak bisa dihapus atau dipindah jenis. Mengganti namanya ikut mengganti nama pada aset.

---

## Pengguna (admin)

| Metode | Endpoint | Keterangan |
|---|---|---|
| `GET` | `/api/admin/users` | Daftar pengguna |
| `GET` | `/api/admin/users/{id}` | Detail pengguna |
| `POST` | `/api/admin/users` | `name`, `username` (unik, 3–50 huruf/angka/`-`/`_`), `email` (unik), `password` + `password_confirmation` (min. 8), `role` (`admin` / `operator`) |
| `PUT` | `/api/admin/users/{id}` | Field yang sama, semuanya opsional |
| `POST` | `/api/admin/users/{id}/reset-password` | Membuat kata sandi acak yang mudah dibaca |
| `DELETE` | `/api/admin/users/{id}` | Menghapus pengguna |

Contoh balasan reset kata sandi:

```json
{ "message": "Kata sandi Fahmi berhasil direset.", "password": "miayam482" }
```

Reset kata sandi mencabut semua token dan sesi milik pengguna tersebut.

Penolakan `422`:

- Mereset kata sandi akun sendiri (gunakan `PUT /api/password`).
- Menghapus akun sendiri.
- Menghapus atau menurunkan admin terakhir.
- Menghapus pengguna yang sudah tercatat di histori.
