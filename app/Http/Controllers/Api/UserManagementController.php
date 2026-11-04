<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AduanHistory;
use App\Models\Histori;
use App\Models\Lpju;
use App\Models\Rambu;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    /**
     * Kata dasar kata sandi reset: mudah dieja saat diberikan langsung ke petugas, mis. "miayam482".
     * Semua minimal 5 huruf agar ditambah 3 angka panjangnya memenuhi batas minimal 8 karakter.
     */
    private const PASSWORD_WORDS = [
        'miayam', 'bakso', 'sotoayam', 'mendoan', 'lanting', 'getuk', 'klepon', 'dawet',
        'serabi', 'lontong', 'ketupat', 'tempe', 'pecel', 'rawon', 'cendol', 'jenang',
        'sateayam', 'tahugoreng', 'nasiuduk', 'oporayam',
    ];

    private function output(User $user): array
    {
        return $user->only(['id', 'name', 'email', 'role', 'created_at', 'updated_at']);
    }

    public function index()
    {
        return response()->json(User::query()->latest()->get()->map(fn (User $user) => $this->output($user)));
    }

    public function show(string $id)
    {
        return response()->json($this->output(User::findOrFail($id)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['admin', 'operator'])],
        ]);
        $data['password'] = Hash::make($data['password']);

        return response()->json($this->output(User::create($data)), 201);
    }

    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['sometimes', Rule::in(['admin', 'operator'])],
        ]);
        if (isset($data['role']) && $user->role === 'admin' && $data['role'] === 'operator'
            && User::where('role', 'admin')->count() === 1) {
            return response()->json(['message' => 'Admin terakhir tidak dapat diturunkan menjadi operator.'], 422);
        }

        $passwordReset = ! empty($data['password']);
        if ($passwordReset) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        // Kata sandi direset admin: akses lama pengguna lain dicabut agar
        // token/sesi yang dibuat dengan kata sandi lama tidak bisa dipakai lagi.
        if ($passwordReset && (int) $request->user()->id !== (int) $user->id) {
            $this->revokeAccess($user);
        }

        return response()->json($this->output($user->fresh()));
    }

    /**
     * Admin mereset kata sandi pengguna lain menjadi kata sandi acak yang mudah dibaca.
     * Kata sandi hanya ditampilkan sekali di respons ini; akses lama pengguna dicabut.
     */
    public function resetPassword(Request $request, string $id): JsonResponse
    {
        $user = User::findOrFail($id);

        if ((int) $request->user()->id === (int) $user->id) {
            return response()->json(['message' => 'Untuk akun sendiri, gunakan menu Ubah kata sandi.'], 422);
        }

        $password = $this->readablePassword();
        $user->update(['password' => Hash::make($password)]);
        $this->revokeAccess($user);

        return response()->json([
            'message' => "Kata sandi {$user->name} berhasil direset.",
            'password' => $password,
        ]);
    }

    private function readablePassword(): string
    {
        return self::PASSWORD_WORDS[random_int(0, count(self::PASSWORD_WORDS) - 1)].random_int(100, 999);
    }

    private function revokeAccess(User $user): void
    {
        $user->tokens()->delete();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }

    /**
     * Ringkasan data yang mencatat pengguna sebagai petugas/pengubah.
     * Kolom-kolom ini memakai foreign key restrict, jadi pengguna tersebut tidak bisa dihapus.
     */
    private function recordedWork(User $user): ?string
    {
        $usage = array_filter([
            'aset' => Lpju::where('petugas_id', $user->id)->count() + Rambu::where('petugas_id', $user->id)->count(),
            'histori aset' => Histori::where('diubah_oleh', $user->id)->count(),
            'histori aduan' => AduanHistory::where('diubah_oleh', $user->id)->count(),
        ]);

        if ($usage === []) {
            return null;
        }

        return collect($usage)->map(fn (int $count, string $label): string => "{$count} {$label}")->join(', ', ' dan ');
    }

    public function destroy(Request $request, string $id)
    {
        if ((int) $request->user()->id === (int) $id) {
            return response()->json(['message' => 'Akun yang sedang digunakan tidak dapat dihapus.'], 422);
        }

        $user = User::findOrFail($id);
        if ($user->role === 'admin' && User::where('role', 'admin')->count() === 1) {
            return response()->json(['message' => 'Admin terakhir tidak dapat dihapus.'], 422);
        }

        if ($usage = $this->recordedWork($user)) {
            return response()->json([
                'message' => "{$user->name} masih tercatat pada {$usage}, sehingga tidak dapat dihapus agar riwayat tetap utuh. Reset kata sandinya untuk mencabut akses.",
            ], 422);
        }

        $user->delete();

        return response()->json(['message' => 'Pengguna berhasil dihapus.']);
    }
}
