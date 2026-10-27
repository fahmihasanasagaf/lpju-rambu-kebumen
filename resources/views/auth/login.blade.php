@extends('layouts.auth')

@section('title', 'Masuk - '.config('app.name', 'LPJU Rambu'))

@section('aside')
<aside class="auth-welcome" x-data="authWelcome()" x-init="init()" aria-labelledby="auth-welcome-title">
    <h2 id="auth-welcome-title" class="auth-welcome__title">Panel kerja Dinas Perhubungan</h2>
    <p class="auth-welcome__lead">Pantau kondisi LPJU dan rambu, lalu tindak lanjuti aduan warga dari satu tempat.</p>

    <dl class="auth-welcome__stats" aria-live="polite">
        <div class="auth-welcome__stat">
            <dt>LPJU</dt>
            <dd x-text="loaded ? counts.lpju : '-'">-</dd>
        </div>
        <div class="auth-welcome__stat">
            <dt>Rambu</dt>
            <dd x-text="loaded ? counts.rambu : '-'">-</dd>
        </div>
        <div class="auth-welcome__stat auth-welcome__stat--rusak">
            <dt>Rusak</dt>
            <dd x-text="loaded ? counts.rusak : '-'">-</dd>
        </div>
    </dl>

    <ul class="auth-welcome__list">
        <li><strong>Kelola aset</strong><span>Tambah dan perbarui data, foto, serta status LPJU dan rambu.</span></li>
        <li><strong>Tindak lanjuti aduan</strong><span>Konfirmasi, perbaiki, atau tolak aduan warga. Status aset di peta ikut berubah.</span></li>
        <li><strong>Unduh laporan</strong><span>Rekap pemasangan dan perbaikan aset per periode.</span></li>
    </ul>
</aside>
@endsection

@section('content')
<div x-data="loginForm()">
    <div class="auth-form-header">
        <span class="auth-form-mark"><img src="{{ asset('images/logo-dishub.png') }}" alt="Logo Dinas Perhubungan" onerror="this.remove(); this.parentElement.textContent='Dishub';"></span>
        <div>
            <h1 class="auth-form-title">Masuk ke panel kerja</h1>
            <p class="auth-form-description">Kelola aset penerangan dan rambu Kabupaten Kebumen.</p>
        </div>
    </div>

    <div x-cloak x-show="error" role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm leading-6 text-red-700" x-text="error"></div>
    <form @submit.prevent="submit" novalidate>
        <div class="grid gap-4">
            <div>
                <label for="email" class="field-label">Email kerja</label>
                <input id="email" name="email" type="email" x-model="email" @input="delete fieldErrors.email" autocomplete="email" required class="field-input" :class="fieldErrors.email && 'auth-input--invalid'" :aria-invalid="Boolean(fieldErrors.email)" aria-describedby="email-error" placeholder="nama@instansi.go.id">
                <p id="email-error" x-cloak x-show="fieldErrors.email" class="field-error" x-text="fieldErrors.email"></p>
            </div>
            <div>
                <label for="password" class="field-label">Kata sandi</label>
                <div class="auth-password">
                    <input id="password" name="password" :type="showPassword ? 'text' : 'password'" x-model="password" @input="delete fieldErrors.password" @keydown="detectCapsLock($event)" @keyup="detectCapsLock($event)" @blur="capsLock = false" autocomplete="current-password" required class="field-input" :class="fieldErrors.password && 'auth-input--invalid'" :aria-invalid="Boolean(fieldErrors.password)" aria-describedby="password-hint password-error" placeholder="Masukkan kata sandi">
                    <button type="button" class="auth-password__toggle" @click="showPassword = !showPassword" :aria-pressed="showPassword" :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" x-text="showPassword ? 'Sembunyikan' : 'Tampilkan'">Tampilkan</button>
                </div>
                <p id="password-hint" x-cloak x-show="capsLock" class="auth-capslock" role="status">Caps Lock sedang aktif.</p>
                <p id="password-error" x-cloak x-show="fieldErrors.password" class="field-error" x-text="fieldErrors.password"></p>
            </div>
        </div>
        <input type="hidden" name="captcha_token" x-model="captchaToken">
        @if (config('services.recaptcha.site_key'))
            <div class="mt-4 flex justify-center"><div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key') }}" data-callback="onRecaptchaVerified" data-expired-callback="onRecaptchaExpired" data-error-callback="onRecaptchaError"></div></div>
        @else
            <p class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">reCAPTCHA belum dikonfigurasi.</p>
        @endif
        <p x-cloak x-show="fieldErrors.captcha_token" class="field-error text-center" x-text="fieldErrors.captcha_token"></p>
        <button type="submit" :disabled="loading" :aria-busy="loading" class="mt-5 flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-navy-900 px-5 text-sm font-semibold text-white transition-colors hover:bg-navy-800 disabled:cursor-not-allowed disabled:opacity-60"><span x-cloak x-show="loading" class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white" aria-hidden="true"></span><span x-text="loading ? 'Memverifikasi akses...' : 'Masuk ke dashboard'">Masuk ke dashboard</span></button>
    </form>
    <p class="auth-forgot">Lupa kata sandi? Hubungi admin Dinas Perhubungan untuk meresetnya.</p>
    <p class="mt-3 text-center text-[11px] leading-5 text-slate-500">Dilindungi reCAPTCHA. Google <a class="underline" href="https://policies.google.com/privacy" target="_blank" rel="noreferrer">Privacy Policy</a> dan <a class="underline" href="https://policies.google.com/terms" target="_blank" rel="noreferrer">Terms</a> berlaku.</p>
