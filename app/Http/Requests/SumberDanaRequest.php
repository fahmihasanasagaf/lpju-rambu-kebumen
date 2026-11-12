<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi sumber dana, dipakai Api\SumberDanaController dan Web\SumberDanaController.
 */
class SumberDanaRequest extends FormRequest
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
            'nama_sumber' => [$this->isMethod('POST') ? 'required' : 'sometimes', 'string', 'max:255'],
        ];
    }
}
