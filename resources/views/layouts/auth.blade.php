<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'LPJU Rambu'))</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if (config('services.recaptcha.site_key'))
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endif
</head>
<body class="login-page">
    <main class="login-shell">
        <x-login-scene />

        <div class="login-shell__inner">
            <a href="{{ route('home') }}" class="auth-brand" aria-label="Beranda LPJU dan Rambu Kabupaten Kebumen">
                <x-brand-logos />
                <span><small>Pemerintah Kabupaten Kebumen</small><strong>Disperkimhub</strong></span>
            </a>

            <section class="login-intro" aria-labelledby="login-intro-title">
                <p class="login-intro__eyebrow login-reveal">Sistem Pendataan LPJU dan Rambu</p>
                <h2 id="login-intro-title" class="login-intro__title login-reveal" style="--d: 1">Setiap lampu jalan, rambu, dan APIL, tercatat dalam satu sistem.</h2>
                <ul class="login-intro__list login-reveal" style="--d: 2">
                    <li>Peta aset LPJU, rambu, dan APIL</li>
                    <li>Aduan warga lewat stiker QR di tiap aset</li>
                    <li>Laporan pemeliharaan per kecamatan dan desa</li>
                </ul>
            </section>

            <section class="login-card login-reveal" style="--d: 1">
                <div class="login-form" aria-labelledby="login-title">
                    @yield('content')
                </div>
                <a href="{{ route('home') }}" class="mt-4 block text-center text-sm font-semibold text-teal-700 hover:underline">&larr; Kembali ke beranda</a>
            </section>

            <p class="login-copyright">&copy; {{ now()->year }} Dinas Perumahan, Kawasan Permukiman dan Perhubungan Kabupaten Kebumen</p>
        </div>
    </main>
    @stack('scripts')
</body>
</html>
