<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Services\AuthService;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Login dan logout untuk pemakai API seperti aplikasi mobile: hanya token, tanpa sesi browser.
 * Halaman panel login lewat Web\AuthController.
 */
class AuthController extends Controller
{
    public function login(LoginRequest $request, AuthService $auth): JsonResponse
    {
        $user = $auth->attempt($request->validated('username'), $request->validated('password'));

        return response()->json([
            'user' => UserService::output($user),
            'token' => $user->createToken('auth_token')->plainTextToken,
        ]);
    }

    /**
     * Mencabut token yang dipakai request ini; token di perangkat lain tetap berlaku.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Berhasil logout']);
    }
}
