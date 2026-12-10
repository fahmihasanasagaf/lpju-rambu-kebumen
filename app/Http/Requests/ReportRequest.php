<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filter laporan aktivitas (pemasangan dan perbaikan) dan kondisi aset, dipakai Web\ReportController dan Api\ReportController.
 */
class ReportRequest extends FormRequest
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
            'jenis_laporan' => ['nullable', Rule::in(['aktivitas', 'kondisi', 'ruas'])],
            'from' => ['nullable', 'date_format:Y-m-d', 'required_with:to', 'before_or_equal:to'],
            'to' => ['nullable', 'date_format:Y-m-d', 'required_with:from', 'after_or_equal:from'],
            'kecamatan' => ['nullable', 'string', 'required_with:desa', Rule::exists('kecamatan', 'kode')],
            'desa' => ['nullable', 'integer', Rule::exists('desa', 'id')->where('kd_kec', (string) $this->input('kecamatan'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'desa.exists' => 'Desa tidak berada di kecamatan yang dipilih.',
        ];
    }
}
