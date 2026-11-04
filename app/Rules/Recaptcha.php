<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Memverifikasi token reCAPTCHA v2 ke Google. Dipakai login petugas dan form aduan publik.
 */
class Recaptcha implements ValidationRule
{
    public function __construct(private ?string $remoteIp = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $response = Http::asForm()->timeout(5)->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => config('services.recaptcha.secret_key'),
                'response' => (string) $value,
                'remoteip' => $this->remoteIp,
            ]);
        } catch (ConnectionException $exception) {
            Log::warning('reCAPTCHA verification unreachable', ['error' => $exception->getMessage()]);
            $fail('Layanan verifikasi captcha sedang tidak dapat dihubungi, silakan coba lagi.');

            return;
        }

        $result = $response->json();

        Log::info('reCAPTCHA verification result', [
            'success' => $result['success'] ?? false,
            'hostname' => $result['hostname'] ?? null,
            'error_codes' => $result['error-codes'] ?? [],
        ]);

        if (! ($result['success'] ?? false)) {
            $fail('Verifikasi captcha gagal, silakan coba lagi.');
        }
    }
}
