@extends('layouts.app')
@section('title', 'Detail Aduan')
@section('page-title', 'Detail Aduan')
@section('content')
@include('components.location-marker')
<div x-data="complaintShow({{ $id }})" x-init="init()" x-cloak>
    <div class="mb-6 flex items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-600">Informasi laporan masyarakat</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-navy-900 sm:text-3xl" x-text="item ? code(item) : 'Detail Aduan'">Detail Aduan</h2>
        </div>
        <a href="{{ route('complaints.index') }}" class="action-button">Kembali</a>
    </div>

    <x-alert message="error" />

    <div x-show="item" class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_360px]">
        <div>
            <section class="rounded-2xl border border-border bg-white p-6 shadow-sm">
                <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div><dt class="detail-label">Jenis aset</dt><dd class="detail-value" x-text="type(item)"></dd></div>
                    <div><dt class="detail-label">Status</dt><dd class="detail-value" x-text="statusLabel(item?.status_aduan)"></dd></div>
                    <div><dt class="detail-label">Kategori</dt><dd class="detail-value" x-text="item?.kategori_aduan || '-'"></dd></div>
                    <div><dt class="detail-label">Tanggal</dt><dd class="detail-value" x-text="item?.tanggal_aduan || '-'"></dd></div>
                    <div x-show="item?.penanggung_jawab" class="sm:col-span-2"><dt class="detail-label">Penanggung jawab perbaikan</dt><dd class="detail-value" x-text="item?.penanggung_jawab?.name"></dd></div>
                    <div class="sm:col-span-2"><dt class="detail-label">Pelapor</dt><dd class="detail-value" x-text="`${item?.nama_pelapor || '-'}, ${item?.kontak_pelapor || 'kontak tidak dicantumkan'}`"></dd></div>
                    <div class="sm:col-span-2"><dt class="detail-label">Lokasi</dt><dd class="detail-value" x-text="item?.alamat_kejadian || item?.aset?.alamat || '-'"></dd></div>
                    <div class="sm:col-span-2"><dt class="detail-label">Deskripsi</dt><dd class="mt-1 whitespace-pre-line text-sm text-slate-700" x-text="item?.deskripsi || '-'"></dd></div>
                </dl>

                <x-alert type="success" message="success" class="mt-5" />

                <div class="complaint-workflow">
                    <h3 class="font-semibold text-navy-900">Tindak lanjut aduan</h3>
                    <ol class="complaint-stepper" aria-label="Tahapan aduan">
                        <template x-for="(step, index) in steps" :key="step.value">
                            <li class="complaint-stepper__step" :class="stepClass(index)" :aria-current="item?.status_aduan === step.value ? 'step' : false">
                                <span class="complaint-stepper__dot" aria-hidden="true" x-text="index + 1"></span>
                                <span x-text="step.label"></span>
                            </li>
                        </template>
                    </ol>
                    <p x-show="item?.status_aduan === 'ditolak'" class="complaint-workflow__note">Aduan ini ditolak. Status aset tidak diubah.</p>
                    <p class="mt-3 text-sm text-slate-600">Status aset saat ini: <strong class="text-navy-900" x-text="assetStatusLabel(item?.aset?.status)"></strong></p>

                    <div x-show="actions.length" class="mt-4">
                        {{-- Mulai perbaikan wajib menyebut operator yang datang memperbaiki. --}}
                        <div x-show="needsRepairer" class="mb-4">
                            <label class="field-label" for="penanggung-jawab">Petugas yang memperbaiki <span class="text-red-500">*</span></label>
                            <select id="penanggung-jawab" x-model="repairerId" class="field-input">
                                <option value="">Pilih operator...</option>
                                <template x-for="officer in officers" :key="officer.id"><option :value="String(officer.id)" x-text="officer.name"></option></template>
                            </select>
                            <p x-show="!officers.length" class="mt-1 text-xs text-amber-700">Belum ada akun operator. Tambahkan operator di menu Pengguna.</p>
                        </div>
                        <label class="field-label" for="catatan-petugas">Catatan petugas <span class="font-normal text-slate-500">(opsional)</span></label>
                        <textarea id="catatan-petugas" x-model="note" rows="2" class="complaint-note" placeholder="Contoh: sudah dicek di lokasi, lampu putus."></textarea>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <template x-for="action in actions" :key="action.status">
                                <button type="button" @click="update(action.status)" :disabled="saving" class="complaint-action" :class="action.danger && 'complaint-action--danger'">
                                    <span x-text="action.label"></span>
                                    <small x-show="action.effect" x-text="action.effect"></small>
                                </button>
                            </template>
                        </div>
                    </div>
                    <p x-show="item && !actions.length && item.status_aduan !== 'ditolak'" class="complaint-workflow__note">Aduan sudah selesai ditangani.</p>

                    <details class="mt-4 text-sm">
                        <summary class="cursor-pointer font-medium text-slate-600">Koreksi status manual</summary>
                        <div class="mt-2 flex gap-2">
                            <select id="status_aduan" x-model="status" class="field-input" aria-label="Status aduan">
                                <template x-for="step in allStatuses" :key="step.value"><option :value="step.value" x-text="step.label"></option></template>
                            </select>
                            <button type="button" @click="update(status)" :disabled="saving" class="action-button-primary">Simpan</button>
                        </div>
                    </details>
                    <p x-show="updateError" class="mt-2 text-sm text-red-600" x-text="updateError"></p>
                </div>
            </section>

            <section class="mt-5 rounded-2xl border border-border bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-navy-900">Riwayat status</h3>
                <div class="mt-4 space-y-3">
                    <template x-for="history in (item?.histories || [])" :key="history.id">
                        <div class="border-l-2 border-teal-400 pl-4 text-sm">
                            <p class="font-medium text-slate-700" x-text="`${history.status_lama || '-'} → ${history.status_baru}`"></p>
                            <p class="text-xs text-slate-500" x-text="`${history.pengubah?.name || '-'} · ${history.created_at || '-'}`"></p>
                            <p x-show="history.keterangan" class="text-xs text-slate-600" x-text="history.keterangan"></p>
                            <p x-show="history.penanggung_jawab" class="text-xs text-slate-600" x-text="`Diperbaiki oleh ${history.penanggung_jawab?.name}`"></p>
                        </div>
                    </template>
                    <p x-show="!item?.histories?.length" class="mt-3 text-sm text-slate-500">Belum ada perubahan status.</p>
                </div>
            </section>
        </div>

        <aside class="self-start rounded-2xl border border-border bg-white p-5 shadow-sm">
            <div id="complaint-detail-map" class="h-64 overflow-hidden rounded-xl bg-[#dbe7e5]"></div>
            <p x-show="mapError" class="mt-3 text-sm text-red-600" x-text="mapError"></p>
            <p x-show="tileError" class="mt-3 text-xs text-amber-700" x-text="tileError"></p>
            <p x-show="markerError" class="mt-3 text-xs text-amber-700" x-text="markerError"></p>
            <template x-if="item?.foto && photoUrl(item.foto)">
                <a :href="photoUrl(item.foto)" target="_blank" rel="noreferrer" class="mt-4 block text-sm font-semibold text-teal-700 underline">Lihat foto pendukung</a>
            </template>
        </aside>
    </div>
