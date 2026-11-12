<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Pencocokan email dan kata sandi petugas. Web\AuthController lalu membuka sesi,
 * sedangkan Api\AuthController membuat token.
 */
class AuthService
{
    /**
     * @throws ValidationException bila email atau kata sandi salah (pesan sama agar email terdaftar tidak bisa ditebak)
     */
    public function attempt(string $email, string $password): User
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['email' => ['Email atau password salah.']]);
        }

        return $user;
    }
}
