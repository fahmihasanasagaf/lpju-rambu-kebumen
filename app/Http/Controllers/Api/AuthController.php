<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\Recaptcha;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        // Captcha diperiksa lebih dulu dan terpisah, agar tebakan kata sandi tanpa captcha tidak pernah dicek.
        $request->validate([
            'captcha_token' => ['required', 'string', new Recaptcha($request->ip())],
        ]);

        $credentials = $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        Auth::guard('web')->login($user);

        // Regenerate ID sesi setelah login autentikasi untuk mencegah session fixation.
        $request->session()->regenerate();

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        // Sanctum lebih dulu mengembalikan user dari session, sehingga
        // currentAccessToken() bisa kosong walau header bearer dikirim.
        if ($plainTextToken = $request->bearerToken()) {
            $accessToken = PersonalAccessToken::findToken($plainTextToken);

            if ($accessToken
                && $request->user()
                && $accessToken->tokenable_id === $request->user()->getAuthIdentifier()
                && $accessToken->tokenable_type === $request->user()->getMorphClass()) {
                $accessToken->delete();
            }
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Berhasil logout']);
    }
}
