<?php

namespace App\Services;

use App\Models\AduanHistory;
use App\Models\Histori;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Kelola akun petugas, dipakai controller Web (halaman panel) dan Api (aplikasi lain).
 * Penjaga yang tidak boleh hilang: admin terakhir tetap ada, akun sendiri tidak dihapus/direset dari menu admin,
 * pengguna yang tercatat di riwayat tidak dihapus, dan akses lama dicabut setiap kata sandi diganti.
 * Pelanggaran dijawab 422 dengan pesan yang bisa langsung ditampilkan.
 */
class UserService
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

    /**
     * Bentuk data pengguna yang boleh keluar: tanpa kata sandi maupun token.
     *
     * @return array{id: int, name: string, username: string, email: string, role: string, must_change_password: bool, created_at: mixed, updated_at: mixed}
     */
    public static function output(User $user): array
    {
        return [...$user->only(['id', 'name', 'username', 'email', 'role', 'created_at', 'updated_at']), 'must_change_password' => (bool) $user->must_change_password];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function all(): Collection
    {
        return User::query()->latest()->get()->map(fn (User $user): array => self::output($user));
    }

    /**
     * @param  array{name: string, username: string, email: string, password: string, role: string}  $data
     */
    public function create(array $data): User
    {
        return User::create([...$data, 'password' => Hash::make($data['password'])]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data, User $actor): User
    {
        $demotesLastAdmin = ($data['role'] ?? null) === 'operator' && $user->role === 'admin' && User::where('role', 'admin')->count() === 1;
        abort_if($demotesLastAdmin, 422, 'Admin terakhir tidak dapat diturunkan menjadi operator.');

        $passwordReset = ! empty($data['password']);
        if ($passwordReset) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        // Kata sandi diganti admin: akses lama pengguna lain dicabut agar token/sesi yang dibuat
        // dengan kata sandi lama tidak bisa dipakai lagi, dan pengguna wajib menggantinya saat login.
        if ($passwordReset && ! $actor->is($user)) {
            $user->forceFill(['must_change_password' => true])->save();
            $this->revokeAccess($user);
        }

        return $user->fresh();
    }

    /**
     * Admin mereset kata sandi pengguna lain menjadi kata sandi acak yang mudah dibaca.
     * Kata sandi hanya dikembalikan sekali di sini; akses lama pengguna dicabut, dan pengguna wajib
     * mengganti kata sandi sendiri saat login berikutnya (middleware EnsurePasswordChanged).
     */
    public function resetPassword(User $user, User $actor): string
    {
        abort_if($actor->is($user), 422, 'Untuk akun sendiri, gunakan menu Ubah kata sandi.');

        $password = self::PASSWORD_WORDS[random_int(0, count(self::PASSWORD_WORDS) - 1)].random_int(100, 999);
        $user->forceFill(['password' => Hash::make($password), 'must_change_password' => true])->save();
        $this->revokeAccess($user);

        return $password;
    }

    public function delete(User $user, User $actor): void
    {
        abort_if($actor->is($user), 422, 'Akun yang sedang digunakan tidak dapat dihapus.');
        abort_if($user->role === 'admin' && User::where('role', 'admin')->count() === 1, 422, 'Admin terakhir tidak dapat dihapus.');

        $usage = $this->recordedWork($user);
        abort_if($usage !== null, 422, "{$user->name} masih tercatat pada {$usage}, sehingga tidak dapat dihapus agar riwayat tetap utuh. Reset kata sandinya untuk mencabut akses.");

        $user->delete();
    }

    /**
     * Pengguna mengganti kata sandinya sendiri, sekaligus menghapus tanda wajib ganti kata sandi.
     * Perangkat yang sedang dipakai (token dan sesi saat ini) tetap masuk; token dan sesi lain dicabut.
     */
    public function changeOwnPassword(User $user, string $password, ?string $currentBearerToken, ?string $currentSessionId): void
    {
        $user->forceFill(['password' => Hash::make($password), 'must_change_password' => false])->save();

        $currentToken = $currentBearerToken ? PersonalAccessToken::findToken($currentBearerToken) : null;
        $user->tokens()->when($currentToken, fn ($query) => $query->whereKeyNot($currentToken->getKey()))->delete();

        if (config('session.driver') === 'database' && $currentSessionId !== null) {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }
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
            'aset' => collect(config('aset.jenis'))->sum(fn (string $model): int => $model::where('petugas_id', $user->id)->count()),
            'histori aset' => Histori::where('diubah_oleh', $user->id)->count(),
            'histori aduan' => AduanHistory::where('diubah_oleh', $user->id)->count(),
            'perbaikan sebagai penanggung jawab' => Histori::where('penanggung_jawab_id', $user->id)->count()
                + AduanHistory::where('penanggung_jawab_id', $user->id)->count(),
        ]);

        if ($usage === []) {
            return null;
        }

        return collect($usage)->map(fn (int $count, string $label): string => "{$count} {$label}")->join(', ', ' dan ');
    }
}
