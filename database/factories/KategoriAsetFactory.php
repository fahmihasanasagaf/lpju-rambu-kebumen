<?php

namespace Database\Factories;

use App\Models\KategoriAset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KategoriAset>
 */
class KategoriAsetFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jenis' => fake()->randomElement(array_keys(KategoriAset::KOLOM)),
            'nama' => 'Kategori '.fake()->unique()->word(),
        ];
    }
}
