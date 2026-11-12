<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi kecamatan, dipakai Api\KecamatanController dan Web\KecamatanController.
 * POST mewajibkan semua kolom utama; PUT boleh mengirim sebagian.
 */
class KecamatanRequest extends FormRequest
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
            'kode' => [$required, 'string', 'max:2', Rule::unique('kecamatan', 'kode')->ignore($this->route('kecamatan'))],
            'kecamatan' => [$required, 'string', 'max:255'],
            'latitude' => ['nullable', 'string'],
            'longitude' => ['nullable', 'string'],
        ];
    }
}
