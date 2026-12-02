<?php

namespace App\Http\Requests;

use App\Models\JenisAset;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi jenis aset tambahan di Master data; nama tidak boleh sama dengan jenis bawaan (LPJU, rambu, APIL).
 */
class JenisAsetRequest extends FormRequest
{
    /**
     * Hak akses dijaga middleware role di rute.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nama' => preg_replace('/\s+/u', ' ', trim((string) $this->input('nama')))]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $bawaan = array_map('mb_strtolower', array_values(config('aset.label')));

        return [
            'nama' => ['required', 'string', 'max:100',
                function (string $attribute, string $value, \Closure $fail) use ($bawaan): void {
                    if (in_array(mb_strtolower($value), $bawaan, true)) {
                        $fail("{$value} sudah menjadi jenis aset bawaan.");
                    } elseif (JenisAset::whereRaw('LOWER(nama) = ?', [mb_strtolower($value)])->whereKeyNot($this->route('jenisAset')?->id)->exists()) {
                        $fail('Jenis aset dengan nama ini sudah ada.');
                    }
                }],
        ];
    }
}
