<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi desa/kelurahan, dipakai Api\DesaController dan Web\DesaController.
 * POST mewajibkan kecamatan dan nama desa; PUT boleh mengirim sebagian.
 */
class DesaRequest extends FormRequest
{
    /**
     * Hak akses dijaga middleware role di rute.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'kd_kec' => [$required, 'string', 'max:2', 'exists:kecamatan,kode'],
            'kd_desa' => ['nullable', 'string', 'max:4'],
            'desa' => [$required, 'string', 'max:64'],
            'kec_dtks' => ['nullable', 'string', 'max:32'],
            'latitude' => ['nullable', 'string'],
            'longitude' => ['nullable', 'string'],
        ];
    }
}
