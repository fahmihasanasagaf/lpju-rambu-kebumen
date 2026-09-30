<?php

namespace Tests\Feature;

use App\Models\Aduan;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\Rambu;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AssetPaginationSummaryTest extends TestCase
{
    use RefreshDatabase;

    private int $lpjuSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('kecamatan')) {
            Schema::create('kecamatan', function (Blueprint $table): void {
                $table->integer('id')->primary();
                $table->string('kode', 2)->unique('uq_kecamatan_kode');
                $table->string('kecamatan')->nullable();
                $table->string('latitude')->nullable();
                $table->string('longitude')->nullable();
            });
        }

        if (! Schema::hasTable('desa')) {
            Schema::create('desa', function (Blueprint $table): void {
                $table->integer('id')->primary();
                $table->string('kd_kec', 2)->nullable();
                $table->string('kd_desa', 4)->nullable();
                $table->string('desa', 64)->nullable();
                $table->string('kec_dtks', 32)->nullable();
                $table->string('latitude')->nullable();
                $table->string('longitude')->nullable();
                $table->index('kd_kec', 'idx_desa_kd_kec');
                $table->foreign('kd_kec', 'fk_desa_kecamatan')
                    ->references('kode')->on('kecamatan')
                    ->onUpdate('cascade')->onDelete('restrict');
            });
        }

        Kecamatan::firstOrCreate(['kode' => '01'], ['kecamatan' => 'Kebumen']);
        Desa::firstOrCreate(
            ['kd_kec' => '01', 'kd_desa' => '001'],
            ['desa' => 'Kebumen', 'kec_dtks' => 'Kebumen']
        );
        SumberDana::firstOrCreate(['nama_sumber' => 'APBD']);
    }

    public function test_lpju_list_is_paginated_with_accurate_total(): void
    {
        $this->createLpju(18);

        $response = $this->getJson('/api/lpju')->assertOk();

        $response->assertJsonPath('total', 18)
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('per_page', 15)
            ->assertJsonPath('last_page', 2)
            ->assertJsonCount(15, 'data');

        $this->getJson('/api/lpju?page=2')
            ->assertOk()
            ->assertJsonPath('total', 18)
            ->assertJsonCount(3, 'data');
    }

    public function test_rambu_list_is_paginated_with_accurate_total(): void
    {
        $this->createRambu(17);

        $this->getJson('/api/rambu')
            ->assertOk()
            ->assertJsonPath('total', 17)
            ->assertJsonCount(15, 'data');
    }

    public function test_per_page_is_clamped_to_a_maximum_of_100(): void
    {
        $this->createLpju(3);

        $this->getJson('/api/lpju?per_page=99999')
            ->assertOk()
            ->assertJsonPath('per_page', 100);
    }

    public function test_search_filter_runs_before_pagination(): void
    {
        $this->createLpju(18);
        $this->lpju(['alamat' => 'Jalan Contoh Khusus', 'qr_code' => 'LPJU-KHUSUS']);

        $response = $this->getJson('/api/lpju?search=KHUSUS')->assertOk();

        $response->assertJsonPath('total', 1)->assertJsonPath('data.0.alamat', 'Jalan Contoh Khusus');
        $this->getJson('/api/lpju?status=rusak')
            ->assertOk()
            ->assertJsonPath('total', 0);
    }

    public function test_distinct_years_are_returned_for_filter_options(): void
    {
        $this->lpju(['tahun_anggaran' => 2024]);
        $this->lpju(['tahun_anggaran' => 2025]);
        $this->lpju(['tahun_anggaran' => 2025]);

        $this->getJson('/api/lpju?distinct=tahun_anggaran')
            ->assertOk()
            ->assertJsonPath('data', [2025, 2024]);
    }

    public function test_summary_requires_auth_and_counts_all_database_rows(): void
    {
        $this->createLpju(25);
        $this->createRambu(4);
        $this->createAduan('baru');
        $this->createAduan('diproses');
        $this->createAduan('selesai');

        $this->getJson('/api/summary')->assertUnauthorized();

        $operator = User::factory()->create(['role' => 'operator']);
        $response = $this->actingAs($operator, 'sanctum')->getJson('/api/summary')->assertOk();

        $response->assertJsonPath('total_lpju', 25)
            ->assertJsonPath('total_rambu', 4)
            ->assertJsonPath('total_aduan', 3)
            ->assertJsonPath('selesai', 1)
            ->assertJsonPath('persentase_selesai', 33)
            ->assertJsonPath('perlu_ditindak', 2);
    }

    public function test_map_endpoint_returns_all_coordinated_assets_without_internal_fields(): void
    {
        $this->createLpju(20);
        $this->createRambu(5);
        $this->lpju(['latitude' => null, 'longitude' => null]);

        $response = $this->getJson('/api/assets/map')->assertOk();

        $response->assertJsonPath('total_lpju', 21)
            ->assertJsonPath('total_rambu', 5)
            ->assertJsonPath('total', 25)
            ->assertJsonPath('truncated', false)
            ->assertJsonCount(25, 'data');

        $marker = $response->json('data.0');
        $this->assertArrayHasKey('jenis', $marker);
        $this->assertArrayHasKey('latitude', $marker);
        $this->assertArrayNotHasKey('petugas_id', $marker);
        $this->assertArrayNotHasKey('sumber_dana_id', $marker);
        $this->assertArrayNotHasKey('password', $marker);
        $this->assertArrayNotHasKey('email', $marker);
    }

    public function test_public_asset_lookup_finds_assets_beyond_the_first_page(): void
    {
        $this->createLpju(18);
        $lastId = Lpju::orderByDesc('id')->first()->id;

        $this->getJson('/api/public/assets?type=lpju&per_page=15')
            ->assertOk()
            ->assertJsonPath('total', 18)
            ->assertJsonCount(15, 'data');

        $show = $this->getJson("/api/public/assets/lpju/{$lastId}")->assertOk();
        $show->assertJsonPath('id', $lastId);
        $this->assertArrayNotHasKey('password', $show->json());

        $this->getJson('/api/public/assets/lpju/999999')->assertNotFound();
        $this->getJson('/api/public/assets?per_page=99999&type=lpju')
            ->assertOk()
            ->assertJsonPath('per_page', 500);
    }

    public function test_public_asset_search_filters_server_side(): void
    {
        $this->createLpju(10);
        $this->lpju(['alamat' => 'Jalan Pencarian Publik']);

        $this->getJson('/api/public/assets?type=lpju&search=Pencarian')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.alamat', 'Jalan Pencarian Publik');
    }

    private function createLpju(int $count): void
    {
        for ($index = 1; $index <= $count; $index++) {
            $this->lpju([
                'alamat' => "Jalan Nomor {$index}",
                'status' => 'baik',
                'tahun_anggaran' => 2024,
            ]);
        }
    }

    private function createRambu(int $count): void
    {
        for ($index = 1; $index <= $count; $index++) {
            $this->createRambuRow($index);
        }
    }

    private function createAduan(string $status): void
    {
        Aduan::create([
            'aset_type' => Lpju::class,
            'aset_id' => Lpju::first()->id,
            'nama_pelapor' => 'Warga',
            'kategori_aduan' => 'lainnya',
            'deskripsi' => 'Keluhan',
            'alamat_kejadian' => 'Jalan',
            'latitude' => -7.6,
            'longitude' => 109.6,
            'status_aduan' => $status,
            'tanggal_aduan' => now()->toDateString(),
        ]);
    }

    private function lpju(array $overrides = []): Lpju
    {
        $this->lpjuSequence++;
        $defaults = [
            'desa_id' => Desa::first()->id,
            'sumber_dana_id' => SumberDana::first()->id,
            'alamat' => 'Jalan Kebumen',
            'latitude' => '-7.678600',
            'longitude' => '109.656500',
            'status' => 'baik',
            'qr_code' => 'LPJU-'.str_pad((string) $this->lpjuSequence, 4, '0', STR_PAD_LEFT),
            'petugas_id' => User::factory()->create(['role' => 'operator'])->id,
        ];

        return Lpju::create(array_merge($defaults, $overrides));
    }

    private function createRambuRow(int $index): Rambu
    {
        return Rambu::create([
            'desa_id' => Desa::first()->id,
            'sumber_dana_id' => SumberDana::first()->id,
            'jenis_rambu' => 'Peringatan',
            'alamat' => "Rambu Nomor {$index}",
            'latitude' => '-7.678600',
            'longitude' => '109.656500',
            'status' => 'baik',
            'tahun_anggaran' => 2024,
            'qr_code' => 'RAMBU-'.str_pad((string) $index, 4, '0', STR_PAD_LEFT),
            'petugas_id' => User::factory()->create(['role' => 'operator'])->id,
        ]);
    }
}
