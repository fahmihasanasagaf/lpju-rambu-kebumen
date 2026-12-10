<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImporFotoAsetTest extends TestCase
{
    use RefreshDatabase;

    public function test_photos_named_by_asset_code_are_attached_without_replacing_existing_ones(): void
    {
        Storage::fake('public');
        $operator = User::factory()->create(['role' => 'operator']);
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']);
        $data = ['desa_id' => $desa->id, 'alamat' => 'Jl. Pemuda', 'status' => 'baik', 'petugas_id' => $operator->id];
        $baru = Lpju::create([...$data, 'qr_code' => 'LPJU-0001']);
        $lama = Lpju::create([...$data, 'qr_code' => 'LPJU-0002', 'foto' => 'foto/lpju/lama.jpg']);

        $folder = sys_get_temp_dir().'/foto-survei-'.uniqid();
        mkdir($folder);
        foreach (['LPJU-0001.jpg', 'lpju-0002.jpg', 'LPJU-9999.jpg', 'catatan.txt'] as $nama) {
            file_put_contents("{$folder}/{$nama}", 'isi');
        }

        $this->artisan('aset:impor-foto', ['folder' => $folder])->assertSuccessful()
            ->expectsTable(['Hasil', 'Jumlah'], [['dimasukkan', 1], ['sudah ada foto', 1], ['kode tidak dikenal', 1]]);

        $this->assertSame('foto/lpju/LPJU-0001.jpg', $baru->fresh()->foto);
        Storage::disk('public')->assertExists('foto/lpju/LPJU-0001.jpg');
        $this->assertSame('foto/lpju/lama.jpg', $lama->fresh()->foto);

        $this->artisan('aset:impor-foto', ['folder' => $folder, '--timpa' => true])->assertSuccessful();
        $this->assertSame('foto/lpju/LPJU-0002.jpg', $lama->fresh()->foto);

        array_map('unlink', glob("{$folder}/*"));
        rmdir($folder);
    }
}
