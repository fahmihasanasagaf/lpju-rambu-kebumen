<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Unggahan file import aset (.xlsx); isi file diperiksa AssetImportService.
 */
class AssetImportRequest extends FormRequest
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
            'file' => ['required', 'file', 'mimes:xlsx', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file Excel yang akan diimport.',
            'file.mimes' => 'File harus berformat Excel (.xlsx). File .xls atau .csv simpan ulang sebagai .xlsx terlebih dulu.',
            'file.max' => 'Ukuran file maksimal 2 MB.',
        ];
    }
}
