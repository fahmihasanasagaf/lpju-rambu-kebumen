@extends('layouts.app')
@section('title', 'Ubah Kata Sandi')
@section('page-title', 'Akun saya')
@section('content')
<div x-data="changePassword(@js((bool) auth()->user()->must_change_password))" class="mx-auto max-w-xl">
    <x-page-header eyebrow="Keamanan akun" title="Ubah kata sandi" />

    <x-alert type="warning" message="mustChange && !notice ? 'Kata sandi Anda baru direset admin. Ganti dulu kata sandi ini sebelum memakai panel; isi Kata sandi saat ini dengan kata sandi yang diberikan admin.' : ''" class="mb-5" />
    <x-alert type="success" message="notice" class="mb-5" />
    <x-alert message="error" class="mb-5" />

    <form @submit.prevent="submit()" class="rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-6" novalidate>
        <p class="text-sm text-slate-600">Masuk sebagai <strong class="text-navy-900" x-text="$store.auth.user?.username || '-'"></strong>. Setelah diganti, login di perangkat lain akan diakhiri; perangkat ini tetap masuk.</p>
        <div class="mt-5 grid grid-cols-1 gap-4">
            <x-password-input id="current-password" label="Kata sandi saat ini" model="form.current_password" autocomplete="current-password" error="fieldErrors.current_password" />
            <x-password-input id="new-password" label="Kata sandi baru" model="form.password" autocomplete="new-password" hint="Minimal 8 karakter dan berbeda dari kata sandi saat ini." error="fieldErrors.password" />
            <x-password-input id="new-password-confirmation" label="Ulangi kata sandi baru" model="form.password_confirmation" autocomplete="new-password" />
        </div>
        <div class="mt-6 flex justify-end">
            <button type="submit" :disabled="saving" class="action-button-primary disabled:opacity-60" x-text="saving ? 'Menyimpan...' : 'Simpan kata sandi'">Simpan kata sandi</button>
        </div>
    </form>
</div>
<script>
function changePassword(mustChange) {
    return {
        // Wajib ganti kata sandi setelah direset admin: setelah berhasil, panel dibuka lagi lewat dashboard.
        mustChange,
        form: { current_password: '', password: '', password_confirmation: '' },
        saving: false, error: '', notice: '', fieldErrors: {},
        async submit() {
            this.error = '';
            this.notice = '';
            this.fieldErrors = {};
            if (this.form.password !== this.form.password_confirmation) {
                this.fieldErrors = { password: 'Ulangi kata sandi baru dengan isi yang sama.' };
                return;
            }
            this.saving = true;
            try {
                const response = await window.axios.put('/akun/kata-sandi', this.form);
                this.notice = response.data?.message || 'Kata sandi berhasil diganti.';
                this.form = { current_password: '', password: '', password_confirmation: '' };
                if (this.mustChange) window.location.href = '/dashboard';
            } catch (e) {
                const errors = e.response?.data?.errors || {};
                this.fieldErrors = Object.fromEntries(Object.entries(errors).map(([field, messages]) => [field, [].concat(messages)[0]]));
                if (!Object.keys(errors).length) this.error = e.response?.data?.message || 'Kata sandi gagal diganti.';
            } finally {
                this.saving = false;
            }
        },
    };
}
</script>
@endsection
