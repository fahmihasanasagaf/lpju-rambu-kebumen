<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\AssetImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

/**
 * Import aset dari Excel sesuai template: semua baris tersimpan, atau tidak ada sama sekali bila satu baris salah.
 */
class AssetImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']);
        SumberDana::create(['nama_sumber' => 'APBD Kabupaten']);
        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web');
    }

    public function test_operator_imports_lpju_rambu_and_apil_from_the_template(): void
    {
        $this->get('/assets/import')->assertOk()->assertSee('Import aset dari Excel')->assertSee('APBD Kabupaten');

        $this->post('/assets/import', ['file' => $this->xlsx([
            AssetImportService::KOLOM,
            ['LPJU', 'tenaga surya', 'KEBUMEN', 'panjer', 'Jl. Pemuda', '-7.6701', '109.6501', 'apbd kabupaten', '2025', 45853, '15/07/2025', 'Rusak', 'kabupaten', 'Jalan Pemuda'],
            [],
            ['Rambu', 'Rambu peringatan', 'Kebumen', 'Panjer', 'Jl. Pahlawan', '', '', '', '', '', '', ''],
            ['apil', 'Lampu satu warna (warning light)', 'Kebumen', 'Panjer', 'Simpang Tugu', '-7,6703', '109,6503', 'APBD Kabupaten', '', '2025-01-02', '', 'perbaikan'],
        ])], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('count', 3)
            ->assertJsonPath('message', '3 aset berhasil diimport (1 LPJU, 1 Rambu, 1 APIL).')
            ->assertJsonPath('redirect', route('assets.lpju.index', ['success' => 'batch']));

        $this->assertDatabaseHas('lpju', ['qr_code' => 'LPJU-0001', 'jenis_lpju' => 'Tenaga Surya', 'status' => 'rusak', 'tahun_anggaran' => 2025,
            'tanggal_diterima' => '2025-07-15', 'tanggal_pasang' => '2025-07-15', 'latitude' => '-7.6701', 'kewenangan' => 'kabupaten', 'ruas_jalan' => 'Jalan Pemuda']);
        $this->assertDatabaseHas('rambu', ['qr_code' => 'RAMBU-0001', 'status' => 'baik', 'latitude' => null, 'sumber_dana_id' => null]);
        $this->assertDatabaseHas('apil', ['qr_code' => 'APIL-0001', 'status' => 'perbaikan', 'latitude' => '-7.6703', 'tanggal_diterima' => '2025-01-02']);
    }

    public function test_one_wrong_row_saves_nothing_and_lists_errors_by_row_number(): void
    {
        $this->post('/assets/import', ['file' => $this->xlsx([
            AssetImportService::KOLOM,
            ['LPJU', 'Biasa', 'Kebumen', 'Panjer', 'Jl. Pemuda', '', '', 'APBD Kabupaten', '', '', '', ''],
            ['LPJU', 'Lampu sorot', 'Kebumen', 'Adomulyo', 'Jl. Pemuda', '-7.67', '', 'Hibah', '25', 'kemarin', '', 'Hampir mati', 'Bupati'],
        ])], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.baris.0', 'Baris 3: kategori "Lampu sorot" tidak ada di Master data untuk LPJU; desa "Adomulyo" tidak ada di Kecamatan Kebumen; '
                .'sumber dana "Hibah" tidak ada di Master data; latitude dan longitude harus diisi berpasangan; tahun anggaran "25" harus 4 angka; '
                .'Tanggal diterima "kemarin" bukan tanggal (contoh: 2025-07-15 atau 15/07/2025); kondisi "Hampir mati" harus Baik, Rusak, atau Perbaikan; '
                .'kewenangan "Bupati" harus Kementerian, Provinsi, Kabupaten, Desa, atau dikosongkan.');

        $this->assertDatabaseCount('lpju', 0);
    }

    public function test_file_from_the_old_template_without_kewenangan_and_ruas_jalan_still_imports(): void
    {
        $this->post('/assets/import', ['file' => $this->xlsx([
            array_values(array_diff(AssetImportService::KOLOM, ['Kewenangan', 'Ruas jalan'])),
            ['Rambu', 'Rambu peringatan', 'Kebumen', 'Panjer', 'Jl. Pahlawan', '', '', '', '', '', '', ''],
        ])], ['Accept' => 'application/json'])->assertCreated();

        $this->assertDatabaseHas('rambu', ['alamat' => 'Jl. Pahlawan', 'kewenangan' => null, 'ruas_jalan' => null]);
    }

    public function test_downloaded_excel_updates_the_same_assets_when_uploaded_again(): void
    {
        $this->post('/assets/import', ['file' => $this->xlsx([
            AssetImportService::TEMPLATE,
            ['LPJU', 'Biasa', 'Kebumen', 'Panjer', 'Depan SD', '', '', '', '', '', '', 'Rusak'],
            ['Rambu', 'Rambu peringatan', 'Kebumen', 'Panjer', 'Tikungan', '', '', '', '', '', '', ''],
        ])], ['Accept' => 'application/json'])->assertCreated();

        $unduhan = $this->getJson('/assets/ekspor?search=Depan')->assertOk()->assertJsonPath('kolom.0', 'Kode')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.Kode', 'LPJU-0001')->assertJsonPath('data.0.Kondisi', 'Rusak')->json();
        $baris = array_map(fn (string $kolom) => $unduhan['data'][0][$kolom] ?? '', $unduhan['kolom']);
        $ubah = fn (array $baris, array $isi) => array_values(array_replace(array_combine($unduhan['kolom'], $baris), $isi));

        $this->post('/assets/import', ['file' => $this->xlsx([
            $unduhan['kolom'],
            $ubah($baris, ['Ruas jalan' => 'jl. pemuda', 'Kewenangan' => 'Kabupaten', 'Kondisi' => 'Baik']),
            $ubah($baris, ['Kode' => '', 'Alamat' => 'Tiang baru']),
        ])], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('message', '1 aset diperbarui dan 1 aset ditambahkan (2 LPJU).');

        $this->assertDatabaseHas('lpju', ['qr_code' => 'LPJU-0001', 'alamat' => 'Depan SD', 'ruas_jalan' => 'Jalan Pemuda', 'kewenangan' => 'kabupaten', 'status' => 'baik']);
        $this->assertDatabaseHas('lpju', ['qr_code' => 'LPJU-0002', 'alamat' => 'Tiang baru']);
        $this->assertDatabaseHas('histori', ['status_lama' => 'rusak', 'status_baru' => 'baik']);

        $this->post('/assets/import', ['file' => $this->xlsx([
            $unduhan['kolom'],
            $ubah($baris, ['Kondisi' => 'Perbaikan']),
            $ubah($baris, []),
            $ubah($baris, ['Kode' => 'LPJU-9999']),
            $ubah($baris, ['Kode' => 'RAMBU-0001']),
        ])], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.baris', [
                'Baris 2: kondisi Perbaikan diubah lewat halaman ubah aset karena perlu memilih penanggung jawab.',
                'Baris 3: kode LPJU-0001 sudah ada di baris 2.',
                'Baris 4: kode LPJU-9999 tidak ditemukan (kosongkan Kode untuk menambah aset baru).',
                'Baris 5: kode RAMBU-0001 adalah Rambu, bukan LPJU.',
            ]);
    }

    public function test_file_without_the_template_columns_is_rejected(): void
    {
        $this->post('/assets/import', ['file' => $this->xlsx([['Nama', 'Lokasi'], ['Lampu 1', 'Panjer']])], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'Kolom "Jenis aset" tidak ditemukan di baris pertama. Gunakan template dari aplikasi.');
    }

    /**
     * File .xlsx minimal: teks sebagai shared string (seperti Excel), angka sebagai nilai biasa.
     *
     * @param  list<list<string|int>>  $rows
     */
    private function xlsx(array $rows): UploadedFile
    {
        $strings = [];
        $sheet = '';
        foreach ($rows as $r => $row) {
            $sheet .= '<row r="'.($r + 1).'">';
            foreach ($row as $c => $value) {
                $ref = chr(65 + $c).($r + 1);
                if (is_int($value)) {
                    $sheet .= "<c r=\"{$ref}\"><v>{$value}</v></c>";
                } elseif ($value !== '') {
                    $strings[] = htmlspecialchars($value);
                    $sheet .= "<c r=\"{$ref}\" t=\"s\"><v>".(count($strings) - 1).'</v></c>';
                }
            }
            $sheet .= '</row>';
        }

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/></Types>');
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Data" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'.implode('', array_map(fn ($s) => "<si><t>{$s}</t></si>", $strings)).'</sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sheet.'</sheetData></worksheet>');
        $zip->close();

        return new UploadedFile($path, 'aset.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
