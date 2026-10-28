<?php

namespace Tests\Feature;

use App\Models\Aduan;
use App\Models\AduanHistory;
use App\Models\Desa;
use App\Models\Histori;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\Rambu;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoriIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_asset_and_complaint_history_are_merged_newest_first_and_paginated(): void
    {
        [$operator, $lpju, $rambu, $aduan] = $this->fixtures();
        $this->travelTo('2026-10-20 08:00:00');
        $this->assetHistory($lpju, $operator, 'rusak');
        $this->travelTo('2026-10-21 08:00:00');
        AduanHistory::create(['aduan_id' => $aduan->id, 'status_lama' => 'baru', 'status_baru' => 'dikonfirmasi', 'diubah_oleh' => $operator->id]);
        $this->travelTo('2026-10-22 08:00:00');
        $this->assetHistory($rambu, $operator, 'perbaikan');

        $response = $this->actingAs($operator, 'sanctum')->getJson('/api/histori?per_page=2')->assertOk();

        $response->assertJsonPath('total', 3)
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('data.0.code', 'RAMBU-'.str_pad((string) $rambu->id, 4, '0', STR_PAD_LEFT))
            ->assertJsonPath('data.0.source', 'rambu')
            ->assertJsonPath('data.0.pengubah.name', $operator->name)
            ->assertJsonPath('data.1.code', 'ADUAN-'.str_pad((string) $aduan->id, 6, '0', STR_PAD_LEFT))
            ->assertJsonPath('data.1.aduan.alamat_kejadian', 'Jalan Pemuda');

        $this->actingAs($operator, 'sanctum')->getJson('/api/histori?per_page=2&page=2')
            ->assertJsonPath('data.0.source', 'lpju');
    }

    public function test_asset_history_keeps_the_time_so_same_day_changes_stay_in_order(): void
    {
        [$operator, $lpju, $rambu] = $this->fixtures();
        $this->travelTo('2026-10-28 15:30:00');
        $this->assetHistory($rambu, $operator, 'rusak');
        $this->travelTo('2026-10-28 08:00:00');
        $this->assetHistory($lpju, $operator, 'rusak');

        $rows = $this->actingAs($operator, 'sanctum')->getJson('/api/histori')->assertOk()->json('data');

        $this->assertSame(['rambu', 'lpju'], array_column($rows, 'source'));
        $this->assertStringStartsWith('2026-10-28T15:30:00', $rows[0]['tanggal']);
    }

    public function test_history_is_filtered_by_source_status_and_search_on_the_server(): void
    {
        [$operator, $lpju, $rambu, $aduan] = $this->fixtures();
        $this->assetHistory($lpju, $operator, 'rusak');
        $this->assetHistory($rambu, $operator, 'rusak');
        AduanHistory::create(['aduan_id' => $aduan->id, 'status_lama' => 'baru', 'status_baru' => 'dikonfirmasi', 'diubah_oleh' => $operator->id]);
        $get = fn (string $query) => $this->actingAs($operator, 'sanctum')->getJson('/api/histori?'.$query)->assertOk()->json('data');

        $this->assertSame(['rambu'], array_column($get('source=rambu'), 'source'));
        $this->assertSame(['aduan'], array_column($get('status_baru=dikonfirmasi'), 'source'));
        $this->assertSame(['lpju'], array_column($get('search='.$lpju->qr_code), 'source'));
        $this->assertSame(['aduan'], array_column($get('search=ADUAN-'.str_pad((string) $aduan->id, 6, '0', STR_PAD_LEFT)), 'source'));
        $this->assertSame(['aduan'], array_column($get('search=Pemuda'), 'source'));

        $this->actingAs($operator, 'sanctum')->getJson('/api/histori?source=semua')->assertJsonValidationErrors(['source']);
    }

    /**
     * @return array{0: User, 1: Lpju, 2: Rambu, 3: Aduan}
     */
    private function fixtures(): array
    {
        $operator = User::factory()->create(['role' => 'operator']);
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Kebumen']);
        $base = ['desa_id' => $desa->id, 'sumber_dana_id' => SumberDana::create(['nama_sumber' => 'APBD'])->id, 'alamat' => 'Jalan', 'status' => 'baik', 'petugas_id' => $operator->id];
        $lpju = Lpju::create($base);
        $lpju->update(['qr_code' => 'LPJU-'.str_pad((string) $lpju->id, 4, '0', STR_PAD_LEFT)]);
        $rambu = Rambu::create($base + ['jenis_rambu' => 'Rambu peringatan']);
        $rambu->update(['qr_code' => 'RAMBU-'.str_pad((string) $rambu->id, 4, '0', STR_PAD_LEFT)]);
        $aduan = Aduan::create([
            'aset_type' => Lpju::class, 'aset_id' => $lpju->id, 'nama_pelapor' => 'Warga', 'kategori_aduan' => 'lampu_mati',
            'deskripsi' => 'Padam', 'alamat_kejadian' => 'Jalan Pemuda', 'latitude' => -7.6, 'longitude' => 109.6,
            'status_aduan' => 'dikonfirmasi', 'tanggal_aduan' => now()->toDateString(),
        ]);

        return [$operator, $lpju, $rambu, $aduan];
    }

    private function assetHistory(Lpju|Rambu $asset, User $operator, string $status): void
    {
        Histori::create(['aset_type' => $asset::class, 'aset_id' => $asset->id, 'status_lama' => 'baik', 'status_baru' => $status, 'diubah_oleh' => $operator->id, 'tanggal' => now()]);
    }
}
