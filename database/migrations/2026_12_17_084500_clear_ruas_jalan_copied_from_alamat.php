<?php

use App\Services\NamaJalanService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Mengosongkan ruas jalan yang dulu disalin otomatis dari nama jalan di kolom alamat (migrasi 10 Desember 2026),
 * karena nama ruas resmi belum tentu sama dengan nama jalannya. Dinas mengisinya sendiri; ruas yang berbeda dari alamat dibiarkan.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tables = ['lpju', 'rambu', 'apil', 'aset_lain'];

    public function up(): void
    {
        $pengisi = require __DIR__.'/2026_12_10_071210_fill_ruas_jalan_from_alamat.php';

        foreach ($this->tables as $table) {
            DB::table($table)->whereNotNull('ruas_jalan')->select(['id', 'alamat', 'ruas_jalan'])
                ->chunkById(500, function ($rows) use ($table, $pengisi): void {
                    $salinan = $rows->filter(fn (object $row): bool => $row->ruas_jalan === NamaJalanService::rapikan($pengisi->ruasDariAlamat($row->alamat))
                        || $this->kunci($row->ruas_jalan) === $this->kunci($row->alamat));

                    DB::table($table)->whereIn('id', $salinan->pluck('id'))->update(['ruas_jalan' => null]);
                });
        }
    }

    /** Tidak dikembalikan; nama jalannya tetap ada di kolom alamat. */
    public function down(): void {}

    private function kunci(string $teks): string
    {
        $teks = preg_replace(['/\s*-\s*/u', '/[^\pL\pN\- ]+/u', '/\s+/u'], ['-', ' ', ' '], mb_strtolower($teks));

        return preg_replace('/^jalan /', '', trim($teks));
    }
};
