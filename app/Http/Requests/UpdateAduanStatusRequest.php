<?php

namespace App\Http\Requests;

use App\Models\Aduan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi perubahan tahap aduan oleh petugas. Urutan tahap yang boleh diperiksa di AduanService.
 */
class UpdateAduanStatusRequest extends FormRequest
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
        return [
            'status_aduan' => ['required', Rule::in(Aduan::STATUSES)],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'penanggung_jawab_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'operator')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'penanggung_jawab_id.exists' => 'Petugas yang dipilih bukan akun operator.',
        ];
    }
}
