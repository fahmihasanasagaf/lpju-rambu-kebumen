<?php

namespace App\Http\Resources;

use App\Models\Apil;
use App\Models\Lpju;
use App\Models\Rambu;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

/**
 * Bentuk aset untuk konteks internal (detail, simpan, ubah).
 *
 * Data petugas dibatasi hanya ke `id` dan `name` — email dan role
 * tidak pernah ikut, karena endpoint ini tidak membutuhkannya.
 *
 * @mixin Lpju
 * @mixin Rambu
 * @mixin Apil
 */
class AssetInternalResource extends JsonResource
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
            'desa_id' => $this->desa_id,
            'sumber_dana_id' => $this->sumber_dana_id,
            'kewenangan' => $this->kewenangan,
            'petugas_id' => $this->petugas_id,
            'qr_code' => $this->qr_code,
            'alamat' => $this->alamat,
            'ruas_jalan' => $this->ruas_jalan,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'status' => $this->status,
            'foto' => $this->foto,
            'tahun_anggaran' => $this->tahun_anggaran,
            'tanggal_diterima' => $this->tanggal_diterima,
            'tanggal_pasang' => $this->tanggal_pasang,
            'jenis_rambu' => $this->whenLoadedAttribute('jenis_rambu'),
            'jenis_apil' => $this->whenLoadedAttribute('jenis_apil'),
            'jenis_lpju' => $this->whenLoadedAttribute('jenis_lpju'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'desa' => $this->whenLoaded('desa', fn () => new DesaResource($this->resource->getRelationValue('desa'))),
            'sumber_dana' => $this->whenLoaded('sumberDana', $this->resource->getRelationValue('sumberDana')),
            'petugas' => $this->whenLoaded('petugas', fn () => $this->resource->getRelationValue('petugas') ? [
                'id' => $this->resource->getRelationValue('petugas')->id,
                'name' => $this->resource->getRelationValue('petugas')->name,
            ] : null),
            'aduan' => $this->whenLoaded('aduan'),
            'histori' => $this->whenLoaded('histori'),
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
