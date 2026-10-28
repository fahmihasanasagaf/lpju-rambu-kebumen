@php
    // Kanvas 800 x 800 unit = 80 x 80 mm (1 unit = 0,1 mm).
    // Indigo gelap redup (identitas Dishub tanpa ungu terang), teks putih/lavender pucat,
    // kuning Dishub hanya sebagai garis aksen, tidak untuk teks.
    $indigoTop = '#241f47';
    $indigoBottom = '#191633';
    $textMuted = '#c9c5e3';
    $accent = '#e8b923';
    $qrBox = ['x' => 192, 'y' => 226, 'size' => 416];
    $module = $qrBox['size'] / $modules;
    $logoHeight = $logoModules * $module * 0.86;
    $logoWidth = $logoHeight * 440 / 512;
    $centerX = $qrBox['x'] + $qrBox['size'] / 2;
    $centerY = $qrBox['y'] + $qrBox['size'] / 2;
    $qrMarkup = preg_replace('/^<svg /', '<svg x="'.$qrBox['x'].'" y="'.$qrBox['y'].'" width="'.$qrBox['size'].'" height="'.$qrBox['size'].'" ', trim($qrSvg), 1);
@endphp
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="80mm" height="80mm" viewBox="0 0 800 800" font-family="Arial, Helvetica, sans-serif" role="img" aria-label="Stiker lapor aset {{ $code }}">
    <defs>
        <linearGradient id="sticker-bg" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="{{ $indigoTop }}"/>
            <stop offset="1" stop-color="{{ $indigoBottom }}"/>
        </linearGradient>
    </defs>
    <rect width="800" height="800" rx="32" fill="url(#sticker-bg)"/>

    {{-- Logo di atas latar putih agar logo Dishub (ungu) tetap terlihat. --}}
    <rect x="32" y="30" width="146" height="88" rx="18" fill="#ffffff"/>
    <image x="45" y="38" width="51" height="72" href="{{ $kebumenLogo }}" xlink:href="{{ $kebumenLogo }}"/>
    <image x="104" y="38" width="62" height="72" href="{{ $dishubLogo }}" xlink:href="{{ $dishubLogo }}"/>
    <text x="200" y="68" fill="#ffffff" font-size="30" font-weight="700">Dinas Perhubungan</text>
    <text x="200" y="104" fill="{{ $textMuted }}" font-size="27" font-weight="400">Kabupaten Kebumen</text>

    <rect x="368" y="140" width="64" height="5" rx="2.5" fill="{{ $accent }}"/>
    <text x="400" y="188" fill="#ffffff" font-size="36" font-weight="700" text-anchor="middle">Lampu padam atau rambu rusak?</text>

    <rect x="{{ $qrBox['x'] - 12 }}" y="{{ $qrBox['y'] - 12 }}" width="{{ $qrBox['size'] + 24 }}" height="{{ $qrBox['size'] + 24 }}" rx="26" fill="#ffffff"/>
    {!! $qrMarkup !!}
    <image x="{{ round($centerX - $logoWidth / 2, 1) }}" y="{{ round($centerY - $logoHeight / 2, 1) }}" width="{{ round($logoWidth, 1) }}" height="{{ round($logoHeight, 1) }}" href="{{ $dishubLogo }}" xlink:href="{{ $dishubLogo }}"/>

    <text x="400" y="712" fill="#ffffff" font-size="38" font-weight="700" text-anchor="middle">Pindai untuk melapor</text>
    <rect x="262" y="730" width="276" height="48" rx="24" fill="#ffffff"/>
    <text x="400" y="764" fill="{{ $indigoBottom }}" font-size="28" font-weight="700" text-anchor="middle" letter-spacing="1">{{ $code }}</text>
</svg>
