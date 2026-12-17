{{--
    Kartu titik lokasi di form aset: peta, lokasi saya, link Google Maps, dan koordinat.
    Induk Alpine menyediakan form.latitude/longitude, clearLocation(), useMyLocation(), pakaiLink(), locationError, fieldErrors.

    <x-lokasi-peta id="lpju-location-map" label="LPJU" />
    wajib: false untuk jenis tambahan yang boleh disimpan tanpa titik.
--}}
@props(['id', 'label', 'wajib' => true])

<x-form-section judul="Titik lokasi" :keterangan="'Klik lokasi '.$label.' di peta. Alamat dan desa yang kosong terisi otomatis.'">
    <div id="{{ $id }}" class="isolate h-80 w-full overflow-hidden rounded-xl bg-[#dbe7e5] sm:h-[26rem]"></div>
    <div class="mt-3 flex flex-wrap gap-2">
        <x-button @click="useMyLocation">Gunakan lokasi saya</x-button>
        <x-button @click="clearLocation" x-show="form.latitude || form.longitude">Hapus titik</x-button>
    </div>
    <p x-show="locationError" class="field-error" x-text="locationError"></p>
    @unless ($wajib)
        <p class="mt-3 text-xs text-slate-600">Boleh dikosongkan, tapi aset tanpa titik tidak tampil di peta.</p>
    @endunless
    <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <div class="sm:col-span-2">
            <label for="koordinat-link" class="field-label">Punya link Google Maps? Tempel di sini</label>
            <input id="koordinat-link" type="text" class="field-input" placeholder="https://www.google.com/maps/... atau -7.6786, 109.6565" @change="pakaiLink($event.target)" @paste="setTimeout(() => pakaiLink($event.target))">
        </div>
        @foreach (['latitude' => '-7.6786', 'longitude' => '109.6565'] as $kolom => $contoh)
            <div>
                <label for="{{ $kolom }}" class="field-label">{{ ucfirst($kolom) }} @if ($wajib)<span class="text-red-500">*</span>@endif</label>
                <input id="{{ $kolom }}" x-model="form.{{ $kolom }}" type="text" inputmode="decimal" class="field-input tabular-nums" placeholder="{{ $contoh }}" @required($wajib)>
                <p x-show="fieldErrors.{{ $kolom }}" class="field-error" x-text="fieldErrors.{{ $kolom }}"></p>
            </div>
        @endforeach
    </div>
</x-form-section>
