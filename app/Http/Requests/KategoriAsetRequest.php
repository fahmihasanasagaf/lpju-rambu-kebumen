<?php

namespace App\Http\Requests;

use App\Models\KategoriAset;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi kategori aset, dipakai Web\KategoriAsetController dan Api\KategoriAsetController.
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
        $currentId = $current instanceof KategoriAset ? $current->id : $current;
        $jenis = $this->input('jenis', $current instanceof KategoriAset ? $current->jenis : KategoriAset::find($currentId)?->jenis);

        return [
            'jenis' => [$required, Rule::in(array_keys(KategoriAset::KOLOM))],
            'nama' => [$required, 'string', 'max:100', Rule::unique('kategori_aset', 'nama')->where('jenis', $jenis)->ignore($currentId)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.unique' => 'Kategori dengan nama ini sudah ada untuk jenis aset tersebut.',
        ];
    }
}
