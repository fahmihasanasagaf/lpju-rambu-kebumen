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
<body class="auth-page">
    @include('components.asset-marker')
    <main class="auth-shell">
        @include('auth.partials.asset-map')
        <div class="auth-shell__veil" aria-hidden="true"></div>
        <div class="auth-shell__topbar">
            <a href="{{ route('home') }}" class="auth-brand" aria-label="Beranda LPJU dan Rambu Kabupaten Kebumen">
                <span class="auth-brand__logos">
                    <span class="auth-brand__mark"><img src="{{ asset('images/logo-kabupaten-kebumen.png') }}" alt="Logo Kabupaten Kebumen" onerror="this.remove(); this.parentElement.textContent='KB';"></span>
                    <span class="auth-brand__mark"><img src="{{ asset('images/logo-dishub.png') }}" alt="Logo Dinas Perhubungan" onerror="this.parentElement.remove();"></span>
                </span>
                <span><strong>LPJU &amp; Rambu</strong><small>Kabupaten Kebumen</small></span>
            </a>
        </div>
        <div class="auth-shell__legend" aria-hidden="true">
            <span><i class="auth-legend-dot auth-legend-dot--baik"></i>Baik</span>
            <span><i class="auth-legend-dot auth-legend-dot--perbaikan"></i>Perbaikan</span>
            <span><i class="auth-legend-dot auth-legend-dot--rusak"></i>Rusak</span>
            <span><i class="legend-complaint-badge" aria-hidden="true"></i>Aduan baru</span>
        </div>
        <section class="auth-card-wrap">
            @yield('aside')
            <div class="auth-card-column">
                <div class="auth-card">
                    @yield('content')
                </div>
                <p class="auth-footnote">&copy; {{ now()->year }} Dinas Perhubungan Kabupaten Kebumen</p>
            </div>
        </section>
    </main>
    @stack('scripts')
</body>
</html>
