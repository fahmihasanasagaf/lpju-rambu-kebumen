@extends('layouts.app')
@section('title', 'Detail Rambu')
@section('page-title', 'Detail Rambu')
@section('content')
<div x-data="rambuShow({{ $id }})" x-init="init()" x-cloak>
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm text-slate-600">Informasi lengkap aset</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-navy-900 sm:text-3xl">Detail <span x-text="item ? code(item) : 'Rambu'">Rambu</span></h2>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('assets.rambu.index') }}" class="action-button">Kembali</a>
            <a href="{{ route('assets.rambu.edit', $id) }}" class="action-button-primary">Edit</a>
        </div>
    </div>

    <x-alert message="error" />
    <div x-show="loading" class="rounded-2xl border border-border bg-white p-8 text-sm text-slate-500">Memuat detail...</div>

    <div x-show="item && !loading" class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
        <section class="rounded-2xl border border-border bg-white p-6 shadow-sm">
            <x-asset-sticker />
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div><p class="detail-label">Jenis rambu</p><p class="detail-value" x-text="item?.jenis_rambu"></p></div>
                <div><p class="detail-label">Status</p><span class="inline-flex rounded-full px-2.5 py-1 text-xs" :class="statusClass(item?.status)" x-text="item?.status"></span></div>
                <div><p class="detail-label">Alamat</p><p class="detail-value" x-text="item?.alamat"></p></div>
                <div><p class="detail-label">Ruas jalan</p><p class="detail-value" x-text="item?.ruas_jalan || '-'"></p></div>
                <div><p class="detail-label">Desa / Kecamatan</p><p class="detail-value" x-text="`${item?.desa?.desa || '-'} / ${item?.desa?.kecamatan?.kecamatan || item?.desa?.kec_dtks || '-'}`"></p></div>
                <div><p class="detail-label">Sumber dana</p><p class="detail-value" x-text="item?.sumber_dana?.nama_sumber || '-'"></p></div>
                <div><p class="detail-label">Koordinat</p><p class="detail-value" x-text="`${item?.latitude || '-'}, ${item?.longitude || '-'}`"></p></div>
                <div><p class="detail-label">Kewenangan</p><p class="detail-value" x-text="@js(config('aset.kewenangan'))[item?.kewenangan] || '-'"></p></div>
                <div><p class="detail-label">Tahun anggaran</p><p class="detail-value" x-text="item?.tahun_anggaran || '-'"></p></div>
            </div>
        </section>
        <aside class="rounded-2xl border border-border bg-white p-5 shadow-sm">
            <p class="detail-label">Foto aset</p>
            <template x-if="item?.foto">
                <a :href="photoUrl(item.foto)" target="_blank" rel="noreferrer"><img :src="photoUrl(item.foto)" alt="Foto Rambu" class="mt-3 aspect-[4/3] w-full rounded-xl object-cover"></a>
            </template>
            <p x-show="!item?.foto" class="mt-3 rounded-xl bg-slate-50 p-8 text-center text-sm text-slate-500">Belum ada foto.</p>
        </aside>
    </div>
</div>
<script>
function rambuShow(id) {
    return {
        ...assetStickerActions('rambu'),
        item: null, loading: true, error: '',
        async init() {
            try {
                this.item = (await window.axios.get(`/assets/rambu/${id}/data`)).data;
            } catch (e) {
                this.error = e.response?.data?.message || 'Gagal memuat detail Rambu.';
            } finally {
                this.loading = false;
            }
        },
        code(x) { return `RAMBU-${String(x.id).padStart(4, '0')}`; },
        statusClass(status) { return status === 'baik' ? 'bg-teal-100 text-teal-800' : status === 'rusak' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'; },
        photoUrl(path) { return path?.startsWith('http') ? path : `/storage/${path}`; },
    };
}
</script>
@endsection
