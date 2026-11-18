<?php

use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'password.changed' => EnsurePasswordChanged::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));

        // Tunnel HTTPS (ngrok) berjalan di laptop yang sama: percayai header X-Forwarded-* hanya dari mesin ini,
        // agar link dan file CSS/JS memakai https. Proxy hosting lain didaftarkan di sini bila diperlukan.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Pesan bawaan Laravel untuk API diganti bahasa Indonesia, dan nama model tidak ikut terbuka.
        $wantsJson = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        $exceptions->render(fn (AuthenticationException $e, Request $request) => $wantsJson($request)
            ? response()->json(['message' => 'Sesi login berakhir. Silakan masuk lagi.'], 401)
            : null);

        $exceptions->render(fn (ThrottleRequestsException $e, Request $request) => $wantsJson($request)
            ? response()->json(['message' => 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.'], 429, $e->getHeaders())
            : null);

        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($wantsJson) {
            $message = $e->getMessage();
            $defaultMessage = $e->getPrevious() instanceof ModelNotFoundException || $message === '' || str_starts_with($message, 'The route ');

            return $wantsJson($request) && $defaultMessage
                ? response()->json(['message' => 'Data tidak ditemukan.'], 404)
                : null;
        });
    })->create();
