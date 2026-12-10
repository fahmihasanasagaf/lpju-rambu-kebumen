<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Atur kewenangan sekaligus untuk semua aset hasil filter halaman Data Aset.
 */
class AturKewenanganRequest extends FormRequest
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
        $kewenangan = Rule::in(array_keys(config('aset.kewenangan')));

        return [
            'kewenangan_baru' => ['required', 'string', $kewenangan],
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:baik,rusak,perbaikan'],
            'kewenangan' => ['nullable', 'string', Rule::in(['kosong', ...array_keys(config('aset.kewenangan'))])],
            'ruas' => ['nullable', 'in:ada,kosong'],
            'foto' => ['nullable', 'in:kosong'],
            'titik' => ['nullable', 'in:ada,kosong'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['kewenangan_baru' => 'kewenangan'];
    }
}
