<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ruas jalan aset yang masih kosong diambil dari lokasi yang diawali Jalan/Jl./Jln., misalnya "Jalan Pupus" atau
 * "Jalan Pupus/Timur SD Adikarso 2" (bagian sebelum "/"). Awalan Jl./Jln. ditulis "Jalan"; RT, patokan dalam kurung, dan "depan ..." dibuang.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tables = ['lpju', 'rambu', 'apil', 'aset_lain'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            DB::table($table)->whereNull('ruas_jalan')->select(['id', 'alamat'])
                ->chunkById(500, function ($rows) use ($table): void {
                    foreach ($rows as $row) {
                        $ruas = $this->ruasDariAlamat($row->alamat);
                        if ($ruas !== null) {
                            DB::table($table)->where('id', $row->id)->update(['ruas_jalan' => $ruas]);
                        }
                    }
                });
        }
    }

    /** Data asli tetap ada di kolom alamat; kolom ruas_jalan sendiri dihapus oleh migrasi sebelumnya bila mundur lebih jauh. */
    public function down(): void {}

    /** "JLN. RAYA LOGANDU -KEBAKALAN/..." menjadi "Jalan Raya Logandu-Kebakalan"; null bila bagian depan bukan nama jalan. */
    public function ruasDariAlamat(string $alamat): ?string
    {
        $depan = trim(explode('/', $alamat, 2)[0]);
        if (! preg_match('/^(jalan|jln|jl)\b\.?\s*(.*)$/i', $depan, $cocok)) {
            return null;
        }

        $nama = preg_split('/\s*(?:[,(]|\b(?:rt(?![a-z])|depan\b|dusun\b|dukuh\b))/i', $cocok[2], 2)[0];
        $nama = trim(preg_replace(['/\s*-\s*/', '/\s+/'], ['-', ' '], $nama), ' .-_');

        return $nama === '' ? null : 'Jalan '.ucwords(mb_strtolower($nama), ' -.');
    }
};
