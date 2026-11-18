<?php

namespace App\Http\Requests;

use App\Rules\Recaptcha;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi login petugas, dipakai Web\AuthController (sesi) dan Api\AuthController (token).
 * Kata sandi baru dicocokkan (AuthService) setelah captcha lolos, jadi tebakan tanpa captcha tidak pernah dicek.
 */
class LoginRequest extends FormRequest
{
    /**
     * Form login terbuka untuk tamu; captcha dan batas percobaan yang menyaring.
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
            'captcha_token' => ['required', 'string', new Recaptcha($this->ip())],
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ];
    }
}
