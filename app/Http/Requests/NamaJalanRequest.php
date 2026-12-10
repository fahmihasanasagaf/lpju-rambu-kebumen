<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Koordinat untuk mencari nama jalan, dipakai Web\ReferensiController dan Api\NamaJalanController.
 */
class NamaJalanRequest extends FormRequest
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
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'kecuali' => ['nullable', 'string', 'max:30'],
        ];
    }
}
