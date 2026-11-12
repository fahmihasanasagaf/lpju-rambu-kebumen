<?php

namespace App\Services;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\SumberDana;

/**
 * Aturan bisnis master data (kecamatan, desa, sumber dana) yang dipakai bersama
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
}
