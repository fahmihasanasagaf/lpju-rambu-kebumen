<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Titik koordinat untuk "Tambah per ruas jalan": beberapa aset sejenis di satu ruas jalan disimpan sekaligus.
 * Kolom bersama (desa, sumber dana, alamat, jenis, dan seterusnya) divalidasi Form Request jenis aset masing-masing.
 */
class AssetBatchRequest extends FormRequest
{
    /** Batas titik per simpan agar satu permintaan tetap ringan. */
    public const MAX_TITIK = 100;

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
        return [
            'titik' => ['required', 'array', 'min:1', 'max:'.self::MAX_TITIK],
            'titik.*.latitude' => ['required', 'numeric', 'between:-90,90'],
            'titik.*.longitude' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'titik.required' => 'Tandai minimal satu titik aset di peta.',
            'titik.max' => 'Maksimal '.self::MAX_TITIK.' titik sekali simpan.',
        ];
    }
}
