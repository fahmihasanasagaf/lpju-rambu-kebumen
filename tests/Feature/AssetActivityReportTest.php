<?php

namespace Tests\Feature;

use App\Models\Apil;
use App\Models\Desa;
use App\Models\Histori;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\Rambu;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class AssetActivityReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_groups_installations_and_repairs_by_district_and_asset_type(): void
    {
        [$kebumen, $bumiayu, $desaKebumen, $desaBumiayu, $operator] = $this->references();
        $this->lpju($desaKebumen, $operator, ['tanggal_pasang' => '2026-05-10']);
        $this->rambu($desaKebumen, $operator, ['tanggal_pasang' => '2026-05-11']);
        $this->lpju($desaBumiayu, $operator, ['tanggal_pasang' => '2026-05-12']);
        $repairLpju = $this->lpju($desaKebumen, $operator);
        $repairRambu = $this->rambu($desaBumiayu, $operator);
        $this->history($repairLpju, 'App\\Models\\Lpju', '2026-05-13');
        $this->history($repairRambu, 'App\\Models\\Rambu', '2026-05-14');
        $apil = $this->apil($desaBumiayu, $operator, ['tanggal_pasang' => '2026-05-15']);
        $this->history($apil, 'App\\Models\\Apil', '2026-05-16');

        $response = $this->actingAs($operator, 'sanctum')->getJson('/api/reports/installation-repair');

        $response->assertOk()
            ->assertJsonPath('totals.pemasangan.lpju', 2)
            ->assertJsonPath('totals.pemasangan.rambu', 1)
            ->assertJsonPath('totals.pemasangan.apil', 1)
            ->assertJsonPath('totals.perbaikan.apil', 1)
            ->assertJsonPath('totals.perbaikan.total', 3)
            ->assertJsonPath('data.0.kode', $bumiayu->kode)
            ->assertJsonPath('data.0.pemasangan.total', 2)
            ->assertJsonPath('data.0.perbaikan.rambu', 1)
            ->assertJsonPath('data.0.perbaikan.apil', 1)
            ->assertJsonPath('data.1.kode', $kebumen->kode)
            ->assertJsonPath('data.1.pemasangan.total', 2)
            ->assertJsonPath('data.1.perbaikan.lpju', 1);
    }

    public function test_condition_report_counts_current_asset_status_per_type_and_area(): void
    {
        [$kebumen, $bumiayu, $desaKebumen, $desaBumiayu, $operator] = $this->references();
        $this->lpju($desaKebumen, $operator);
        $this->lpju($desaKebumen, $operator, ['status' => 'rusak']);
        $this->lpju($desaBumiayu, $operator, ['status' => 'perbaikan', 'tanggal_pasang' => '2020-01-01']);
        $this->rambu($desaKebumen, $operator, ['status' => 'rusak']);
        $this->apil($desaBumiayu, $operator);

        $this->actingAs($operator, 'sanctum')->getJson('/api/reports/asset-condition?from=2026-01-01&to=2026-01-31')
            ->assertOk()
            ->assertJsonPath('level', 'kecamatan')
            ->assertJsonPath('totals.lpju', ['baik' => 1, 'rusak' => 1, 'perbaikan' => 1, 'total' => 3])
            ->assertJsonPath('totals.semua', ['baik' => 2, 'rusak' => 2, 'perbaikan' => 1, 'total' => 5])
            ->assertJsonPath('data.0.kode', $bumiayu->kode)
            ->assertJsonPath('data.0.apil.baik', 1)
            ->assertJsonPath('data.1.kode', $kebumen->kode)
            ->assertJsonPath('data.1.rambu.rusak', 1)
            ->assertJsonPath('data.1.semua.total', 3);

        // Halaman web memakai rute laporan yang sama dengan jenis_laporan=kondisi, dirinci per desa.
        $this->actingAs($operator, 'web')->getJson("/reports/data?jenis_laporan=kondisi&kecamatan={$kebumen->kode}")
            ->assertOk()
            ->assertJsonPath('level', 'desa')
            ->assertJsonPath('data.0.lpju.rusak', 1)
            ->assertJsonPath('totals.semua.total', 3);
        $this->getJson('/reports/data?jenis_laporan=lain')->assertUnprocessable()->assertJsonValidationErrors(['jenis_laporan']);
    }

    public function test_report_applies_date_range_to_installations_and_repairs_and_includes_zero_districts(): void
    {
        [$kebumen, $bumiayu, $desaKebumen, $desaBumiayu, $operator] = $this->references();
        Kecamatan::create(['kode' => '03', 'kecamatan' => 'Ayah']);
        $this->lpju($desaKebumen, $operator, ['tanggal_pasang' => '2026-05-10']);
        $this->lpju($desaKebumen, $operator, ['tanggal_pasang' => '2026-06-10']);
        $asset = $this->lpju($desaBumiayu, $operator);
        $this->history($asset, 'App\\Models\\Lpju', '2026-05-13');
        $this->history($asset, 'App\\Models\\Lpju', '2026-06-13', 'baik');

        $response = $this->actingAs($operator, 'sanctum')
            ->getJson('/api/reports/installation-repair?from=2026-05-01&to=2026-05-31');

        $response->assertOk()
            ->assertJsonPath('filters.from', '2026-05-01')
            ->assertJsonPath('filters.to', '2026-05-31')
            ->assertJsonPath('totals.pemasangan.total', 1)
            ->assertJsonPath('totals.perbaikan.total', 1)
            ->assertJsonPath('data.0.kode', '03')
            ->assertJsonCount(3, 'data');

        $rows = collect($response->json('data'));
        $bumiayuRow = $rows->firstWhere('kode', $bumiayu->kode);
        $this->assertSame(['lpju' => 0, 'rambu' => 0, 'apil' => 0, 'total' => 0], $bumiayuRow['pemasangan']);
        $this->assertSame(['lpju' => 1, 'rambu' => 0, 'apil' => 0, 'total' => 1], $bumiayuRow['perbaikan']);

        // The June installation and June status change fall outside the May range.
        $kebumenRow = $rows->firstWhere('kode', $kebumen->kode);
        $this->assertSame(['lpju' => 1, 'rambu' => 0, 'apil' => 0, 'total' => 1], $kebumenRow['pemasangan']);
        $this->assertSame(['lpju' => 0, 'rambu' => 0, 'apil' => 0, 'total' => 0], $kebumenRow['perbaikan']);

        // A district with no assets at all still appears with zeros.
        $ayahRow = $rows->firstWhere('kode', '03');
        $this->assertSame(['lpju' => 0, 'rambu' => 0, 'apil' => 0, 'total' => 0], $ayahRow['pemasangan']);
        $this->assertSame(['lpju' => 0, 'rambu' => 0, 'apil' => 0, 'total' => 0], $ayahRow['perbaikan']);
    }

    public function test_choosing_a_district_breaks_the_report_down_per_village_and_a_village_narrows_it(): void
    {
        [$kebumen, , $desaKebumen, $desaBumiayu, $operator] = $this->references();
        $desaPanjer = Desa::create(['kd_kec' => '01', 'kd_desa' => '002', 'desa' => 'Panjer']);
        $this->lpju($desaKebumen, $operator, ['tanggal_pasang' => '2026-05-10']);
        $this->lpju($desaKebumen, $operator, ['tanggal_pasang' => '2026-05-11']);
        $this->rambu($desaBumiayu, $operator, ['tanggal_pasang' => '2026-05-12']);
        $this->history($this->lpju($desaPanjer, $operator), 'App\\Models\\Lpju', '2026-05-13');

        $this->actingAs($operator, 'sanctum')
            ->getJson('/api/reports/installation-repair?kecamatan='.$kebumen->kode)
            ->assertOk()
            ->assertJsonPath('level', 'desa')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nama', 'Desa Kebumen')
            ->assertJsonPath('data.0.kecamatan', 'Kebumen')
            ->assertJsonPath('data.0.pemasangan.lpju', 2)
            ->assertJsonPath('data.1.nama', 'Panjer')
            ->assertJsonPath('data.1.perbaikan.lpju', 1)
            ->assertJsonPath('totals.pemasangan.total', 2);

        $this->actingAs($operator, 'sanctum')
            ->getJson("/api/reports/installation-repair?kecamatan={$kebumen->kode}&desa={$desaPanjer->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Panjer')
            ->assertJsonPath('totals.pemasangan.total', 0)
            ->assertJsonPath('totals.perbaikan.total', 1);
    }

    public function test_village_filter_must_belong_to_the_chosen_district(): void
    {
        [$kebumen, , , $desaBumiayu, $operator] = $this->references();

        $this->actingAs($operator, 'sanctum')
            ->getJson("/api/reports/installation-repair?kecamatan={$kebumen->kode}&desa={$desaBumiayu->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['desa']);

        $this->actingAs($operator, 'sanctum')
            ->getJson("/api/reports/installation-repair?desa={$desaBumiayu->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kecamatan']);
    }

    public function test_report_rejects_invalid_or_reversed_date_range(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator, 'sanctum')
            ->getJson('/api/reports/installation-repair?from=2026-06-01&to=2026-05-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['from', 'to']);

        $this->actingAs($operator, 'sanctum')
            ->getJson('/api/reports/installation-repair?from=not-a-date')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['from']);
    }

    public function test_excel_export_has_a_title_header_grouped_columns_and_wide_area_column(): void
    {
        $view = file_get_contents(resource_path('views/reports/index.blade.php'));
        preg_match('/<script>(.*)<\/script>/s', $view, $match);
        $script = 'import { buildXlsx } from '.json_encode('file://'.resource_path('js/xlsx.js')).';'
            .$match[1]."\n"
            .'const report = assetReport();'
            .'report.kecamatanList = [{ kode: "01", kecamatan: "Kebumen" }];'
            .'report.applied = { kecamatan: "01", desa: "", from: "2026-05-01", to: "2026-05-31" };'
            .'report.level = "desa";'
            .'report.rows = ['
            .'{ nama: "Panjer", pemasangan: { lpju: 4, rambu: 1, apil: 3, total: 8 }, perbaikan: { lpju: 0, rambu: 2, apil: 1, total: 3 } },'
            .'{ nama: "=HYPERLINK(\\"x\\") & Karangsari Lor", pemasangan: { lpju: 0, rambu: 0, total: 0 }, perbaikan: { lpju: 0, rambu: 0, total: 0 } },'
            .'];'
            .'report.totals = { pemasangan: { lpju: 4, rambu: 1, apil: 3, total: 8 }, perbaikan: { lpju: 0, rambu: 2, apil: 1, total: 3 } };'
            .'const bytes = buildXlsx(report.sheet(new Date("2026-11-04T10:00:00")));'
            .'const fileName = report.fileName;'
            .'report.applied = { kecamatan: "", desa: "", from: "", to: "", type: "kondisi" };'
            .'report.level = "kecamatan";'
            .'report.rows = [{ nama: "Kebumen", lpju: { baik: 2, rusak: 1, perbaikan: 0, total: 3 }, rambu: { baik: 1, rusak: 0, perbaikan: 0, total: 1 }, apil: { baik: 0, rusak: 0, perbaikan: 1, total: 1 }, semua: { baik: 3, rusak: 1, perbaikan: 1, total: 5 } }];'
            .'report.totals = { lpju: report.rows[0].lpju, rambu: report.rows[0].rambu, apil: report.rows[0].apil, semua: report.rows[0].semua };'
            .'const kondisi = report.sheet(new Date("2026-11-04T10:00:00"));'
            .'process.stdout.write(Buffer.from(bytes).toString("base64") + "|||" + fileName + "|||" + JSON.stringify({ merges: kondisi.merges, title: kondisi.rows[0][0].value, header: kondisi.rows[6].map((cell) => cell.value), first: kondisi.rows[8].map((cell) => cell.value) }));';

        $process = new Process(['node', '--input-type=module', '-e', $script]);
        $process->run();
        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        [$xlsx, $fileName, $kondisi] = explode('|||', $process->getOutput());

        // Laporan kondisi: kelompok kolom per jenis aset, masing-masing Baik, Rusak, Perbaikan, Total.
        $kondisi = json_decode($kondisi, true);
        $this->assertSame('LAPORAN KONDISI ASET LPJU, RAMBU, DAN APIL', $kondisi['title']);
        $this->assertSame(['A7:A8', 'B7:E7', 'F7:I7', 'J7:M7', 'N7:Q7'], $kondisi['merges']);
        $this->assertSame(['Kecamatan', 'LPJU', '', '', '', 'Rambu', '', '', '', 'APIL', '', '', '', 'Semua aset', '', '', ''], $kondisi['header']);
        $this->assertSame(['Kebumen', 2, 1, 0, 3, 1, 0, 0, 1, 0, 0, 1, 1, 3, 1, 1, 5], $kondisi['first']);

        $path = tempnam(sys_get_temp_dir(), 'laporan');
        file_put_contents($path, base64_decode($xlsx));
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path));
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertNotFalse($zip->getFromName('xl/styles.xml'));
        $zip->close();
        unlink($path);

        $this->assertSame('laporan-pemasangan-perbaikan-kebumen.xlsx', $fileName);

        // Kolom wilayah selebar nama terpanjang; kolom angka cukup lebar untuk judulnya.
        $this->assertStringContainsString('<col min="1" max="1" width="36" customWidth="1"/>', $sheet);
        $this->assertStringContainsString('<col min="2" max="2" width="11" customWidth="1"/>', $sheet);
        $this->assertStringContainsString('<col min="9" max="9" width="11" customWidth="1"/>', $sheet);
        $this->assertStringContainsString('<mergeCell ref="A7:A8"/><mergeCell ref="B7:E7"/><mergeCell ref="F7:I7"/>', $sheet);

        $this->assertStringContainsString('<t xml:space="preserve">LAPORAN PEMASANGAN DAN PERBAIKAN ASET LPJU, RAMBU, DAN APIL</t>', $sheet);
        $this->assertStringContainsString('<t xml:space="preserve">Kecamatan Kebumen</t>', $sheet);
        $this->assertStringContainsString('<t xml:space="preserve">01 Mei 2026', $sheet);
        $this->assertStringContainsString('<t xml:space="preserve">04 November 2026', $sheet);
        $this->assertStringContainsString('<c r="B7" s="3" t="inlineStr"><is><t xml:space="preserve">Pemasangan</t></is></c>', $sheet);
        $this->assertStringContainsString('<c r="F7" s="3" t="inlineStr"><is><t xml:space="preserve">Perbaikan</t></is></c>', $sheet);
        $this->assertStringContainsString('<c r="D8" s="3" t="inlineStr"><is><t xml:space="preserve">APIL</t></is></c>', $sheet);

        // Angka disimpan sebagai angka; teks berawalan "=" tetap teks, bukan rumus.
        $this->assertStringContainsString('<c r="A9" s="5" t="inlineStr"><is><t xml:space="preserve">Panjer</t></is></c><c r="B9" s="4"><v>4</v></c>', $sheet);
        $this->assertStringContainsString('<c r="D9" s="4"><v>3</v></c><c r="E9" s="4"><v>8</v></c>', $sheet);
        $this->assertStringContainsString('<c r="H9" s="4"><v>1</v></c><c r="I9" s="4"><v>3</v></c>', $sheet);
        $this->assertStringContainsString('<t xml:space="preserve">=HYPERLINK(&quot;x&quot;) &amp; Karangsari Lor</t>', $sheet);
        $this->assertStringNotContainsString('<f>', $sheet);
        $this->assertStringContainsString('<c r="A11" s="6" t="inlineStr"><is><t xml:space="preserve">Total</t></is></c><c r="B11" s="7"><v>4</v></c>', $sheet);
    }

    public function test_report_requires_operator_or_admin_and_page_is_linked_from_sidebar(): void
    {
        $this->getJson('/api/reports/installation-repair')->assertUnauthorized();
        $this->get('/reports')->assertRedirect('/login');

        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'sanctum')->getJson('/api/reports/installation-repair')->assertOk();
        $this->actingAs($operator, 'web')->get('/reports')
            ->assertOk()
            ->assertSee('Laporan per wilayah')
            ->assertSee('Unduh Excel')
            ->assertSee(route('reports.index'));
    }

    /** @return array{Kecamatan, Kecamatan, Desa, Desa, User} */
    public function test_condition_report_per_road_counts_each_road_in_the_chosen_district(): void
    {
        [$kebumen, , $desaKebumen, $desaBumiayu, $operator] = $this->references();
        $this->lpju($desaKebumen, $operator, ['ruas_jalan' => 'Jalan Pemuda', 'status' => 'rusak']);
        $this->lpju($desaKebumen, $operator, ['ruas_jalan' => 'Jalan Pemuda']);
        $this->rambu($desaKebumen, $operator, ['ruas_jalan' => 'Jalan Ahmad Yani']);
        $this->lpju($desaKebumen, $operator);
        $this->lpju($desaBumiayu, $operator, ['ruas_jalan' => 'Jalan Pemuda']);

        $this->actingAs($operator, 'web')->getJson("/reports/data?jenis_laporan=ruas&kecamatan={$kebumen->kode}")
            ->assertOk()
            ->assertJsonPath('level', 'ruas')
            ->assertJsonPath('data.*.nama', ['Jalan Ahmad Yani', 'Jalan Pemuda', 'Ruas jalan belum diisi'])
            ->assertJsonPath('data.1.lpju', ['baik' => 1, 'rusak' => 1, 'perbaikan' => 0, 'total' => 2])
            ->assertJsonPath('data.2.semua.total', 1)
            ->assertJsonPath('totals.semua.total', 4);

        $this->get('/reports?jenis=ruas')->assertOk()->assertSee('Kondisi per ruas jalan');
    }

    private function references(): array
    {
        $kebumen = Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $bumiayu = Kecamatan::create(['kode' => '02', 'kecamatan' => 'Bumiayu']);
        $desaKebumen = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Desa Kebumen']);
        $desaBumiayu = Desa::create(['kd_kec' => '02', 'kd_desa' => '001', 'desa' => 'Desa Bumiayu']);
        $sumber = SumberDana::create(['nama_sumber' => 'APBD']);
        $operator = User::factory()->create(['role' => 'operator']);

        $this->sumberDanaId = $sumber->id;

        return [$kebumen, $bumiayu, $desaKebumen, $desaBumiayu, $operator];
    }

    private int $sumberDanaId;

    private function lpju(Desa $desa, User $operator, array $attributes = []): Lpju
    {
        return Lpju::create(array_merge([
            'desa_id' => $desa->id,
            'sumber_dana_id' => $this->sumberDanaId,
            'alamat' => 'Jalan Kebumen',
            'latitude' => '-7.6',
            'longitude' => '109.6',
            'status' => 'baik',
            'petugas_id' => $operator->id,
        ], $attributes));
    }

    private function rambu(Desa $desa, User $operator, array $attributes = []): Rambu
    {
        return Rambu::create(array_merge([
            'desa_id' => $desa->id,
            'sumber_dana_id' => $this->sumberDanaId,
            'jenis_rambu' => 'Rambu peringatan',
            'alamat' => 'Jalan Kebumen',
            'latitude' => '-7.6',
            'longitude' => '109.6',
            'status' => 'baik',
            'petugas_id' => $operator->id,
        ], $attributes));
    }

    private function apil(Desa $desa, User $operator, array $attributes = []): Apil
    {
        return Apil::create(array_merge([
            'desa_id' => $desa->id,
            'sumber_dana_id' => $this->sumberDanaId,
            'alamat' => 'Simpang Tugu Lawet',
            'status' => 'baik',
            'petugas_id' => $operator->id,
        ], $attributes));
    }

    private function history(Lpju|Rambu|Apil $asset, string $type, string $date, string $status = 'perbaikan'): void
    {
        Histori::create([
            'aset_type' => $type,
            'aset_id' => $asset->id,
            'status_lama' => 'baik',
            'status_baru' => $status,
            'diubah_oleh' => $asset->petugas_id,
            'tanggal' => $date,
        ]);
    }
}
