<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengguna yang kata sandinya baru direset admin wajib menggantinya lebih dulu.
 * Selama itu hanya halaman/endpoint ubah kata sandi dan keluar yang terbuka;
 * halaman lain diarahkan ke ubah kata sandi, dan permintaan data dijawab 403.
 */
class EnsurePasswordChanged
{
    /** Rute yang tetap terbuka selama pengguna wajib mengganti kata sandi. */
    private const ALLOWED_ROUTES = ['account.password', 'account.password.update', 'logout', 'api.password', 'api.logout'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->must_change_password || $request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Kata sandi Anda baru direset admin. Ganti kata sandi terlebih dahulu.',
                'must_change_password' => true,
            ], 403);
        }

        return redirect()->route('account.password');
    }
}
