<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'LPJU Rambu'))</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preload" as="image" href="{{ asset('images/login-tugu-lawet.jpg') }}" media="(min-width: 1024px)">
    @if (config('services.recaptcha.site_key'))
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endif
</head>
<body class="login-page">
    <main class="login-shell">
        {{-- Sisi foto (layar lebar): Tugu Lawet di malam hari dengan lampu jalan menyala. --}}
        <section class="login-photo" aria-label="Sistem Pendataan LPJU dan Rambu Kabupaten Kebumen">
            <img src="{{ asset('images/login-tugu-lawet.jpg') }}" alt="Bundaran Tugu Lawet Kebumen di malam hari dengan lampu jalan menyala" class="login-photo__image" width="1080" height="1080">
            <div class="login-photo__caption">
                <p class="login-photo__title">Sistem Pendataan LPJU dan Rambu Lalu Lintas</p>
                <p class="login-photo__subtitle">Dinas Perhubungan Kabupaten Kebumen</p>
            </div>
            {{-- Atribusi wajib lisensi CC BY-SA 4.0 dari Wikimedia Commons. --}}
            <p class="login-photo__credit">
                Foto: <a href="https://commons.wikimedia.org/wiki/File:Tugu_lawet_kebumen_dari_atas.jpg" target="_blank" rel="noreferrer">Tugu Lawet, SBudiMasdar</a>,
                <a href="https://creativecommons.org/licenses/by-sa/4.0/" target="_blank" rel="noreferrer">CC BY-SA 4.0</a>
            </p>
        </section>

        <section class="login-panel">
            <div class="login-panel__inner">
                <a href="{{ route('home') }}" class="auth-brand" aria-label="Beranda LPJU dan Rambu Kabupaten Kebumen">
                    <span class="auth-brand__logos">
                        <span class="auth-brand__mark"><img src="{{ asset('images/logo-kabupaten-kebumen.png') }}" alt="Logo Kabupaten Kebumen" onerror="this.remove(); this.parentElement.textContent='KB';"></span>
                        <span class="auth-brand__mark"><img src="{{ asset('images/logo-dishub.png') }}" alt="Logo Dinas Perhubungan" onerror="this.parentElement.remove();"></span>
                    </span>
                    <span><small>Pemerintah Kabupaten Kebumen</small><strong>Dinas Perhubungan</strong></span>
                </a>

                <div class="login-form" aria-labelledby="login-title">
                    @yield('content')
                </div>

                <p class="login-copyright">&copy; {{ now()->year }} Dinas Perhubungan Kabupaten Kebumen</p>
            </div>
        </section>
    </main>
    @stack('scripts')
</body>
</html>
