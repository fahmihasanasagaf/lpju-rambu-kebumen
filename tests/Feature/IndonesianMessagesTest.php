<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndonesianMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_errors_are_in_indonesian_with_readable_field_names(): void
    {
        $this->postJson('/api/aduan', ['jenis_aset' => 'lpju'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.aset_id.0', 'Aset wajib diisi.')
            ->assertJsonPath('errors.nama_pelapor.0', 'Nama pelapor wajib diisi.')
            ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'kesalahan lainnya'));

        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'sanctum')->putJson('/api/password', ['password' => 'pendek'])
            ->assertJsonPath('errors.current_password.0', 'Kata sandi saat ini wajib diisi.')
            ->assertJsonPath('errors.password.0', 'Kata sandi minimal 8 karakter.');
    }

    public function test_api_errors_use_indonesian_messages_without_exposing_model_names(): void
    {
        $this->getJson('/api/overview')->assertUnauthorized()->assertExactJson(['message' => 'Sesi login berakhir. Silakan masuk lagi.']);
        $this->getJson('/api/route-yang-tidak-ada')->assertNotFound()->assertExactJson(['message' => 'Data tidak ditemukan.']);

        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'sanctum')->getJson('/api/lpju/999999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Data tidak ditemukan.']);

        // Pesan khusus dari controller tetap dipertahankan.
        $this->getJson('/api/public/aduan/ADUAN-999999')
            ->assertNotFound()
            ->assertJsonPath('message', fn (string $message): bool => str_starts_with($message, 'Nomor aduan tidak ditemukan'));
    }

    public function test_browser_error_pages_are_in_indonesian_and_carry_the_app_name(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Kembali ke beranda')
            ->assertSee(config('app.name'))
            ->assertDontSee('Not Found');

        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'web')->get('/users')
            ->assertForbidden()
            ->assertSee('Anda tidak memiliki akses');

        $this->get('/login')->assertSee('<title>Masuk - LPJU &amp; Rambu Kebumen</title>', false);
    }
}
