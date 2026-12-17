{{-- Kelengkapan data aset sebagai batang kemajuan; setiap kotak membuka Data Aset dengan filter yang sesuai. --}}
<section class="admin-card mt-5" aria-labelledby="kelengkapan-title">
    <header class="admin-card__head">
        <h3 id="kelengkapan-title" class="admin-card__title">Data yang perlu dilengkapi</h3>
        <p class="admin-card__hint">Klik kotaknya untuk membuka daftar aset yang datanya masih kosong.</p>
    </header>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($kelengkapan['kurang'] as $item)
            {{-- Dibulatkan ke bawah agar 100% hanya tampil bila benar-benar lengkap. --}}
            @php($persen = $kelengkapan['total'] ? (int) floor(($kelengkapan['total'] - $item['jumlah']) / $kelengkapan['total'] * 100) : 100)
            <a href="{{ route('assets.index', $item['filter']) }}" class="dash-progress">
                <span class="dash-progress__label">{{ $item['label'] }}</span>
                <strong class="dash-progress__value">{{ number_format($item['jumlah'], 0, ',', '.') }} <small>aset</small></strong>
                <span class="dash-progress__track" aria-hidden="true"><span style="width: {{ $persen }}%"></span></span>
                <span class="dash-progress__meta">{{ $item['jumlah'] ? "{$persen}% sudah terisi" : 'Sudah lengkap' }}</span>
            </a>
        @endforeach
    </div>
</section>
