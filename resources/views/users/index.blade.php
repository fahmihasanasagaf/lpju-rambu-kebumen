@extends('layouts.app')
@section('title', 'Pengguna Internal')
@section('page-title', 'Pengguna Internal')
@section('content')
<div x-data="usersIndex()" x-init="init()" x-cloak>
    <x-page-header eyebrow="Kelola akses Admin dan Operator" title="Pengguna internal">
        <a href="{{ route('users.create') }}" class="action-button-primary">+ Tambah pengguna</a>
    </x-page-header>

    <x-alert type="success" message="notice" class="mb-4" />
    <x-alert message="error" class="mb-4" />

    <section class="overflow-hidden rounded-2xl border border-border bg-white shadow-sm">
        <div class="border-b border-border px-5 py-4">
            <h3 class="font-semibold text-navy-900">Daftar pengguna</h3>
            <p class="mt-1 text-xs text-slate-500" x-text="`${users.length} pengguna`"></p>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table w-full min-w-[700px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr><th class="px-5 py-3">Nama</th><th class="px-5 py-3">Username</th><th class="px-5 py-3">Email</th><th class="px-5 py-3">Role</th><th class="px-5 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <template x-for="user in users" :key="user.id">
                        <tr>
                            <td class="px-5 py-4 font-semibold text-navy-900"><span x-text="user.name"></span> <span x-show="isMe(user)" class="ml-1 text-xs font-medium text-slate-500">(Anda)</span></td>
                            <td class="px-5 py-4 font-medium text-slate-700" x-text="user.username"></td>
                            <td class="px-5 py-4 text-slate-600" x-text="user.email"></td>
                            <td class="px-5 py-4"><span class="rounded-full bg-teal-100 px-2.5 py-1 text-xs font-medium uppercase text-teal-800" x-text="user.role"></span></td>
                            <td class="px-5 py-4 text-right">
                                <a x-show="isMe(user)" href="{{ route('account.password') }}" class="action-link">Ubah kata sandi</a>
                                <button x-show="!isMe(user)" type="button" @click="openReset(user)" class="action-link">Reset sandi</button>
                                <button x-show="!isMe(user)" type="button" @click="remove(user)" class="action-link ml-2 text-red-600">Hapus</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <div x-show="!loading && !users.length" class="px-5 py-16 text-center text-sm text-slate-500">Belum ada pengguna.</div>
    </section>

    {{-- Reset: sistem membuat kata sandi acak yang mudah dieja (mis. miayam482), ditampilkan sekali untuk diberikan ke pengguna. --}}
    <x-modal show="resetTarget" close="closeReset()" title="Reset kata sandi">
        <div x-show="!resetPassword">
            <p class="text-sm text-slate-600">Kata sandi <strong class="text-navy-900" x-text="resetTarget?.name"></strong> akan diganti dengan kata sandi acak, dan semua login pengguna ini diakhiri. Saat login berikutnya, pengguna wajib mengganti kata sandi itu sebelum bisa memakai panel.</p>
            <x-alert message="resetError" class="mt-4" />
        </div>
        <div x-show="resetPassword">
            <p class="text-sm text-slate-600">Berikan kata sandi baru ini kepada <strong class="text-navy-900" x-text="resetTarget?.name"></strong>. Kata sandi hanya ditampilkan sekali.</p>
            <div class="mt-4 flex items-center justify-between gap-3 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3">
                <code class="font-mono text-xl font-bold tracking-wide text-navy-900" x-text="resetPassword"></code>
                <button type="button" @click="copyPassword()" class="action-button bg-white" x-text="copied ? 'Tersalin' : 'Salin'">Salin</button>
            </div>
            <p class="mt-3 text-xs text-slate-500">Minta pengguna mengganti kata sandi ini lewat menu <strong>Ubah kata sandi</strong> setelah masuk.</p>
        </div>
        <x-slot:footer>
            <template x-if="!resetPassword">
                <div class="flex gap-2">
                    <button type="button" @click="closeReset()" class="inline-flex min-h-10 items-center rounded-lg px-4 text-sm font-semibold text-slate-700 hover:bg-slate-100">Batal</button>
                    <button type="button" @click="submitReset()" :disabled="resetSaving" class="action-button-primary disabled:opacity-60" x-text="resetSaving ? 'Mereset...' : 'Reset kata sandi'"></button>
                </div>
            </template>
            <template x-if="resetPassword">
                <button type="button" @click="closeReset()" class="action-button-primary">Selesai</button>
            </template>
        </x-slot:footer>
    </x-modal>
</div>
<script>
function usersIndex() {
    return {
        users: [], loading: true, error: '',
        notice: new URLSearchParams(location.search).get('success') ? 'Pengguna berhasil dibuat.' : '',
        resetTarget: null, resetPassword: '', resetError: '', resetSaving: false, copied: false,
        async init() {
            try {
                this.users = (await window.axios.get('/users/data')).data || [];
            } catch (e) {
                this.error = e.response?.data?.message || 'Gagal memuat pengguna.';
            } finally {
                this.loading = false;
            }
        },
        isMe(user) { return Number(user.id) === Number(this.$store.auth.user?.id); },
        openReset(user) {
            this.resetTarget = user;
            this.resetPassword = '';
            this.resetError = '';
            this.copied = false;
        },
        closeReset() {
            if (this.resetSaving) return;
            this.resetTarget = null;
            this.resetPassword = '';
        },
        async submitReset() {
            this.resetSaving = true;
            this.resetError = '';
            try {
                const response = await window.axios.post(`/users/${this.resetTarget.id}/reset-password`);
                this.resetPassword = response.data.password;
                this.notice = response.data.message;
            } catch (e) {
                this.resetError = e.response?.data?.message || 'Gagal mereset kata sandi.';
            } finally {
                this.resetSaving = false;
            }
        },
        async copyPassword() {
            try {
                await navigator.clipboard.writeText(this.resetPassword);
                this.copied = true;
            } catch {
                this.copied = false;
            }
        },
        async remove(user) {
            if (!confirm(`Hapus pengguna ${user.name}?`)) return;
            try {
                await window.axios.delete(`/users/${user.id}`);
                this.notice = 'Pengguna berhasil dihapus.';
                await this.init();
            } catch (e) {
                this.error = e.response?.data?.message || 'Gagal menghapus pengguna.';
            }
        },
    };
}
</script>
@endsection
