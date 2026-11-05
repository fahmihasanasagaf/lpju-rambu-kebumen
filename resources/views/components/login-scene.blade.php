{{--
    Latar halaman login: jalan malam dengan deretan lampu yang menyala bergantian, rambu yang ikut tersorot,
    dan petugas Dishub yang berjalan memeriksa lampu dengan senter. Animasi ada di app.css (.scene-*).

    Setiap lampu digambar dari satu titik tiang (x); kepala lampu berada 30 satuan di kanannya.
    Lampu ke-3 berkelip (status perbaikan) dan lampu ke-5 rusak, masing-masing dengan penanda status.
--}}
@php
    $lamps = collect(range(0, 9))->map(fn (int $index): array => [
        'index' => $index,
        'x' => 70 + 160 * $index,
        'head' => 100 + 160 * $index,
        'state' => [2 => 'kedip', 4 => 'rusak'][$index] ?? null,
    ]);
    $statusFor = ['kedip' => 'perbaikan', 'rusak' => 'rusak'];
@endphp

<svg {{ $attributes->class('login-scene') }} viewBox="0 0 1600 400" preserveAspectRatio="xMidYMax slice" aria-hidden="true" focusable="false">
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

    {{-- Bukit, jalan, dan marka. --}}
    <path d="M0 268C180 226 340 238 500 256S840 214 1040 236 1380 262 1600 222V322H0Z" class="scene-hill scene-hill--far" />
    <path d="M0 296C240 270 460 288 660 300S1120 274 1320 290 1520 300 1600 292V322H0Z" class="scene-hill" />
    <rect x="0" y="322" width="1600" height="78" class="scene-road" />
    <line x1="0" y1="322.5" x2="1600" y2="322.5" class="scene-curb" />
    <line x1="0" y1="345" x2="1600" y2="345" class="scene-lane" />

    {{-- Lampu jalan: --i mengatur urutan menyala. --}}
    @foreach ($lamps as $lamp)
        <g @class(['scene-lamp', "scene-lamp--{$lamp['state']}" => $lamp['state']]) style="--i: {{ $lamp['index'] }}">
            <g class="scene-lamp__light">
                <polygon points="{{ $lamp['head'] - 7 }},160 {{ $lamp['head'] + 7 }},160 {{ $lamp['head'] + 78 }},322 {{ $lamp['head'] - 78 }},322" fill="url(#scene-cone)" />
                <ellipse cx="{{ $lamp['head'] }}" cy="323" rx="88" ry="9" fill="url(#scene-pool)" />
                <circle cx="{{ $lamp['head'] }}" cy="158" r="30" fill="url(#scene-glow)" />
            </g>
            <path d="M{{ $lamp['x'] }} 322V150q0-6 6-6h24" class="scene-pole" />
            <rect x="{{ $lamp['head'] - 11 }}" y="150" width="22" height="7" rx="3.5" class="scene-head" />
            <ellipse cx="{{ $lamp['head'] }}" cy="158" rx="8" ry="2.5" class="scene-bulb" />
            @if ($lamp['state'])
                <g class="scene-status scene-status--{{ $statusFor[$lamp['state']] }}">
                    <circle cx="{{ $lamp['head'] }}" cy="126" r="5" class="scene-status__ring" />
                    <circle cx="{{ $lamp['head'] }}" cy="126" r="4" class="scene-status__dot" />
                </g>
            @endif
        </g>
    @endforeach

    {{-- Rambu peringatan di bawah lampu ke-4. --}}
    <g class="scene-sign">
        <line x1="640" y1="322" x2="640" y2="262" class="scene-pole" />
        <polygon points="640,222 664,262 616,262" class="scene-sign__plate" />
        <polygon points="640,231 656,257 624,257" class="scene-sign__inner" />
        <rect x="638.5" y="238" width="3" height="11" rx="1.5" class="scene-sign__mark" />
        <circle cx="640" cy="253" r="1.7" class="scene-sign__mark" />
    </g>

    {{-- Petugas Dishub: titik (0,0) adalah telapak kaki, lalu diletakkan di tepi jalan. --}}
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
