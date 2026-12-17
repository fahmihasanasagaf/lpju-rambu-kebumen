<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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

    public function test_web_login_opens_a_session_without_an_api_token(): void
    {
        Http::fake([
            'google.com/recaptcha/api/siteverify' => Http::response(['success' => true]),
        ]);
        $user = User::factory()->create([
            'email' => 'operator@example.test',
            'password' => 'password123',
            'role' => 'operator',
        ]);

        $response = $this->postJson('/login', [
            'username' => $user->username,
            'password' => 'password123',
            'captcha_token' => 'test-token',
        ]);

        $response->assertOk()
            ->assertJsonPath('redirect', route('dashboard'))
            ->assertJsonPath('user.username', $user->username)
            ->assertJsonMissingPath('token')
            ->assertJsonMissingPath('user.password');
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertSame(0, $user->tokens()->count());

        // Login hanya dengan username; email tidak lagi diterima.
        $this->postJson('/logout');
        $this->app['auth']->forgetGuards();
        $this->postJson('/login', ['username' => $user->email, 'password' => 'password123', 'captcha_token' => 'test-token'])
            ->assertUnprocessable()->assertJsonValidationErrors(['username']);
        $this->postJson('/login', ['username' => $user->username, 'password' => 'password123', 'captcha_token' => 'test-token'])->assertOk();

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

        $response = $this->postJson('/login', [
            'username' => $user->username,
            'password' => 'wrong-password',
            'captcha_token' => 'test-token',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['username']);
        $this->assertGuest('web');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_reports_an_unreachable_captcha_service_without_a_server_error(): void
    {
        Http::fake(['google.com/recaptcha/api/siteverify' => Http::failedConnection()]);
        $user = User::factory()->create(['password' => 'password123', 'role' => 'operator']);

        $this->postJson('/login', ['username' => $user->username, 'password' => 'password123', 'captcha_token' => 'test-token'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['captcha_token']);
        $this->assertGuest('web');
    }

    public function test_login_without_captcha_token_is_rejected_before_any_session(): void
    {
        Http::fake();

        $user = User::factory()->create([
            'email' => 'operator@example.test',
            'password' => 'password123',
            'role' => 'operator',
        ]);

        $response = $this->postJson('/login', [
            'username' => $user->username,
            'password' => 'password123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['captcha_token']);
        Http::assertNothingSent();
        $this->assertGuest('web');
    }

    public function test_web_logout_ends_the_session(): void
    {
        $this->postJson('/logout')->assertUnauthorized();

        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web');
        // Cache browser dikosongkan agar halaman panel tidak muncul lagi lewat tombol Back.
        $this->postJson('/logout')->assertOk()->assertHeader('Clear-Site-Data', '"cache"');
        $this->assertGuest('web');

        // Satu container test mempertahankan instance guard, sedangkan
        // produksi membuat guard baru pada setiap request.
        $this->app['auth']->forgetGuards();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_api_login_returns_a_token_without_opening_a_browser_session(): void
    {
        Http::fake(['google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);
        $user = User::factory()->create(['password' => 'password123', 'role' => 'operator']);

        $token = $this->postJson('/api/login', ['username' => $user->username, 'password' => 'password123', 'captcha_token' => 'test-token'])
            ->assertOk()
            ->assertJsonMissingPath('user.password')
            ->json('token');
        $this->assertGuest('web');
        $this->postJson('/api/login', ['username' => $user->username, 'password' => 'salah', 'captcha_token' => 'test-token'])
            ->assertUnprocessable()->assertJsonValidationErrors(['username']);

        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/user')->assertOk()->assertJsonPath('id', $user->id);
        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/logout')->assertOk();
        $this->assertSame(0, $user->tokens()->count());

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_panel_pages_receive_the_signed_in_user_from_the_server_not_browser_storage(): void
    {
        $user = User::factory()->create(['name' => 'Sari', 'role' => 'admin']);

        $content = $this->actingAs($user, 'web')->get('/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('window.authUser = ', $content);
        $this->assertStringContainsString('Sari', $content);
        $this->assertStringNotContainsString('lpju_auth_token', $content);

        $this->assertStringNotContainsString('Bearer', file_get_contents(resource_path('js/app.js')));
    }

    public function test_mobile_bottom_menu_button_is_inside_an_alpine_scope_so_it_opens_the_sidebar(): void
    {
        $content = $this->actingAs(User::factory()->create(['role' => 'operator']), 'web')->get('/assets/map')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<nav x-data[^>]*aria-label="Navigasi mobile"/', $content, 'Without x-data Alpine ignores the Menu button click.');
        $this->assertMatchesRegularExpression('/<nav x-data[^>]*aria-label="Navigasi mobile".*?\$dispatch\(\'open-mobile-menu\'\).*?<\/nav>/s', $content);
        $this->assertStringContainsString('@open-mobile-menu.window="open = true"', $content);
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

        Kecamatan::firstOrCreate(['kode' => '01'], ['kecamatan' => 'Kebumen']);
        Desa::firstOrCreate(
            ['kd_kec' => '01', 'kd_desa' => '001'],
            ['desa' => 'Kebumen', 'kec_dtks' => 'Kebumen']
        );
        SumberDana::firstOrCreate(['nama_sumber' => 'APBD']);
    }
}
