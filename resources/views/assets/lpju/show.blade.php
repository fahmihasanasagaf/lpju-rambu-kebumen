@extends('layouts.app')
@section('title', "Detail {$jenis['label']}")
@section('page-title', "Detail {$jenis['label']}")
@section('content')
<div x-data="lpjuShow({{ $id }}, @js($jenis))" x-init="init()" x-cloak>
    <x-alert message="error" />
    <div x-show="loading" class="rounded-2xl border border-border bg-white p-8 text-sm text-slate-500">Memuat detail...</div>

    <div x-show="item && !loading">
        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="text-sm text-slate-600">Detail {{ $jenis['label'] }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-3">
                    <h2 class="text-2xl font-semibold tracking-tight text-navy-900 sm:text-3xl" x-text="item && (item.qr_code || code(item))"></h2>
                    <span class="rounded-full px-3 py-1 text-xs font-semibold capitalize" :class="statusClass(item?.status)" x-text="item?.status"></span>
                </div>
                <p class="mt-1 text-sm text-slate-600" x-text="item?.alamat || '-'"></p>
            </div>
            <div class="flex gap-2">
                <x-button href="{{ route('assets.'.$jenis['key'].'.index') }}">Kembali</x-button>
                <x-button variant="primary" href="{{ route('assets.'.$jenis['key'].'.edit', $id) }}">Edit data</x-button>
            </div>
        </div>

        <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
            <div class="space-y-5">
                <x-form-section icon="foto" judul="Foto aset">
                    <template x-if="item?.foto">
                        <a :href="photoUrl(item?.foto)" target="_blank" rel="noreferrer"><img :src="photoUrl(item?.foto)" alt="Foto {{ $jenis['label'] }}" class="max-h-96 w-full rounded-xl bg-slate-100 object-contain"></a>
                    </template>
                    <p x-show="!item?.foto" class="rounded-xl bg-slate-50 p-8 text-center text-sm text-slate-500">Belum ada foto.</p>
                </x-form-section>

                <x-form-section icon="lokasi" judul="Lokasi">
                    <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div><dt class="detail-label">Ruas jalan</dt><dd class="detail-value" x-text="item?.ruas_jalan || '-'"></dd></div>
                        <div><dt class="detail-label">Alamat / patokan</dt><dd class="detail-value" x-text="item?.alamat || '-'"></dd></div>
                        <div><dt class="detail-label">Desa</dt><dd class="detail-value" x-text="item?.desa?.desa || '-'"></dd></div>
                        <div><dt class="detail-label">Kecamatan</dt><dd class="detail-value" x-text="item?.desa?.kecamatan?.kecamatan || item?.desa?.kec_dtks || '-'"></dd></div>
                        <div class="sm:col-span-2">
                            <dt class="detail-label">Titik koordinat</dt>
                            <dd class="detail-value" x-show="item?.latitude && item?.longitude"><span class="tabular-nums" x-text="`${item?.latitude}, ${item?.longitude}`"></span> <a :href="`https://www.google.com/maps?q=${item?.latitude},${item?.longitude}`" target="_blank" rel="noreferrer" class="action-link">Buka di Google Maps</a></dd>
                            <dd class="detail-value" x-show="!item?.latitude || !item?.longitude">Belum ada titik di peta</dd>
                        </div>
                    </dl>
                </x-form-section>

                <x-form-section icon="anggaran" judul="Jenis, anggaran, dan pemasangan">
                    <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div><dt class="detail-label">Jenis {{ $jenis['label'] }}</dt><dd class="detail-value" x-text="item?.{{ \App\Models\KategoriAset::KOLOM[$jenis['key']] }} || '-'"></dd></div>
                        <div><dt class="detail-label">Kewenangan</dt><dd class="detail-value" x-text="@js(config('aset.kewenangan'))[item?.kewenangan] || '-'"></dd></div>
                        <div><dt class="detail-label">Sumber dana</dt><dd class="detail-value" x-text="item?.sumber_dana?.nama_sumber || '-'"></dd></div>
                        <div><dt class="detail-label">Tahun anggaran</dt><dd class="detail-value" x-text="item?.tahun_anggaran || '-'"></dd></div>
                        <div><dt class="detail-label">Tanggal diterima</dt><dd class="detail-value" x-text="tanggal(item?.tanggal_diterima)"></dd></div>
                        <div><dt class="detail-label">Tanggal pasang</dt><dd class="detail-value" x-text="tanggal(item?.tanggal_pasang)"></dd></div>
                        <div><dt class="detail-label">Dicatat oleh</dt><dd class="detail-value" x-text="item?.petugas?.name || '-'"></dd></div>
                    </dl>
                </x-form-section>
            </div>

            <div class="space-y-5">
                <x-asset-sticker />
                <x-form-section icon="histori" judul="Histori perubahan">
                    <div class="space-y-3">
                        <template x-for="history in (item?.histori || [])" :key="history.id">
                            <div class="border-l-2 border-teal-400 pl-4 text-sm">
                                <p class="font-medium capitalize text-slate-700" x-text="`${history.status_lama} → ${history.status_baru}`"></p>
                                <p class="text-xs text-slate-500" x-text="history.keterangan || tanggal(history.tanggal)"></p>
                                <p x-show="history.penanggung_jawab" class="text-xs text-slate-600" x-text="`Diperbaiki oleh ${history.penanggung_jawab?.name}`"></p>
                            </div>
                        </template>
                        <p x-show="!item?.histori?.length" class="text-sm text-slate-500">Belum ada perubahan status.</p>
                    </div>
                </x-form-section>
            </div>
        </div>
    </div>
</div>
<script>
function lpjuShow(id, jenis) {
    return {
        ...assetStickerActions(jenis.key),
        jenis,
        item: null, loading: true, error: '',
        async init() {
            try {
                this.item = (await window.axios.get(`/assets/${jenis.key}/${id}/data`)).data;
            } catch (e) {
                this.error = e.response?.data?.message || `Gagal memuat detail ${jenis.label}.`;
            } finally {
                this.loading = false;
            }
        },
        code(x) { return `${jenis.label}-${String(x.id).padStart(4, '0')}`; },
        statusClass(status) { return status === 'baik' ? 'bg-teal-100 text-teal-800' : status === 'rusak' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'; },
        tanggal(value) { return value ? new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' }) : '-'; },
        photoUrl(path) { return path?.startsWith('http') ? path : `/storage/${path}`; },
    };
}
</script>
@endsection
