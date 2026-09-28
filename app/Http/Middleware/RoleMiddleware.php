<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Memeriksa apakah user memiliki salah satu role
     * yang diizinkan oleh route.
     *
     * Request JSON dijawab dengan 401/403 JSON, sedangkan
     * request browser dijawab dengan status HTTP biasa agar
     * tetap sesuai dengan respons halaman web.
     */
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        $expectsJson = $request->expectsJson();

        // Pastikan user sudah login.
        if (! $request->user()) {
            if ($expectsJson) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                ], 401);
            }

            return $next($request);
        }

        // Pastikan role user termasuk role yang diizinkan.
        if (! in_array($request->user()->role, $roles, true)) {
            if ($expectsJson) {
                return response()->json([
                    'message' => 'Anda tidak memiliki izin untuk mengakses endpoint ini.',
                ], 403);
            }

            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
