{{--
    Pilihan status aset berupa tiga tombol berwarna.
    <x-status-pilihan model="form.status" />
--}}
@props(['model', 'id' => 'status'])

<fieldset {{ $attributes }}>
    <legend class="field-label">Kondisi sekarang</legend>
    <div class="grid grid-cols-3 gap-2">
        @foreach (['baik' => 'has-checked:border-teal-600 has-checked:bg-teal-50 has-checked:text-teal-800', 'rusak' => 'has-checked:border-red-500 has-checked:bg-red-50 has-checked:text-red-700', 'perbaikan' => 'has-checked:border-amber-500 has-checked:bg-amber-50 has-checked:text-amber-800'] as $status => $warna)
            <label class="flex h-11 cursor-pointer items-center justify-center rounded-lg border border-border text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 has-focus-visible:ring-2 has-focus-visible:ring-teal-500 has-focus-visible:ring-offset-2 {{ $warna }}">
                <input type="radio" name="{{ $id }}" value="{{ $status }}" x-model="{{ $model }}" class="sr-only">{{ ucfirst($status) }}
            </label>
        @endforeach
    </div>
</fieldset>
