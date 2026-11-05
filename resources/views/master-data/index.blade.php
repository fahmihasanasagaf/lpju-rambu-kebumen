@extends('layouts.app')
@section('title', 'Master Data')
@section('page-title', 'Master data')
@section('content')
<div x-data="masterData()" x-init="init()" x-cloak>
    <x-page-header eyebrow="Data acuan yang dipakai saat mengisi data aset" title="Master data">
        <button type="button" @click="openCreate()" class="action-button-primary" x-text="`+ Tambah ${tabs[tab].singular}`">+ Tambah</button>
    </x-page-header>

    <div class="mb-5 flex flex-wrap gap-2" role="tablist" aria-label="Jenis master data">
        <template x-for="(config, key) in tabs" :key="key">
            <button type="button" role="tab" @click="switchTab(key)" :aria-selected="(tab === key).toString()" class="inline-flex min-h-10 items-center gap-2 rounded-full border px-4 text-sm font-semibold transition-colors" :class="tab === key ? 'border-navy-900 bg-navy-900 text-white' : 'border-border bg-white text-slate-700 hover:bg-slate-50'">
                <span x-text="config.title"></span>
                <span class="rounded-full px-2 text-xs" :class="tab === key ? 'bg-white/15' : 'bg-slate-100 text-slate-500'" x-text="lists[key].length"></span>
            </button>
        </template>
    </div>

    <x-alert type="success" message="notice" class="mb-4" />
    <x-alert message="error" class="mb-4" />

    <section class="overflow-hidden rounded-2xl border border-border bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-3 border-b border-border px-5 py-4 sm:flex-row sm:items-center">
            <div>
                <h3 class="font-semibold text-navy-900" x-text="`Daftar ${tabs[tab].title.toLowerCase()}`">Daftar data</h3>
                <p class="mt-1 text-xs text-slate-500" x-text="tabs[tab].hint"></p>
            </div>
            <input x-model="search" type="search" class="field-input sm:max-w-xs" :placeholder="`Cari ${tabs[tab].singular}...`" aria-label="Cari master data">
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <template x-for="column in tabs[tab].columns" :key="column.label">
                            <th class="px-5 py-3" x-text="column.label"></th>
                        </template>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <template x-for="row in pageRows" :key="`${tab}-${row.id}`">
                        <tr class="hover:bg-slate-50">
                            <template x-for="column in tabs[tab].columns" :key="column.label">
                                <td class="px-5 py-3.5 text-slate-700" :class="column.strong && 'font-semibold text-navy-900'" x-text="column.value(row) || '-'"></td>
                            </template>
                            <td class="px-5 py-3.5 text-right">
                                <div class="flex justify-end gap-3">
                                    <button type="button" @click="openEdit(row)" class="action-link">Ubah</button>
                                    <button type="button" @click="remove(row)" class="action-link text-red-600">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <p x-show="loading" class="px-5 py-12 text-center text-sm text-slate-500">Memuat data...</p>
        <p x-show="!loading && !filtered.length" class="px-5 py-12 text-center text-sm text-slate-500">Data tidak ditemukan.</p>
        <x-pagination />
    </section>

    <x-modal show="modalOpen" close="closeModal()" heading="`${editingId ? 'Ubah' : 'Tambah'} ${tabs[tab].singular}`" class="max-w-lg">
        <form id="master-data-form" @submit.prevent="save()" class="grid gap-4" novalidate>
            <x-alert message="formError" />

            <template x-if="tab === 'kecamatan'">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="md-kode" class="field-label">Kode kecamatan <span class="text-red-500">*</span></label>
                        <input id="md-kode" x-model="form.kode" maxlength="2" class="field-input" :disabled="editingId && form.jumlah_desa > 0" placeholder="Contoh: 01">
                        <p x-show="editingId && form.jumlah_desa > 0" class="mt-1 text-xs text-slate-500">Kode tidak bisa diubah karena dipakai desa.</p>
                        <p x-show="fieldErrors.kode" class="field-error" x-text="fieldErrors.kode"></p>
                    </div>
                    <div>
                        <label for="md-kecamatan" class="field-label">Nama kecamatan <span class="text-red-500">*</span></label>
                        <input id="md-kecamatan" x-model="form.kecamatan" maxlength="255" class="field-input">
                        <p x-show="fieldErrors.kecamatan" class="field-error" x-text="fieldErrors.kecamatan"></p>
                    </div>
                </div>
            </template>

            <template x-if="tab === 'desa'">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-searchable-select id="md-desa-kecamatan" label="Kecamatan" model="form.kd_kec" options="kecamatanOptions" placeholder="Cari kecamatan..." required error="fieldErrors.kd_kec" class="z-30 sm:col-span-2" />
                    <div>
                        <label for="md-desa" class="field-label">Nama desa/kelurahan <span class="text-red-500">*</span></label>
                        <input id="md-desa" x-model="form.desa" maxlength="64" class="field-input">
                        <p x-show="fieldErrors.desa" class="field-error" x-text="fieldErrors.desa"></p>
                    </div>
                    <div>
                        <label for="md-kd-desa" class="field-label">Kode desa</label>
                        <input id="md-kd-desa" x-model="form.kd_desa" maxlength="4" class="field-input" placeholder="Opsional">
                        <p x-show="fieldErrors.kd_desa" class="field-error" x-text="fieldErrors.kd_desa"></p>
                    </div>
                </div>
            </template>

            <template x-if="tab === 'sumber'">
                <div>
                    <label for="md-sumber" class="field-label">Nama sumber dana <span class="text-red-500">*</span></label>
                    <input id="md-sumber" x-model="form.nama_sumber" maxlength="255" class="field-input" placeholder="Contoh: APBD Kabupaten">
                    <p x-show="fieldErrors.nama_sumber" class="field-error" x-text="fieldErrors.nama_sumber"></p>
                </div>
            </template>

            <div x-show="tab !== 'sumber'" class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="md-lat" class="field-label">Latitude titik tengah</label>
                    <input id="md-lat" x-model="form.latitude" inputmode="decimal" class="field-input" placeholder="-7.6786">
                </div>
                <div>
                    <label for="md-lng" class="field-label">Longitude titik tengah</label>
                    <input id="md-lng" x-model="form.longitude" inputmode="decimal" class="field-input" placeholder="109.6565">
                </div>
                <p class="-mt-2 text-xs text-slate-500 sm:col-span-2">Titik tengah dipakai untuk memusatkan peta saat wilayah ini dipilih di form aset.</p>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" @click="closeModal()" class="inline-flex min-h-10 items-center rounded-lg px-4 text-sm font-semibold text-slate-700 hover:bg-slate-100">Batal</button>
            <button type="submit" form="master-data-form" :disabled="saving" class="action-button-primary disabled:opacity-60" x-text="saving ? 'Menyimpan...' : 'Simpan'"></button>
        </x-slot:footer>
    </x-modal>
