{{-- Antrean aduan per tahap. Membaca `work`, `loadingWork`, dan helper dari komponen induk. --}}
<section class="admin-card dash-queue" aria-labelledby="antrean-aduan-judul">
    <header class="admin-card__head">
        <h3 id="antrean-aduan-judul" class="admin-card__title">Antrean aduan</h3>
        <a href="{{ route('complaints.index') }}" class="admin-card__link">Semua aduan</a>
        <p class="admin-card__hint">Aduan terbaru tampil paling atas. Klik untuk menindaklanjuti.</p>
    </header>
    <div class="dash-queue__lanes">
        <template x-for="lane in queueLanes" :key="lane.key">
            <div class="dash-lane" :class="`dash-lane--${lane.key}`">
                <div class="dash-lane__head">
                    <span class="dash-lane__title" x-text="lane.title"></span>
                    <span class="dash-lane__count" x-text="loadingWork ? '-' : number(work.aduan[lane.key])"></span>
                </div>
                <p class="dash-lane__hint" x-text="lane.hint"></p>
                <ul class="dash-lane__list" :class="laneLoading[lane.key] && 'opacity-50'" :aria-busy="laneLoading[lane.key].toString()">
                    <template x-for="item in work.queue[lane.key]" :key="item.id">
                        <li>
                            <a :href="`{{ url('/complaints') }}/${item.id}`" class="dash-ticket">
                                <span class="dash-ticket__top">
                                    <strong x-text="complaintCode(item.id)"></strong>
                                    <span class="dash-ticket__age" :class="item.umur_hari >= 3 && 'is-late'" x-text="ageLabel(item.umur_hari)"></span>
                                </span>
                                <span class="dash-ticket__asset" x-text="`${item.aset_kode}, ${categoryLabel(item.kategori)}`"></span>
                                <span class="dash-ticket__address" x-text="item.alamat || '-'"></span>
                                <span x-show="item.penanggung_jawab" class="dash-ticket__address" x-text="`Diperbaiki oleh ${item.penanggung_jawab}`"></span>
                            </a>
                        </li>
                    </template>
                </ul>
                <div x-show="loadingWork" class="admin-skeleton dash-lane__skeleton"></div>
                <p x-cloak x-show="!loadingWork && !work.queue[lane.key].length" class="dash-lane__empty">Tidak ada antrean.</p>
                <x-pagination page="lanePages[lane.key]" last="laneLast(lane.key)" loading="laneLoading[lane.key]" go="loadLane(lane.key, $page)" compact />
            </div>
        </template>
    </div>
</section>
