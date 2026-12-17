<?php

namespace App\Services;

use App\Models\Desa;

/**
 * Desa dari koordinat, dibaca dari batas desa resmi Badan Informasi Geospasial (RBI 10K, diunduh 17 Desember 2026).
 *
 * Isi berkas: [[kode kecamatan + kode desa, [cincin [[longitude, latitude], ...], ...]], ...].
 * shortcut: Bojongsari (Alian) tidak punya batas sendiri di data BIG dan terbaca sebagai Karangsari; tambahkan batasnya bila sudah terbit.
 */
class BatasDesaService
{
    public const BERKAS = 'region/batas-desa-kebumen.json';

    public function cari(float $latitude, float $longitude): ?Desa
    {
        foreach (json_decode((string) file_get_contents(database_path(self::BERKAS)), true) as [$kode, $cincin]) {
            if ($this->diDalam($latitude, $longitude, $cincin)) {
                return Desa::where('kd_kec', substr($kode, 0, 2))->where('kd_desa', substr($kode, 2))->first();
            }
        }

        return null;
    }

    /**
     * Garis mendatar dari titik ke timur memotong batas desa sebanyak ganjil kali berarti titik di dalam (lubang ikut terhitung).
     *
     * @param  list<list<array{0: float, 1: float}>>  $cincin
     */
    private function diDalam(float $latitude, float $longitude, array $cincin): bool
    {
        $dalam = false;
        foreach ($cincin as $titik) {
            $sebelum = end($titik);
            foreach ($titik as $ini) {
                if (($ini[1] > $latitude) !== ($sebelum[1] > $latitude)
                    && $longitude < ($sebelum[0] - $ini[0]) * ($latitude - $ini[1]) / ($sebelum[1] - $ini[1]) + $ini[0]) {
                    $dalam = ! $dalam;
                }
                $sebelum = $ini;
            }
        }

        return $dalam;
    }
}
