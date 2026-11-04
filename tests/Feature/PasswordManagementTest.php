<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_operator_can_change_their_own_password_and_keep_this_device_signed_in(): void
    {
        foreach (['admin', 'operator'] as $role) {
            $user = User::factory()->create(['role' => $role, 'password' => Hash::make('sandi-lama-123')]);
            $currentToken = $user->createToken('auth_token')->plainTextToken;
            $user->createToken('auth_token');

            $this->withToken($currentToken)->putJson('/api/password', [
                'current_password' => 'sandi-lama-123',
                'password' => 'sandi-baru-456',
                'password_confirmation' => 'sandi-baru-456',
            ])->assertOk();

            $this->assertTrue(Hash::check('sandi-baru-456', $user->fresh()->password), $role);
            $this->assertSame(1, $user->tokens()->count(), 'Only the token in use survives.');
            app('auth')->forgetGuards();
        }
    }

    public function test_changing_password_requires_the_current_password_and_a_new_confirmed_one(): void
    {
        $this->putJson('/api/password', [])->assertUnauthorized();
        $user = User::factory()->create(['role' => 'operator', 'password' => Hash::make('sandi-lama-123')]);

        $this->actingAs($user, 'sanctum')->putJson('/api/password', [
            'current_password' => 'salah',
            'password' => 'sandi-baru-456',
            'password_confirmation' => 'sandi-baru-456',
        ])->assertJsonValidationErrors(['current_password']);

        $this->actingAs($user, 'sanctum')->putJson('/api/password', [
            'current_password' => 'sandi-lama-123',
            'password' => 'sandi-lama-123',
            'password_confirmation' => 'sandi-lama-123',
        ])->assertJsonValidationErrors(['password']);

        $this->assertTrue(Hash::check('sandi-lama-123', $user->fresh()->password));
    }

    public function test_admin_reset_generates_a_readable_password_and_revokes_the_users_access(): void
    {
        config(['session.driver' => 'database']);
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operator']);
        $operator->createToken('auth_token');
        DB::table('sessions')->insert(['id' => 'operator-session', 'user_id' => $operator->id, 'payload' => '', 'last_activity' => now()->timestamp]);

        $password = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/users/{$operator->id}/reset-password")
            ->assertOk()
            ->json('password');

        $this->assertMatchesRegularExpression('/^[a-z]{5,}\d{3}$/', $password);
        $this->assertTrue(Hash::check($password, $operator->fresh()->password));
        $this->assertSame(0, $operator->tokens()->count());
        $this->assertDatabaseMissing('sessions', ['id' => 'operator-session']);
    }

    public function test_only_admins_reset_passwords_and_never_their_own(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator, 'sanctum')->postJson("/api/admin/users/{$admin->id}/reset-password")->assertForbidden();
        $this->actingAs($admin, 'sanctum')->postJson("/api/admin/users/{$admin->id}/reset-password")->assertUnprocessable();
    }
}
