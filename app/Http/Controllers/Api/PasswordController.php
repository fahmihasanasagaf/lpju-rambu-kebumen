<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;

/**
 * Pengguna API mengganti kata sandi akunnya sendiri; token yang sedang dipakai tetap berlaku.
 */
class PasswordController extends Controller
{
    public function __invoke(ChangePasswordRequest $request, UserService $users): JsonResponse
    {
        $users->changeOwnPassword(
            $request->user(),
            $request->validated('password'),
            $request->bearerToken(),
            $request->hasSession() ? $request->session()->getId() : null,
        );

        return response()->json(['message' => 'Kata sandi berhasil diganti.']);
    }
}
