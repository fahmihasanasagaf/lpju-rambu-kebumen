<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Admin dan operator mengganti kata sandi akunnya sendiri.
 * Perangkat yang sedang dipakai tetap masuk; token dan sesi lain dicabut.
 */
class PasswordController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password:sanctum'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ]);

        $user = $request->user();
        $user->update(['password' => Hash::make($data['password'])]);

        $currentToken = $request->bearerToken() ? PersonalAccessToken::findToken($request->bearerToken()) : null;
        $user->tokens()->when($currentToken, fn ($query) => $query->whereKeyNot($currentToken->getKey()))->delete();

        if (config('session.driver') === 'database' && $request->hasSession()) {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return response()->json(['message' => 'Kata sandi berhasil diganti.']);
    }
}
