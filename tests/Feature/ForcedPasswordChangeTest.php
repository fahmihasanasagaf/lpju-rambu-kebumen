<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Setelah admin mereset kata sandi, pengguna wajib menggantinya sendiri sebelum bisa memakai panel atau API.
 */
class ForcedPasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_user_must_change_password_before_using_the_panel(): void
    {
        Http::fake(['google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operator', 'email' => 'sari@dishub.test']);

        $password = $this->actingAs($admin, 'web')->postJson("/users/{$operator->id}/reset-password")->assertOk()->json('password');
        $this->assertTrue($operator->fresh()->must_change_password);
        $this->assertFalse($admin->fresh()->must_change_password);
        $this->postJson('/logout');
        $this->app['auth']->forgetGuards();

        $this->postJson('/login', ['email' => 'sari@dishub.test', 'password' => $password, 'captcha_token' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('redirect', route('account.password'))
            ->assertJsonPath('user.must_change_password', true);

        // Semua halaman lain diarahkan ke ubah kata sandi, dan data ditolak.
        $this->get('/dashboard')->assertRedirect(route('account.password'));
        $this->get('/assets/lpju')->assertRedirect(route('account.password'));
        $this->getJson('/dashboard/data')->assertForbidden()->assertJsonPath('must_change_password', true);
        $this->get('/akun/kata-sandi')->assertOk()->assertSee('baru direset admin');

        $this->putJson('/akun/kata-sandi', ['current_password' => $password, 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertOk();
        $this->assertFalse($operator->fresh()->must_change_password);
        $this->get('/dashboard')->assertOk();
    }

    public function test_api_users_are_held_to_the_same_rule(): void
    {
        Http::fake(['google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);
        $operator = User::factory()->create(['role' => 'operator', 'password' => 'lama12345']);
        $operator->forceFill(['must_change_password' => true])->save();

        $token = $this->postJson('/api/login', ['email' => $operator->email, 'password' => 'lama12345', 'captcha_token' => 'test-token'])
            ->assertOk()->assertJsonPath('user.must_change_password', true)->json('token');
        $api = $this->withHeader('Authorization', "Bearer {$token}");

        $api->getJson('/api/overview')->assertForbidden();
        $api->putJson('/api/password', ['current_password' => 'lama12345', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertOk();

        $this->app['auth']->forgetGuards();
        $api->getJson('/api/overview')->assertOk();
    }
}
