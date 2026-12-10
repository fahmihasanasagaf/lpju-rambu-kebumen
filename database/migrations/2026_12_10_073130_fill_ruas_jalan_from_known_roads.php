<?php

use App\Services\NamaJalanService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Melengkapi ruas jalan aset yang lokasinya hanya berisi nama jalan tanpa awalan, misalnya "DAENDELS":
 * diisi bila nama itu sudah tercatat sebagai ruas jalan di kecamatan yang sama, atau ada di OpenStreetMap
 * dalam 5 km dari aset/desanya (daftar OSM di bawah, dicek 10 Desember 2026). Ruas jalan yang ada dirapikan penulisannya.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tables = ['lpju', 'rambu', 'apil', 'aset_lain'];

    /** Lokasi tanpa awalan "Jalan" yang terbukti nama jalan di OpenStreetMap, per kecamatan. */
    private const OSM = [
        'Buluspesantren' => ['kejayan' => 'Jalan Kejayan'],
        'Gombong' => ['kartini' => 'Jalan Kartini', 'sapta marga' => 'Jalan Sapta Marga', 'yos sudarso' => 'Jalan Yos Sudarso'],
        'Karangsambung' => ['karangsambung' => 'Jalan Karangsambung'],
        'Kebumen' => ['jemur clowok' => 'Jalan Jemur Clowok', 'kedungbener' => 'Jalan Kedungbener', 'tentara pelajar' => 'Jalan Tentara Pelajar'],
        'Mirit' => ['daendels' => 'Jalan Daendels'],
    ];

    public function up(): void
    {
        $kecamatan = DB::table('kecamatan')->pluck('kecamatan', 'kode');
        $dikenal = [];
        foreach ($this->tables as $table) {
            foreach ($this->aset($table)->whereNotNull("{$table}.ruas_jalan")->get() as $row) {
                $rapi = NamaJalanService::rapikan($row->ruas_jalan);
                if ($rapi !== $row->ruas_jalan) {
                    DB::table($table)->where('id', $row->id)->update(['ruas_jalan' => $rapi]);
                }
                $dikenal[$row->kd_kec][$this->kunci(preg_replace('/^Jalan /', '', $rapi))] ??= $rapi;
            }
        }

        foreach ($this->tables as $table) {
            foreach ($this->aset($table)->whereNull("{$table}.ruas_jalan")->get() as $row) {
                $ruas = $this->ruasUntuk($row->alamat, $dikenal[$row->kd_kec] ?? [], self::OSM[$kecamatan[$row->kd_kec] ?? ''] ?? []);
                if ($ruas !== null) {
                    DB::table($table)->where('id', $row->id)->update(['ruas_jalan' => $ruas]);
                }
            }
        }
    }

    /** Data asli tetap di kolom alamat. */
    public function down(): void {}

    /**
     * @param  array<string, string>  $dikenal  ruas jalan yang sudah tercatat di kecamatan ini, per kunci nama tanpa "Jalan"
     * @param  array<string, string>  $osm
     */
    public function ruasUntuk(string $alamat, array $dikenal, array $osm): ?string
    {
        $kunci = $this->kunci($alamat);
        // "Desa Waluyo", "Dusun ...", "RT 01" menunjuk wilayah, bukan jalan.
        if ($kunci === '' || preg_match('/^(desa|kelurahan|dusun|dukuh|dk|rt|rw)\b/', $kunci)) {
            return null;
        }

        return $osm[$kunci] ?? $dikenal[$kunci] ?? null;
    }

    private function kunci(string $teks): string
    {
        $teks = preg_replace(['/\s*-\s*/u', '/[^\pL\pN\- ]+/u', '/\s+/u'], ['-', ' ', ' '], mb_strtolower($teks));

        return trim($teks);
    }

    private function aset(string $table): Builder
    {
        return DB::table($table)->join('desa', 'desa.id', '=', "{$table}.desa_id")->select(["{$table}.id", "{$table}.alamat", "{$table}.ruas_jalan", 'desa.kd_kec']);
    }
};
