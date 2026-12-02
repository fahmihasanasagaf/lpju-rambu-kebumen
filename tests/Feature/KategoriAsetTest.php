<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\KategoriAset;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\Rambu;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Master data kategori aset: admin menambah pilihan jenis (misalnya "Rambu bencana alam") tanpa mengubah kode.
 */
class KategoriAsetTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_adds_a_rambu_category_that_operators_can_use_right_away(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'web')->postJson('/master-data/kategori-aset', ['jenis' => 'rambu', 'nama' => 'Rambu bencana alam'])->assertForbidden();
        $this->actingAs($operator, 'sanctum')->postJson('/api/rambu', $this->payload(['jenis_rambu' => 'Rambu bencana alam']))
            ->assertUnprocessable()->assertJsonValidationErrors(['jenis_rambu']);

        $this->actingAs(User::factory()->create(['role' => 'admin']), 'web')
            ->postJson('/master-data/kategori-aset', ['jenis' => 'rambu', 'nama' => 'Rambu bencana alam'])
            ->assertCreated()->assertJsonPath('message', 'Kategori Rambu bencana alam berhasil ditambahkan.');
        // Nama sama boleh untuk jenis lain, tetapi tidak dobel dalam satu jenis.
        $this->postJson('/master-data/kategori-aset', ['jenis' => 'rambu', 'nama' => 'Rambu bencana alam'])->assertUnprocessable()->assertJsonValidationErrors(['nama']);
        $this->postJson('/master-data/kategori-aset', ['jenis' => 'tiang', 'nama' => 'Tiang baru'])->assertUnprocessable()->assertJsonValidationErrors(['jenis']);
        $this->getJson('/master-data/data')->assertOk()->assertJsonFragment(['jenis' => 'rambu', 'nama' => 'Rambu bencana alam', 'jumlah_aset' => 0]);

        $this->actingAs($operator, 'sanctum')->postJson('/api/rambu', $this->payload(['jenis_rambu' => 'Rambu bencana alam']))
            ->assertCreated()->assertJsonPath('jenis_rambu', 'Rambu bencana alam');
        $this->getJson('/api/kategori-aset?jenis=rambu')->assertOk()->assertJsonFragment(['nama' => 'Rambu bencana alam']);
        $this->actingAs($operator, 'web')->get('/assets/rambu/create')->assertOk()->assertSee('Rambu bencana alam');
    }

    public function test_lpju_type_becomes_required_once_lpju_categories_exist(): void
    {
        $this->assertSame(['Biasa', 'Tenaga Surya', 'LED', 'LHE'], KategoriAset::namaUntuk('lpju'));
        KategoriAset::where('jenis', 'lpju')->whereNotNull('induk_id')->delete();
        KategoriAset::where('jenis', 'lpju')->delete();
        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'sanctum')->postJson('/api/lpju', $this->payload())->assertCreated();
        $this->actingAs($operator, 'web')->get('/assets/lpju/create')->assertOk()->assertDontSee('Pilih jenis LPJU');

        KategoriAset::create(['jenis' => 'lpju', 'nama' => 'Solar cell 3 in 1']);

        $this->get('/assets/lpju/create')->assertOk()->assertSee('Pilih jenis LPJU')->assertSee('Solar cell 3 in 1');
        $this->actingAs($operator, 'sanctum')->postJson('/api/lpju', $this->payload())->assertUnprocessable()->assertJsonValidationErrors(['jenis_lpju']);
        $this->postJson('/api/lpju', $this->payload(['jenis_lpju' => 'Solar cell 3 in 1']))->assertCreated()->assertJsonPath('jenis_lpju', 'Solar cell 3 in 1');
        // LPJU lama tanpa jenis tetap bisa diedit tanpa mengisi jenis.
        $this->putJson('/api/lpju/'.Lpju::whereNull('jenis_lpju')->value('id'), ['status' => 'rusak'])->assertOk();
    }

    public function test_renaming_follows_assets_and_used_categories_cannot_be_moved_or_deleted(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $kategori = KategoriAset::create(['jenis' => 'rambu', 'nama' => 'Rambu bencana']);
        $unused = KategoriAset::create(['jenis' => 'rambu', 'nama' => 'Rambu cadangan']);
        $this->actingAs($operator, 'sanctum')->postJson('/api/rambu', $this->payload(['jenis_rambu' => 'Rambu bencana']))->assertCreated();

        $this->actingAs(User::factory()->create(['role' => 'admin']), 'web');
        $this->putJson("/master-data/kategori-aset/{$kategori->id}", ['jenis' => 'rambu', 'nama' => 'Rambu bencana alam'])->assertOk();
        $this->assertSame(1, Rambu::where('jenis_rambu', 'Rambu bencana alam')->count());
        $this->assertSame(0, Rambu::where('jenis_rambu', 'Rambu bencana')->count());

        $this->putJson("/master-data/kategori-aset/{$kategori->id}", ['jenis' => 'apil'])
            ->assertUnprocessable()->assertJsonPath('message', 'Kategori Rambu bencana alam sudah dipakai aset atau punya sub-kategori, sehingga jenis asetnya tidak dapat diubah.');
        $this->deleteJson("/master-data/kategori-aset/{$kategori->id}")
            ->assertUnprocessable()->assertJsonPath('message', 'Kategori Rambu bencana alam masih dipakai 1 aset, sehingga tidak dapat dihapus.');
        $this->deleteJson("/master-data/kategori-aset/{$unused->id}")->assertOk();
        $this->assertDatabaseMissing('kategori_aset', ['id' => $unused->id]);
    }

    public function test_solar_panel_lpju_has_sub_types_stored_with_their_full_name(): void
    {
        $panelSurya = KategoriAset::where('jenis', 'lpju')->where('nama', 'Tenaga Surya')->firstOrFail();
        KategoriAset::create(['jenis' => 'lpju', 'induk_id' => $panelSurya->id, 'nama' => '2 in 1']);
        KategoriAset::create(['jenis' => 'lpju', 'induk_id' => $panelSurya->id, 'nama' => '3 in 1']);
        $operator = User::factory()->create(['role' => 'operator']);

        // Kategori utama yang punya sub-kategori tidak bisa dipilih langsung; harus tipe lengkapnya.
        $this->actingAs($operator, 'sanctum')->postJson('/api/lpju', $this->payload(['jenis_lpju' => 'Tenaga Surya']))->assertUnprocessable()->assertJsonValidationErrors(['jenis_lpju']);
        $this->postJson('/api/lpju', $this->payload(['jenis_lpju' => 'Tenaga Surya 3 in 1']))->assertCreated();
        $this->postJson('/api/lpju', $this->payload(['jenis_lpju' => 'Biasa']))->assertCreated();
        $this->actingAs($operator, 'web')->get('/assets/lpju/create')->assertOk()->assertSee('kategoriSelect', false)->assertSee('Tenaga Surya');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'web')->postJson('/master-data/kategori-aset', ['jenis' => 'lpju', 'induk_id' => $panelSurya->id, 'nama' => '4 in 1'])->assertCreated();
        $this->assertSame(['Biasa', 'Tenaga Surya 2 in 1', 'Tenaga Surya 3 in 1', 'Tenaga Surya 4 in 1', 'LED', 'LHE'], KategoriAset::namaUntuk('lpju'));
        // Sub-kategori hanya satu tingkat dan induknya harus jenis aset yang sama.
        $anak = KategoriAset::where('nama', '4 in 1')->firstOrFail();
        $this->postJson('/master-data/kategori-aset', ['jenis' => 'lpju', 'induk_id' => $anak->id, 'nama' => 'Mini'])->assertUnprocessable()->assertJsonValidationErrors(['induk_id']);
        $this->postJson('/master-data/kategori-aset', ['jenis' => 'rambu', 'induk_id' => $panelSurya->id, 'nama' => 'Mini'])->assertUnprocessable()->assertJsonValidationErrors(['induk_id']);

        // Ganti nama induk ikut mengganti nama lengkap pada aset; induk yang punya sub-kategori tidak bisa dihapus.
        $this->putJson("/master-data/kategori-aset/{$panelSurya->id}", ['nama' => 'Panel surya'])->assertOk();
        $this->assertSame(1, Lpju::where('jenis_lpju', 'Panel surya 3 in 1')->count());
        $this->getJson('/master-data/data')->assertJsonFragment(['nama' => '3 in 1', 'induk' => 'Panel surya', 'jumlah_aset' => 1]);
        $this->deleteJson("/master-data/kategori-aset/{$panelSurya->id}")
            ->assertUnprocessable()->assertJsonPath('message', 'Kategori Panel surya masih punya 3 sub-kategori. Hapus sub-kategorinya dulu.');
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function payload(array $extra = []): array
    {
        Kecamatan::firstOrCreate(['kode' => '01'], ['kecamatan' => 'Kebumen']);
        $desa = Desa::firstOrCreate(['kd_kec' => '01', 'kd_desa' => '001'], ['desa' => 'Panjer']);
        $sumber = SumberDana::firstOrCreate(['nama_sumber' => 'APBD']);

        return ['desa_id' => $desa->id, 'sumber_dana_id' => $sumber->id, 'alamat' => 'Jl. Pemuda', 'latitude' => -7.67, 'longitude' => 109.65, ...$extra];
    }
}
