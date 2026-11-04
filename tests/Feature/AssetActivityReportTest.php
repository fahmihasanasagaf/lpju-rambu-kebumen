<?php

namespace Tests\Feature;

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
        $lpju = $this->lpju($desaKebumen, $operator, ['tanggal_pasang' => '2026-05-10']);
        $this->rambu($desaKebumen, $operator, ['tanggal_pasang' => '2026-05-11']);
        $this->lpju($desaBumiayu, $operator, ['tanggal_pasang' => '2026-05-12']);
        $repairLpju = $this->lpju($desaKebumen, $operator);
        $repairRambu = $this->rambu($desaBumiayu, $operator);
        $this->history($repairLpju, 'App\\Models\\Lpju', '2026-05-13');
        $this->history($repairRambu, 'App\\Models\\Rambu', '2026-05-14');

        $response = $this->actingAs($operator, 'sanctum')->getJson('/api/reports/installation-repair');

        $response->assertOk()
            ->assertJsonPath('totals.pemasangan.lpju', 2)
            ->assertJsonPath('totals.pemasangan.rambu', 1)
            ->assertJsonPath('totals.perbaikan.total', 2)
            ->assertJsonPath('data.0.kode', $bumiayu->kode)
            ->assertJsonPath('data.0.pemasangan.total', 1)
            ->assertJsonPath('data.0.perbaikan.rambu', 1)
            ->assertJsonPath('data.1.kode', $kebumen->kode)
            ->assertJsonPath('data.1.pemasangan.total', 2)
            ->assertJsonPath('data.1.perbaikan.lpju', 1);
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
        $this->assertSame(['lpju' => 0, 'rambu' => 0, 'total' => 0], $bumiayuRow['pemasangan']);
        $this->assertSame(['lpju' => 1, 'rambu' => 0, 'total' => 1], $bumiayuRow['perbaikan']);

        // The June installation and June status change fall outside the May range.
        $kebumenRow = $rows->firstWhere('kode', $kebumen->kode);
        $this->assertSame(['lpju' => 1, 'rambu' => 0, 'total' => 1], $kebumenRow['pemasangan']);
        $this->assertSame(['lpju' => 0, 'rambu' => 0, 'total' => 0], $kebumenRow['perbaikan']);

        // A district with no assets at all still appears with zeros.
        $ayahRow = $rows->firstWhere('kode', '03');
        $this->assertSame(['lpju' => 0, 'rambu' => 0, 'total' => 0], $ayahRow['pemasangan']);
        $this->assertSame(['lpju' => 0, 'rambu' => 0, 'total' => 0], $ayahRow['perbaikan']);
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

    public function test_csv_export_has_a_title_header_and_uses_semicolons_and_numeric_cells_for_indonesian_excel(): void
    {
        $view = file_get_contents(resource_path('views/reports/index.blade.php'));
        preg_match('/<script>(.*)<\/script>/s', $view, $match);
        $script = $match[1]."\n"
            .'const report = assetReport();'
            .'report.kecamatanList = [{ kode: "01", kecamatan: "Kebumen" }];'
            .'report.applied = { kecamatan: "01", desa: "", from: "2026-05-01", to: "2026-05-31" };'
            .'report.level = "desa";'
            .'report.rows = ['
            .'{ nama: "Panjer", pemasangan: { lpju: 4, rambu: 1, total: 5 }, perbaikan: { lpju: 0, rambu: 2, total: 2 } },'
            .'{ nama: "=HYPERLINK(\\"x\\");Ayah", pemasangan: { lpju: 0, rambu: 0, total: 0 }, perbaikan: { lpju: 0, rambu: 0, total: 0 } },'
            .'];'
            .'report.totals = { pemasangan: { lpju: 4, rambu: 1, total: 5 }, perbaikan: { lpju: 0, rambu: 2, total: 2 } };'
            .'process.stdout.write(report.csvContent(new Date("2026-11-04T10:00:00")) + "|||" + report.fileName);';

        $process = new Process(['node', '--input-type=module', '-e', $script]);
        $process->run();
        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        [$csv, $fileName] = explode('|||', $process->getOutput());
        $lines = explode("\r\n", $csv);

        $this->assertSame("\u{FEFF}LAPORAN PEMASANGAN DAN PERBAIKAN ASET LPJU DAN RAMBU", $lines[0]);
        $this->assertSame('Dinas Perhubungan Kabupaten Kebumen', $lines[1]);
        $this->assertSame('Wilayah;Kecamatan Kebumen', $lines[2]);
        $this->assertStringStartsWith('Periode;01 Mei 2026', $lines[3]);
        $this->assertStringStartsWith('Diunduh;04 November 2026', $lines[4]);
        $this->assertSame('', $lines[5]);
        $this->assertSame([
            'Desa;Pemasangan LPJU;Pemasangan Rambu;Total Pemasangan;Perbaikan LPJU;Perbaikan Rambu;Total Perbaikan',
            'Panjer;4;1;5;0;2;2',
            '"\'=HYPERLINK(""x"");Ayah";0;0;0;0;0;0',
            'Total;4;1;5;0;2;2',
        ], array_slice($lines, 6));
        $this->assertSame('laporan-pemasangan-perbaikan-kebumen.csv', $fileName);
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
            ->assertSee('Unduh CSV')
            ->assertSee(route('reports.index'));
    }

    /** @return array{Kecamatan, Kecamatan, Desa, Desa, User} */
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

    private function history(Lpju|Rambu $asset, string $type, string $date, string $status = 'perbaikan'): void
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
