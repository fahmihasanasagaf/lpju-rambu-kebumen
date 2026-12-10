{{-- Halaman error mandiri: gaya ditulis langsung (tanpa Vite) agar tetap tampil saat aset build bermasalah. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('code') @yield('title') - {{ config('app.name') }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { display: flex; min-width: 320px; min-height: 100dvh; margin: 0; flex-direction: column; background: #f8fafc; color: #0f172a; font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif; line-height: 1.5; }
        header { border-bottom: 1px solid #e2e8f0; background: #fff; }
        .bar { display: flex; align-items: center; gap: 0.75rem; width: min(100% - 2rem, 48rem); min-height: 4.5rem; margin-inline: auto; color: inherit; text-decoration: none; }
        .bar img { width: auto; height: 2.5rem; }
        .bar small { display: block; color: #475569; font-size: 0.75rem; }
        .bar strong { display: block; font-size: 1rem; }
        main { display: grid; flex: 1; align-content: center; width: min(100% - 2rem, 48rem); margin-inline: auto; padding: 3rem 0; }
        .code { color: #0f766e; font-size: 0.875rem; font-weight: 700; letter-spacing: 0.08em; }
        h1 { margin: 0.5rem 0 0; font-size: clamp(1.75rem, 1.3rem + 1.5vw, 2.4rem); line-height: 1.15; letter-spacing: -0.02em; }
        p.lead { max-width: 46ch; margin: 0.75rem 0 0; color: #475569; font-size: 1rem; }
        .actions { display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 2rem; }
        .button { display: inline-flex; align-items: center; min-height: 2.75rem; padding: 0 1.25rem; border: 1px solid #0f172a; border-radius: 0.5rem; background: #0f172a; color: #fff; font: inherit; font-size: 0.9rem; font-weight: 600; text-decoration: none; cursor: pointer; }
        .button:hover { background: #1e293b; }
        .button--ghost { border-color: #cbd5e1; background: #fff; color: #0f172a; }
        .button--ghost:hover { background: #f1f5f9; }
        .button:focus-visible { outline: 3px solid rgb(20 184 166 / 0.5); outline-offset: 2px; }
        footer { border-top: 1px solid #e2e8f0; background: #fff; color: #64748b; font-size: 0.8rem; text-align: center; padding: 1.25rem 1rem; }
    </style>
</head>
<body>
    <header>
        <a href="{{ url('/') }}" class="bar">
            <img src="{{ asset('images/logo-kabupaten-kebumen-sm.png') }}" alt="Logo Kabupaten Kebumen">
            <img src="{{ asset('images/logo-dishub-sm.png') }}" alt="Logo Disperkimhub Kebumen">
            <span><small>Pemerintah Kabupaten Kebumen</small><strong>Disperkimhub</strong></span>
        </a>
    </header>
    <main>
        <p class="code">Kode @yield('code')</p>
        <h1>@yield('title')</h1>
        <p class="lead">@yield('message')</p>
        <div class="actions">
            @section('actions')
                <a href="{{ url('/') }}" class="button">Kembali ke beranda</a>
                <button type="button" class="button button--ghost" onclick="history.back()">Halaman sebelumnya</button>
            @show
        </div>
    </main>
    <footer>&copy; {{ now()->year }} Dinas Perumahan, Kawasan Permukiman dan Perhubungan Kabupaten Kebumen</footer>
</body>
</html>
