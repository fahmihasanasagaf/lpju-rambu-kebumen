<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $this->verifyCaptcha($request);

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

    private function verifyCaptcha(Request $request): void
    {
        $request->validate([
            'captcha_token' => 'required|string',
        ]);

        try {
            $response = Http::asForm()->timeout(5)->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => config('services.recaptcha.secret_key'),
                'response' => $request->input('captcha_token'),
                'remoteip' => $request->ip(),
            ]);
        } catch (ConnectionException $exception) {
            Log::warning('reCAPTCHA verification unreachable', ['error' => $exception->getMessage()]);

            throw ValidationException::withMessages([
                'captcha_token' => ['Layanan verifikasi captcha sedang tidak dapat dihubungi, silakan coba lagi.'],
            ]);
        }

        $result = $response->json();

        Log::info('reCAPTCHA verification result', [
            'success' => $result['success'] ?? false,
            'hostname' => $result['hostname'] ?? null,
            'error_codes' => $result['error-codes'] ?? [],
        ]);

        if (! ($result['success'] ?? false)) {
            Log::warning('reCAPTCHA verification failed', [
                'error_codes' => $result['error-codes'] ?? [],
                'hostname' => $result['hostname'] ?? null,
            ]);
            throw ValidationException::withMessages([
                'captcha_token' => ['Verifikasi captcha gagal, silakan coba lagi.'],
            ]);
        }
    }
}
