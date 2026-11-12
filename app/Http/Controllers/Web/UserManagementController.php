<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman kelola pengguna khusus admin (login sesi), beserta data dan aksinya untuk halaman itu.
 * Aturannya ada di UserService.
 */
class UserManagementController extends Controller
{
    public function __construct(private UserService $users) {}

    public function index(): View
    {
        return view('users.index');
    }

    public function create(): View
    {
        return view('users.create');
    }

    public function list(): JsonResponse
    {
        return response()->json($this->users->all());
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->users->create($request->validated());

        return response()->json(['id' => $user->id, 'message' => "Pengguna {$user->name} berhasil ditambahkan."], 201);
    }

    /**
     * Kata sandi baru hanya tampil sekali di respons ini.
     */
    public function resetPassword(Request $request, string $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $password = $this->users->resetPassword($user, $request->user());

        return response()->json(['message' => "Kata sandi {$user->name} berhasil direset.", 'password' => $password]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $this->users->delete($user, $request->user());

        return response()->json(['message' => "Pengguna {$user->name} berhasil dihapus."]);
    }
}
