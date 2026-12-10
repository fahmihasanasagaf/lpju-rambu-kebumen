{{-- Cetak stiker QR sekaligus: setiap stiker 8x8 cm (gambar dari rute stiker per aset), 6 stiker per lembar A4. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Cetak stiker QR - {{ config('app.name') }}</title>
    <style>
        @page { size: A4; margin: 12mm 15mm; }
        body { margin: 0; background: #f8fafc; color: #0f172a; font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif; }
        .bar { display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; padding: 1rem 1.5rem; border-bottom: 1px solid #e2e8f0; background: #fff; }
        .bar p { margin: 0; flex: 1; font-size: 0.9rem; color: #475569; }
        .bar strong { color: #0f172a; }
        .bar button { padding: 0.55rem 1rem; border: 0; border-radius: 0.6rem; background: #0f766e; color: #fff; font-weight: 600; cursor: pointer; }
        .warn { color: #b45309; }
        .grid { display: grid; grid-template-columns: repeat(2, 80mm); gap: 6mm 10mm; justify-content: center; padding: 10mm 0; }
        .grid img { display: block; width: 80mm; height: 80mm; break-inside: avoid; background: #fff; }
        .empty { padding: 3rem; text-align: center; color: #475569; }
        @media print {
            body { background: #fff; }
            .bar { display: none; }
            .grid { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="bar">
        <p>
            <strong>{{ number_format(count($stiker), 0, ',', '.') }} stiker QR</strong> ({{ (int) ceil(count($stiker) / 6) }} lembar A4).
            @if ($total > count($stiker))
                <span class="warn">Hasil filter berisi {{ number_format($total, 0, ',', '.') }} aset; yang dicetak sekali maksimal {{ $max }}. Persempit filter di Data Aset, misalnya per ruas jalan atau desa.</span>
            @endif
            Jenis aset tambahan tidak punya kode QR sehingga tidak ikut.
        </p>
        @if ($stiker !== [])
            <button type="button" onclick="window.print()">Cetak</button>
        @endif
    </div>
    @if ($stiker === [])
        <p class="empty">Tidak ada LPJU, rambu, atau APIL yang sesuai filter.</p>
    @else
        <main class="grid">
            @foreach ($stiker as $item)
                <img src="{{ url("/assets/{$item['jenis']}/{$item['id']}/qr/stiker") }}?v={{ $versi }}" alt="Stiker QR {{ $item['kode'] }}">
            @endforeach
        </main>
    @endif
</body>
</html>
