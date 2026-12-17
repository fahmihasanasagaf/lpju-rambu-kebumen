<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Nama jalan otomatis dari koordinat (OpenStreetMap Nominatim): disimpan per kotak ±11 m, desa dicocokkan ke master data.
 */
class NamaJalanTest extends TestCase
{
    use RefreshDatabase;

    public function test_road_name_and_village_come_from_openstreetmap_and_are_cached(): void
    {
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        Kecamatan::create(['kode' => '02', 'kecamatan' => 'Puring']);
        $panjer = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']);
        Desa::create(['kd_kec' => '02', 'kd_desa' => '001', 'desa' => 'Panjer']);
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response(['address' => ['road' => 'Jalan Arumbinang', 'village' => 'Desa Panjer', 'town' => 'Kebumen', 'county' => 'Kebumen']])]);

        $this->getJson('/referensi/nama-jalan?lat=-7.6705&lng=109.66')->assertUnauthorized();
        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web');

        // Desa bernama sama di dua kecamatan dibedakan lewat kecamatan dari OpenStreetMap.
        $this->getJson('/referensi/nama-jalan?lat=-7.67051&lng=109.66002')
            ->assertOk()->assertExactJson(['nama_jalan' => 'Jalan Arumbinang', 'desa_id' => $panjer->id, 'desa' => 'Panjer']);
        // Titik yang berjarak beberapa meter memakai hasil tersimpan, tanpa bertanya ulang.
        $this->getJson('/referensi/nama-jalan?lat=-7.67052&lng=109.66004')->assertOk()->assertJsonPath('nama_jalan', 'Jalan Arumbinang');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'lat=-7.67051') && str_contains($request->url(), 'zoom=18') && $request->hasHeader('User-Agent'));
        $this->actingAs(User::factory()->create(['role' => 'operator']), 'sanctum')->getJson('/api/nama-jalan?lat=-7.67051&lng=109.66002')->assertOk()->assertJsonPath('desa_id', $panjer->id);
        $this->getJson('/api/nama-jalan?lat=-95&lng=109.66')->assertUnprocessable()->assertJsonValidationErrors(['lat']);
    }

    public function test_unnamed_roads_and_failures_return_empty_without_caching_the_failure(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web');
        Http::fakeSequence('nominatim.openstreetmap.org/*')
            ->push('Server error', 500)
            ->push(['address' => ['town' => 'Puring', 'county' => 'Kebumen']]);

        $this->getJson('/referensi/nama-jalan?lat=-7.73&lng=109.52')->assertOk()->assertExactJson(['nama_jalan' => null, 'desa_id' => null, 'desa' => null]);
        // Kegagalan tidak disimpan: permintaan berikutnya bertanya lagi dan mendapat jawaban (jalan tanpa nama).
        $this->getJson('/referensi/nama-jalan?lat=-7.73&lng=109.52')->assertOk()->assertJsonPath('nama_jalan', null);
        Http::assertSentCount(2);
    }
}
