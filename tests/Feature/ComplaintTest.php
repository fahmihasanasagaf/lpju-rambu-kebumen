<?php

namespace Tests\Feature;

use App\Models\Aduan;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $kecamatan = Kecamatan::first() ?: Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        Desa::first() ?: Desa::create(['kd_kec' => $kecamatan->kode, 'kd_desa' => '001', 'desa' => 'Kebumen']);
        SumberDana::first() ?: SumberDana::create(['nama_sumber' => 'APBD']);
    }

    public function test_public_complaint_submission_stores_location_and_photo(): void
    {
        Storage::fake('public');
        $asset = $this->asset();

        $response = $this->post('/api/aduan', [
            'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lampu_mati',
            'nama_pelapor' => 'Warga Kebumen', 'kontak_pelapor' => '081234',
            'alamat_kejadian' => 'Jalan Kebumen', 'latitude' => '-7.678600', 'longitude' => '109.656500',
            'deskripsi' => 'Lampu tidak menyala', 'foto' => UploadedFile::fake()->image('aduan.jpg'),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()->assertJsonPath('status_aduan', 'baru')->assertJsonMissing(['status_aduan' => 'selesai']);
        $this->assertDatabaseHas('aduan', ['aset_id' => $asset->id, 'alamat_kejadian' => 'Jalan Kebumen', 'latitude' => '-7.678600']);
        Storage::disk('public')->assertExists($response->json('foto'));
    }

    public function test_public_complaint_response_only_exposes_public_asset_fields(): void
    {
        $asset = $this->asset();

        $response = $this->postJson('/api/aduan', [
            'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya',
            'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6, 'deskripsi' => 'Keluhan',
        ]);

        $response->assertCreated()
            ->assertJsonPath('aset.id', $asset->id)
            ->assertJsonMissingPath('aset.petugas_id')
            ->assertJsonMissingPath('aset.sumber_dana_id');
    }

    public function test_guests_cannot_read_or_update_internal_complaints(): void
    {
        $asset = $this->asset();
        $created = $this->postJson('/api/aduan', [
            'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya',
            'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6,
            'longitude' => 109.6, 'deskripsi' => 'Keluhan',
        ])->json('id');

        $this->getJson('/api/aduan')->assertUnauthorized();
        $this->getJson("/api/aduan/{$created}")->assertUnauthorized();
        $this->putJson("/api/aduan/{$created}", ['status_aduan' => 'diproses'])->assertUnauthorized();
    }

    public function test_admin_and_operator_can_manage_status_but_public_payload_cannot_set_it(): void
    {
        $asset = $this->asset();
        $id = $this->postJson('/api/aduan', [
            'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya',
            'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6,
            'longitude' => 109.6, 'deskripsi' => 'Keluhan', 'status_aduan' => 'selesai',
        ])->assertCreated()->json('id');
        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/{$id}", ['status_aduan' => 'diproses'])->assertOk()->assertJsonPath('ditindak_oleh', $operator->id);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'sanctum')->getJson('/api/aduan')->assertOk();
        $this->actingAs($admin, 'sanctum')->putJson("/api/aduan/{$id}", ['status_aduan' => 'selesai'])->assertOk();
    }

    public function test_public_complaint_rejects_invalid_photo_and_coordinates(): void
    {
        $asset = $this->asset();
        $this->postJson('/api/aduan', [
            'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya',
            'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => 91,
            'longitude' => 109, 'deskripsi' => 'Keluhan', 'foto' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
        ])->assertUnprocessable()->assertJsonValidationErrors(['latitude', 'foto']);
    }

    public function test_oversized_photo_reports_a_clear_size_reason(): void
    {
        $asset = $this->asset();

        $this->postJson('/api/aduan', [
            'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya',
            'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6,
            'longitude' => 109.6, 'deskripsi' => 'Keluhan',
            'foto' => UploadedFile::fake()->create('besar.jpg', 3000, 'image/jpeg'),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['foto'])
            ->assertJsonPath('errors.foto.0', 'Ukuran foto terlalu besar: maksimal 2 MB per file (JPG, PNG, atau WEBP).');

        $this->assertDatabaseCount('aduan', 0);
    }

    public function test_public_complaint_page_is_renderable(): void
    {
        $this->get('/aduan')->assertOk()->assertSee('Kirim aduan')->assertSee('complaint-map');
    }

    public function test_complaint_detail_page_renders_map_for_authenticated_user(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator, 'web')
            ->get('/complaints/1')
            ->assertOk()
            ->assertSee('complaint-detail-map')
            ->assertSee('mapError')
            ->assertSee('tileError')
            ->assertSee('markerError');
    }

    public function test_complaint_summary_requires_auth_and_counts_all_statuses(): void
    {
        $asset = $this->asset();

        $this->getJson('/api/aduan/summary')->assertUnauthorized();

        $operator = User::factory()->create(['role' => 'operator']);

        // Jumlah tiap status sengaja berbeda: salah menghitung satu status saja
        // sudah mengubah total, jumlah selesai, maupun persentasenya.
        $create = fn () => $this->postJson('/api/aduan', ['jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya', 'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6, 'deskripsi' => 'Keluhan'])
            ->assertCreated()
            ->json('id');

        $ids = ['baru' => [$create()], 'diproses' => [$create(), $create()], 'selesai' => [$create()]];
        // Payload publik tidak boleh menyetel status, jadi status berbeda
        // ditetapkan lewat jalur otorisasi, bukan lewat store().
        foreach (['diproses', 'selesai'] as $status) {
            foreach ($ids[$status] as $id) {
                $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/{$id}", ['status_aduan' => $status])
                    ->assertOk()
                    ->assertJsonPath('status_aduan', $status);
            }
        }

        $this->assertDatabaseCount('aduan', 4);
        $this->assertSame(1, Aduan::where('status_aduan', 'baru')->count());
        $this->assertSame(2, Aduan::where('status_aduan', 'diproses')->count());
        $this->assertSame(1, Aduan::where('status_aduan', 'selesai')->count());

        $response = $this->actingAs($operator, 'sanctum')->getJson('/api/aduan/summary')->assertOk();

        $response->assertJsonStructure(['total', 'selesai', 'persentase_selesai'])
            ->assertJsonPath('total', 4)
            ->assertJsonPath('selesai', 1)
            ->assertJsonPath('persentase_selesai', 25);
    }

    public function test_status_changes_create_deduplicated_complaint_history(): void
    {
        $asset = $this->asset();
        $id = $this->postJson('/api/aduan', ['jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya', 'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6, 'deskripsi' => 'Keluhan'])->json('id');
        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/$id", ['status_aduan' => 'diproses', 'keterangan' => 'Ditindak'])->assertOk();
        $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/$id", ['status_aduan' => 'diproses'])->assertOk();
        $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/$id", ['status_aduan' => 'selesai'])->assertOk();
        $this->assertDatabaseCount('aduan_histories', 2);
        $this->assertDatabaseHas('aduan_histories', ['aduan_id' => $id, 'status_lama' => 'baru', 'status_baru' => 'diproses', 'diubah_oleh' => $operator->id]);
        $this->actingAs($operator, 'sanctum')->getJson('/api/aduan/'.$id)->assertJsonCount(2, 'histories');
        $this->actingAs($operator, 'sanctum')->getJson('/api/histori')->assertJsonFragment(['name' => $operator->name, 'role' => 'operator']);
        $this->actingAs($operator, 'sanctum')->getJson('/api/histori?source=aduan')->assertOk()->assertJsonCount(2);
    }

    private function asset(): Lpju
    {
        return Lpju::create([
            'desa_id' => Desa::first()->id, 'sumber_dana_id' => SumberDana::first()->id,
            'alamat' => 'Jalan Kebumen', 'latitude' => '-7.678600', 'longitude' => '109.656500',
            'status' => 'baik', 'petugas_id' => User::factory()->create(['role' => 'operator'])->id,
        ]);
    }
}
