<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API kelola pengguna khusus admin, untuk pemakai API. Aturannya ada di UserService.
 */
class UserManagementController extends Controller
{
    public function __construct(private UserService $users) {}

    public function index(): JsonResponse
    {
        return response()->json($this->users->all());
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(UserService::output(User::findOrFail($id)));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        return response()->json(UserService::output($this->users->create($request->validated())), 201);
    }

    public function update(UpdateUserRequest $request, string $id): JsonResponse
    {
        $user = $this->users->update(User::findOrFail($id), $request->validated(), $request->user());

        return response()->json(UserService::output($user));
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
        $this->users->delete(User::findOrFail($id), $request->user());

        return response()->json(['message' => 'Pengguna berhasil dihapus.']);
    }
}