</div>
@endsection

@push('scripts')
<script>
    window.onRecaptchaVerified = (token) => window.dispatchEvent(new CustomEvent('auth-captcha', { detail: String(token) }));
    window.onRecaptchaExpired = () => window.dispatchEvent(new CustomEvent('auth-captcha', { detail: '' }));
    window.onRecaptchaError = () => window.dispatchEvent(new CustomEvent('auth-captcha', { detail: '' }));

    function authWelcome() {
        return {
            loaded: false,
            counts: { lpju: 0, rambu: 0, rusak: 0 },
            init() {
                if (Array.isArray(window.authAssets)) this.count(window.authAssets);
                window.addEventListener('auth-assets-loaded', (event) => this.count(event.detail));
            },
            count(assets) {
                this.counts = {
                    lpju: assets.filter((asset) => asset.jenis === 'lpju').length,
                    rambu: assets.filter((asset) => asset.jenis === 'rambu').length,
                    rusak: assets.filter((asset) => asset.status === 'rusak').length,
                };
                this.loaded = true;
            },
        };
    }

    function loginForm() {
        return {
            email: '', password: '', captchaToken: '', loading: false, error: '', fieldErrors: {}, showPassword: false, capsLock: false,
            init() { window.addEventListener('auth-captcha', (event) => { this.captchaToken = event.detail; if (event.detail) delete this.fieldErrors.captcha_token; }); },
            detectCapsLock(event) { if (typeof event.getModifierState === 'function') this.capsLock = event.getModifierState('CapsLock'); },
            async submit() {
                this.loading = true; this.error = ''; this.fieldErrors = {};
                try {
                    const siteKey = @js(config('services.recaptcha.site_key'));
                    if (!siteKey) throw new Error('reCAPTCHA belum dikonfigurasi. Isi RECAPTCHA_SITE_KEY terlebih dahulu.');
                    if (!window.grecaptcha) throw new Error('Layanan reCAPTCHA belum siap. Silakan coba lagi.');
                    this.captchaToken = String(window.grecaptcha.getResponse());
                    if (!this.captchaToken) {
                        this.fieldErrors = { captcha_token: 'Centang verifikasi reCAPTCHA terlebih dahulu.' };
                        return;
                    }
                    const response = await window.axios.post('/api/login', { email: String(this.email), password: String(this.password), captcha_token: this.captchaToken });
                    Alpine.store('auth').setSession(response.data.user, response.data.token);
                    window.location.href = '{{ route('dashboard') }}';
                } catch (error) {
                    const data = error.response?.data;
                    if (data?.errors) {
                        this.fieldErrors = Object.fromEntries(Object.entries(data.errors).map(([field, messages]) => [field, [].concat(messages)[0]]));
                    } else if (error.response?.status === 429) {
                        this.error = 'Terlalu banyak percobaan masuk. Tunggu satu menit lalu coba lagi.';
                    } else {
                        this.error = data?.message || error.message || 'Login gagal. Silakan coba lagi.';
                    }
                    if (window.grecaptcha) window.grecaptcha.reset();
                    this.captchaToken = '';
                } finally { this.loading = false; }
            },
        };
    }
</script>
@endpush
