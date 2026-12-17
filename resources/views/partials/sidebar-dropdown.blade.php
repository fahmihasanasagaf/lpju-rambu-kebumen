{{--
    Menu sidebar bersubmenu. $links: [[teks, nilai], ...] menuju {$url}?{$param}={nilai}; $default = nilai bila parameter kosong.
    Halaman yang mengganti pilihan lewat history.replaceState mengirim event "url-changed" agar submenu aktif ikut berganti.
--}}
<div x-data="{ open: @js($active), search: location.search }" @url-changed.window="search = location.search">
    <button type="button" @click="open = !open" :aria-expanded="open.toString()" @class(['side-link w-full', 'side-link--active' => $active])>
        <svg class="h-5 w-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $icon }}" /></svg>
        <span class="flex-1 text-left">{{ $label }}</span>
        <svg class="h-4 w-4 transition-transform" :class="open && 'rotate-180'" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6" /></svg>
    </button>
    <div x-show="open" x-cloak class="ml-8 mt-1 space-y-1 border-l border-border pl-3">
        @foreach ($links as [$text, $value])
            <a href="{{ $url }}?{{ $param }}={{ $value }}" class="block rounded-lg px-3 py-2 text-sm transition-colors hover:bg-slate-100"
               :class="@js($active) && (new URLSearchParams(search).get(@js($param)) ?? @js($default)) === @js($value) ? 'bg-slate-100 font-semibold text-navy-900' : 'text-slate-600'">{{ $text }}</a>
        @endforeach
    </div>
</div>
