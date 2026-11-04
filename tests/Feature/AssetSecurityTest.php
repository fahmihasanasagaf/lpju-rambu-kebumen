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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssetSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refs();
    }

    public function test_login_rate_limit(): void
    {
        Http::fake(['google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);
        User::factory()->create(['email' => 'rate@example.test']);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'rate@example.test', 'password' => 'wrong', 'captcha_token' => 'x']);
        } $this->postJson('/api/login', ['email' => 'rate@example.test', 'password' => 'wrong', 'captcha_token' => 'x'])->assertStatus(429);
    }

    public function test_aduan_rate_limit(): void
    {
        Http::fake(['google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);
        $a = $this->lpju();
        $p = ['jenis_aset' => 'lpju', 'aset_id' => $a->id, 'nama_pelapor' => 'Warga', 'deskripsi' => 'Rusak'];
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/aduan', $p + ['kontak_pelapor' => "081$i"]);
        } $this->postJson('/api/aduan', $p)->assertStatus(429);
    }

    public function test_lpju_and_rambu_accept_manually_entered_budget_years(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $lpjuResponse = $this->actingAs($operator, 'sanctum')
            ->postJson('/api/lpju', $this->payload(['tahun_anggaran' => 2031]));
        $lpjuResponse->assertCreated();
        $this->assertSame(2031, Lpju::findOrFail($lpjuResponse->json('id'))->tahun_anggaran);

        $rambuResponse = $this->actingAs($operator, 'sanctum')
            ->postJson('/api/rambu', $this->payload(['tahun_anggaran' => 2032, 'jenis_rambu' => 'Rambu peringatan']));
        $rambuResponse->assertCreated();
        $this->assertSame(2032, Rambu::findOrFail($rambuResponse->json('id'))->tahun_anggaran);
    }

    public function test_qr_code_follows_inserted_id_after_latest_asset_is_deleted(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'sanctum')->postJson('/api/lpju', $this->payload())->assertCreated();
        Lpju::findOrFail($this->postJson('/api/lpju', $this->payload())->json('id'))->delete();
        $lpju = $this->postJson('/api/lpju', $this->payload())->assertCreated();
        $rambu = $this->postJson('/api/rambu', $this->payload(['jenis_rambu' => 'Rambu peringatan']))->assertCreated();

        $this->assertSame('LPJU-'.str_pad((string) $lpju->json('id'), 4, '0', STR_PAD_LEFT), $lpju->json('qr_code'));
        $this->assertSame('RAMBU-'.str_pad((string) $rambu->json('id'), 4, '0', STR_PAD_LEFT), $rambu->json('qr_code'));
    }

    public function test_lpju_operator_admin_matrix_validation_upload(): void
    {
        Storage::fake('public');
        $u = User::factory()->create(['role' => 'operator']);
        $r = $this->actingAs($u, 'sanctum')->post('/api/lpju', $this->payload(['foto' => UploadedFile::fake()->image('x.jpg')]), ['Accept' => 'application/json']);
        $r->assertCreated();
        $id = $r->json('id');
        $this->actingAs($u, 'sanctum')->putJson("/api/lpju/$id", ['status' => 'rusak'])->assertOk();
        $this->actingAs($u, 'sanctum')->deleteJson("/api/lpju/$id")->assertForbidden();
        $this->actingAs($u, 'sanctum')->postJson('/api/lpju', $this->payload(['latitude' => 91, 'status' => 'bad']))->assertUnprocessable();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'sanctum')->deleteJson("/api/lpju/$id")->assertOk();
    }

    public function test_rambu_operator_admin_matrix_validation(): void
    {
        Storage::fake('public');
        $u = User::factory()->create(['role' => 'operator']);
        $r = $this->actingAs($u, 'sanctum')->postJson('/api/rambu', $this->payload(['jenis_rambu' => 'Rambu peringatan']));
        $r->assertCreated();
        $id = $r->json('id');
        $this->actingAs($u, 'sanctum')->putJson("/api/rambu/$id", ['status' => 'rusak'])->assertOk();
        $this->actingAs($u, 'sanctum')->deleteJson("/api/rambu/$id")->assertForbidden();
        $this->actingAs($u, 'sanctum')->postJson('/api/rambu', $this->payload(['jenis_rambu' => 'X', 'longitude' => -181, 'status' => 'bad']))->assertUnprocessable()->assertJsonValidationErrors(['jenis_rambu', 'longitude']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'sanctum')->deleteJson("/api/rambu/$id")->assertOk();
    }

    public function test_new_assets_only_accept_known_conditions_and_default_to_good(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator, 'sanctum')->postJson('/api/lpju', $this->payload(['status' => 'hilang']))
            ->assertUnprocessable()->assertJsonValidationErrors(['status']);
        $this->actingAs($operator, 'sanctum')->postJson('/api/rambu', $this->payload(['status' => 'hilang', 'jenis_rambu' => 'Rambu peringatan']))
            ->assertUnprocessable()->assertJsonValidationErrors(['status']);

        $this->actingAs($operator, 'sanctum')->postJson('/api/lpju', $this->payload(['status' => null]))
            ->assertCreated()->assertJsonPath('status', 'baik');
    }

    public function test_deleting_asset_removes_its_photos_complaints_and_history_only(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (['lpju' => $this->lpju(), 'rambu' => $this->rambu()] as $type => $asset) {
            $other = $type === 'lpju' ? $this->rambu() : $this->lpju();
            $assetFoto = UploadedFile::fake()->image('aset.jpg')->store("foto/$type", 'public');
            $asset->update(['foto' => $assetFoto]);
            $aduanFoto = UploadedFile::fake()->image('aduan.jpg')->store('foto/aduan', 'public');
            $aduan = $asset->aduan()->create(['nama_pelapor' => 'Warga', 'kategori_aduan' => 'lainnya', 'deskripsi' => 'Rusak', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6, 'foto' => $aduanFoto, 'status_aduan' => 'baru', 'tanggal_aduan' => now()->toDateString()]);
            $aduan->histories()->create(['status_lama' => 'baru', 'status_baru' => 'diproses', 'diubah_oleh' => $admin->id]);
            $asset->histori()->create(['status_lama' => 'baik', 'status_baru' => 'rusak', 'diubah_oleh' => $admin->id, 'tanggal' => now()]);
            $otherAduan = $other->aduan()->create(['nama_pelapor' => 'Warga', 'kategori_aduan' => 'lainnya', 'deskripsi' => 'Rusak', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6, 'status_aduan' => 'baru', 'tanggal_aduan' => now()->toDateString()]);

            $this->actingAs($admin, 'sanctum')->deleteJson("/api/$type/{$asset->id}")->assertOk();

            Storage::disk('public')->assertMissing($assetFoto);
            Storage::disk('public')->assertMissing($aduanFoto);
            $this->assertDatabaseMissing('aduan', ['id' => $aduan->id]);
            $this->assertDatabaseMissing('aduan_histories', ['aduan_id' => $aduan->id]);
            $this->assertDatabaseMissing('histori', ['aset_type' => $asset::class, 'aset_id' => $asset->id]);
            $this->assertDatabaseHas('aduan', ['id' => $otherAduan->id]);
        }
    }

    public function test_history_only_on_status_change(): void
    {
        $u = User::factory()->create(['role' => 'operator']);
        $a = $this->lpju(['status' => 'baik']);
        $this->actingAs($u, 'sanctum')->putJson("/api/lpju/{$a->id}", ['status' => 'rusak'])->assertOk();
        $this->assertDatabaseCount('histori', 1);
        $this->actingAs($u, 'sanctum')->putJson("/api/lpju/{$a->id}", ['alamat' => 'new'])->assertOk();
        $this->assertDatabaseCount('histori', 1);
    }

    public function test_history_failure_rolls_back(): void
    {
        Event::listen('eloquent.creating: '.Histori::class, fn () => throw new \RuntimeException('fail'));
        $u = User::factory()->create(['role' => 'operator']);
        $a = $this->lpju(['status' => 'baik']);
        $this->actingAs($u, 'sanctum')->putJson("/api/lpju/{$a->id}", ['status' => 'rusak'])->assertStatus(500);
        $this->assertDatabaseHas('lpju', ['id' => $a->id, 'status' => 'baik']);
        $this->assertDatabaseCount('histori', 0);
    }

    public function test_history_failure_rolls_back_rambu(): void
    {
        Event::listen('eloquent.creating: '.Histori::class, fn () => throw new \RuntimeException('fail'));
        $u = User::factory()->create(['role' => 'operator']);
        $a = $this->rambu(['status' => 'baik']);
        $this->actingAs($u, 'sanctum')->putJson("/api/rambu/{$a->id}", ['status' => 'rusak'])->assertStatus(500);
        $this->assertDatabaseHas('rambu', ['id' => $a->id, 'status' => 'baik']);
        $this->assertDatabaseCount('histori', 0);
    }

    public function test_replacing_lpju_photo_deletes_old_photo(): void
    {
        Storage::fake('public');
        $u = User::factory()->create(['role' => 'operator']);
        $old = UploadedFile::fake()->image('old.jpg');
        $r = $this->actingAs($u, 'sanctum')->post('/api/lpju', $this->payload(['foto' => $old]), ['Accept' => 'application/json']);
        $r->assertCreated();
        $oldPath = $r->json('foto');
        Storage::disk('public')->assertExists($oldPath);
        $new = UploadedFile::fake()->image('new.jpg');
        $this->actingAs($u, 'sanctum')->put("/api/lpju/{$r->json('id')}", ['foto' => $new], ['Accept' => 'application/json']);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists(Lpju::find($r->json('id'))->foto);
    }

    public function test_replacing_rambu_photo_deletes_old_photo(): void
    {
        Storage::fake('public');
        $u = User::factory()->create(['role' => 'operator']);
        $r = $this->actingAs($u, 'sanctum')->post('/api/rambu', $this->payload(['jenis_rambu' => 'Rambu peringatan', 'foto' => UploadedFile::fake()->image('old.jpg')]), ['Accept' => 'application/json']);
        $r->assertCreated();
        $oldPath = $r->json('foto');
        Storage::disk('public')->assertExists($oldPath);
        $this->actingAs($u, 'sanctum')->put("/api/rambu/{$r->json('id')}", ['foto' => UploadedFile::fake()->image('new.jpg')], ['Accept' => 'application/json']);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists(Rambu::find($r->json('id'))->foto);
    }

    public function test_upload_rejected_by_php_size_limit_reports_a_clear_reason(): void
    {
        Storage::fake('public');
        $u = User::factory()->create(['role' => 'operator']);

        // Di produksi PHP menolak file > upload_max_filesize (2M) lebih dulu
        // dengan UPLOAD_ERR_INI_SIZE, sehingga aturan `max` tidak sempat
        // berjalan dan Laravel menjawab lewat aturan implisit `uploaded`.
        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, 'x');

        $this->actingAs($u, 'sanctum')->post('/api/lpju', $this->payload([
            'foto' => new UploadedFile($path, 'besar.jpg', 'image/jpeg', UPLOAD_ERR_INI_SIZE, true),
        ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['foto'])
            ->assertJsonPath('errors.foto.0', 'Foto gagal diunggah. Pastikan ukuran file maksimal 2 MB dan format JPG, PNG, atau WEBP.');

        $this->assertDatabaseCount('lpju', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('foto/lpju'));

        @unlink($path);
    }

    private function payload(array $x = []): array
    {
        return array_merge(['desa_id' => Desa::first()->id, 'sumber_dana_id' => SumberDana::first()->id, 'alamat' => 'Jalan', 'latitude' => -6.2, 'longitude' => 106.8, 'status' => 'baik'], $x);
    }

    private function rambu(array $x = []): Rambu
    {
        return Rambu::create($this->payload($x) + ['jenis_rambu' => 'Peringatan', 'petugas_id' => User::factory()->create(['role' => 'operator'])->id]);
    }

    private function lpju(array $x = []): Lpju
    {
        return Lpju::create($this->payload($x) + ['petugas_id' => User::factory()->create(['role' => 'operator'])->id]);
    }

    private function refs(): void
    {
        if (! SumberDana::exists()) {
            SumberDana::create(['nama_sumber' => 'APBD']);
        }
        if (! Kecamatan::exists()) {
            Kecamatan::create(['kode' => '01', 'kecamatan' => 'Test']);
        }
        if (! Desa::exists()) {
            Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Test']);
        }
    }
}
