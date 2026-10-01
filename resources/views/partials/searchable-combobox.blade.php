@once
    <script>
        /*
         * Searchable combobox that reuses the existing desa pattern:
         * same .desa-* markup/CSS, role=combobox + listbox ARIA, and
         * ArrowDown/ArrowUp/Enter/Escape keyboard handling.
         *
         * Emits `lookup-selected` so the parent form (which builds its own
         * FormData) can copy the value into its model.
         */
        function searchableCombobox({ id, field, label, items, value }) {
            return {
                id, field, label, items, value,
                search: '', open: false, activeIndex: -1,
                get options() {
                    return (this.items || []).map((item) => ({
                        value: String(item?.value ?? item ?? ''),
                        label: String(item?.label ?? item ?? ''),
                    }));
                },
                get selectedItem() { return this.options.find((option) => option.value === String(this.value ?? '')) || null; },
                get filteredOptions() {
                    const query = this.search.trim().toLowerCase();
                    return this.options.filter((option) => option.label.toLowerCase().includes(query));
                },
                get activeDescendant() {
                    const option = this.filteredOptions[this.activeIndex];
                    return option ? `${this.id}-option-${option.value}` : '';
                },
                init() {
                    this.search = this.selectedItem?.label || '';
                    // Lookups load after init; keep the input showing the chosen label.
                    this.$watch('selectedItem', (item) => {
                        if (!this.open) this.search = item?.label || '';
                    });
                },
                openList() {
                    this.open = true;
                    const selectedIndex = this.filteredOptions.findIndex((option) => option.value === String(this.value ?? ''));
                    this.activeIndex = selectedIndex >= 0 ? selectedIndex : (this.filteredOptions.length ? 0 : -1);
                },
                closeList() {
                    this.open = false;
                    this.activeIndex = -1;
                    this.search = this.selectedItem?.label || '';
                },
                emit() {
                    this.$dispatch('lookup-selected', { field: this.field, value: this.value });
                },
                select(option) {
                    this.value = option.value;
                    this.closeList();
                    this.emit();
                },
                keydown(event) {
                    if (event.key === 'Escape') { this.closeList(); return; }
                    if (!this.open && ['ArrowDown', 'Enter'].includes(event.key)) {
                        this.openList();
                        event.preventDefault();
                        return;
                    }
                    if (event.key === 'ArrowDown') {
                        this.activeIndex = Math.min(this.activeIndex + 1, this.filteredOptions.length - 1);
                        event.preventDefault();
                    } else if (event.key === 'ArrowUp') {
                        this.activeIndex = Math.max(this.activeIndex - 1, 0);
                        event.preventDefault();
                    } else if (event.key === 'Enter' && this.filteredOptions[this.activeIndex]) {
                        this.select(this.filteredOptions[this.activeIndex]);
                        event.preventDefault();
                    }
                },
                clear() {
                    this.value = '';
                    this.closeList();
                    this.emit();
                },
            };
        }
    </script>
@endonce

<div class="relative z-20" x-data="searchableCombobox({ id: @js($id), field: @js($field), label: @js($label), items: {{ $itemsExpression }}, value: {{ $valueExpression }})" x-init="init()" @click.outside="closeList()">
    <label for="{{ $id }}" class="field-label">{{ $label }} @if (! empty($required))<span class="text-red-500">*</span>@endif</label>
    <input type="hidden" name="{{ $field }}" :value="value">
    <div class="relative">
        <input id="{{ $id }}" type="text" x-model="search" @input="open = true; activeIndex = filteredOptions.length ? 0 : -1" @focus="openList()" @keydown="keydown($event)" role="combobox" :aria-expanded="open.toString()" aria-haspopup="listbox" aria-autocomplete="list" aria-controls="{{ $id }}-options" :aria-activedescendant="activeDescendant" class="field-input pr-20" placeholder="{{ $placeholder }}" autocomplete="off">
        <button type="button" x-show="value" @click="clear()" class="desa-clear" aria-label="Hapus pilihan {{ strtolower($label) }}">Hapus</button>
        <button type="button" @click="open ? closeList() : openList()" class="desa-toggle" aria-label="Buka pilihan {{ strtolower($label) }}" :aria-expanded="open.toString()">⌄</button>
    </div>
    <div x-cloak x-show="open" id="{{ $id }}-options" role="listbox" class="desa-options">
        <template x-for="(option, index) in filteredOptions" :key="option.value">
            <button type="button" :id="`${id}-option-${option.value}`" role="option" :aria-selected="option.value === String(value ?? '')" @mouseenter="activeIndex = index" @click="select(option)" :class="activeIndex === index ? 'desa-option--active' : ''" class="desa-option">
                <span x-text="option.label"></span>
            </button>
        </template>
        <p x-show="filteredOptions.length === 0" class="desa-empty">Pilihan tidak ditemukan</p>
    </div>
    @if (! empty($errorExpression))
        <p x-show="{{ $errorExpression }}" class="field-error" x-text="{{ $errorExpression }}"></p>
    @endif
</div>
