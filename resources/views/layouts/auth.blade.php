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
        {{-- Latar satu kanvas: jalan malam, lampu menyala bergantian (satu berkelip, satu rusak), rambu ikut tersorot,
             dan petugas Dishub berjalan memeriksa lampu dengan senter. --}}
        <svg class="login-scene" viewBox="0 0 1600 400" preserveAspectRatio="xMidYMax slice" aria-hidden="true" focusable="false">
            <defs>
                <linearGradient id="scene-cone" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#fde68a" stop-opacity="0.42" />
                    <stop offset="1" stop-color="#fde68a" stop-opacity="0" />
                </linearGradient>
                <radialGradient id="scene-glow">
                    <stop offset="0" stop-color="#fef3c7" stop-opacity="0.95" />
                    <stop offset="0.35" stop-color="#fcd34d" stop-opacity="0.35" />
                    <stop offset="1" stop-color="#fcd34d" stop-opacity="0" />
                </radialGradient>
                <radialGradient id="scene-pool">
                    <stop offset="0" stop-color="#fde68a" stop-opacity="0.35" />
                    <stop offset="1" stop-color="#fde68a" stop-opacity="0" />
                </radialGradient>
                <linearGradient id="scene-torch" x1="0" y1="1" x2="1" y2="0">
                    <stop offset="0" stop-color="#f8fafc" stop-opacity="0.55" />
                    <stop offset="1" stop-color="#f8fafc" stop-opacity="0" />
                </linearGradient>
            </defs>
            <path d="M0 268C180 226 340 238 500 256S840 214 1040 236 1380 262 1600 222V322H0Z" class="scene-hill scene-hill--far" />
            <path d="M0 296C240 270 460 288 660 300S1120 274 1320 290 1520 300 1600 292V322H0Z" class="scene-hill" />
            <rect x="0" y="322" width="1600" height="78" class="scene-road" />
            <line x1="0" y1="322.5" x2="1600" y2="322.5" class="scene-curb" />
            <line x1="0" y1="345" x2="1600" y2="345" class="scene-lane" />
                <g class="scene-lamp" style="--i: 0">
                    <g class="scene-lamp__light">
                        <polygon points="93,160 107,160 178,322 22,322" fill="url(#scene-cone)" />
                        <ellipse cx="100" cy="323" rx="88" ry="9" fill="url(#scene-pool)" />
                        <circle cx="100" cy="158" r="30" fill="url(#scene-glow)" />
                    </g>
                    <path d="M70 322V150q0-6 6-6h24" class="scene-pole" />
                    <rect x="89" y="150" width="22" height="7" rx="3.5" class="scene-head" />
                    <ellipse cx="100" cy="158" rx="8" ry="2.5" class="scene-bulb" />
                </g>
                <g class="scene-lamp" style="--i: 1">
                    <g class="scene-lamp__light">
                        <polygon points="253,160 267,160 338,322 182,322" fill="url(#scene-cone)" />
                        <ellipse cx="260" cy="323" rx="88" ry="9" fill="url(#scene-pool)" />
                        <circle cx="260" cy="158" r="30" fill="url(#scene-glow)" />
                    </g>
                    <path d="M230 322V150q0-6 6-6h24" class="scene-pole" />
                    <rect x="249" y="150" width="22" height="7" rx="3.5" class="scene-head" />
                    <ellipse cx="260" cy="158" rx="8" ry="2.5" class="scene-bulb" />
                </g>
                <g class="scene-lamp scene-lamp--kedip" style="--i: 2">
                    <g class="scene-lamp__light">
                        <polygon points="413,160 427,160 498,322 342,322" fill="url(#scene-cone)" />
                        <ellipse cx="420" cy="323" rx="88" ry="9" fill="url(#scene-pool)" />
                        <circle cx="420" cy="158" r="30" fill="url(#scene-glow)" />
                    </g>
                    <path d="M390 322V150q0-6 6-6h24" class="scene-pole" />
                    <rect x="409" y="150" width="22" height="7" rx="3.5" class="scene-head" />
                    <ellipse cx="420" cy="158" rx="8" ry="2.5" class="scene-bulb" />
                    <g class="scene-status scene-status--perbaikan">
                        <circle cx="420" cy="126" r="5" class="scene-status__ring" />
                        <circle cx="420" cy="126" r="4" class="scene-status__dot" />
                    </g>
                </g>
                <g class="scene-lamp" style="--i: 3">
                    <g class="scene-lamp__light">
                        <polygon points="573,160 587,160 658,322 502,322" fill="url(#scene-cone)" />
                        <ellipse cx="580" cy="323" rx="88" ry="9" fill="url(#scene-pool)" />
                        <circle cx="580" cy="158" r="30" fill="url(#scene-glow)" />
                    </g>
                    <path d="M550 322V150q0-6 6-6h24" class="scene-pole" />
                    <rect x="569" y="150" width="22" height="7" rx="3.5" class="scene-head" />
                    <ellipse cx="580" cy="158" rx="8" ry="2.5" class="scene-bulb" />
                </g>
                <g class="scene-lamp scene-lamp--rusak" style="--i: 4">
                    <g class="scene-lamp__light">
                        <polygon points="733,160 747,160 818,322 662,322" fill="url(#scene-cone)" />
                        <ellipse cx="740" cy="323" rx="88" ry="9" fill="url(#scene-pool)" />
                        <circle cx="740" cy="158" r="30" fill="url(#scene-glow)" />
                    </g>
                    <path d="M710 322V150q0-6 6-6h24" class="scene-pole" />
                    <rect x="729" y="150" width="22" height="7" rx="3.5" class="scene-head" />
                    <ellipse cx="740" cy="158" rx="8" ry="2.5" class="scene-bulb" />
                    <g class="scene-status scene-status--rusak">
                        <circle cx="740" cy="126" r="5" class="scene-status__ring" />
                        <circle cx="740" cy="126" r="4" class="scene-status__dot" />
                    </g>
                </g>
                <g class="scene-lamp" style="--i: 5">
                    <g class="scene-lamp__light">
                        <polygon points="893,160 907,160 978,322 822,322" fill="url(#scene-cone)" />
                        <ellipse cx="900" cy="323" rx="88" ry="9" fill="url(#scene-pool)" />
                        <circle cx="900" cy="158" r="30" fill="url(#scene-glow)" />
                    </g>
                    <path d="M870 322V150q0-6 6-6h24" class="scene-pole" />
                    <rect x="889" y="150" width="22" height="7" rx="3.5" class="scene-head" />
                    <ellipse cx="900" cy="158" rx="8" ry="2.5" class="scene-bulb" />
                </g>
                <g class="scene-lamp" style="--i: 6">
                    <g class="scene-lamp__light">
                        <polygon points="1053,160 1067,160 1138,322 982,322" fill="url(#scene-cone)" />
                        <ellipse cx="1060" cy="323" rx="88" ry="9" fill="url(#scene-pool)" />
                        <circle cx="1060" cy="158" r="30" fill="url(#scene-glow)" />
                    </g>
                    <path d="M1030 322V150q0-6 6-6h24" class="scene-pole" />
                    <rect x="1049" y="150" width="22" height="7" rx="3.5" class="scene-head" />
                    <ellipse cx="1060" cy="158" rx="8" ry="2.5" class="scene-bulb" />
                </g>
                <g class="scene-lamp" style="--i: 7">
                    <g class="scene-lamp__light">
                        <polygon points="1213,160 1227,160 1298,322 1142,322" fill="url(#scene-cone)" />
                        <ellipse cx="1220" cy="323" rx="88" ry="9" fill="url(#scene-pool)" />
                        <circle cx="1220" cy="158" r="30" fill="url(#scene-glow)" />
                    </g>
                    <path d="M1190 322V150q0-6 6-6h24" class="scene-pole" />
                    <rect x="1209" y="150" width="22" height="7" rx="3.5" class="scene-head" />
                    <ellipse cx="1220" cy="158" rx="8" ry="2.5" class="scene-bulb" />
                </g>
                <g class="scene-lamp" style="--i: 8">
                    <g class="scene-lamp__light">
                        <polygon points="1373,160 1387,160 1458,322 1302,322" fill="url(#scene-cone)" />
                        <ellipse cx="1380" cy="323" rx="88" ry="9" fill="url(#scene-pool)" />
                        <circle cx="1380" cy="158" r="30" fill="url(#scene-glow)" />
                    </g>
                    <path d="M1350 322V150q0-6 6-6h24" class="scene-pole" />
                    <rect x="1369" y="150" width="22" height="7" rx="3.5" class="scene-head" />
                    <ellipse cx="1380" cy="158" rx="8" ry="2.5" class="scene-bulb" />
                </g>
                <g class="scene-lamp" style="--i: 9">
                    <g class="scene-lamp__light">
                        <polygon points="1533,160 1547,160 1618,322 1462,322" fill="url(#scene-cone)" />
                        <ellipse cx="1540" cy="323" rx="88" ry="9" fill="url(#scene-pool)" />
                        <circle cx="1540" cy="158" r="30" fill="url(#scene-glow)" />
                    </g>
                    <path d="M1510 322V150q0-6 6-6h24" class="scene-pole" />
                    <rect x="1529" y="150" width="22" height="7" rx="3.5" class="scene-head" />
                    <ellipse cx="1540" cy="158" rx="8" ry="2.5" class="scene-bulb" />
                </g>
            <g class="scene-sign">
                <line x1="640" y1="322" x2="640" y2="262" class="scene-pole" />
                <polygon points="640,222 664,262 616,262" class="scene-sign__plate" />
                <polygon points="640,231 656,257 624,257" class="scene-sign__inner" />
                <rect x="638.5" y="238" width="3" height="11" rx="1.5" class="scene-sign__mark" />
                <circle cx="640" cy="253" r="1.7" class="scene-sign__mark" />
            </g>
            <g class="scene-officer">
                <g transform="translate(0 322) scale(1.25)">
                    <g class="scene-officer__body">
                        <polygon points="12,-40 74,-118 98,-94" fill="url(#scene-torch)" class="scene-officer__beam" />
                        <rect x="-3" y="-21" width="5" height="21" rx="2.5" class="scene-officer__leg scene-officer__leg--back" />
                        <rect x="-3" y="-21" width="5" height="21" rx="2.5" class="scene-officer__leg scene-officer__leg--front" />
                        <rect x="-6.5" y="-38" width="13" height="19" rx="4" class="scene-officer__vest" />
                        <line x1="-6" y1="-27" x2="6" y2="-27" class="scene-officer__stripe" />
                        <line x1="2" y1="-33" x2="11" y2="-39" class="scene-officer__arm" />
                        <rect x="9" y="-42" width="6" height="3.5" rx="1" transform="rotate(-35 12 -40)" class="scene-officer__torch" />
                        <circle cx="0" cy="-43.5" r="5" class="scene-officer__head" />
                        <path d="M-5.5 -44.5a5.5 5.5 0 0 1 11 0h3.5v2.2h-14.5z" class="scene-officer__cap" />
                    </g>
                </g>
            </g>
        </svg>

        <div class="login-shell__inner">
            <a href="{{ route('home') }}" class="auth-brand" aria-label="Beranda LPJU dan Rambu Kabupaten Kebumen">
                <span class="auth-brand__logos">
                    <span class="auth-brand__mark"><img src="{{ asset('images/logo-kabupaten-kebumen.png') }}" alt="Logo Kabupaten Kebumen"></span>
                    <span class="auth-brand__mark"><img src="{{ asset('images/logo-dishub.png') }}" alt="Logo Dinas Perhubungan"></span>
                </span>
                <span><small>Pemerintah Kabupaten Kebumen</small><strong>Dinas Perhubungan</strong></span>
            </a>

            <section class="login-intro" aria-labelledby="login-intro-title">
                <p class="login-intro__eyebrow login-reveal">Sistem Pendataan LPJU dan Rambu</p>
                <h2 id="login-intro-title" class="login-intro__title login-reveal" style="--d: 1">Setiap lampu jalan dan rambu, tercatat dalam satu sistem.</h2>
                <ul class="login-intro__list login-reveal" style="--d: 2">
                    <li>Peta aset LPJU dan rambu lalu lintas</li>
                    <li>Aduan warga lewat stiker QR di tiap aset</li>
                    <li>Laporan pemeliharaan per kecamatan dan desa</li>
                </ul>
            </section>

            <section class="login-card login-reveal" style="--d: 1">
                <div class="login-form" aria-labelledby="login-title">
                    @yield('content')
                </div>
            </section>

            <p class="login-copyright">&copy; {{ now()->year }} Dinas Perhubungan Kabupaten Kebumen</p>
        </div>
    </main>
    @stack('scripts')
</body>
</html>
