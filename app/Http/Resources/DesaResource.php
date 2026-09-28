<?php

namespace App\Http\Resources;

use App\Models\Desa;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Desa beserta kecamatanya untuk konteks publik.
 * Hanya wilayah dan identitas dasar — tanpa data pengguna.
 *
 * @mixin Desa
 */
class DesaResource extends JsonResource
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
            'kd_kec' => $this->kd_kec,
            'kd_desa' => $this->kd_desa,
            'desa' => $this->desa,
            'kec_dtks' => $this->kec_dtks,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'kecamatan' => $this->whenLoaded('kecamatan', fn () => [
                'id' => $this->getRelationValue('kecamatan')?->id,
                'kode' => $this->getRelationValue('kecamatan')?->kode,
                'kecamatan' => $this->getRelationValue('kecamatan')?->kecamatan,
            ]),
        ];
    }
}
