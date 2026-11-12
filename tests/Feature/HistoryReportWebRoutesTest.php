<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Histori;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman histori dan laporan memakai rute dan controller Web sendiri (login sesi).
 */
class HistoryReportWebRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_and_report_data_come_from_web_routes(): void
    {
        $this->getJson('/history/data')->assertUnauthorized();
        $this->getJson('/reports/data')->assertUnauthorized();

        $operator = User::factory()->create(['role' => 'operator']);
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $lpju = Lpju::create([
            'desa_id' => Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer'])->id,
            'sumber_dana_id' => SumberDana::create(['nama_sumber' => 'APBD'])->id,
            'alamat' => 'Jalan Kebumen', 'status' => 'perbaikan', 'tanggal_pasang' => '2026-05-10', 'petugas_id' => $operator->id,
        ]);
        Histori::create([
            'aset_type' => Lpju::class, 'aset_id' => $lpju->id, 'status_lama' => 'baik', 'status_baru' => 'perbaikan',
            'keterangan' => 'Kabel putus', 'diubah_oleh' => $operator->id, 'tanggal' => '2026-05-12',
        ]);
        $this->actingAs($operator, 'web');

        $this->getJson('/history/data?source=lpju')->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.keterangan', 'Kabel putus');
        $this->getJson('/history/data?source=semua')->assertUnprocessable()->assertJsonValidationErrors(['source']);

        $this->getJson('/reports/data?from=2026-05-01&to=2026-05-31')->assertOk()
            ->assertJsonPath('totals.pemasangan.lpju', 1)
            ->assertJsonPath('totals.perbaikan.lpju', 1);
        $this->getJson('/reports/data?from=2026-06-01&to=2026-05-01')->assertUnprocessable()->assertJsonValidationErrors(['from']);

        $this->get('/history')->assertOk()->assertDontSee('/api/', false);
        $this->get('/reports')->assertOk()->assertDontSee('/api/', false);
    }
}
