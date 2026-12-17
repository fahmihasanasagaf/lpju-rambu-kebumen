{{--
    Kotak angka di dashboard: judul, angka besar, ikon berwarna solid, dan keterangan di bawah garis. Dengan href bisa diklik.

    <x-angka judul="Aset rusak" icon="rusak" warna="critical" memuat="loading" nilai="number(brokenAssets)" ket="`dari ${number(totalAssets)} aset`" href="..." />
    warna: default | critical | warning | good
    memuat, nilai, ket: ekspresi Alpine.
--}}
@props(['judul', 'icon', 'memuat', 'nilai', 'ket', 'warna' => 'default', 'href' => null])

@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if ($href) href="{{ $href }}" @endif class="admin-kpi admin-kpi--{{ $warna }}">
    <span class="admin-kpi__icon"><x-ikon :nama="$icon" /></span>
    <p class="admin-kpi__label">{{ $judul }}</p>
    <p class="admin-kpi__value"><span x-show="!{{ $memuat }}" x-text="{{ $nilai }}"></span><span x-show="{{ $memuat }}" class="admin-skeleton admin-skeleton--value"></span></p>
    <p class="admin-kpi__meta" x-text="{{ $memuat }} ? 'Memuat...' : ({{ $ket }})"></p>
</{{ $tag }}>
