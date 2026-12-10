<?php

namespace App\Services;

use App\Models\KategoriAset;
use App\Models\User;
use Carbon\Carbon;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Import aset dari file Excel (.xlsx) dengan kolom sesuai template aplikasi (lihat KOLOM).
 * Nama jenis aset, kategori, kecamatan, desa, dan sumber dana dicocokkan ke master data tanpa membedakan huruf besar.
 * Semua baris diperiksa dulu: bila ada satu saja yang salah, tidak ada yang disimpan dan daftar kesalahan dikembalikan.
 * Baris dengan Kode (dari "Unduh Excel" di Data Aset) memperbarui aset itu; baris tanpa Kode menambah aset baru.
 */
class AssetImportService
{
    /** Judul kolom template untuk aset baru, urut seperti di file. */
    public const TEMPLATE = ['Jenis aset', 'Kategori', 'Kecamatan', 'Desa', 'Alamat', 'Latitude', 'Longitude', 'Sumber dana', 'Tahun anggaran', 'Tanggal diterima', 'Tanggal pasang', 'Kondisi', 'Kewenangan', 'Ruas jalan'];

    /** Semua kolom yang dibaca: template ditambah Kode dari file hasil "Unduh Excel". */
    public const KOLOM = [...self::TEMPLATE, 'Kode'];

    /** Kolom yang boleh tidak ada: kolom baru (agar file template lama tetap bisa diimport) dan Kode. */
    private const OPSIONAL = ['Kewenangan', 'Ruas jalan', 'Kode'];

    /** Kolom yang wajib diisi di setiap baris. */
    private const WAJIB = ['Jenis aset', 'Kecamatan', 'Desa', 'Alamat'];

    /** Batas baris sekali import, sama dengan batas marker di peta. */
    public const MAX_BARIS = 5000;

    /** Batas kesalahan yang dilaporkan agar respons tetap ringkas. */
    private const MAX_KESALAHAN = 100;

    /** Batas ukuran XML sheet setelah diekstrak, untuk menolak file zip yang membengkak. */
    private const MAX_XML_BYTES = 50 * 1024 * 1024;

    public function __construct(private AssetService $assets) {}

    /**
     * @return array{count: int, per_jenis: array<string, int>, diperbarui: int} per_jenis: jumlah per kunci jenis aset (lpju, rambu, apil)
     *
     * @throws ValidationException berisi `file` (format salah) atau `baris` (daftar kesalahan per baris)
     */
    public function import(string $path, User $petugas): array
    {
        $rows = $this->readRows($path);
        $header = array_map(fn ($cell) => mb_strtolower(trim((string) $cell)), array_shift($rows) ?? []);
        $index = [];
        foreach (self::KOLOM as $kolom) {
            $posisi = array_search(mb_strtolower($kolom), $header, true);
            if ($posisi === false && in_array($kolom, self::OPSIONAL, true)) {
                continue;
            }
            if ($posisi === false) {
                throw ValidationException::withMessages(['file' => "Kolom \"{$kolom}\" tidak ditemukan di baris pertama. Gunakan template dari aplikasi."]);
            }
            $index[$kolom] = $posisi;
        }

        $lookup = $this->lookups();
        $siap = [];
        $kesalahan = [];
        $barisSalah = 0;
        $kodeDipakai = [];
        foreach ($rows as $i => $row) {
            $nilai = array_map(fn (int $posisi) => trim((string) ($row[$posisi] ?? '')), $index);
            if (implode('', $nilai) === '') {
                continue;
            }

            // Baris 1 adalah judul kolom, jadi data pertama ada di baris 2.
            $nomor = $i + 2;
            [$data, $pesan] = $this->parseRow($nilai, $lookup);
            if (isset($data['_id'])) {
                $kode = mb_strtoupper(trim($nilai['Kode']));
                if (isset($kodeDipakai[$kode])) {
                    $pesan[] = "kode {$kode} sudah ada di baris {$kodeDipakai[$kode]}";
                }
                $kodeDipakai[$kode] ??= $nomor;
            }
            if ($pesan !== []) {
                if (++$barisSalah <= self::MAX_KESALAHAN) {
                    $kesalahan[] = "Baris {$nomor}: ".implode('; ', $pesan).'.';
                }

                continue;
            }
            $siap[] = $data;
        }

        if ($barisSalah > self::MAX_KESALAHAN) {
            $kesalahan[] = 'Dan '.($barisSalah - self::MAX_KESALAHAN).' baris lain yang juga salah.';
        }
        if ($kesalahan !== []) {
            throw ValidationException::withMessages(['baris' => $kesalahan]);
        }
        if ($siap === []) {
            throw ValidationException::withMessages(['file' => 'File tidak berisi data aset.']);
        }
        if (count($siap) > self::MAX_BARIS) {
            throw ValidationException::withMessages(['file' => 'Maksimal '.self::MAX_BARIS.' baris sekali import; bagi file menjadi beberapa bagian.']);
        }

        DB::transaction(function () use ($siap, $petugas): void {
            foreach ($siap as $data) {
                $model = config('aset.jenis')[$data['jenis']];
                $isi = collect($data)->except(['jenis', '_id'])->all();
                // Perubahan kondisi lewat update() agar tercatat di histori seperti ubah aset biasa.
                isset($data['_id'])
                    ? $this->assets->update($model::findOrFail($data['_id']), $isi, null, $petugas)
                    : $this->assets->store($model, $isi, $petugas);
            }
        });

        return [
            'count' => count($siap),
            'per_jenis' => array_count_values(array_column($siap, 'jenis')),
            'diperbarui' => count(array_filter($siap, fn (array $data): bool => isset($data['_id']))),
        ];
    }

