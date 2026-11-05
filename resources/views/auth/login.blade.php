@extends('layouts.auth')

@section('title', 'Masuk - '.config('app.name', 'LPJU Rambu'))

@section('content')
<div x-data="loginForm()">
    <h1 id="login-title" class="login-form__title login-reveal">Masuk ke panel kerja</h1>
    <p class="login-form__lead login-reveal" style="--d: 1">Untuk admin dan operator pengelola LPJU dan rambu lalu lintas.</p>

    <div x-cloak x-show="error" role="alert" class="login-alert mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm leading-6 text-red-700" x-text="error"></div>
    <form @submit.prevent="submit" class="login-reveal" style="--d: 2" novalidate>
        <div class="grid gap-4">
            <div>
                <label for="email" class="field-label">Email kerja</label>
                <input id="email" name="email" type="email" x-model="email" @input="delete fieldErrors.email" autocomplete="email" required class="field-input" :class="fieldErrors.email && 'auth-input--invalid'" :aria-invalid="Boolean(fieldErrors.email)" aria-describedby="email-error" placeholder="nama@instansi.go.id">
                <p id="email-error" x-cloak x-show="fieldErrors.email" class="field-error" x-text="fieldErrors.email"></p>
            </div>
            <div>
                <x-password-input id="password" label="Kata sandi" model="password" autocomplete="current-password" error="fieldErrors.password" x-on:input="delete fieldErrors.password" x-on:keydown="detectCapsLock($event)" x-on:keyup="detectCapsLock($event)" x-on:blur="capsLock = false" />
                <p x-cloak x-show="capsLock" class="auth-capslock" aria-live="polite">Caps Lock sedang aktif.</p>
            </div>
        </div>
        <input type="hidden" name="captcha_token" x-model="captchaToken">
        @if (config('services.recaptcha.site_key'))
            <div class="login-captcha"><div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key') }}" data-callback="onRecaptchaVerified" data-expired-callback="onRecaptchaExpired" data-error-callback="onRecaptchaError"></div></div>
        @else
            <p class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">reCAPTCHA belum dikonfigurasi.</p>
        @endif
        <p x-cloak x-show="fieldErrors.captcha_token" class="field-error" x-text="fieldErrors.captcha_token"></p>
        <button type="submit" :disabled="loading" :aria-busy="loading" class="login-submit"><span x-cloak x-show="loading" class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white" aria-hidden="true"></span><span x-text="loading ? 'Memverifikasi akses...' : 'Masuk ke dashboard'">Masuk ke dashboard</span></button>
    </form>
    <p class="auth-forgot login-reveal" style="--d: 3">Lupa kata sandi? Hubungi admin Dinas Perhubungan untuk meresetnya.</p>
    <p class="login-legal login-reveal" style="--d: 3">Dilindungi reCAPTCHA. Google <a class="underline" href="https://policies.google.com/privacy" target="_blank" rel="noreferrer">Privacy Policy</a> dan <a class="underline" href="https://policies.google.com/terms" target="_blank" rel="noreferrer">Terms</a> berlaku.</p>
</div>
@endsection

@push('scripts')
<script>
    window.onRecaptchaVerified = (token) => window.dispatchEvent(new CustomEvent('auth-captcha', { detail: String(token) }));
    window.onRecaptchaExpired = () => window.dispatchEvent(new CustomEvent('auth-captcha', { detail: '' }));
    window.onRecaptchaError = () => window.dispatchEvent(new CustomEvent('auth-captcha', { detail: '' }));

    function loginForm() {
        return {
            email: '',
            password: '',
            captchaToken: '',
            loading: false,
            error: '',
            fieldErrors: {},
            capsLock: false,
            init() {
                // Token reCAPTCHA dikirim lewat event karena callback Google berada di luar komponen Alpine.
                window.addEventListener('auth-captcha', (event) => {
                    this.captchaToken = event.detail;
                    if (event.detail) delete this.fieldErrors.captcha_token;
                });
            },
            detectCapsLock(event) {
                if (typeof event.getModifierState === 'function') this.capsLock = event.getModifierState('CapsLock');
            },
            async submit() {
                this.loading = true;
                this.error = '';
                this.fieldErrors = {};
                try {
                    const siteKey = @js(config('services.recaptcha.site_key'));
                    if (!siteKey) throw new Error('reCAPTCHA belum dikonfigurasi. Isi RECAPTCHA_SITE_KEY terlebih dahulu.');
                    if (!window.grecaptcha) throw new Error('Layanan reCAPTCHA belum siap. Silakan coba lagi.');
                    this.captchaToken = String(window.grecaptcha.getResponse());
                    if (!this.captchaToken) {
                        this.fieldErrors = { captcha_token: 'Centang verifikasi reCAPTCHA terlebih dahulu.' };
                        return;
                    }
                    const response = await window.axios.post('/api/login', {
                        email: String(this.email),
                        password: String(this.password),
                        captcha_token: this.captchaToken,
                    });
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
                } finally {
                    this.loading = false;
                }
            },
        };
    }
</script>
@endpush
