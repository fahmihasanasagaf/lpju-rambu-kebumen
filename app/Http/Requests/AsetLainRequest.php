<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi aset dari jenis tambahan (Web\AsetLainController): data dan titik di peta, tanpa foto dan kode QR.
 */
class AsetLainRequest extends FormRequest
{
    /**
     * Hak akses dijaga middleware di rute.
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
        return [
            'desa_id' => ['required', 'integer', 'exists:desa,id'],
            'sumber_dana_id' => ['nullable', 'integer', 'exists:sumber_dana,id'],
            'kewenangan' => ['nullable', 'string', Rule::in(array_keys(config('aset.kewenangan')))],
            'alamat' => ['required', 'string', 'max:255'],
            'ruas_jalan' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'tahun_anggaran' => ['nullable', 'integer', 'digits:4'],
            'tanggal_diterima' => ['nullable', 'date'],
            'tanggal_pasang' => ['nullable', 'date'],
            'status' => ['required', 'in:baik,rusak,perbaikan'],
        ];
    }
}