</div>
<script>
const escapeHtml = (value) => String(value ?? '-').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character]);
let complaintDetailMap = null;

function complaintShow(id) {
    return {
        item: null, status: 'baru', note: '', saving: false, success: '', error: '',
        // Operator penanggung jawab perbaikan; awalnya petugas yang sedang masuk bila ia operator.
        officers: [], repairerId: window.authUser?.role === 'operator' ? String(window.authUser.id) : '',
        mapError: '', tileError: '', markerError: '', updateError: '', map: null, marker: null,
        steps: [
            { value: 'baru', label: 'Baru' },
            { value: 'dikonfirmasi', label: 'Dikonfirmasi' },
            { value: 'diproses', label: 'Diproses' },
            { value: 'selesai', label: 'Selesai' },
        ],
        get allStatuses() { return [...this.steps, { value: 'ditolak', label: 'Ditolak' }]; },
        /** Tombol tahap berikutnya; tiap tahap juga menggerakkan status aset di server. */
        get actions() {
            const reject = { status: 'ditolak', label: 'Tolak aduan', danger: true };
            return ({
                baru: [{ status: 'dikonfirmasi', label: 'Konfirmasi aduan', effect: 'Aset jadi Rusak' }, reject],
                dikonfirmasi: [{ status: 'diproses', label: 'Mulai perbaikan', effect: 'Aset jadi Perbaikan' }, reject],
                diproses: [{ status: 'selesai', label: 'Tandai selesai', effect: 'Aset jadi Baik' }],
            })[this.item?.status_aduan] || [];
        },
        /** Tahap berikutnya (tombol atau koreksi manual) adalah mulai diperbaiki, jadi petugas perbaikan perlu dipilih. */
        get needsRepairer() {
            if (this.item?.status_aduan === 'diproses') return false;
            return this.actions.some((action) => action.status === 'diproses') || this.status === 'diproses';
        },
        async init() {
            window.axios.get('/referensi/petugas').then((response) => { this.officers = response.data || []; }).catch(() => {});
            try {
                const response = await window.axios.get(`/complaints/${id}/data`);
                this.setItem(response.data);
            } catch (e) {
                this.error = e.response?.status === 401 ? 'Sesi login tidak ditemukan.'
                    : e.response?.status === 404 ? 'Aduan tidak ditemukan.'
                    : e.response?.data?.message || 'Gagal memuat detail aduan.';
                return;
            }
            try {
                this.initMap();
            } catch {
                this.mapError = 'Peta lokasi gagal dimuat.';
            }
        },
        setItem(data) {
            this.item = this.item ? Object.assign(this.item, data) : data;
            this.item.histories = Array.isArray(data.histories) ? data.histories : [];
            this.status = this.item.status_aduan;
        },
        initMap() {
            this.mapError = '';
            this.tileError = '';
            this.markerError = '';
            const container = document.getElementById('complaint-detail-map');
            if (!container) throw new Error('Map container not found.');
            if (complaintDetailMap) {
                complaintDetailMap.remove();
                complaintDetailMap = null;
            }
            this.map = window.Leaflet.map(container, { center: [-7.6786, 109.6565], zoom: 11, scrollWheelZoom: false });
            complaintDetailMap = this.map;

            const tiles = window.Leaflet.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' });
            tiles.on('tileerror', () => { this.tileError = 'Sebagian tile peta gagal dimuat. Peta tetap dapat digunakan.'; });
            tiles.on('tileload', () => { this.tileError = ''; });
            tiles.addTo(this.map);

            const lat = Number(this.item?.latitude || this.item?.aset?.latitude);
            const lng = Number(this.item?.longitude || this.item?.aset?.longitude);
            if (Number.isFinite(lat) && Number.isFinite(lng)) {
                try {
                    this.marker = window.Leaflet.marker([lat, lng], { icon: window.locationMarkerIcon(), title: 'Lokasi aduan' }).addTo(this.map);
                    this.marker.bindPopup(`<strong>${escapeHtml(this.code(this.item))}</strong><br>${escapeHtml(this.type(this.item))}<br>Status: ${escapeHtml(this.item.status_aduan)}`);
                    this.map.setView([lat, lng], 14);
                } catch {
                    this.markerError = 'Marker lokasi gagal ditampilkan.';
                }
            }
            setTimeout(() => { if (this.map) this.map.invalidateSize(); }, 100);
        },
        async update(statusBaru) {
            if (statusBaru === 'ditolak' && !confirm('Tolak aduan ini? Status aset tidak akan diubah.')) return;
            if (statusBaru === 'diproses' && this.item?.status_aduan !== 'diproses' && !this.repairerId) {
                this.updateError = 'Pilih petugas yang memperbaiki terlebih dahulu.';
                return;
            }
            this.saving = true;
            this.updateError = '';
            try {
                const response = await window.axios.put(`/complaints/${id}/status`, {
                    status_aduan: statusBaru,
                    keterangan: this.note || null,
                    penanggung_jawab_id: statusBaru === 'diproses' ? Number(this.repairerId) || null : null,
                });
                this.setItem(response.data);
                this.note = '';
                this.success = `Status aduan menjadi ${this.statusLabel(this.item.status_aduan)}.`;
                setTimeout(() => { this.success = ''; }, 3000);
            } catch (e) {
                this.updateError = e.response?.data?.message || 'Gagal memperbarui status.';
            } finally {
                this.saving = false;
            }
        },
        stepClass(index) {
            if (this.item?.status_aduan === 'ditolak') return index === 0 ? 'is-done' : 'is-skipped';
            const current = this.steps.findIndex((step) => step.value === this.item?.status_aduan);
            return index < current ? 'is-done' : index === current ? 'is-current' : '';
        },
        statusLabel(status) { return ({ baru: 'Baru', dikonfirmasi: 'Dikonfirmasi', diproses: 'Diproses', selesai: 'Selesai', ditolak: 'Ditolak' })[status] || '-'; },
        assetStatusLabel(status) { return ({ baik: 'Baik', perbaikan: 'Perbaikan', rusak: 'Rusak' })[status] || '-'; },
        code(x) { return `ADUAN-${String(x?.id ?? '').padStart(6, '0')}`; },
        type(x) { return { Lpju: 'LPJU', Rambu: 'Rambu', Apil: 'APIL' }[String(x?.aset_type || '').split('\\').pop()] || '-'; },
        photoUrl(value) {
            const path = String(value ?? '').replace(/^\/+/, '').replace(/^storage\//, '');
            if (!path || path.startsWith('http:') || path.startsWith('https:') || path.includes('..')) return null;
            if (!/^foto\/[a-zA-Z0-9_./-]+\.(?:jpe?g|png|webp)$/i.test(path)) return null;
            return `/storage/${path}`;
        },
    };
}
</script>
@endsection
