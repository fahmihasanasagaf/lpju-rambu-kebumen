<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Halaman ubah kata sandi sendiri untuk admin dan operator (login sesi).
 * Sesi yang sedang dipakai tetap masuk; sesi dan token lain dicabut (UserService).
 */
class AccountController extends Controller
{
    public function edit(): View
    {
        return view('account.password');
    }

    public function updatePassword(ChangePasswordRequest $request, UserService $users): JsonResponse
    {
        $users->changeOwnPassword($request->user(), $request->validated('password'), $request->bearerToken(), $request->session()->getId());

        return response()->json(['message' => 'Kata sandi berhasil diganti.']);
    }
}
