<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Services\AuthService;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Login dan logout halaman panel: hanya sesi browser, tanpa token API.
 * Aplikasi lain login lewat Api\AuthController.
 */
class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, AuthService $auth): JsonResponse
    {
        $user = $auth->attempt($request->validated('email'), $request->validated('password'));

        Auth::guard('web')->login($user);

        // Regenerate ID sesi setelah login untuk mencegah session fixation.
        $request->session()->regenerate();

        return response()->json(['user' => UserService::output($user), 'redirect' => route('dashboard')]);
    }

    public function destroy(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Berhasil logout']);
    }
}
