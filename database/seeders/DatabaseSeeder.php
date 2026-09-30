<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * RegionSeeder TIDAK dipanggil di sini: `php artisan db:seed` biasa tidak
     * boleh menyentuh data wilayah. Jalankan eksplisit hanya pada fresh setup:
     * `php artisan db:seed --class=RegionSeeder`.
     * Pada database produksi yang sudah berisi data wilayah (26 kecamatan /
     * 460 desa) seeder tersebut tidak diperlukan dan tidak boleh dijalankan.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'role' => 'operator',
        ]);
    }
}
