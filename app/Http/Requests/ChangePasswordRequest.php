<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi ganti kata sandi sendiri, dipakai Web\AccountController (sesi) dan Api\PasswordController (token).
 */
class ChangePasswordRequest extends FormRequest
{
    /**
     * Hanya pengguna yang sudah masuk; dijaga middleware auth di rute.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Tanpa nama guard, current_password memakai guard yang dipakai middleware rute ini (web atau sanctum).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ];
    }
}