    /**
     * @param  array<string, string>  $nilai  isi sel per judul kolom
     * @param  array<string, mixed>  $lookup  hasil lookups()
     * @return array{0: array<string, mixed>, 1: list<string>} data aset siap simpan dan daftar kesalahannya
     */
    private function parseRow(array $nilai, array $lookup): array
    {
        $pesan = [];
        foreach (self::WAJIB as $kolom) {
            if ($nilai[$kolom] === '') {
                $pesan[] = "{$kolom} wajib diisi";
            }
        }

        $kunci = fn (string $teks): string => mb_strtolower(preg_replace('/\s+/u', ' ', $teks));
        $ruasJalan = trim((string) ($nilai['Ruas jalan'] ?? ''));
        $data = ['alamat' => mb_substr($nilai['Alamat'], 0, 255), 'ruas_jalan' => $ruasJalan === '' ? null : mb_substr($ruasJalan, 0, 255)];

        $jenis = $lookup['jenis'][$kunci($nilai['Jenis aset'])] ?? null;
        if ($jenis === null && $nilai['Jenis aset'] !== '') {
            $pesan[] = "jenis aset \"{$nilai['Jenis aset']}\" tidak dikenal (isi ".implode(', ', config('aset.label')).')';
        }
        $data['jenis'] = $jenis;

        if ($jenis !== null) {
            $kategori = $lookup['kategori'][$jenis];
            $cocok = $kategori[$kunci($nilai['Kategori'])] ?? null;
            if ($kategori !== [] && $cocok === null) {
                $pesan[] = $nilai['Kategori'] === ''
                    ? 'kategori wajib diisi (pilihan: '.implode(', ', $kategori).')'
                    : "kategori \"{$nilai['Kategori']}\" tidak ada di Master data untuk ".config('aset.label')[$jenis];
            }
            $data[KategoriAset::KOLOM[$jenis]] = $cocok;
        }

        $kecamatan = $lookup['kecamatan'][$kunci($nilai['Kecamatan'])] ?? null;
        if ($kecamatan === null && $nilai['Kecamatan'] !== '') {
            $pesan[] = "kecamatan \"{$nilai['Kecamatan']}\" tidak ada di Master data";
        }
        $data['desa_id'] = $kecamatan === null ? null : ($lookup['desa'][$kecamatan][$kunci($nilai['Desa'])] ?? null);
        if ($kecamatan !== null && $data['desa_id'] === null && $nilai['Desa'] !== '') {
            $pesan[] = "desa \"{$nilai['Desa']}\" tidak ada di Kecamatan {$nilai['Kecamatan']}";
        }

        $data['sumber_dana_id'] = $lookup['sumber'][$kunci($nilai['Sumber dana'])] ?? null;
        if ($data['sumber_dana_id'] === null && $nilai['Sumber dana'] !== '') {
            $pesan[] = "sumber dana \"{$nilai['Sumber dana']}\" tidak ada di Master data";
        }

        foreach (['Latitude' => [-90, 90], 'Longitude' => [-180, 180]] as $kolom => [$min, $max]) {
            $angka = str_replace(',', '.', $nilai[$kolom]);
            if ($angka !== '' && (! is_numeric($angka) || $angka < $min || $angka > $max)) {
                $pesan[] = "{$kolom} \"{$nilai[$kolom]}\" bukan koordinat yang benar";
            }
            $data[strtolower($kolom)] = is_numeric($angka) ? (float) $angka : null;
        }
        if (($data['latitude'] === null) !== ($data['longitude'] === null)) {
            $pesan[] = 'latitude dan longitude harus diisi berpasangan';
        }

        $tahun = $nilai['Tahun anggaran'];
        if ($tahun !== '' && ! preg_match('/^\d{4}$/', $tahun)) {
            $pesan[] = "tahun anggaran \"{$tahun}\" harus 4 angka";
        }
        $data['tahun_anggaran'] = $tahun === '' ? null : (int) $tahun;

        foreach (['Tanggal diterima' => 'tanggal_diterima', 'Tanggal pasang' => 'tanggal_pasang'] as $kolom => $field) {
            $data[$field] = $this->parseDate($nilai[$kolom]);
            if ($data[$field] === false) {
                $pesan[] = "{$kolom} \"{$nilai[$kolom]}\" bukan tanggal (contoh: 2025-07-15 atau 15/07/2025)";
            }
        }

        $kondisi = $kunci($nilai['Kondisi']);
        $data['status'] = $kondisi === '' ? 'baik' : $kondisi;
        if (! in_array($data['status'], ['baik', 'rusak', 'perbaikan'], true)) {
            $pesan[] = "kondisi \"{$nilai['Kondisi']}\" harus Baik, Rusak, atau Perbaikan";
        }

        $kode = mb_strtoupper(trim($nilai['Kode'] ?? ''));
        if ($kode !== '') {
            $lama = $lookup['kode'][$kode] ?? null;
            if ($lama === null) {
                $pesan[] = "kode {$kode} tidak ditemukan (kosongkan Kode untuk menambah aset baru)";
            } elseif ($jenis !== null && $jenis !== $lama['jenis']) {
                $pesan[] = "kode {$kode} adalah ".config('aset.label')[$lama['jenis']].', bukan '.config('aset.label')[$jenis];
            } else {
                $data['_id'] = $lama['id'];
                if ($kondisi === '') {
                    $data['status'] = $lama['status'];
                } elseif ($data['status'] === 'perbaikan' && $lama['status'] !== 'perbaikan') {
                    $pesan[] = 'kondisi Perbaikan diubah lewat halaman ubah aset karena perlu memilih penanggung jawab';
                }
            }
        }

        $kewenangan = $kunci($nilai['Kewenangan'] ?? '');
        $data['kewenangan'] = $kewenangan === '' ? null : $kewenangan;
        if ($kewenangan !== '' && ! array_key_exists($kewenangan, config('aset.kewenangan'))) {
            $pesan[] = "kewenangan \"{$nilai['Kewenangan']}\" harus ".implode(', ', config('aset.kewenangan')).', atau dikosongkan';
        }

        return [$data, $pesan];
    }

