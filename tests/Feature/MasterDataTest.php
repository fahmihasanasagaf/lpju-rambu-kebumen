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
            ->assertSee("'/master-data/data'", false)
            ->assertSee("'/master-data/kecamatan'", false)
            ->assertDontSee('/api/kecamatan', false)
            ->assertSee(route('master-data.index'), false);
    }

    public function test_page_endpoints_use_the_web_session_and_return_sorted_lists_with_village_counts(): void
    {
        $this->getJson('/master-data/data')->assertUnauthorized();
        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web')
            ->postJson('/master-data/sumber-dana', ['nama_sumber' => 'APBN'])->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        Kecamatan::create(['kode' => '02', 'kecamatan' => 'Ayah']);
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        Desa::create(['kd_kec' => '01', 'kd_desa' => '002', 'desa' => 'Panjer']);
        Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Bumirejo']);

        $this->actingAs($admin, 'web')->getJson('/master-data/data')
            ->assertOk()
            ->assertJsonPath('kecamatan.0.kode', '01')
            ->assertJsonPath('kecamatan.0.jumlah_desa', 2)
            ->assertJsonPath('kecamatan.1.jumlah_desa', 0)
            ->assertJsonPath('desa.0.desa', 'Bumirejo')
            ->assertJsonPath('desa.0.kecamatan.kecamatan', 'Kebumen');
    }

    public function test_admin_manages_reference_data_from_the_page_with_ready_to_show_messages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'web');

        $this->postJson('/master-data/kecamatan', ['kode' => '01', 'kecamatan' => 'Kebumen'])
            ->assertCreated()->assertJsonPath('message', 'Kecamatan Kebumen berhasil ditambahkan.');
        $this->postJson('/master-data/kecamatan', ['kode' => '01', 'kecamatan' => 'Ganda'])
            ->assertUnprocessable()->assertJsonValidationErrors(['kode']);

        $this->postJson('/master-data/desa', ['kd_kec' => '01', 'desa' => 'Panjer'])
            ->assertCreated()->assertJsonPath('message', 'Desa Panjer berhasil ditambahkan.');
        $desaId = Desa::where('desa', 'Panjer')->value('id');
        $kecamatanId = Kecamatan::where('kode', '01')->value('id');

        // Aturan bisnis yang sama dengan API: kode terkunci dan kecamatan berdesa tidak bisa dihapus.
        $this->putJson("/master-data/kecamatan/{$kecamatanId}", ['kode' => '09'])
            ->assertUnprocessable()->assertJsonPath('message', 'Kode kecamatan Kebumen tidak dapat diubah karena masih dipakai desa.');
        $this->deleteJson("/master-data/kecamatan/{$kecamatanId}")
            ->assertUnprocessable()->assertJsonPath('message', 'Kecamatan Kebumen masih memiliki 1 desa, sehingga tidak dapat dihapus.');

        $this->putJson("/master-data/desa/{$desaId}", ['desa' => 'Panjer Baru'])->assertOk()->assertJsonPath('message', 'Desa Panjer Baru berhasil diperbarui.');
        $this->deleteJson("/master-data/desa/{$desaId}")->assertOk()->assertJsonPath('message', 'Desa Panjer Baru berhasil dihapus.');
        $this->deleteJson("/master-data/kecamatan/{$kecamatanId}")->assertOk();
        $this->assertDatabaseCount('kecamatan', 0);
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
                ->assertSee("'/akun/kata-sandi'", false)
                ->assertDontSee('/api/', false);
        }
    }
}
