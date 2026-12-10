<?php

namespace App\Http\Resources;

use App\Models\Apil;
use App\Models\Lpju;
use App\Models\Rambu;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

/**
 * Bentuk aman-untuk-publik untuk satu aset.
 *
 * Endpoint index LPJU/Rambu dapat diakses tanpa autentikasi karena
 * menjadi sumber data peta login dan form aduan publik, sehingga field
 * harus di-whitelist eksplisit dan tidak boleh memuat data pengguna.
 *
 * @mixin Lpju
 * @mixin Rambu
 * @mixin Apil
 */
class AssetPublicResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'qr_code' => $this->qr_code,
            'alamat' => $this->alamat,
            'ruas_jalan' => $this->whenLoadedAttribute('ruas_jalan'),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'status' => $this->status,
            'foto' => $this->foto,
            'kewenangan' => $this->whenLoadedAttribute('kewenangan'),
            'tahun_anggaran' => $this->tahun_anggaran,
            'tanggal_diterima' => $this->tanggal_diterima,
            'tanggal_pasang' => $this->tanggal_pasang,
            'jenis_rambu' => $this->whenLoadedAttribute('jenis_rambu'),
            'jenis_apil' => $this->whenLoadedAttribute('jenis_apil'),
            'jenis_lpju' => $this->whenLoadedAttribute('jenis_lpju'),
            'aduan_terbuka' => $this->whenCounted('aduanTerbuka'),
            'aduan_baru' => $this->whenCounted('aduanBaru'),
            'desa' => $this->whenLoaded('desa', fn () => new DesaResource($this->resource->getRelationValue('desa'))),
        ];
    }

    /**
     * Ambil atribut model bila memang ada pada model tersebut.
     * Menjaga resource tetap dipakai untuk LPJU dan Rambu sekaligus.
     *
     * @return mixed|MissingValue
     */
    private function whenLoadedAttribute(string $attribute)
    {
        if (! $this->resource->hasAttribute($attribute)) {
            return new MissingValue;
        }

        return $this->resource->getAttribute($attribute);
    }
}