</div>
<script>
function masterData() {
    return {
        tab: 'kecamatan',
        tabs: {
            kecamatan: {
                title: 'Kecamatan', singular: 'kecamatan', endpoint: '/api/kecamatan',
                hint: 'Wilayah kecamatan di Kabupaten Kebumen. Kecamatan yang masih memiliki desa tidak dapat dihapus.',
                columns: [
                    { label: 'Kode', value: (row) => row.kode },
                    { label: 'Kecamatan', value: (row) => row.kecamatan, strong: true },
                    { label: 'Jumlah desa', value: (row) => String(row.jumlah_desa ?? 0) },
                ],
                search: (row) => `${row.kode} ${row.kecamatan}`,
                label: (row) => `Kecamatan ${row.kecamatan}`,
                empty: { kode: '', kecamatan: '', latitude: '', longitude: '' },
            },
            desa: {
                title: 'Desa', singular: 'desa', endpoint: '/api/desa',
                hint: 'Desa/kelurahan per kecamatan. Desa yang masih memiliki aset tidak dapat dihapus.',
                columns: [
                    { label: 'Desa/kelurahan', value: (row) => row.desa, strong: true },
                    { label: 'Kecamatan', value: (row) => row.kecamatan?.kecamatan },
                    { label: 'Kode desa', value: (row) => row.kd_desa },
                ],
                search: (row) => `${row.desa} ${row.kecamatan?.kecamatan || ''} ${row.kd_desa || ''}`,
                label: (row) => `Desa ${row.desa}`,
                empty: { kd_kec: '', desa: '', kd_desa: '', latitude: '', longitude: '' },
            },
            sumber: {
                title: 'Sumber dana', singular: 'sumber dana', endpoint: '/api/sumber-dana',
                hint: 'Asal anggaran pengadaan aset. Sumber dana yang masih dipakai aset tidak dapat dihapus.',
                columns: [
                    { label: 'Sumber dana', value: (row) => row.nama_sumber, strong: true },
                ],
                search: (row) => row.nama_sumber,
                label: (row) => `Sumber dana ${row.nama_sumber}`,
                empty: { nama_sumber: '' },
            },
        },
        lists: { kecamatan: [], desa: [], sumber: [] },
        loading: true,
        error: '',
        notice: '',
        search: '',
        // Pagination dihitung di browser: seluruh master data dimuat sekali, lalu dipotong per 10 baris.
        page: 1,
        perPage: 10,
        // Modal tambah/ubah.
        modalOpen: false,
        editingId: null,
        form: {},
        saving: false,
        formError: '',
        fieldErrors: {},
        get filtered() {
            const term = this.search.trim().toLowerCase();
            const config = this.tabs[this.tab];
            const rows = this.lists[this.tab];
            return term ? rows.filter((row) => config.search(row).toLowerCase().includes(term)) : rows;
        },
        get lastPage() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
        get pageRows() { return this.filtered.slice((this.page - 1) * this.perPage, this.page * this.perPage); },
        get kecamatanOptions() { return this.lists.kecamatan.map((row) => ({ value: row.kode, label: row.kecamatan })); },
        async init() {
            const tab = new URLSearchParams(location.search).get('tab');
            if (this.tabs[tab]) this.tab = tab;
            this.$watch('search', () => { this.page = 1; });
            await this.load();
        },
        async load() {
            this.loading = true;
            this.error = '';
            try {
                const [districts, villages, sources] = await Promise.all(Object.values(this.tabs).map((config) => window.axios.get(config.endpoint)));
                const villageCount = {};
                for (const village of villages.data) villageCount[village.kd_kec] = (villageCount[village.kd_kec] || 0) + 1;
                const byName = (key) => (a, b) => String(a[key] || '').localeCompare(String(b[key] || ''));
                this.lists = {
                    kecamatan: districts.data.map((row) => ({ ...row, jumlah_desa: villageCount[row.kode] || 0 })).sort(byName('kode')),
                    desa: [...villages.data].sort(byName('desa')),
                    sumber: [...sources.data].sort(byName('nama_sumber')),
                };
                if (this.page > this.lastPage) this.page = this.lastPage;
            } catch (e) {
                this.error = e.response?.data?.message || 'Master data gagal dimuat.';
            } finally {
                this.loading = false;
            }
        },
        switchTab(key) {
            this.tab = key;
            this.search = '';
            this.page = 1;
            history.replaceState(null, '', `?tab=${key}`);
        },
        goto(page) {
            if (page >= 1 && page <= this.lastPage) this.page = page;
        },
        openCreate() {
            this.editingId = null;
            this.form = { ...this.tabs[this.tab].empty };
            this.openModal();
        },
        openEdit(row) {
            this.editingId = row.id;
            const fields = Object.keys(this.tabs[this.tab].empty);
            this.form = { ...Object.fromEntries(fields.map((field) => [field, row[field] ?? ''])), jumlah_desa: row.jumlah_desa };
            this.openModal();
        },
        openModal() {
            this.formError = '';
            this.fieldErrors = {};
            this.modalOpen = true;
        },
        closeModal() {
            if (!this.saving) this.modalOpen = false;
        },
        async save() {
            const config = this.tabs[this.tab];
            const payload = Object.fromEntries(Object.keys(config.empty).map((field) => [field, String(this.form[field] ?? '').trim() || null]));
            this.saving = true;
            this.formError = '';
            this.fieldErrors = {};
            try {
                if (this.editingId) await window.axios.put(`${config.endpoint}/${this.editingId}`, payload);
                else await window.axios.post(config.endpoint, payload);
                this.notice = `${config.title} berhasil ${this.editingId ? 'diperbarui' : 'ditambahkan'}.`;
                this.saving = false;
                this.closeModal();
                await this.load();
            } catch (e) {
                const errors = e.response?.data?.errors || {};
                this.fieldErrors = Object.fromEntries(Object.entries(errors).map(([field, messages]) => [field, [].concat(messages)[0]]));
                this.formError = Object.keys(errors).length ? 'Periksa kembali isian yang ditandai.' : (e.response?.data?.message || 'Data gagal disimpan.');
            } finally {
                this.saving = false;
            }
        },
        async remove(row) {
            const config = this.tabs[this.tab];
            if (!confirm(`Hapus ${config.label(row)}?`)) return;
            this.error = '';
            this.notice = '';
            try {
                await window.axios.delete(`${config.endpoint}/${row.id}`);
                this.notice = `${config.label(row)} berhasil dihapus.`;
                await this.load();
            } catch (e) {
                this.error = e.response?.data?.message || 'Data gagal dihapus.';
            }
        },
    };
}
</script>
@endsection
