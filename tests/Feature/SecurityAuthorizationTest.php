<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SecurityAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_read_reference_data_but_cannot_mutate_it(): void
    {
        if (! Schema::hasTable('kecamatan')) {
            Schema::create('kecamatan', function (Blueprint $table): void {
                $table->integer('id')->primary();
                $table->string('kode', 2)->unique('uq_kecamatan_kode');
                $table->string('kecamatan')->nullable();
                $table->string('latitude')->nullable();
                $table->string('longitude')->nullable();
            });
        }

        if (! Schema::hasTable('desa')) {
            Schema::create('desa', function (Blueprint $table): void {
                $table->integer('id')->primary();
                $table->string('kd_kec', 2)->nullable();
                $table->string('kd_desa', 4)->nullable();
                $table->string('desa', 64)->nullable();
                $table->string('kec_dtks', 32)->nullable();
                $table->string('latitude')->nullable();
                $table->string('longitude')->nullable();
                $table->index('kd_kec', 'idx_desa_kd_kec');
                $table->foreign('kd_kec', 'fk_desa_kecamatan')
                    ->references('kode')->on('kecamatan')
                    ->onUpdate('cascade')->onDelete('restrict');
            });
        }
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

    private function mockCaptcha(): void
    {
        Http::fake([
            'google.com/recaptcha/api/siteverify' => Http::response(['success' => true]),
        ]);
    }
}
