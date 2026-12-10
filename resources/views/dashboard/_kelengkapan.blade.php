{{-- Data aset yang belum lengkap; setiap angka membuka Data Aset dengan filter yang sesuai. --}}
<section class="mt-6 rounded-2xl border border-border bg-white p-5 shadow-sm" aria-labelledby="kelengkapan-title">
    <p class="text-xs font-semibold uppercase tracking-widest text-teal-600">Kelengkapan data</p>
    <h3 id="kelengkapan-title" class="mt-1 text-xl font-semibold text-navy-900">Data aset yang perlu dilengkapi</h3>
    <p class="mt-1 text-sm text-slate-600">Dari {{ number_format($kelengkapan['total'], 0, ',', '.') }} aset. Klik angka untuk membuka daftarnya.</p>
    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($kelengkapan['kurang'] as $item)
            <a href="{{ route('assets.index', $item['filter']) }}" class="group rounded-xl border border-border px-4 py-3 transition hover:border-teal-300 hover:bg-teal-50/40">
                <p class="text-2xl font-semibold {{ $item['jumlah'] ? 'text-amber-700' : 'text-teal-700' }}">{{ number_format($item['jumlah'], 0, ',', '.') }}</p>
                <p class="mt-0.5 text-sm text-slate-600">{{ $item['label'] }}</p>
                <p class="mt-1 text-xs font-semibold text-teal-700 group-hover:underline">{{ $item['jumlah'] ? 'Lihat daftar' : 'Sudah lengkap' }}</p>
            </a>
        @endforeach
    </div>
</section>
