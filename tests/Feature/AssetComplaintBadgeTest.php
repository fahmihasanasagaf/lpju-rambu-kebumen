<?php

namespace Tests\Feature;

use App\Models\Aduan;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\Rambu;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class AssetComplaintBadgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_map_and_public_assets_count_new_and_open_complaints_without_reporter_data(): void
    {
        [$lpju, $rambu] = $this->assets();
        $this->complaint($lpju, 'baru');
        $this->complaint($lpju, 'dikonfirmasi');
        $this->complaint($lpju, 'diproses');
        $this->complaint($lpju, 'selesai');
        $this->complaint($lpju, 'ditolak');
        $this->complaint($rambu, 'baru');

        $map = collect($this->getJson('/api/assets/map')->assertOk()->json('data'));
        $this->assertSame(3, $map->firstWhere('jenis', 'lpju')['aduan_terbuka']);
        $this->assertSame(1, $map->firstWhere('jenis', 'lpju')['aduan_baru'], 'The red badge counts only unconfirmed complaints.');
        $this->assertSame(1, $map->firstWhere('jenis', 'rambu')['aduan_baru']);

        $public = $this->getJson('/api/public/assets?type=lpju')->assertOk();
        $public->assertJsonPath('data.0.aduan_terbuka', 3)->assertJsonPath('data.0.aduan_baru', 1);
        $this->getJson("/api/public/assets/lpju/{$lpju->id}")->assertJsonPath('aduan_baru', 1);

        $this->assertStringNotContainsString('Pelapor Rahasia', $public->getContent());
        $this->assertStringNotContainsString('Pelapor Rahasia', json_encode($map));
    }

    public function test_internal_complaint_list_filters_by_asset_and_open_status(): void
    {
        [$lpju, $rambu] = $this->assets();
        $open = $this->complaint($lpju, 'baru');
        $this->complaint($lpju, 'selesai');
        $this->complaint($rambu, 'baru');

        $this->getJson("/api/aduan?jenis_aset=lpju&aset_id={$lpju->id}&terbuka=1")->assertUnauthorized();

        $operator = User::factory()->create(['role' => 'operator']);
        $response = $this->actingAs($operator, 'sanctum')
            ->getJson("/api/aduan?jenis_aset=lpju&aset_id={$lpju->id}&terbuka=1")
            ->assertOk();

        $this->assertSame([$open->id], array_column($response->json('data'), 'id'));
    }

    public function test_marker_shows_a_capped_badge_only_for_unconfirmed_complaints(): void
    {
        $marker = file_get_contents(resource_path('views/components/asset-marker.blade.php'));
        preg_match('/<script>(.*)<\/script>/s', $marker, $match);
        $script = 'globalThis.window = { Leaflet: { divIcon: (options) => options } };'."\n"
            .$match[1]."\n"
            .'const html = (asset) => window.assetMarkerIcon(asset).html;'
            .'process.stdout.write(JSON.stringify({'
            .'none: html({ type: "lpju", id: 1, status: "rusak", aduan_baru: 0, aduan_terbuka: 2 }),'
            .'two: html({ type: "rambu", id: 2, status: "baik", jenis_rambu: "Rambu peringatan", aduan_baru: 2 }),'
            .'many: html({ type: "lpju", id: 3, status: "rusak", aduan_baru: 14 }),'
            .'injected: html({ type: "lpju", id: 4, status: "baik", aduan_baru: "<img src=x>" }),'
            .'}));';

        $process = new Process(['node', '--input-type=module', '-e', $script]);
        $process->run();
        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $result = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString('asset-marker__badge', $result['none'], 'Confirmed complaints show through the marker colour, not the badge.');
        $this->assertStringContainsString('asset-marker--aduan', $result['two']);
        $this->assertMatchesRegularExpression('/asset-marker__badge[^>]*>2<\/span>/', $result['two']);
        $this->assertMatchesRegularExpression('/asset-marker__badge[^>]*>9\+<\/span>/', $result['many']);
        $this->assertStringContainsString('asset-marker--rusak', $result['many'], 'The badge never replaces the status colour.');
        $this->assertStringNotContainsString('<img', $result['injected']);
        $this->assertStringNotContainsString('asset-marker__badge', $result['injected']);
    }

    /**
     * @return array{0: Lpju, 1: Rambu}
     */
    private function assets(): array
    {
        $kecamatan = Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => $kecamatan->kode, 'kd_desa' => '001', 'desa' => 'Kebumen']);
        $base = [
            'desa_id' => $desa->id,
            'sumber_dana_id' => SumberDana::create(['nama_sumber' => 'APBD'])->id,
            'alamat' => 'Jalan',
            'latitude' => -7.6,
            'longitude' => 109.6,
            'status' => 'baik',
            'petugas_id' => User::factory()->create(['role' => 'operator'])->id,
        ];

        return [Lpju::create($base), Rambu::create($base + ['jenis_rambu' => 'Rambu peringatan'])];
    }

    private function complaint(Lpju|Rambu $asset, string $status): Aduan
    {
        return Aduan::create([
            'aset_type' => $asset::class,
            'aset_id' => $asset->id,
            'nama_pelapor' => 'Pelapor Rahasia',
            'kategori_aduan' => 'lainnya',
            'deskripsi' => 'Rusak',
            'alamat_kejadian' => 'Jalan',
            'latitude' => -7.6,
            'longitude' => 109.6,
            'status_aduan' => $status,
            'tanggal_aduan' => now()->toDateString(),
        ]);
    }
}
