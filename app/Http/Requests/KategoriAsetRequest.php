<?php

namespace App\Http\Requests;

use App\Models\KategoriAset;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi kategori aset, dipakai Web\KategoriAsetController dan Api\KategoriAsetController.
 * Sub-kategori hanya satu tingkat: induk harus kategori utama dengan jenis aset yang sama.
 */
class KategoriAsetRequest extends FormRequest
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
        $current = $this->route('kategori_aset');
        $current = $current instanceof KategoriAset ? $current : KategoriAset::find($current);
        $jenis = $this->input('jenis', $current?->jenis);

        return [
            'jenis' => [$required, Rule::in(array_keys(KategoriAset::KOLOM))],
            'induk_id' => ['nullable', 'integer', Rule::exists('kategori_aset', 'id')->where('jenis', $jenis)->whereNull('induk_id'), Rule::notIn(array_filter([$current?->id]))],
            'nama' => [$required, 'string', 'max:100', Rule::unique('kategori_aset', 'nama')->where('jenis', $jenis)->ignore($current?->id)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.unique' => 'Kategori dengan nama ini sudah ada untuk jenis aset tersebut.',
            'induk_id.exists' => 'Induk harus kategori utama dengan jenis aset yang sama.',
            'induk_id.not_in' => 'Kategori tidak bisa menjadi induk dirinya sendiri.',
        ];
    }
}
