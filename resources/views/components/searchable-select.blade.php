{{--
    Pilihan dengan pencarian (pengganti Select2), dipakai untuk desa, sumber dana, kecamatan, dll.

    <x-searchable-select id="desa" label="Desa" model="form.desa_id" options="desaOptions" required error="fieldErrors.desa_id" />

    - model:   properti Alpine milik induk yang menyimpan nilai terpilih (dua arah lewat x-modelable).
    - options: ekspresi Alpine berisi daftar { value, label }; boleh berubah setelah data dimuat.
    - error:   ekspresi Alpine berisi pesan error (opsional).
--}}
@props([
    'id',
    'label',
    'model',
    'options',
    'placeholder' => 'Cari...',
    'required' => false,
    'error' => null,
    'emptyText' => 'Pilihan tidak ditemukan',
    'clearable' => true,
])

@once
    <script>
        function searchableSelect(source, id) {
            return {
                value: '',
                query: '',
                open: false,
                active: -1,
                get items() {
                    return (source() || []).map((item) => ({ value: String(item.value ?? ''), label: String(item.label ?? '') }));
                },
                get selected() { return this.items.find((item) => item.value === String(this.value ?? '')) || null; },
                get matches() {
                    const term = this.query.trim().toLowerCase();
                    // Saat dibuka tanpa mengetik, tampilkan semua pilihan, bukan hanya label yang sedang terpilih.
                    if (!term || (this.selected && term === this.selected.label.toLowerCase())) return this.items;
                    return this.items.filter((item) => item.label.toLowerCase().includes(term));
                },
                get activeId() { const item = this.matches[this.active]; return item ? `${id}-option-${item.value}` : ''; },
                init() {
                    this.query = this.selected?.label || '';
                    // Pilihan dimuat belakangan, atau nilai diubah induk: label di kolom ikut menyesuaikan.
                    this.$watch('selected', (item) => { if (!this.open) this.query = item?.label || ''; });
                },
                show() {
                    this.open = true;
                    const index = this.matches.findIndex((item) => item.value === String(this.value ?? ''));
                    this.active = index >= 0 ? index : (this.matches.length ? 0 : -1);
                },
                close() {
                    this.open = false;
                    this.active = -1;
                    this.query = this.selected?.label || '';
                },
                choose(item) {
                    this.value = item.value;
                    this.close();
                },
                clear() {
                    this.value = '';
                    this.query = '';
                    this.open = false;
                },
                keydown(event) {
                    if (event.key === 'Escape') { this.close(); return; }
                    if (!this.open && ['ArrowDown', 'Enter'].includes(event.key)) { this.show(); event.preventDefault(); return; }
                    if (event.key === 'ArrowDown') { this.active = Math.min(this.active + 1, this.matches.length - 1); event.preventDefault(); }
                    if (event.key === 'ArrowUp') { this.active = Math.max(this.active - 1, 0); event.preventDefault(); }
                    if (event.key === 'Enter' && this.matches[this.active]) { this.choose(this.matches[this.active]); event.preventDefault(); }
                },
            };
        }
    </script>
@endonce

{{-- Yang sedang terbuka selalu di atas kolom lain (tetap di bawah header lengket z-50), agar daftar pilihannya tidak tertutup. --}}
<div {{ $attributes->merge(['class' => 'relative z-20']) }} :style="open ? 'z-index: 45' : ''" x-data="searchableSelect(() => {{ $options }}, @js($id))" x-modelable="value" x-model="{{ $model }}" @click.outside="close()" @keydown.escape="close()">
    <label for="{{ $id }}" class="field-label">{{ $label }} @if ($required)<span class="text-red-500">*</span>@endif</label>
    <div class="relative">
        <input id="{{ $id }}" type="text" x-model="query" @focus="show()" @input="open = true; active = matches.length ? 0 : -1" @keydown="keydown($event)" role="combobox" :aria-expanded="open.toString()" aria-haspopup="listbox" aria-autocomplete="list" aria-controls="{{ $id }}-options" :aria-activedescendant="activeId" class="field-input pr-20" placeholder="{{ $placeholder }}" autocomplete="off" @if ($required) aria-required="true" @endif>
        @if ($clearable)
            <button type="button" x-show="value" @click="clear()" class="desa-clear" aria-label="Hapus pilihan {{ strtolower($label) }}">Hapus</button>
        @endif
        <button type="button" @click="open ? close() : show()" class="desa-toggle" aria-label="Buka pilihan {{ strtolower($label) }}" :aria-expanded="open.toString()"><svg class="mx-auto h-4 w-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6" /></svg></button>
    </div>
    <div x-cloak x-show="open" id="{{ $id }}-options" role="listbox" class="desa-options">
        <template x-for="(item, index) in matches" :key="item.value">
            <button type="button" :id="`{{ $id }}-option-${item.value}`" role="option" :aria-selected="item.value === String(value ?? '')" @mouseenter="active = index" @click="choose(item)" :class="active === index && 'desa-option--active'" class="desa-option">
                <span x-text="item.label"></span>
            </button>
        </template>
        <p x-show="!matches.length" class="desa-empty">{{ $emptyText }}</p>
    </div>
    @if ($error)
        <p x-show="{{ $error }}" class="field-error" x-text="{{ $error }}"></p>
    @endif
</div>
