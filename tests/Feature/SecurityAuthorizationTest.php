<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SecurityAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_read_reference_data_but_cannot_mutate_it(): void
    {
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Test']);
        SumberDana::create(['nama_sumber' => 'APBD']);
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator, 'sanctum')->getJson('/api/desa')->assertOk();
        $this->actingAs($operator, 'sanctum')->getJson('/api/kecamatan')->assertOk();
        $this->actingAs($operator, 'sanctum')->getJson('/api/sumber-dana')->assertOk();
        $this->actingAs($operator, 'sanctum')
            ->postJson('/api/desa', ['kd_kec' => '01', 'kd_desa' => '002', 'desa' => 'Baru'])
            ->assertForbidden();
    }

    public function test_history_requires_authenticated_operator_or_admin(): void
    {
        $this->getJson('/api/histori')->assertUnauthorized();

        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'sanctum')->getJson('/api/histori')->assertOk();
    }

    public function test_geography_mutations_are_admin_only(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'sanctum')
            ->postJson('/api/kecamatan', ['kode' => '01', 'kecamatan' => 'Test'])
            ->assertForbidden();

        $this->postJson('/api/kecamatan', ['kode' => '01', 'kecamatan' => 'Test'])
            ->assertForbidden();
    }

    public function test_role_escalation_through_api_requires_existing_admin_session(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $target = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator, 'sanctum')
            ->putJson('/api/admin/users/'.$target->id, ['role' => 'admin'])
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'operator']);
    }

    public function test_operator_cannot_delete_assets(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'sanctum')->deleteJson('/api/lpju/999')->assertForbidden();
    }

    public function test_last_admin_cannot_be_deleted_or_demoted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'sanctum')->deleteJson('/api/admin/users/'.$admin->id)->assertStatus(422);
        $this->actingAs($admin, 'sanctum')->putJson('/api/admin/users/'.$admin->id, ['role' => 'operator'])->assertStatus(422);
    }

    public function test_users_with_recorded_work_cannot_be_deleted_but_idle_users_can(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $worker = User::factory()->create(['role' => 'operator', 'name' => 'Budi']);
        $idle = User::factory()->create(['role' => 'operator']);
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Test']);
        Lpju::create(['desa_id' => $desa->id, 'sumber_dana_id' => SumberDana::create(['nama_sumber' => 'APBD'])->id, 'alamat' => 'Jalan', 'status' => 'baik', 'petugas_id' => $worker->id]);

        $this->actingAs($admin, 'sanctum')->deleteJson('/api/admin/users/'.$worker->id)
            ->assertStatus(422)
            ->assertJsonPath('message', 'Budi masih tercatat pada 1 aset, sehingga tidak dapat dihapus agar riwayat tetap utuh. Reset kata sandinya untuk mencabut akses.');
        $this->assertModelExists($worker);

        $this->actingAs($admin, 'sanctum')->deleteJson('/api/admin/users/'.$idle->id)->assertOk();
        $this->assertModelMissing($idle);
    }

    public function test_api_tokens_expire_after_twelve_hours(): void
    {
        $token = User::factory()->create(['role' => 'operator'])->createToken('auth_token')->plainTextToken;

        $this->withToken($token)->getJson('/api/user')->assertOk();

        $this->travel(12)->hours();
        $this->travel(1)->minute();
        app('auth')->forgetGuards();

        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_admin_password_reset_revokes_the_users_tokens_and_sessions(): void
    {
        config(['session.driver' => 'database']);
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operator']);
        $operator->createToken('auth_token');
        DB::table('sessions')->insert(['id' => 'operator-session', 'user_id' => $operator->id, 'payload' => '', 'last_activity' => now()->timestamp]);

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/users/'.$operator->id, ['password' => 'sandi-baru-123', 'password_confirmation' => 'sandi-baru-123'])
            ->assertOk();

        $this->assertTrue(Hash::check('sandi-baru-123', $operator->fresh()->password));
        $this->assertSame(0, $operator->tokens()->count());
        $this->assertDatabaseMissing('sessions', ['id' => 'operator-session']);
    }

    public function test_admin_password_reset_requires_matching_confirmation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/users/'.$operator->id, ['password' => 'sandi-baru-123', 'password_confirmation' => 'beda'])
            ->assertJsonValidationErrors(['password']);
    }

    private function mockCaptcha(): void
    {
        Http::fake([
            'google.com/recaptcha/api/siteverify' => Http::response(['success' => true]),
        ]);
    }
}
