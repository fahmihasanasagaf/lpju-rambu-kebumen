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

class WebAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_internal_web_pages(): void
    {
        foreach ([
            '/dashboard',
            '/users',
            '/users/create',
            '/history',
            '/assets/lpju',
            '/assets/rambu',
            '/assets/map',
            '/complaints',
        ] as $uri) {
            $this->get($uri)
                ->assertRedirect('/login');
        }
    }

    public function test_public_pages_remain_available_to_guests(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/aduan')->assertOk();
    }

    public function test_login_establishes_web_session_and_bearer_token(): void
    {
        Http::fake([
            'google.com/recaptcha/api/siteverify' => Http::response(['success' => true]),
        ]);
        $user = User::factory()->create([
            'email' => 'operator@example.test',
            'password' => 'password123',
            'role' => 'operator',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password123',
            'captcha_token' => 'test-token',
        ]);

        $response->assertOk()->assertJsonStructure(['user', 'token']);
        $this->assertAuthenticatedAs($user, 'web');

        foreach (['/dashboard', '/history', '/assets/lpju', '/assets/rambu', '/complaints', '/assets/map'] as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_login_with_wrong_password_rejects_without_opening_a_session(): void
    {
        Http::fake([
            'google.com/recaptcha/api/siteverify' => Http::response(['success' => true]),
        ]);
        $user = User::factory()->create([
            'email' => 'operator@example.test',
            'password' => 'password123',
            'role' => 'operator',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
            'captcha_token' => 'test-token',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
        $this->assertGuest('web');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_without_captcha_token_is_rejected_before_any_session(): void
    {
        Http::fake();

        $user = User::factory()->create([
            'email' => 'operator@example.test',
            'password' => 'password123',
            'role' => 'operator',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['captcha_token']);
        Http::assertNothingSent();
        $this->assertGuest('web');
    }

    public function test_logout_clears_web_session_and_revokes_bearer_token(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $token = $user->createToken('test')->plainTextToken;

        $this->actingAs($user, 'web');
        $this->postJson('/api/logout', [], [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk();

        $this->assertGuest('web');

        // Satu container test mempertahankan instance guard, sedangkan
        // produksi membuat guard baru pada setiap request.
        $this->app['auth']->forgetGuards();

        $this->get('/dashboard')->assertRedirect('/login');
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user')
            ->assertUnauthorized();
    }

    public function test_only_admins_can_open_user_management_pages(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'web')
            ->get('/users')
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'web')
            ->get('/users')
            ->assertOk();
    }

    protected function setUp(): void
    {
        parent::setUp();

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

        Kecamatan::firstOrCreate(['kode' => '01'], ['kecamatan' => 'Kebumen']);
        Desa::firstOrCreate(
            ['kd_kec' => '01', 'kd_desa' => '001'],
            ['desa' => 'Kebumen', 'kec_dtks' => 'Kebumen']
        );
        SumberDana::firstOrCreate(['nama_sumber' => 'APBD']);
    }
}
