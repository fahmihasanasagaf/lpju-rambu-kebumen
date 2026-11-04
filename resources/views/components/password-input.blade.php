{{--
    Kolom kata sandi dengan tombol tampilkan/sembunyikan.

    <x-password-input id="password" label="Kata sandi" model="password" autocomplete="current-password" error="fieldErrors.password" />
--}}
@props([
    'id',
    'label',
    'model',
    'autocomplete' => 'current-password',
    'hint' => null,
    'error' => null,
    'required' => true,
])

<div x-data="{ visible: false }">
    <label for="{{ $id }}" class="field-label">{{ $label }}</label>
    <div class="password-field">
        <input id="{{ $id }}" :type="visible ? 'text' : 'password'" x-model="{{ $model }}" autocomplete="{{ $autocomplete }}" @if ($required) required @endif {{ $attributes->merge(['class' => 'field-input password-field__input']) }} @if ($error) :aria-invalid="Boolean({{ $error }})" @endif>
        <button type="button" class="password-field__toggle" @click="visible = !visible" :aria-pressed="visible.toString()" :aria-label="visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" x-text="visible ? 'Sembunyikan' : 'Tampilkan'">Tampilkan</button>
    </div>
    @if ($hint)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @if ($error)
        <p x-cloak x-show="{{ $error }}" class="field-error" x-text="{{ $error }}"></p>
    @endif
</div>
