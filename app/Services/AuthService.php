<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Pencocokan username dan kata sandi petugas. Web\AuthController lalu membuka sesi,
 * sedangkan Api\AuthController membuat token.
 */
class AuthService
{
    /**
     * @throws ValidationException bila username atau kata sandi salah (pesan sama agar username terdaftar tidak bisa ditebak)
     */
    public function attempt(string $username, string $password): User
    {
        $user = User::where('username', $username)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['username' => ['Username atau kata sandi salah.']]);
        }

        return $user;
    }
}
