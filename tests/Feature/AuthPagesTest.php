<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthPagesTest extends TestCase
{
    public function test_login_page_is_a_plain_form_without_a_map(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke panel kerja')
            ->assertSee('class="login-form"', false)
            ->assertSee('id="password"', false)
            ->assertDontSee('login-asset-map')
            ->assertDontSee('assetClusterLayer')
            ->assertDontSee('/api/assets/map');
    }

    public function test_login_page_points_forgotten_passwords_to_the_admin(): void
    {
        $content = $this->get('/login')->assertOk()->getContent();

        $this->assertStringContainsString('Lupa kata sandi? Hubungi admin', $content);
        $this->assertStringNotContainsString('forgot-password', $content);
        $this->assertMatchesRegularExpression('/<a href="'.preg_quote(route('home'), '/').'" class="auth-brand"/', $content);
    }

    public function test_login_page_does_not_offer_public_registration(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertDontSee('Daftar sebagai Operator');
        $response->assertDontSee('/api/register', false);
        $response->assertDontSee("route('register')", false);
    }

    public function test_registration_routes_are_removed(): void
    {
        $this->get('/register')->assertNotFound();
        $this->postJson('/api/register', [
            'name' => 'Operator Baru',
            'email' => 'operator@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'captcha_token' => 'test-token',
        ])->assertNotFound();
    }
}
