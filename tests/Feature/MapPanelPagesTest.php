<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapPanelPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_asset_map_page_renders_full_map_with_filters(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $response = $this->actingAs($user, 'web')->get('/assets/map');

        $response->assertOk()
            ->assertSee('Cari kode / alamat')
            ->assertSee('Jenis aset')
            ->assertSee('Kecamatan')
            ->assertSee('Tahun anggaran')
            ->assertSee('Reset filter')
            ->assertSee('Fokus Kebumen')
            ->assertSee('Status baik')
            ->assertSee('Bentuk marker membedakan LPJU', false)
            ->assertSee('id="asset-map"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'id="asset-map"'));
    }

    public function test_dashboard_shows_full_asset_map_instead_of_the_mini_map(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $response = $this->actingAs($user, 'web')->get('/dashboard');

        $response->assertOk()
            ->assertSee('Sebaran aset Kebumen')
            ->assertSee('Cari kode / alamat')
            ->assertSee('Kecamatan')
            ->assertSee('Reset filter')
            ->assertDontSee('Buka peta aset')
            ->assertDontSee('Buka peta lengkap')
            ->assertDontSee('id="dashboard-asset-map"', false)
            ->assertSee('id="asset-map"', false);

        // The shared panel is used on both pages, so the map container id must stay unique.
        $this->assertSame(1, substr_count($response->getContent(), 'id="asset-map"'));
        $this->assertSame(1, substr_count($response->getContent(), 'id="filter-search"'));
    }
}
