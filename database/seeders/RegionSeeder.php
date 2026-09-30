<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RegionSeeder extends Seeder
{
    /**
     * Seed bundled reference data for a fresh installation.
     *
     * Idempotent without relying on a unique index: rows are looked up by
     * kode (kecamatan) and kd_kec+kd_desa (desa), so re-running never
     * duplicates them. Production's desa table has no unique index on
     * (kd_kec, kd_desa), so that guard lives in this code instead.
     *
     * Existing rows are skipped, never updated: region rows edited locally are
     * preserved until someone decides otherwise. Only missing rows are inserted,
     * and id is written from the bundled data so lpju.desa_id/rambu.desa_id
     * match the source dataset.
     *
     * Run explicitly on a fresh setup only: `php artisan db:seed --class=RegionSeeder`.
     * This seeder is unnecessary and must not be used on a production database
     * that already contains the region reference data.
     */
    public function run(): void
    {
        $regionPath = database_path('region');

        foreach ($this->readRows($regionPath.'/kecamatan.json') as $row) {
            $this->insertMissing('kecamatan', ['kode' => $row['kode']], $row);
        }

        foreach ($this->readRows($regionPath.'/desa.json') as $row) {
            $this->insertMissing('desa', ['kd_kec' => $row['kd_kec'], 'kd_desa' => $row['kd_desa']], $row);
        }
    }

    /**
     * @param  array<string, string>  $keys
     * @param  array<string, int|string|null>  $row
     */
    private function insertMissing(string $table, array $keys, array $row): void
    {
        if (DB::table($table)->where($keys)->exists()) {
            return;
        }

        DB::table($table)->insert($keys + ['id' => $row['id']] + $this->payload($row));
    }

    /**
     * @param  array<string, int|string|null>  $row
     * @return array<string, int|string|null>
     */
    private function payload(array $row): array
    {
        unset($row['id'], $row['kode'], $row['kd_kec'], $row['kd_desa']);

        return $row;
    }

    /**
     * @return list<array<string, int|string|null>>
     */
    private function readRows(string $path): array
    {
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException("Unable to read region data file: {$path}");
        }

        $rows = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new RuntimeException("Region data file must contain a JSON list: {$path}");
        }

        return $rows;
    }
}
