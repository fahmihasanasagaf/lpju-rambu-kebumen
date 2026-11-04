{{--
    Navigasi halaman untuk daftar yang dimuat lewat API berhalaman (Laravel paginate).

    <x-pagination />                                  memakai page, lastPage, loading, dan goto() milik induk
    <x-pagination page="lane.page" last="lane.last" go="loadLane(lane, $page)" compact />

    - go: ekspresi pemanggil; `$page` diganti nomor halaman tujuan. Bila hanya nama fungsi, dipanggil fn(halaman).
--}}
@props([
    'page' => 'page',
    'last' => 'lastPage',
    'loading' => 'loading',
    'go' => 'goto',
    'compact' => false,
])

@php
    $call = fn (string $target): string => str_contains($go, '$page') ? str_replace('$page', $target, $go) : "{$go}({$target})";
@endphp

@once
    <script>
        // Halaman pertama, terakhir, dan halaman di sekitar halaman aktif; sisanya diringkas jadi "…".
        function paginationPages(page, last) {
            const pages = [];
            for (let number = 1; number <= last; number++) {
                if (number === 1 || number === last || Math.abs(number - page) <= 1) pages.push(number);
                else if (pages[pages.length - 1] !== '…') pages.push('…');
            }
            return pages;
        }
    </script>
@endonce

<nav x-show="{{ $last }} > 1" x-cloak {{ $attributes->class(['pagination', 'pagination--compact' => $compact]) }} aria-label="Navigasi halaman">
    <button type="button" class="pagination__step" :disabled="{{ $page }} <= 1 || {{ $loading }}" @click="{{ $call("{$page} - 1") }}" aria-label="Halaman sebelumnya">
        <span aria-hidden="true">‹</span>@unless ($compact)<span class="pagination__step-label">Sebelumnya</span>@endunless
    </button>
    @if ($compact)
        <span class="pagination__summary" x-text="`${ {{ $page }} } / ${ {{ $last }} }`"></span>
    @else
        <span class="pagination__summary pagination__summary--mobile" x-text="`Halaman ${ {{ $page }} } dari ${ {{ $last }} }`"></span>
        <span class="pagination__pages">
            <template x-for="(pageNumber, pageIndex) in paginationPages({{ $page }}, {{ $last }})" :key="pageIndex">
                <span>
                    <button x-show="pageNumber !== '…'" type="button" class="pagination__page" :class="pageNumber === {{ $page }} && 'is-current'" :aria-current="pageNumber === {{ $page }} ? 'page' : null" :disabled="{{ $loading }}" @click="pageNumber !== {{ $page }} && {{ $call('pageNumber') }}" x-text="pageNumber"></button>
                    <span x-show="pageNumber === '…'" class="pagination__gap" aria-hidden="true">…</span>
                </span>
            </template>
        </span>
    @endif
    <button type="button" class="pagination__step" :disabled="{{ $page }} >= {{ $last }} || {{ $loading }}" @click="{{ $call("{$page} + 1") }}" aria-label="Halaman berikutnya">
        @unless ($compact)<span class="pagination__step-label">Berikutnya</span>@endunless<span aria-hidden="true">›</span>
    </button>
</nav>
