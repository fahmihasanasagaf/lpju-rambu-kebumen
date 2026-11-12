<?php

namespace Tests\Feature;

use App\Models\Aduan;
use App\Models\Desa;
use App\Models\Histori;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintTest extends TestCase
{
    use RefreshDatabase;

    /** Jawaban palsu layanan reCAPTCHA untuk test di kelas ini. */
    private bool $captchaPasses = true;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['google.com/recaptcha/api/siteverify' => fn () => Http::response(['success' => $this->captchaPasses])]);

        $kecamatan = Kecamatan::first() ?: Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        Desa::first() ?: Desa::create(['kd_kec' => $kecamatan->kode, 'kd_desa' => '001', 'desa' => 'Kebumen']);
        SumberDana::first() ?: SumberDana::create(['nama_sumber' => 'APBD']);
    }

    public function test_public_complaint_submission_stores_location_and_photo(): void
    {
        Storage::fake('public');
        $asset = $this->asset();

        $response = $this->post('/api/aduan', [
            'captcha_token' => 'test-token', 'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lampu_mati',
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
            'captcha_token' => 'test-token', 'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya',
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
            'captcha_token' => 'test-token', 'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya',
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
            'captcha_token' => 'test-token', 'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya',
            'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6,
            'longitude' => 109.6, 'deskripsi' => 'Keluhan', 'status_aduan' => 'selesai',
        ])->assertCreated()->json('id');
        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/{$id}", ['status_aduan' => 'diproses', 'penanggung_jawab_id' => $operator->id])->assertOk()->assertJsonPath('ditindak_oleh', $operator->id);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'sanctum')->getJson('/api/aduan')->assertOk();
        $this->actingAs($admin, 'sanctum')->putJson("/api/aduan/{$id}", ['status_aduan' => 'selesai'])->assertOk();
    }

    public function test_public_complaint_rejects_invalid_photo_and_coordinates(): void
    {
        $asset = $this->asset();
        $this->postJson('/api/aduan', [
            'captcha_token' => 'test-token', 'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya',
            'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => 91,
            'longitude' => 109, 'deskripsi' => 'Keluhan', 'foto' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
        ])->assertUnprocessable()->assertJsonValidationErrors(['latitude', 'foto']);

        $this->postJson('/api/aduan', [
            'captcha_token' => 'test-token', 'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'apa saja',
            'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6, 'deskripsi' => 'Keluhan',
        ])->assertUnprocessable()->assertJsonValidationErrors(['kategori_aduan']);
    }

    public function test_oversized_photo_reports_a_clear_size_reason(): void
    {
        $asset = $this->asset();

        $this->postJson('/api/aduan', [
            'captcha_token' => 'test-token', 'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya',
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
        $create = fn () => $this->postJson('/api/aduan', ['captcha_token' => 'test-token', 'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya', 'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6, 'deskripsi' => 'Keluhan'])
            ->assertCreated()
            ->json('id');

        $ids = ['baru' => [$create()], 'diproses' => [$create(), $create()], 'selesai' => [$create()]];
        // Payload publik tidak boleh menyetel status, jadi status berbeda
        // ditetapkan lewat jalur otorisasi, bukan lewat store().
        foreach (['diproses', 'selesai'] as $status) {
            foreach ($ids[$status] as $id) {
                $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/{$id}", ['status_aduan' => $status, 'penanggung_jawab_id' => $operator->id])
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
        $id = $this->postJson('/api/aduan', ['captcha_token' => 'test-token', 'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya', 'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6, 'deskripsi' => 'Keluhan'])->json('id');
        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/$id", ['status_aduan' => 'diproses', 'keterangan' => 'Ditindak', 'penanggung_jawab_id' => $operator->id])->assertOk();
        $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/$id", ['status_aduan' => 'diproses'])->assertOk();
        $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/$id", ['status_aduan' => 'selesai'])->assertOk();
        $this->assertDatabaseCount('aduan_histories', 2);
        $this->assertDatabaseHas('aduan_histories', ['aduan_id' => $id, 'status_lama' => 'baru', 'status_baru' => 'diproses', 'diubah_oleh' => $operator->id]);
        $this->actingAs($operator, 'sanctum')->getJson('/api/aduan/'.$id)->assertJsonCount(2, 'histories');
        $this->actingAs($operator, 'sanctum')->getJson('/api/histori')->assertJsonFragment(['name' => $operator->name, 'role' => 'operator']);
        $this->actingAs($operator, 'sanctum')->getJson('/api/histori?source=aduan')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_complaint_stages_move_the_asset_status_and_log_asset_history(): void
    {
        $asset = $this->asset();
        $operator = User::factory()->create(['role' => 'operator']);
        $id = $this->postJson('/api/aduan', ['captcha_token' => 'test-token', 'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lampu_mati', 'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6, 'deskripsi' => 'Padam'])->json('id');
        $this->assertSame('baik', $asset->fresh()->status, 'A new complaint alone does not change the asset.');

        $expected = ['dikonfirmasi' => 'rusak', 'diproses' => 'perbaikan', 'selesai' => 'baik'];
        foreach ($expected as $statusAduan => $statusAset) {
            $this->actingAs($operator, 'sanctum')
                ->putJson("/api/aduan/{$id}", ['status_aduan' => $statusAduan, 'keterangan' => 'Dicek di lokasi', 'penanggung_jawab_id' => $operator->id])
                ->assertOk()
                ->assertJsonPath('aset.status', $statusAset);
        }

        $kode = 'ADUAN-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
        $this->assertDatabaseHas('histori', ['aset_type' => Lpju::class, 'aset_id' => $asset->id, 'status_lama' => 'baik', 'status_baru' => 'rusak', 'diubah_oleh' => $operator->id, 'keterangan' => "Dari aduan {$kode}: Dicek di lokasi"]);
        $this->assertDatabaseHas('histori', ['aset_id' => $asset->id, 'status_baru' => 'perbaikan', 'penanggung_jawab_id' => $operator->id]);
        $this->assertDatabaseHas('histori', ['aset_id' => $asset->id, 'status_lama' => 'rusak', 'status_baru' => 'perbaikan']);
        $this->assertDatabaseHas('histori', ['aset_id' => $asset->id, 'status_lama' => 'perbaikan', 'status_baru' => 'baik']);
    }

    public function test_rejected_complaint_and_unchanged_stage_leave_the_asset_alone(): void
    {
        $asset = $this->asset();
        $operator = User::factory()->create(['role' => 'operator']);
        $rejected = $this->postJson('/api/aduan', ['captcha_token' => 'test-token', 'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya', 'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6, 'deskripsi' => 'Iseng'])->json('id');

        $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/{$rejected}", ['status_aduan' => 'ditolak'])->assertOk();
        $this->assertSame('baik', $asset->fresh()->status);

        $confirmed = $this->postJson('/api/aduan', ['captcha_token' => 'test-token', 'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya', 'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6, 'deskripsi' => 'Rusak'])->json('id');
        $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/{$confirmed}", ['status_aduan' => 'dikonfirmasi'])->assertOk();

        // A manual override after confirmation survives re-saving the same complaint stage.
        $asset->fresh()->update(['status' => 'baik']);
        $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/{$confirmed}", ['status_aduan' => 'dikonfirmasi'])->assertOk();
        $this->assertSame('baik', $asset->fresh()->status);

        $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/{$confirmed}", ['status_aduan' => 'hilang'])->assertJsonValidationErrors(['status_aduan']);
        $this->assertSame(1, Histori::where('aset_id', $asset->id)->count(), 'Only the confirmation changed the asset.');
    }

    public function test_public_reporters_cannot_backdate_a_complaint(): void
    {
        $asset = $this->asset();

        $this->postJson('/api/aduan', [
            'captcha_token' => 'test-token', 'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lainnya', 'nama_pelapor' => 'Warga',
            'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6, 'deskripsi' => 'Padam', 'tanggal_aduan' => '2020-01-01',
        ])->assertCreated();

        $this->assertSame(now()->toDateString(), Aduan::sole()->tanggal_aduan);
    }

    public function test_asset_status_accounts_for_other_active_complaints_on_the_same_asset(): void
    {
        $asset = $this->asset();
        $operator = User::factory()->create(['role' => 'operator']);
        $complaint = fn (): int => $this->postJson('/api/aduan', ['captcha_token' => 'test-token', 'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lampu_mati', 'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6, 'deskripsi' => 'Padam'])->json('id');
        $setStage = fn (int $id, string $stage) => $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/{$id}", ['status_aduan' => $stage, 'penanggung_jawab_id' => $operator->id])->assertOk();
        [$first, $second] = [$complaint(), $complaint()];

        $setStage($first, 'dikonfirmasi');
        $setStage($first, 'diproses');
        $setStage($second, 'dikonfirmasi');
        $this->assertSame('perbaikan', $asset->fresh()->status, 'A newly confirmed duplicate does not undo a repair in progress.');

        $setStage($first, 'selesai');
        $this->assertSame('rusak', $asset->fresh()->status, 'The asset stays broken while another confirmed complaint is open.');

        $setStage($second, 'diproses');
        $setStage($second, 'selesai');
        $this->assertSame('baik', $asset->fresh()->status);
    }

    public function test_complaint_stages_only_move_forward_and_closed_complaints_stay_closed(): void
    {
        $asset = $this->asset();
        $operator = User::factory()->create(['role' => 'operator']);
        $complaint = fn (): int => $this->postJson('/api/aduan', ['captcha_token' => 'test-token', 'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lampu_mati', 'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6, 'deskripsi' => 'Padam'])->json('id');
        $setStage = fn (int $id, string $stage) => $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/{$id}", ['status_aduan' => $stage, 'penanggung_jawab_id' => $operator->id]);
        [$finished, $rejected] = [$complaint(), $complaint()];

        $setStage($finished, 'diproses')->assertOk();
        $setStage($finished, 'dikonfirmasi')->assertUnprocessable()->assertJsonValidationErrors(['status_aduan']);
        $setStage($finished, 'selesai')->assertOk();
        $setStage($finished, 'baru')->assertUnprocessable()
            ->assertJsonPath('errors.status_aduan.0', 'Aduan berstatus selesai tidak dapat diubah menjadi baru.');

        $setStage($rejected, 'ditolak')->assertOk();
        $setStage($rejected, 'selesai')->assertUnprocessable();

        $this->assertSame(['selesai', 'ditolak'], [Aduan::find($finished)->status_aduan, Aduan::find($rejected)->status_aduan]);
        $this->assertSame('baik', $asset->fresh()->status);
    }

    public function test_staff_list_pages_through_complaints_and_finds_them_by_their_code(): void
    {
        $asset = $this->asset();
        $complaints = collect(range(1, 3))->map(fn (int $day): Aduan => Aduan::create([
            'aset_type' => Lpju::class, 'aset_id' => $asset->id, 'nama_pelapor' => 'Warga', 'kategori_aduan' => 'lampu_mati',
            'deskripsi' => 'Padam', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6,
            'status_aduan' => 'baru', 'tanggal_aduan' => "2026-10-0{$day}",
        ]));
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator, 'sanctum')->getJson('/api/aduan?per_page=2&page=2')
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonPath('last_page', 2)
            ->assertJsonCount(1, 'data');

        $code = 'ADUAN-'.str_pad((string) $complaints[1]->id, 6, '0', STR_PAD_LEFT);
        $this->actingAs($operator, 'sanctum')->getJson('/api/aduan?search='.$code)
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $complaints[1]->id);
    }

    public function test_public_complaints_need_a_passing_captcha(): void
    {
        $asset = $this->asset();
        $payload = ['jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lampu_mati', 'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6, 'deskripsi' => 'Padam'];

        $this->postJson('/api/aduan', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['captcha_token' => 'Centang verifikasi captcha terlebih dahulu.']);

        $this->captchaPasses = false;
        $this->postJson('/api/aduan', $payload + ['captcha_token' => 'palsu'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['captcha_token' => 'Verifikasi captcha gagal, silakan coba lagi.']);

        $this->assertSame(0, Aduan::count());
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
