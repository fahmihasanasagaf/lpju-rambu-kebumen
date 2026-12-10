<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Memasukkan foto aset dari satu folder, misalnya foto survei LPJU: nama file adalah kode aset (LPJU-0001.jpg).
 * Aset yang sudah punya foto tidak ditimpa kecuali dengan --timpa.
 */
#[Signature('aset:impor-foto {folder : Folder berisi file KODE.jpg} {--timpa : Ganti juga foto aset yang sudah ada}')]
#[Description('Memasukkan foto aset dari folder berisi file bernama kode aset (misalnya LPJU-0001.jpg)')]
class ImporFotoAset extends Command
{
    public function handle(): int
    {
        $folder = rtrim((string) $this->argument('folder'), '/');
        if (! is_dir($folder)) {
            $this->error("Folder {$folder} tidak ditemukan.");

            return self::FAILURE;
        }

        $aset = [];
        foreach (config('aset.jenis') as $jenis => $model) {
            $table = (new $model)->getTable();
            foreach (DB::table($table)->whereNotNull('qr_code')->get(['id', 'qr_code', 'foto']) as $row) {
                $aset[mb_strtoupper($row->qr_code)] = ['jenis' => $jenis, 'table' => $table, 'id' => $row->id, 'foto' => $row->foto];
            }
        }

        $hitung = ['dimasukkan' => 0, 'sudah ada foto' => 0, 'kode tidak dikenal' => 0];
        $files = glob("{$folder}/*.{jpg,jpeg,JPG,JPEG,png,PNG,webp}", GLOB_BRACE) ?: [];
        $this->withProgressBar($files, function (string $path) use ($aset, &$hitung): void {
            $kode = mb_strtoupper(pathinfo($path, PATHINFO_FILENAME));
            $target = $aset[$kode] ?? null;
            if ($target === null) {
                $hitung['kode tidak dikenal']++;

                return;
            }
            if ($target['foto'] && ! $this->option('timpa')) {
                $hitung['sudah ada foto']++;

                return;
            }

            $simpan = Storage::disk('public')->putFileAs("foto/{$target['jenis']}", new File($path), $kode.'.'.strtolower(pathinfo($path, PATHINFO_EXTENSION)));
            DB::table($target['table'])->where('id', $target['id'])->update(['foto' => $simpan, 'updated_at' => now()]);
            if ($target['foto'] && $target['foto'] !== $simpan) {
                Storage::disk('public')->delete($target['foto']);
            }
            $hitung['dimasukkan']++;
        });

        $this->newLine(2);
        $this->table(['Hasil', 'Jumlah'], collect($hitung)->map(fn (int $jumlah, string $hasil): array => [$hasil, $jumlah])->values()->all());

        return self::SUCCESS;
    }
}
