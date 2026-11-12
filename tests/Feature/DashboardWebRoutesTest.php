<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Dashboard memakai rute dan controller Web sendiri (login sesi); ringkasan admin tetap khusus admin.
 */
class DashboardWebRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_data_needs_a_session_and_admin_summary_is_for_admins(): void
    {
        $this->getJson('/dashboard/data')->assertUnauthorized();

        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'web');
        $this->getJson('/dashboard/data')->assertOk()->assertJsonStructure(['aduan', 'assets', 'queue' => ['baru', 'dikonfirmasi', 'diproses'], 'perlu_perhatian', 'aktivitas_saya', 'kinerja']);
        $this->getJson('/dashboard/antrean/baru?page=1')->assertOk()->assertJsonStructure(['data', 'current_page', 'last_page', 'total']);
        $this->getJson('/dashboard/antrean/selesai')->assertNotFound();
        $this->getJson('/dashboard/admin-data')->assertForbidden();
        $this->get('/dashboard')->assertOk()->assertDontSee('/api/', false);

        $this->actingAs(User::factory()->create(['role' => 'admin']), 'web');
        $this->getJson('/dashboard/admin-data')->assertOk()->assertJsonPath('assets.apil.total', 0)->assertJsonPath('users.operator', 1);
        $this->get('/dashboard')->assertOk()->assertDontSee('/api/', false);
    }
}
