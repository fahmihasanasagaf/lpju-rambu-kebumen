<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi aset LPJU dan APIL, dipakai controller Web dan Api.
 * POST mewajibkan kolom utama; PUT (termasuk POST dengan _method=PUT untuk unggah foto) boleh sebagian.
 */
class AssetRequest extends FormRequest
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
        $required = $this->isCreating() ? 'required' : 'sometimes';

        return [
            'desa_id' => [$required, 'integer', 'exists:desa,id'],
            'sumber_dana_id' => [$required, 'integer', 'exists:sumber_dana,id'],
            'alamat' => [$required, 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'tahun_anggaran' => ['nullable', 'integer'],
            'tanggal_diterima' => ['nullable', 'date'],
            'tanggal_pasang' => ['nullable', 'date'],
            'status' => [$this->isCreating() ? 'nullable' : 'sometimes', 'in:baik,rusak,perbaikan'],
            'keterangan_histori' => ['nullable', 'string', 'max:255'],
            'penanggung_jawab_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'operator')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'foto.max' => 'Ukuran foto terlalu besar: maksimal 2 MB per file (JPG, PNG, atau WEBP).',
            'foto.uploaded' => 'Foto gagal diunggah. Pastikan ukuran file maksimal 2 MB dan format JPG, PNG, atau WEBP.',
            'penanggung_jawab_id.exists' => 'Petugas yang dipilih bukan akun operator.',
        ];
    }

    protected function isCreating(): bool
    {
        return $this->isMethod('POST');
    }
}
