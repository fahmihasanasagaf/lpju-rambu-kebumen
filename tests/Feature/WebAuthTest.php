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
        $this->get('/dashboard')->assertOk();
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
                $table->id();
                $table->string('kode');
                $table->string('kecamatan');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('desa')) {
            Schema::create('desa', function (Blueprint $table): void {
                $table->id();
                $table->string('kd_kec');
                $table->string('kd_desa');
                $table->string('desa');
                $table->string('kec_dtks')->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->timestamps();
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
