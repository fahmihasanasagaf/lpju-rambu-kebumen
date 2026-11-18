<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\KategoriAset;
use App\Models\Kecamatan;
use App\Models\Rambu;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RambuJenisKategoriTest extends TestCase
{
    use RefreshDatabase;

    private const KATEGORI = [
        'Rambu peringatan',
        'Rambu larangan',
        'Rambu perintah',
        'Rambu petunjuk',
        'Papan tambahan',
    ];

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

    public function test_rambu_form_offers_only_the_shared_category_list_and_keeps_legacy_value_visible_on_edit(): void
    {
        // Kategori awal rambu dipindah dari config ke master data kategori aset oleh migrasi.
        $this->assertSame(self::KATEGORI, KategoriAset::namaUntuk('rambu'));

        $operator = User::factory()->create(['role' => 'operator']);
        $legacy = $this->legacyRambu('Rambu Dilarang Parkir');
        $response = $this->actingAs($operator, 'web')->get("/assets/rambu/{$legacy->id}/edit");

        $response->assertOk()
            ->assertSee('Rambu peringatan')
            ->assertSee('Rambu larangan')
            ->assertSee('Rambu perintah')
            ->assertSee('Rambu petunjuk')
            ->assertSee('Papan tambahan')
            ->assertSee('Nilai lama dipertahankan apa adanya.', false);

        // The legacy value is not in the category list, so the form must keep it
        // selectable through the conditional option instead of dropping it.
        $this->assertStringContainsString('signCategories.includes(form.jenis_rambu)', $response->getContent());

        // The edit payload carries the legacy value unchanged.
        $this->actingAs($operator, 'sanctum')
            ->getJson("/api/rambu/{$legacy->id}")
            ->assertOk()
            ->assertJsonPath('jenis_rambu', 'Rambu Dilarang Parkir');

        $this->assertSame('Rambu Dilarang Parkir', $legacy->fresh()->jenis_rambu);
    }

    public function test_api_create_accepts_only_the_agreed_categories(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        foreach (self::KATEGORI as $category) {
            $response = $this->actingAs($operator, 'sanctum')->postJson('/api/rambu', $this->payload($category));
            $response->assertCreated()->assertJsonPath('jenis_rambu', $category);
        }

        $this->actingAs($operator, 'sanctum')
            ->postJson('/api/rambu', $this->payload('Rambu Dilarang Parkir'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['jenis_rambu']);

        $this->assertDatabaseCount('rambu', count(self::KATEGORI));
    }

    public function test_legacy_value_can_be_saved_unchanged_and_changed_to_a_new_category(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $legacyValue = 'rambu maksimal kecepatan';
        $legacy = $this->legacyRambu($legacyValue);

        // An unrelated edit is allowed and must leave the old category untouched.
        $this->actingAs($operator, 'sanctum')
            ->putJson("/api/rambu/{$legacy->id}", ['alamat' => 'Alamat diperbarui'])
            ->assertOk()
            ->assertJsonPath('jenis_rambu', $legacyValue);
        $this->assertSame($legacyValue, $legacy->fresh()->jenis_rambu);

        // The exact legacy value is accepted on edit; the operator may also select a new category.
        $this->actingAs($operator, 'sanctum')
            ->putJson("/api/rambu/{$legacy->id}", ['jenis_rambu' => $legacyValue])
            ->assertOk()
            ->assertJsonPath('jenis_rambu', $legacyValue);

        $this->actingAs($operator, 'sanctum')
            ->putJson("/api/rambu/{$legacy->id}", ['jenis_rambu' => 'Rambu larangan'])
            ->assertOk()
            ->assertJsonPath('jenis_rambu', 'Rambu larangan');

        $this->actingAs($operator, 'sanctum')
            ->putJson("/api/rambu/{$legacy->id}", ['jenis_rambu' => 'Kategori lain'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['jenis_rambu']);
    }

    public function test_update_rejects_legacy_value_from_a_different_record(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $first = $this->legacyRambu('Rambu Dilarang Parkir');
        $second = $this->legacyRambu('rambu parkir');

        $this->actingAs($operator, 'sanctum')
            ->putJson("/api/rambu/{$first->id}", ['jenis_rambu' => $second->jenis_rambu])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['jenis_rambu']);
    }

    private function payload(string $jenisRambu): array
    {
        return [
            'desa_id' => Desa::first()->id,
            'sumber_dana_id' => SumberDana::first()->id,
            'jenis_rambu' => $jenisRambu,
            'alamat' => 'Jalan Kebumen',
            'latitude' => '-7.678600',
            'longitude' => '109.656500',
            'status' => 'baik',
        ];
    }

    private function legacyRambu(string $jenisRambu): Rambu
    {
        return Rambu::create($this->payload($jenisRambu) + [
            'qr_code' => 'RAMBU-'.str_pad((string) (Rambu::count() + 1), 4, '0', STR_PAD_LEFT),
            'petugas_id' => User::factory()->create(['role' => 'operator'])->id,
        ]);
    }
}
