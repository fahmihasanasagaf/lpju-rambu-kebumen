<section class="rounded-2xl border border-border bg-white p-4 shadow-sm">
    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-6">
        <div class="xl:col-span-2">
            <label for="filter-search" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Cari kode / alamat</label>
            <input id="filter-search" type="search" x-model="search" placeholder="LPJU-0001 atau nama jalan" class="h-11 w-full rounded-lg border border-border px-3 text-sm text-navy-900 placeholder:text-slate-400">
        </div>
        <div>
            <label for="filter-type" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Jenis aset</label>
            <select id="filter-type" x-model="filters.type" class="h-11 w-full rounded-lg border border-border bg-white px-3 text-sm text-navy-900">
                <option value="">Semua</option><option value="lpju">LPJU</option><option value="rambu">Rambu</option><option value="apil">APIL</option>
                @foreach (\App\Models\JenisAset::orderBy('nama')->get() as $jenisAset)
                    <option value="lain-{{ $jenisAset->id }}">{{ $jenisAset->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filter-kecamatan" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Kecamatan</label>
            <select id="filter-kecamatan" x-model="filters.kecamatan" class="h-11 w-full rounded-lg border border-border bg-white px-3 text-sm text-navy-900">
                <option value="">Semua</option>
                <template x-for="kec in kecamatanList" :key="kec.kode"><option :value="kec.kode" x-text="kec.kecamatan"></option></template>
            </select>
        </div>
        <div>
            <label for="filter-status" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Status</label>
            <select id="filter-status" x-model="filters.status" class="h-11 w-full rounded-lg border border-border bg-white px-3 text-sm text-navy-900">
                <option value="">Semua</option><option value="baik">Baik</option><option value="rusak">Rusak</option><option value="perbaikan">Perbaikan</option>
            </select>
        </div>
        <div>
            <label for="filter-year" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Tahun anggaran</label>
            <select id="filter-year" x-model="filters.year" class="h-11 w-full rounded-lg border border-border bg-white px-3 text-sm text-navy-900">
                <option value="">Semua</option>
                <template x-for="year in yearList" :key="year"><option :value="String(year)" x-text="year"></option></template>
            </select>
        </div>
    </div>
    <div class="mt-3 flex flex-wrap items-center gap-2">
        <label class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-lg border border-border px-3 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <input type="checkbox" x-model="filters.complaints" class="h-4 w-4 rounded border-border accent-violet-700">
            Hanya yang ada aduan
        </label>
        <button type="button" @click="resetFilters()" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-border px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50">
            <svg class="h-4 w-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16.023 9.35A8 8 0 1 0 12 20m4-11h4V5" /></svg>
            Reset filter
        </button>
        <button type="button" @click="fitToKebumen()" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-border px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50">
            <svg class="h-4 w-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 3 3 5.5v15L9 18l6 3 6-2.5v-15L15 6 9 3Zm0 0v15m6-12v15" /></svg>
            Fokus Kebumen
        </button>
    </div>
</section>
