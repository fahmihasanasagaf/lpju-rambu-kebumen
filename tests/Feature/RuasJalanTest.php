<?php

namespace Tests\Feature;

use App\Models\Apil;
use App\Models\Desa;
use App\Models\JenisAset;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\Rambu;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * "Tambah per ruas jalan": LPJU, rambu, dan APIL di satu ruas jalan disimpan sekaligus, semua atau tidak sama sekali.
 */
class RuasJalanTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_records_lpju_rambu_and_apil_on_one_road_at_once(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        [$desa, $sumber] = $this->references();
        Lpju::create(['desa_id' => $desa->id, 'sumber_dana_id' => $sumber->id, 'alamat' => 'Jl. Lama', 'petugas_id' => $operator->id, 'qr_code' => 'LPJU-0001']);

        $this->actingAs($operator, 'web')->get('/assets/ruas-jalan?jenis=rambu')->assertOk()->assertSee('Tambah aset per ruas jalan')->assertDontSee('/api/', false);

        $this->postJson('/assets/ruas-jalan', $this->shared([
            ['jenis' => 'lpju', 'kategori' => 'Tenaga Surya', 'latitude' => -7.6701, 'longitude' => 109.6501],
            ['jenis' => 'lpju', 'kategori' => 'Biasa', 'latitude' => -7.6702, 'longitude' => 109.6502],
            ['jenis' => 'rambu', 'kategori' => 'Rambu peringatan', 'latitude' => -7.6703, 'longitude' => 109.6503],
            ['jenis' => 'apil', 'kategori' => 'Lampu satu warna (warning light)', 'latitude' => -7.6704, 'longitude' => 109.6504],
        ]))->assertCreated()
            ->assertJsonPath('count', 4)
            ->assertJsonPath('codes', ['LPJU-0002', 'LPJU-0003', 'RAMBU-0001', 'APIL-0001'])
            ->assertJsonPath('message', '4 aset berhasil ditambahkan: 2 LPJU (LPJU-0002 s.d. LPJU-0003), 1 Rambu (RAMBU-0001), 1 APIL (APIL-0001).');

        $this->assertDatabaseHas('lpju', ['qr_code' => 'LPJU-0002', 'jenis_lpju' => 'Tenaga Surya', 'alamat' => 'Jl. Pemuda', 'tahun_anggaran' => 2026, 'petugas_id' => $operator->id]);
        $this->assertDatabaseHas('lpju', ['qr_code' => 'LPJU-0003', 'jenis_lpju' => 'Biasa', 'latitude' => '-7.6702']);
        $this->assertDatabaseHas('rambu', ['qr_code' => 'RAMBU-0001', 'jenis_rambu' => 'Rambu peringatan', 'alamat' => 'Jl. Pemuda']);
        $this->assertDatabaseHas('apil', ['qr_code' => 'APIL-0001', 'jenis_apil' => 'Lampu satu warna (warning light)']);
    }

    public function test_new_asset_types_from_master_data_appear_and_save_on_the_same_road(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web');
        $this->references();
        $marka = JenisAset::create(['nama' => 'Marka jalan']);

        $this->get("/assets/ruas-jalan?jenis=lain-{$marka->id}")->assertOk()->assertSee('Marka jalan')->assertSee("lain-{$marka->id}");

        $this->postJson('/assets/ruas-jalan', $this->shared([
            ['jenis' => 'lpju', 'kategori' => 'Biasa', 'latitude' => -7.6701, 'longitude' => 109.6501],
            ['jenis' => "lain-{$marka->id}", 'latitude' => -7.6702, 'longitude' => 109.6502],
            ['jenis' => "lain-{$marka->id}", 'latitude' => -7.6703, 'longitude' => 109.6503, 'status' => 'rusak'],
        ]))->assertCreated()
            ->assertJsonPath('message', '3 aset berhasil ditambahkan: 1 LPJU (LPJU-0001), 2 Marka jalan (MARKA JALAN-0001 s.d. MARKA JALAN-0002).');

        $this->assertDatabaseHas('aset_lain', ['jenis_aset_id' => $marka->id, 'alamat' => 'Jl. Pemuda', 'latitude' => '-7.6702', 'status' => 'baik']);
        $this->assertDatabaseHas('aset_lain', ['jenis_aset_id' => $marka->id, 'latitude' => '-7.6703', 'status' => 'rusak']);

        $this->postJson('/assets/ruas-jalan', $this->shared([['jenis' => 'lain-999', 'latitude' => -7.67, 'longitude' => 109.65]]))
            ->assertUnprocessable()->assertJsonValidationErrors(['titik.0.jenis']);
    }

    public function test_each_point_can_override_the_starting_data(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web');
        [$desa, $sumber] = $this->references();
        $desaLain = Desa::create(['kd_kec' => '01', 'kd_desa' => '002', 'desa' => 'Bumirejo']);

        $this->postJson('/assets/ruas-jalan', $this->shared([
            ['jenis' => 'lpju', 'kategori' => 'Biasa', 'latitude' => -7.6701, 'longitude' => 109.6501],
            ['jenis' => 'lpju', 'kategori' => 'Biasa', 'latitude' => -7.6702, 'longitude' => 109.6502,
                'alamat' => 'Jl. Pemuda depan SD 1', 'status' => 'rusak', 'tahun_anggaran' => 2024, 'desa_id' => $desaLain->id, 'tanggal_pasang' => '2024-03-01'],
        ]) + ['status' => 'baik'])->assertCreated();

        $this->assertDatabaseHas('lpju', ['qr_code' => 'LPJU-0001', 'alamat' => 'Jl. Pemuda', 'status' => 'baik', 'tahun_anggaran' => 2026, 'desa_id' => $desa->id]);
        $this->assertDatabaseHas('lpju', ['qr_code' => 'LPJU-0002', 'alamat' => 'Jl. Pemuda depan SD 1', 'status' => 'rusak', 'tahun_anggaran' => 2024, 'desa_id' => $desaLain->id, 'sumber_dana_id' => $sumber->id]);

        // Tanpa data awal, setiap titik wajib membawa datanya sendiri; pesan menyebut nama kolom, bukan kunci teknis.
        $this->postJson('/assets/ruas-jalan', ['titik' => [['jenis' => 'lpju', 'kategori' => 'Biasa', 'latitude' => -7.67, 'longitude' => 109.65]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['titik.0.desa_id', 'titik.0.alamat'])
            ->assertJsonMissingValidationErrors(['titik.0.sumber_dana_id']);
    }

    public function test_each_point_can_carry_its_own_photo(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web');
        $this->references();

        $this->post('/assets/ruas-jalan', $this->shared([
            ['jenis' => 'lpju', 'kategori' => 'Biasa', 'latitude' => -7.6701, 'longitude' => 109.6501, 'foto' => UploadedFile::fake()->image('tiang-1.jpg')],
            ['jenis' => 'apil', 'kategori' => 'Lampu tiga warna', 'latitude' => -7.6702, 'longitude' => 109.6502],
        ]), ['Accept' => 'application/json'])->assertCreated();

        $foto = Lpju::where('qr_code', 'LPJU-0001')->value('foto');
        $this->assertStringStartsWith('foto/lpju/', $foto);
        Storage::disk('public')->assertExists($foto);
        $this->assertNull(Apil::where('qr_code', 'APIL-0001')->value('foto'));

        $this->post('/assets/ruas-jalan', $this->shared([
            ['jenis' => 'lpju', 'kategori' => 'Biasa', 'latitude' => -7.67, 'longitude' => 109.65, 'foto' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf')],
        ]), ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors(['titik.0.foto']);
        $this->assertSame(1, Lpju::count());
    }

    public function test_one_invalid_point_saves_nothing(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web');
        $this->references();

        $this->postJson('/assets/ruas-jalan', $this->shared([]))->assertUnprocessable()->assertJsonValidationErrors(['titik']);
        $this->postJson('/assets/ruas-jalan', $this->shared([
            ['jenis' => 'lpju', 'kategori' => 'Biasa', 'latitude' => -7.67, 'longitude' => 109.65],
            ['jenis' => 'rambu', 'kategori' => null, 'latitude' => -7.67, 'longitude' => 109.65],
            ['jenis' => 'lpju', 'kategori' => 'Panel surya', 'latitude' => -7.67, 'longitude' => 109.65],
            ['jenis' => 'tiang', 'latitude' => -95, 'longitude' => 109.65],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['titik.1.kategori', 'titik.2.kategori', 'titik.3.jenis', 'titik.3.latitude'])
            ->assertJsonPath('errors', fn (array $errors): bool => $errors['titik.1.kategori'] === ['Pilih jenis Rambu untuk titik 2.']);

        $this->assertDatabaseCount('lpju', 0);
        $this->assertDatabaseCount('rambu', 0);
        $this->assertDatabaseCount('apil', 0);
    }

    public function test_api_requires_a_token_and_returns_each_asset_with_its_type(): void
    {
        $this->references();
        $payload = $this->shared([
            ['jenis' => 'rambu', 'kategori' => 'Rambu larangan', 'latitude' => -7.67, 'longitude' => 109.65],
            ['jenis' => 'apil', 'kategori' => 'Lampu tiga warna', 'latitude' => -7.68, 'longitude' => 109.66],
        ]);

        $this->postJson('/api/aset/ruas-jalan', $payload)->assertUnauthorized();

        $this->actingAs(User::factory()->create(['role' => 'operator']), 'sanctum')->postJson('/api/aset/ruas-jalan', $payload)
            ->assertCreated()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.jenis', 'rambu')
            ->assertJsonPath('data.0.jenis_rambu', 'Rambu larangan')
            ->assertJsonPath('data.1.jenis', 'apil')
            ->assertJsonPath('data.1.qr_code', 'APIL-0001');
        $this->assertSame(1, Rambu::count());
        $this->assertSame(1, Apil::count());
    }

    /**
     * @param  list<array<string, mixed>>  $titik
     * @return array<string, mixed>
     */
    private function shared(array $titik): array
    {
        return ['desa_id' => Desa::first()->id, 'sumber_dana_id' => SumberDana::first()->id, 'alamat' => 'Jl. Pemuda', 'tahun_anggaran' => 2026, 'titik' => $titik];
    }

    /**
     * @return array{0: Desa, 1: SumberDana}
     */
    private function references(): array
    {
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);

        return [
            Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']),
            SumberDana::create(['nama_sumber' => 'APBD']),
        ];
    }
}
