<?php

namespace Tests\Feature;

use App\Models\AsetLain;
use App\Models\Desa;
use App\Models\JenisAset;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\Rambu;
use App\Models\User;
use App\Services\AssetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menu Data Aset membuka daftar gabungan semua jenis aset, bukan langsung LPJU.
 */
class AssetListTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_aset_lists_every_asset_type_with_filters(): void
    {
        $this->getJson('/assets/data')->assertUnauthorized();

        $operator = User::factory()->create(['role' => 'operator']);
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']);
        $lainnya = Desa::create(['kd_kec' => '01', 'kd_desa' => '002', 'desa' => 'Selang']);
        $marka = JenisAset::create(['nama' => 'Marka jalan']);
        $data = ['alamat' => 'Jl. Pemuda', 'status' => 'baik', 'petugas_id' => $operator->id];

        $lpju = Lpju::create([...$data, 'desa_id' => $desa->id, 'qr_code' => 'LPJU-0001', 'latitude' => -7.67, 'longitude' => 109.65, 'kewenangan' => 'kabupaten']);
        Rambu::create([...$data, 'desa_id' => $lainnya->id, 'qr_code' => 'RAMBU-0001', 'jenis_rambu' => 'Peringatan', 'status' => 'rusak']);
        $aset = AsetLain::create([...$data, 'desa_id' => $desa->id, 'jenis_aset_id' => $marka->id, 'kewenangan' => 'provinsi']);

        $this->actingAs($operator, 'web')->get('/assets')->assertOk()->assertSee(route('assets.lain.index', $marka), false)->assertSee(route('assets.lain.create', $marka), false);
        $this->get('/dashboard')->assertSee(route('assets.index'), false);

        $this->getJson('/assets/data')->assertOk()->assertJsonPath('total', 3)
            ->assertJsonPath('data.0', [
                'jenis' => 'lpju', 'jenis_label' => 'LPJU', 'kode' => 'LPJU-0001', 'kategori' => null, 'alamat' => 'Jl. Pemuda', 'ruas_jalan' => null,
                'desa' => 'Panjer', 'kecamatan' => 'Kebumen', 'status' => 'baik', 'kewenangan' => 'kabupaten',
                'detail_url' => route('assets.lpju.show', $lpju->id), 'edit_url' => route('assets.lpju.edit', $lpju->id),
            ])
            ->assertJsonPath('data.1.kategori', 'Peringatan')
            ->assertJsonPath('data.2.kode', $aset->kode())
            ->assertJsonPath('data.2.detail_url', null)
            ->assertJsonPath('data.2.edit_url', route('assets.lain.edit', [$marka, $aset]));

        $this->getJson('/assets/data?status=rusak')->assertJsonPath('total', 1)->assertJsonPath('data.0.jenis', 'rambu');
        $this->getJson('/assets/data?kewenangan=provinsi')->assertJsonPath('total', 1)->assertJsonPath('data.0.jenis', "lain-{$marka->id}");
        $this->getJson('/assets/data?titik=ada')->assertJsonPath('total', 1)->assertJsonPath('data.0.kode', 'LPJU-0001');
        $this->getJson('/assets/data?search=selang')->assertJsonPath('total', 1)->assertJsonPath('data.0.kode', 'RAMBU-0001');
    }

    public function test_data_aset_filters_assets_with_empty_kewenangan_ruas_jalan_or_photo(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']);
        $data = ['alamat' => 'Depan SD', 'status' => 'baik', 'petugas_id' => $operator->id, 'desa_id' => $desa->id];
        Lpju::create([...$data, 'qr_code' => 'LPJU-0001', 'kewenangan' => 'kabupaten', 'ruas_jalan' => 'Jalan Pemuda', 'foto' => 'foto/lpju/a.jpg']);
        Lpju::create([...$data, 'qr_code' => 'LPJU-0002']);
        AsetLain::create([...$data, 'jenis_aset_id' => JenisAset::create(['nama' => 'Marka jalan'])->id, 'kewenangan' => 'desa']);

        $this->actingAs($operator, 'web');
        $this->getJson('/assets/data?kewenangan=kosong')->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.kode', 'LPJU-0002');
        $this->getJson('/assets/data?ruas=kosong')->assertOk()->assertJsonPath('total', 2);
        $this->getJson('/assets/data?ruas=ada')->assertOk()->assertJsonPath('total', 1);
        // Jenis tambahan tidak punya foto, jadi tidak ikut "belum ada foto".
        $this->getJson('/assets/data?foto=kosong')->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.kode', 'LPJU-0002');
        $this->getJson('/assets/lpju/data?kewenangan=kosong')->assertOk()->assertJsonPath('total', 1);

        // Kartu kelengkapan data di dashboard menghitung yang sama dan menautkan ke filter itu.
        $kelengkapan = app(AssetService::class)->kelengkapan();
        $this->assertSame(3, $kelengkapan['total']);
        $this->assertSame([3, 2, 1, 1], array_column($kelengkapan['kurang'], 'jumlah'));
        $this->get('/dashboard')->assertOk()->assertSee('Ruas jalan belum diisi')->assertSee(e(route('assets.index', ['ruas' => 'kosong'])), false);
    }

    public function test_sticker_print_page_shows_qr_stickers_of_filtered_assets(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']);
        $data = ['status' => 'baik', 'petugas_id' => $operator->id, 'desa_id' => $desa->id];
        $pemuda = Lpju::create([...$data, 'qr_code' => 'LPJU-0001', 'alamat' => 'Depan SD', 'ruas_jalan' => 'Jalan Pemuda']);
        Lpju::create([...$data, 'qr_code' => 'LPJU-0002', 'alamat' => 'Pasar', 'ruas_jalan' => 'Jalan Ahmad Yani']);
        AsetLain::create([...$data, 'jenis_aset_id' => JenisAset::create(['nama' => 'Marka jalan'])->id, 'alamat' => 'Marka', 'ruas_jalan' => 'Jalan Pemuda']);

        $this->get('/assets/stiker')->assertRedirect('/login');
        $this->actingAs($operator, 'web')->get('/assets/stiker?search=Pemuda')
            ->assertOk()
            ->assertSee('1 stiker QR')
            ->assertSee(url("/assets/lpju/{$pemuda->id}/qr/stiker"), false)
            ->assertDontSee('LPJU-0002');
        $this->get('/assets/stiker?search=tidak-ada')->assertOk()->assertSee('Tidak ada LPJU, rambu, atau APIL yang sesuai filter.');
    }
}
