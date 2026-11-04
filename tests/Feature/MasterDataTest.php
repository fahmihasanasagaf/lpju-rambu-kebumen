<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_data_page_is_for_admins_and_linked_from_the_sidebar(): void
    {
        $this->get('/master-data')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web')->get('/master-data')->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']), 'web')->get('/master-data')
            ->assertOk()
            ->assertSee('Master data')
            ->assertSee('/api/kecamatan', false)
            ->assertSee('/api/desa', false)
            ->assertSee('/api/sumber-dana', false)
            ->assertSee(route('master-data.index'), false);
    }

    public function test_district_code_is_locked_while_villages_still_point_to_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kebumen = Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $ayah = Kecamatan::create(['kode' => '02', 'kecamatan' => 'Ayah']);
        Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']);

        $this->actingAs($admin, 'sanctum')->putJson("/api/kecamatan/{$kebumen->id}", ['kode' => '09'])
            ->assertUnprocessable();
        $this->assertSame('01', $kebumen->fresh()->kode);

        // Renaming is fine, and so is changing the code of a district without villages.
        $this->actingAs($admin, 'sanctum')->putJson("/api/kecamatan/{$kebumen->id}", ['kode' => '01', 'kecamatan' => 'Kebumen Kota'])->assertOk();
        $this->actingAs($admin, 'sanctum')->putJson("/api/kecamatan/{$ayah->id}", ['kode' => '03'])->assertOk();
    }

    public function test_every_staff_member_can_open_the_change_password_page(): void
    {
        $this->get('/akun/kata-sandi')->assertRedirect('/login');

        foreach (['admin', 'operator'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]), 'web')->get('/akun/kata-sandi')
                ->assertOk()
                ->assertSee('Ubah kata sandi')
                ->assertSee('/api/password', false);
        }
    }
}
