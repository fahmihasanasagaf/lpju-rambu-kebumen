@extends('layouts.app')
@section('title','Pengguna Internal')
@section('page-title','Pengguna Internal')
@section('content')<div x-data="usersIndex()" x-init="init()" x-cloak><div class="mb-7 flex items-end justify-between"><div><p class="text-sm text-slate-600">Kelola akses Admin dan Operator</p><h2 class="mt-1 text-2xl font-semibold text-navy-900">Pengguna internal</h2></div><a href="{{ route('users.create') }}" class="action-button-primary">+ Tambah pengguna</a></div><div x-show="notice" class="mb-4 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800" x-text="notice"></div><div x-show="error" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" x-text="error"></div><section class="overflow-hidden rounded-2xl border border-border bg-white shadow-sm"><div class="border-b border-border px-5 py-4"><h3 class="font-semibold text-navy-900">Daftar pengguna</h3><p class="mt-1 text-xs text-slate-500" x-text="`${users.length} pengguna`"></p></div><div class="overflow-x-auto"><table class="w-full min-w-[700px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500"><tr><th class="px-5 py-3">Nama</th><th class="px-5 py-3">Email</th><th class="px-5 py-3">Role</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead><tbody class="divide-y divide-border"><template x-for="user in users" :key="user.id"><tr><td class="px-5 py-4 font-semibold text-navy-900" x-text="user.name"></td><td class="px-5 py-4 text-slate-600" x-text="user.email"></td><td class="px-5 py-4"><span class="rounded-full bg-teal-100 px-2.5 py-1 text-xs font-medium uppercase text-teal-800" x-text="user.role"></span></td><td class="px-5 py-4 text-right"><button type="button" @click="openReset(user)" class="action-link">Reset sandi</button> <button type="button" @click="remove(user)" class="action-link text-red-600">Hapus</button></td></tr></template></tbody></table></div><div x-show="!loading&&!users.length" class="px-5 py-16 text-center text-sm text-slate-500">Belum ada pengguna.</div></section>
<div x-show="resetTarget" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-navy-950/60 p-4" @keydown.escape.window="closeReset()">
    <form @submit.prevent="submitReset()" @click.outside="closeReset()" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl" role="dialog" aria-modal="true" aria-labelledby="reset-sandi-judul" novalidate>
        <h3 id="reset-sandi-judul" class="text-lg font-semibold text-navy-900">Reset kata sandi</h3>
        <p class="mt-1 text-sm text-slate-600">Atur kata sandi baru untuk <strong x-text="resetTarget?.name"></strong>. Semua sesi login pengguna ini akan diakhiri.</p>
        <div x-show="resetError" class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" x-text="resetError"></div>
        <div class="mt-5 grid gap-4">
            <div>
                <label for="reset-password" class="field-label">Kata sandi baru</label>
                <input id="reset-password" x-ref="resetPassword" :type="showResetPassword ? 'text' : 'password'" x-model="resetForm.password" autocomplete="new-password" minlength="8" required class="field-input">
                <p class="mt-1 text-xs text-slate-500">Minimal 8 karakter.</p>
                <p x-show="resetErrors.password" class="field-error" x-text="resetErrors.password"></p>
            </div>
            <div>
                <label for="reset-password-confirmation" class="field-label">Ulangi kata sandi baru</label>
                <input id="reset-password-confirmation" :type="showResetPassword ? 'text' : 'password'" x-model="resetForm.password_confirmation" autocomplete="new-password" required class="field-input">
            </div>
            <label class="inline-flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" x-model="showResetPassword" class="h-4 w-4 rounded border-border">Tampilkan kata sandi</label>
        </div>
        <div class="mt-6 flex justify-end gap-2">
            <button type="button" @click="closeReset()" class="inline-flex min-h-10 items-center rounded-lg px-4 text-sm font-semibold text-slate-700 hover:bg-slate-100">Batal</button>
            <button type="submit" :disabled="resetSaving" class="action-button-primary disabled:opacity-60" x-text="resetSaving ? 'Menyimpan...' : 'Simpan kata sandi'"></button>
        </div>
    </form>
</div>
</div><script>function usersIndex(){return{users:[],loading:true,error:'',notice:new URLSearchParams(location.search).get('success')?'Pengguna berhasil dibuat.':'',async init(){try{this.users=(await window.axios.get('/api/admin/users')).data||[]}catch(e){this.error=e.response?.data?.message||'Gagal memuat pengguna.'}finally{this.loading=false}},resetTarget:null,resetForm:{password:'',password_confirmation:''},resetErrors:{},resetError:'',resetSaving:false,showResetPassword:false,
openReset(u){this.resetTarget=u;this.resetForm={password:'',password_confirmation:''};this.resetErrors={};this.resetError='';this.showResetPassword=false;this.$nextTick(()=>this.$refs.resetPassword.focus())},
closeReset(){if(!this.resetSaving)this.resetTarget=null},
async submitReset(){this.resetSaving=true;this.resetErrors={};this.resetError='';try{await window.axios.put(`/api/admin/users/${this.resetTarget.id}`,this.resetForm);this.notice=`Kata sandi ${this.resetTarget.name} berhasil direset.`;this.resetSaving=false;this.closeReset()}catch(e){const errors=e.response?.data?.errors||{};this.resetErrors=Object.fromEntries(Object.entries(errors).map(([k,v])=>[k,v[0]]));this.resetError=Object.keys(errors).length?'':(e.response?.data?.message||'Gagal mereset kata sandi.')}finally{this.resetSaving=false}},
async remove(u){if(!confirm(`Hapus pengguna ${u.name}?`))return;try{await window.axios.delete(`/api/admin/users/${u.id}`);this.notice='Pengguna berhasil dihapus.';await this.init()}catch(e){this.error=e.response?.data?.message||'Gagal menghapus pengguna.'}}}}</script>@endsection
