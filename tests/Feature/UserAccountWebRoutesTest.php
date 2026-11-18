<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Kelola pengguna dan ubah kata sandi memakai rute dan controller Web sendiri (login sesi),
 * dengan penjaga keamanan yang sama seperti API (UserService).
 */
class UserAccountWebRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_manages_users_from_the_page_with_the_same_safeguards(): void
    {
        $this->getJson('/users/data')->assertUnauthorized();
        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web')->getJson('/users/data')->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'web');

        $this->getJson('/users/data')->assertOk()->assertJsonMissingPath('0.password');
        $id = $this->postJson('/users', ['name' => 'Budi', 'username' => 'budi', 'email' => 'budi@dishub.test', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'operator'])
            ->assertCreated()->assertJsonPath('message', 'Pengguna Budi berhasil ditambahkan.')->json('id');
        $this->postJson('/users', ['name' => 'Ganda', 'username' => 'budi', 'email' => 'budi@dishub.test', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'operator'])
            ->assertUnprocessable()->assertJsonValidationErrors(['username', 'email']);
        $this->postJson('/users', ['name' => 'Ganda', 'username' => 'ganda dishub', 'email' => 'ganda@dishub.test', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'operator'])
            ->assertUnprocessable()->assertJsonValidationErrors(['username']);

        $password = $this->postJson("/users/{$id}/reset-password")->assertOk()->json('password');
        $this->assertTrue(Hash::check($password, User::find($id)->password));
        $this->postJson("/users/{$admin->id}/reset-password")->assertUnprocessable()->assertJsonPath('message', 'Untuk akun sendiri, gunakan menu Ubah kata sandi.');

        $this->deleteJson("/users/{$admin->id}")->assertUnprocessable()->assertJsonPath('message', 'Akun yang sedang digunakan tidak dapat dihapus.');
        $this->deleteJson("/users/{$id}")->assertOk()->assertJsonPath('message', 'Pengguna Budi berhasil dihapus.');

        $this->get('/users')->assertOk()->assertDontSee('/api/', false);
        $this->get('/users/create')->assertOk()->assertDontSee('/api/', false);
    }

    public function test_staff_change_their_own_password_through_the_web_session(): void
    {
        $this->putJson('/akun/kata-sandi', [])->assertUnauthorized();

        $operator = User::factory()->create(['role' => 'operator', 'password' => Hash::make('lama12345')]);
        $this->actingAs($operator, 'web');

        $this->putJson('/akun/kata-sandi', ['current_password' => 'salah123', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertUnprocessable()->assertJsonPath('errors.current_password.0', 'Kata sandi saat ini salah.');
        $this->putJson('/akun/kata-sandi', ['current_password' => 'lama12345', 'password' => 'lama12345', 'password_confirmation' => 'lama12345'])
            ->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->putJson('/akun/kata-sandi', ['current_password' => 'lama12345', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertOk()->assertJsonPath('message', 'Kata sandi berhasil diganti.');
        $this->assertTrue(Hash::check('baru12345', $operator->fresh()->password));
        $this->get('/akun/kata-sandi')->assertOk()->assertDontSee('/api/', false);
    }
}