    /**
     * Tanggal dari sel Excel: nomor seri tanggal Excel, atau teks Y-m-d / d/m/Y / d-m-Y.
     *
     * @return string|null|false tanggal Y-m-d, null bila kosong, false bila tidak terbaca
     */
    private function parseDate(string $teks): string|null|false
    {
        if ($teks === '') {
            return null;
        }
        if (is_numeric($teks)) {
            // Nomor seri Excel: jumlah hari sejak 30 Desember 1899.
            return (float) $teks >= 1 && (float) $teks < 100000 ? Carbon::create(1899, 12, 30)->addDays((int) $teks)->toDateString() : false;
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            $tanggal = DateTimeImmutable::createFromFormat("!{$format}", $teks);
            if ($tanggal !== false && $tanggal->format($format) === $teks) {
                return $tanggal->format('Y-m-d');
            }
        }

        return false;
    }

    /**
     * Master data dalam bentuk peta nama (huruf kecil) ke nilai yang disimpan.
     *
     * @return array{jenis: array<string, string>, kategori: array<string, array<string, string>>, kecamatan: array<string, string>, desa: array<string, array<string, int>>, sumber: array<string, int>, kode: array<string, array{jenis: string, id: int, status: string}>}
     */
    private function lookups(): array
    {
        $kecil = fn ($teks): string => mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $teks)));
        $jenis = [];
        $kategori = [];
        foreach (config('aset.label') as $key => $label) {
            $jenis[$kecil($label)] = $key;
            $jenis[$key] = $key;
            $kategori[$key] = collect(KategoriAset::namaUntuk($key))->keyBy($kecil)->all();
        }

        $desa = [];
        foreach (DB::table('desa')->get(['id', 'kd_kec', 'desa']) as $row) {
            $desa[$row->kd_kec][$kecil($row->desa)] = $row->id;
        }

        return [
            'jenis' => $jenis,
            'kategori' => $kategori,
            'kecamatan' => DB::table('kecamatan')->pluck('kode', 'kecamatan')->mapWithKeys(fn ($kode, $nama) => [$kecil($nama) => $kode])->all(),
            'desa' => $desa,
            'sumber' => DB::table('sumber_dana')->pluck('id', 'nama_sumber')->mapWithKeys(fn ($id, $nama) => [$kecil($nama) => $id])->all(),
            'kode' => $this->kodeAset(),
        ];
    }

    /**
     * Kode QR aset yang sudah ada (huruf besar) ke jenis, id, dan kondisinya, untuk baris yang memperbarui aset.
     *
     * @return array<string, array{jenis: string, id: int, status: string}>
     */
    private function kodeAset(): array
    {
        $kode = [];
        foreach (config('aset.jenis') as $jenis => $model) {
            foreach (DB::table((new $model)->getTable())->whereNotNull('qr_code')->get(['id', 'qr_code', 'status']) as $row) {
                $kode[mb_strtoupper($row->qr_code)] = ['jenis' => $jenis, 'id' => $row->id, 'status' => $row->status];
            }
        }

        return $kode;
    }

    /**
     * Isi sheet pertama file .xlsx sebagai daftar baris; setiap baris berisi teks sel menurut posisi kolom (A = 0).
     *
     * @return list<array<int, string>>
     *
     * @throws ValidationException bila file bukan .xlsx yang bisa dibaca
     */
    private function readRows(string $path): array
    {
        $zip = new ZipArchive;
        $gagal = ValidationException::withMessages(['file' => 'File tidak bisa dibaca. Simpan ulang sebagai Excel (.xlsx) lalu coba lagi.']);
        if ($zip->open($path) !== true) {
            throw $gagal;
        }

        try {
            $sheetPath = $this->firstSheetPath($zip) ?? throw $gagal;
            $strings = [];
            if (($shared = $this->readXml($zip, 'xl/sharedStrings.xml')) !== null) {
                foreach ($shared->si as $si) {
                    // Teks berformat terpecah dalam beberapa <r><t>; teks biasa langsung di <t>.
                    $strings[] = isset($si->t) ? (string) $si->t : implode('', array_map('strval', $si->xpath('.//*[local-name()="t"]')));
                }
            }

            $sheet = $this->readXml($zip, $sheetPath) ?? throw $gagal;
            $rows = [];
            foreach ($sheet->sheetData->row as $row) {
                $cells = [];
                foreach ($row->c as $c) {
                    // Atribut r ("C12") boleh tidak ditulis; sel tanpa r berada tepat setelah sel sebelumnya.
                    $kolom = isset($c['r']) ? $this->columnIndex((string) $c['r']) : ($cells === [] ? 0 : max(array_keys($cells)) + 1);
                    $cells[$kolom] = match ((string) $c['t']) {
                        's' => $strings[(int) $c->v] ?? '',
                        'inlineStr' => implode('', array_map('strval', $c->xpath('.//*[local-name()="t"]'))),
                        default => (string) $c->v,
                    };
                }
                $rows[isset($row['r']) ? (int) $row['r'] - 1 : count($rows)] = $cells;
            }
        } finally {
            $zip->close();
        }

        // Baris kosong di tengah file tidak ditulis Excel; isi celahnya agar nomor baris di pesan kesalahan tetap tepat.
        $hasil = [];
        for ($i = 0, $akhir = $rows === [] ? -1 : max(array_keys($rows)); $i <= $akhir; $i++) {
            $hasil[] = $rows[$i] ?? [];
        }

        return $hasil;
    }

    private function firstSheetPath(ZipArchive $zip): ?string
    {
        $workbook = $this->readXml($zip, 'xl/workbook.xml');
        $rels = $this->readXml($zip, 'xl/_rels/workbook.xml.rels');
        $sheet = $workbook?->sheets->sheet[0];
        if ($sheet === null || $rels === null) {
            return null;
        }

        $id = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
        foreach ($rels->Relationship as $rel) {
            if ((string) $rel['Id'] === $id) {
                $target = ltrim((string) $rel['Target'], '/');

                return str_starts_with($target, 'xl/') ? $target : "xl/{$target}";
            }
        }

        return null;
    }

    private function readXml(ZipArchive $zip, string $name): ?SimpleXMLElement
    {
        $stat = $zip->statName($name);
        if ($stat === false || $stat['size'] > self::MAX_XML_BYTES) {
            return null;
        }

        $xml = simplexml_load_string((string) $zip->getFromName($name), options: LIBXML_NONET);

        return $xml === false ? null : $xml;
    }

    /** "C12" → 2. */
    private function columnIndex(string $ref): int
    {
        $index = 0;
        foreach (str_split(preg_replace('/\d+/', '', $ref)) as $huruf) {
            $index = $index * 26 + (ord($huruf) - 64);
        }

        return $index - 1;
    }
}
