<?php

namespace App\Services;

use App\Models\Desa;
use App\Models\JenisAset;
use App\Models\KategoriAset;
use App\Models\Kecamatan;
use App\Models\SumberDana;
use Illuminate\Support\Facades\DB;

/**
 * Aturan bisnis master data (kecamatan, desa, sumber dana, kategori aset) yang dipakai bersama
 * controller Web (halaman panel, login sesi) dan controller Api (aplikasi lain, login token).
 *
 * Pelanggaran aturan dijawab 422 dengan pesan yang bisa langsung ditampilkan ke pengguna.
 */
class MasterDataService
{
    public function createKecamatan(array $data): Kecamatan
    {
        return Kecamatan::create($data);
    }

    public function updateKecamatan(Kecamatan $kecamatan, array $data): Kecamatan
    {
        // Desa menunjuk kecamatan lewat kode, jadi kode tidak boleh berubah selama masih ada desa.
        $kodeBerubah = isset($data['kode']) && $data['kode'] !== $kecamatan->kode;
        abort_if($kodeBerubah && $kecamatan->desa()->exists(), 422, "Kode kecamatan {$kecamatan->kecamatan} tidak dapat diubah karena masih dipakai desa.");

        $kecamatan->update($data);

        return $kecamatan;
    }

    public function deleteKecamatan(Kecamatan $kecamatan): void
    {
        $desaCount = $kecamatan->desa()->count();
        abort_if($desaCount > 0, 422, "Kecamatan {$kecamatan->kecamatan} masih memiliki {$desaCount} desa, sehingga tidak dapat dihapus.");

        $kecamatan->delete();
    }

    public function createDesa(array $data): Desa
    {
        return Desa::create($data)->load('kecamatan');
    }

    public function updateDesa(Desa $desa, array $data): Desa
    {
        $desa->update($data);

        return $desa->load('kecamatan');
    }

    public function deleteDesa(Desa $desa): void
    {
        $assetCount = $desa->assetCount();
        abort_if($assetCount > 0, 422, "Desa {$desa->desa} masih memiliki {$assetCount} aset, sehingga tidak dapat dihapus.");

        $desa->delete();
    }

    public function createSumberDana(array $data): SumberDana
    {
        return SumberDana::create($data);
    }

    public function updateSumberDana(SumberDana $sumberDana, array $data): SumberDana
    {
        $sumberDana->update($data);

        return $sumberDana;
    }

    public function deleteSumberDana(SumberDana $sumberDana): void
    {
        $assetCount = $sumberDana->assetCount();
        abort_if($assetCount > 0, 422, "Sumber dana {$sumberDana->nama_sumber} masih dipakai {$assetCount} aset, sehingga tidak dapat dihapus.");

        $sumberDana->delete();
    }

    public function deleteJenisAset(JenisAset $jenisAset): void
    {
        $assetCount = $jenisAset->aset()->count();
        abort_if($assetCount > 0, 422, "Jenis aset {$jenisAset->nama} masih punya {$assetCount} aset, sehingga tidak dapat dihapus.");

        $jenisAset->delete();
    }

    public function createKategoriAset(array $data): KategoriAset
    {
        return KategoriAset::create($data);
    }

    /**
     * Ganti nama atau induk kategori sekaligus pada aset yang memakainya, agar data lama ikut nama baru.
     * Kategori yang sudah dipakai tidak boleh dipindah jenis, dan kategori yang punya sub-kategori tidak boleh dijadikan sub-kategori.
     */
    public function updateKategoriAset(KategoriAset $kategori, array $data): KategoriAset
    {
        $assetCount = $kategori->assetCount();
        $pindahJenis = isset($data['jenis']) && $data['jenis'] !== $kategori->jenis;
        abort_if($pindahJenis && ($assetCount > 0 || $kategori->anak()->exists()), 422, "Kategori {$kategori->nama} sudah dipakai aset atau punya sub-kategori, sehingga jenis asetnya tidak dapat diubah.");
        abort_if(! empty($data['induk_id']) && $kategori->anak()->exists(), 422, "Kategori {$kategori->nama} punya sub-kategori, sehingga tidak bisa dijadikan sub-kategori.");

        DB::transaction(function () use ($kategori, $data): void {
            $namaLama = $kategori->namaDipakai();
            $kategori->update($data);
            $namaBaru = $kategori->refresh()->namaDipakai();

            $kolom = KategoriAset::KOLOM[$kategori->jenis];
            foreach ($namaLama as $urutan => $lama) {
                if ($lama !== $namaBaru[$urutan]) {
                    config('aset.jenis')[$kategori->jenis]::where($kolom, $lama)->update([$kolom => $namaBaru[$urutan]]);
                }
            }
        });

        return $kategori;
    }

    public function deleteKategoriAset(KategoriAset $kategori): void
    {
        $jumlahAnak = $kategori->anak()->count();
        abort_if($jumlahAnak > 0, 422, "Kategori {$kategori->nama} masih punya {$jumlahAnak} sub-kategori. Hapus sub-kategorinya dulu.");
        $assetCount = $kategori->assetCount();
        abort_if($assetCount > 0, 422, "Kategori {$kategori->namaLengkap()} masih dipakai {$assetCount} aset, sehingga tidak dapat dihapus.");
        $kategori->delete();
    }
}
