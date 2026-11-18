@extends('layouts.app')
@section('title', 'Tambah Pengguna')
@section('page-title', 'Tambah Pengguna')
@section('content')
<div x-data="userCreate()" x-cloak>
    <x-page-header eyebrow="Akun internal untuk petugas terotorisasi" title="Tambah pengguna" />

    <x-alert message="error" class="mb-5" />

    <form @submit.prevent="submit" class="space-y-5" novalidate>
        <section class="rounded-2xl border border-border bg-white p-6 shadow-sm">
            <h3 class="font-semibold text-navy-900">Informasi pengguna internal</h3>
            <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="user-name" class="field-label">Nama</label>
                    <input id="user-name" x-model="form.name" @input="error = ''" class="field-input" required>
                </div>
                <div>
                    <label for="user-username" class="field-label">Username</label>
                    <input id="user-username" x-model="form.username" @input="error = ''" class="field-input" autocomplete="off" autocapitalize="none" spellcheck="false" required>
                    <p class="mt-1 text-xs text-slate-500">Dipakai untuk login. 3–50 karakter: huruf, angka, - atau _.</p>
                </div>
                <div>
                    <label for="user-email" class="field-label">Email</label>
                    <input id="user-email" x-model="form.email" @input="error = ''" type="email" class="field-input" required>
                </div>
                <div>
                    <label for="user-role" class="field-label">Role</label>
                    <select id="user-role" x-model="form.role" class="field-input">
                        <option value="admin">Admin</option>
                        <option value="operator">Operator</option>
                    </select>
                </div>
                <x-password-input id="user-password" label="Kata sandi" model="form.password" autocomplete="new-password" hint="Minimal 8 karakter." />
                <x-password-input id="user-confirm" label="Ulangi kata sandi" model="form.password_confirmation" autocomplete="new-password" />
            </div>
        </section>
        <div class="flex justify-end gap-3">
            <a href="{{ route('users.index') }}" class="action-button">Batal</a>
            <button type="submit" :disabled="saving" class="action-button-primary" x-text="saving ? 'Menyimpan...' : 'Buat pengguna'">Buat pengguna</button>
        </div>
    </form>
</div>
<script>
function userCreate() {
    return {
        saving: false, error: '',
        form: { name: '', username: '', email: '', password: '', password_confirmation: '', role: 'operator' },
        clientError() {
            if (!this.form.name.trim()) return 'Nama wajib diisi.';
            if (!/^[A-Za-z0-9_-]{3,50}$/.test(this.form.username)) return 'Username 3–50 karakter: huruf, angka, - atau _.';
            if (!this.form.email.includes('@')) return 'Email tidak valid.';
            if (this.form.password.length < 8) return 'Kata sandi minimal 8 karakter.';
            if (this.form.password !== this.form.password_confirmation) return 'Konfirmasi kata sandi tidak sama.';
            return '';
        },
        async submit() {
            this.error = this.clientError();
            if (this.error) return;
            this.saving = true;
            try {
                await window.axios.post('/users', this.form);
                location.href = '/users?success=created';
            } catch (e) {
                this.error = e.response?.data?.message || Object.values(e.response?.data?.errors || {}).flat().join(' ') || 'Gagal menyimpan pengguna.';
            } finally {
                this.saving = false;
            }
        },
    };
}
</script>
@endsection
