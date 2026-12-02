<script>
    window.assetSignKind = function (value) {
        const text = String(value || '').toLowerCase();
        if (text.includes('peringatan') || text.includes('warning')) return 'warning';
        if (text.includes('larangan') || text.includes('prohibition') || text.includes('dilarang')) return 'prohibition';
        if (text.includes('perintah') || text.includes('command') || text.includes('wajib')) return 'command';
        return 'guide';
    };

    // Marker berdekatan digabung menjadi satu lingkaran berangka agar ribuan aset tetap ringan.
    // Warna cluster = kondisi terburuk di dalamnya; titik merah = ada aduan baru di dalamnya.
    // Marker anak wajib membawa data asetnya lewat opsi `asset`.
    window.assetClusterLayer = function () {
        const severity = { baik: 0, perbaikan: 1, rusak: 2 };
        const layer = window.Leaflet.markerClusterGroup({
            chunkedLoading: true,
            showCoverageOnHover: false,
            // Klik angka ditangani sendiri di bawah; kipas (spiderfy) bawaan hanya membuka satu kelompok sekaligus.
            zoomToBoundsOnClick: false,
            spiderfyOnMaxZoom: false,
            // Ikon tiang besar (±58×76 px): kipas dibuat lebih lebar agar tiang yang dibuka tidak saling menutupi.
            spiderfyDistanceMultiplier: 2.6,
            // Ikon tiang setinggi ±70 px; radius lebih kecil membuat ikon tetangga menumpuk di atas angka cluster.
            // Mulai zoom 17 semua aset tampil sendiri-sendiri, kecuali yang koordinatnya sama persis (data survei sering
            // mencatat beberapa tiang dari satu posisi): tetap jadi angka agar tidak menumpuk tak terlihat.
            maxClusterRadius: (zoom) => (zoom >= 17 ? 1 : 72),
            iconCreateFunction(cluster) {
                let worst = 'baik';
                let hasNewComplaint = false;
                for (const marker of cluster.getAllChildMarkers()) {
                    const asset = marker.options.asset || {};
                    if ((severity[asset.status] ?? 0) > severity[worst]) worst = asset.status;
                    if (Number(asset.aduan_baru) > 0) hasNewComplaint = true;
                    if (worst === 'rusak' && hasNewComplaint) break;
                }
                const count = cluster.getChildCount();
                const size = count < 10 ? 36 : count < 100 ? 42 : count < 1000 ? 48 : 56;
                const label = count.toLocaleString('id-ID');
                return window.Leaflet.divIcon({
                    className: 'asset-cluster-icon',
                    iconSize: [size, size],
                    html: `<div class="asset-cluster asset-cluster--${worst}" title="${label} aset di area ini, klik untuk memperbesar"><span>${label}</span>${hasNewComplaint ? '<i class="asset-cluster__badge" aria-hidden="true"></i>' : ''}</div>`,
                });
            },
        });

        // Klik angka: perbesar peta sampai aset di dalamnya terpisah. Kipas dipakai bila peta sudah
        // di zoom maksimum atau semua aset di dalamnya berkoordinat sama persis.
        layer.on('clusterclick clusterkeypress', (event) => {
            if (event.type === 'clusterkeypress' && event.originalEvent?.key !== 'Enter') return;
            const map = layer._map;
            const cluster = event.layer;
            if (!map) return;
            const bounds = cluster.getBounds();
            if (map.getZoom() >= map.getMaxZoom() || bounds.getNorthEast().equals(bounds.getSouthWest())) {
                cluster.spiderfy();
                return;
            }
            const fit = map.getBoundsZoom(cluster.getBounds(), false, window.Leaflet.point(80, 80));
            map.setView(cluster.getLatLng(), Math.min(map.getMaxZoom(), Math.max(map.getZoom() + 1, fit)));
        });

        return layer;
    };

    window.assetMarkerIcon = function (asset) {
        const statusColors = {
            baik: { body: '#0f766e', accent: '#14b8a6', light: '#ccfbf1', glow: '#99f6e4' },
            rusak: { body: '#b91c1c', accent: '#ef4444', light: '#fee2e2', glow: '#fca5a5' },
            perbaikan: { body: '#b45309', accent: '#f59e0b', light: '#fef3c7', glow: '#fcd34d' },
        };
        const status = statusColors[asset.status] ? asset.status : 'baik';
        const colors = statusColors[status];
        // Bulatan merah = aduan warga yang belum dikonfirmasi petugas. Setelah dikonfirmasi,
        // warna marker sendiri yang berubah (rusak, lalu perbaikan, lalu baik).
        const newComplaints = Math.max(0, Number.parseInt(asset.aduan_baru, 10) || 0);
        const complaintClass = newComplaints > 0 ? ' asset-marker--aduan' : '';
        const badge = newComplaints > 0
            ? `<span class="asset-marker__badge" title="${newComplaints} aduan baru belum dikonfirmasi">${newComplaints > 9 ? '9+' : newComplaints}</span>`
            : '';
        if (asset.type === 'lpju') {
            const glowId = /^\d+$/.test(String(asset.id ?? '')) ? `lpju-glow-lpju-${asset.id}` : null;
            const defs = glowId
                ? `<defs><radialGradient id="${glowId}" cx="50%" cy="50%"><stop offset="0" stop-color="${colors.glow}" stop-opacity=".65"/><stop offset="1" stop-color="${colors.accent}" stop-opacity="0"/></radialGradient></defs>`
                : '';
            const glow = glowId ? `<ellipse cx="42" cy="20" rx="16" ry="13" fill="url(#${glowId})"/>` : '';
            // LPJU tenaga surya: panel surya miring di puncak tiang.
            const solar = /surya|solar/i.test(String(asset.jenis_lpju || ''))
                ? '<path d="M24 12 L25 19" stroke="#334155" stroke-width="2.5" stroke-linecap="round"/><polygon points="9,8 29,2 33,10 13,16" fill="#1e3a8a" stroke="#bfdbfe" stroke-width="1.2"/><path d="M14.5 6.4 L18.5 14.4 M20 4.7 L24 12.7 M11 12 L31 6" stroke="#93c5fd" stroke-width="1"/>'
                : '';
            return window.Leaflet.divIcon({
                className: 'asset-marker-icon', iconSize: [58, 76], iconAnchor: [29, 72], popupAnchor: [0, -68],
                html: `<div class="asset-marker asset-marker--lpju${solar ? ' asset-marker--surya' : ''} asset-marker--${status}${complaintClass}">
                    <svg width="58" height="76" viewBox="0 0 58 76" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        ${defs}
                        <ellipse cx="31" cy="71" rx="17" ry="4" fill="#0f172a" opacity=".24"/>
                        <polygon points="25,18 33,20 33,69 25,72" fill="${colors.body}"/><polygon points="25,18 18,21 18,69 25,72" fill="${colors.accent}"/>
                        <path d="M25 20 C25 12 34 10 43 14 L43 18 C35 15 30 17 30 23" fill="none" stroke="${colors.body}" stroke-width="4" stroke-linecap="round"/>
                        <path d="M39 14 L48 17 L42 22 L35 19 Z" fill="#334155"/>${glow}
                        <ellipse cx="42" cy="19" rx="5" ry="3" fill="${colors.light}"/>${solar}
                    </svg>
                    ${badge}
                </div>`,
            });
        }

        if (asset.type === 'apil') {
            // APIL: kotak lampu di atas tiang; warna tiang dan bingkai mengikuti status aset.
            // Jumlah lampu mengikuti jenisnya: tiga warna, dua warna, atau satu warna (warning light, kuning berkedip).
            const jenisApil = String(asset.jenis_apil || '');
            const lamps = /warning|satu warna|kedip/i.test(jenisApil)
                ? { kind: 'warning', html: `<rect x="17" y="16" width="24" height="28" rx="6" fill="#1e293b" stroke="${colors.body}" stroke-width="3"/><circle cx="29" cy="30" r="6.5" fill="#facc15"/><path d="M29 3 V8 M17 7 L20 11 M41 7 L38 11 M12 16 L16 18 M46 16 L42 18" stroke="#f59e0b" stroke-width="2.4" stroke-linecap="round"/>` }
                : /dua warna/i.test(jenisApil)
                    ? { kind: 'dua', html: `<rect x="17" y="12" width="24" height="32" rx="6" fill="#1e293b" stroke="${colors.body}" stroke-width="3"/><circle cx="29" cy="22" r="5" fill="#ef4444"/><circle cx="29" cy="34" r="5" fill="#22c55e"/>` }
                    : { kind: 'tiga', html: `<rect x="17" y="3" width="24" height="41" rx="6" fill="#1e293b" stroke="${colors.body}" stroke-width="3"/><circle cx="29" cy="13" r="4.5" fill="#ef4444"/><circle cx="29" cy="23.5" r="4.5" fill="#facc15"/><circle cx="29" cy="34" r="4.5" fill="#22c55e"/>` };
            return window.Leaflet.divIcon({
                className: 'asset-marker-icon', iconSize: [58, 76], iconAnchor: [29, 72], popupAnchor: [0, -68],
                html: `<div class="asset-marker asset-marker--apil asset-marker--apil-${lamps.kind} asset-marker--${status}${complaintClass}">
                    <svg width="58" height="76" viewBox="0 0 58 76" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <ellipse cx="29" cy="71" rx="15" ry="3.5" fill="#0f172a" opacity=".24"/>
                        <polygon points="29,42 25,43 25,68 29,70" fill="${colors.accent}"/><polygon points="29,42 33,43 33,68 29,70" fill="${colors.body}"/>
                        ${lamps.html}
                    </svg>
                    ${badge}
                </div>`,
            });
        }

        if (String(asset.type || '').startsWith('lain-')) {
            // Jenis aset tambahan (Master data): pin bulat berisi huruf awal nama jenisnya.
            const initial = String(asset.jenis_aset || '?').trim().charAt(0).toUpperCase().replace(/[^A-Z0-9]/, '?');
            return window.Leaflet.divIcon({
                className: 'asset-marker-icon', iconSize: [44, 56], iconAnchor: [22, 54], popupAnchor: [0, -50],
                html: `<div class="asset-marker asset-marker--lain asset-marker--${status}">
                    <svg width="44" height="56" viewBox="0 0 44 56" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <ellipse cx="22" cy="52" rx="10" ry="3" fill="#0f172a" opacity=".24"/>
                        <path d="M22 51 C13 38 5 30 5 20 A17 17 0 0 1 39 20 C39 30 31 38 22 51 Z" fill="${colors.accent}" stroke="${colors.body}" stroke-width="3"/>
                        <circle cx="22" cy="20" r="11" fill="#ffffff"/>
                        <text x="22" y="25" text-anchor="middle" font-family="sans-serif" font-size="14" font-weight="700" fill="${colors.body}">${initial}</text>
                    </svg>
                </div>`,
            });
        }

        const kind = window.assetSignKind(asset.jenis_rambu);

        // Rambu: papan persegi panjang (portrait) di atas tiang pendek.
        // Warna papan mengikuti status aset; glyph di dalam papan tetap dibedakan per jenis rambu.
        const board = `<rect x="13" y="3" width="32" height="40" rx="3" fill="${colors.accent}" stroke="${colors.body}" stroke-width="3"/>`;
        const plate = '<rect x="17.5" y="7.5" width="23" height="31" rx="2" fill="#fffbeb" stroke="#b45309" stroke-width="1.5"/>';

        const glyphs = {
            // Petunjuk arah: panah menyamping, bukan silang plus.
            guide: plate + '<path d="M21 34 L36 19 M27.5 19 H36 V27.5" fill="none" stroke="#78350f" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>',
            // Peringatan: segitiga dengan tanda seru.
            warning: plate + '<path d="M29 14 L37 31 H21 Z" fill="#f59e0b" stroke="#78350f" stroke-width="2.5" stroke-linejoin="round"/><path d="M29 20 V26" stroke="#78350f" stroke-width="2.5" stroke-linecap="round"/><circle cx="29" cy="29.5" r="1.4" fill="#78350f"/>',
            // Larangan: lingkaran bertabung tebal dan palang.
            prohibition: plate + '<circle cx="29" cy="23" r="9" fill="none" stroke="#dc2626" stroke-width="3.5"/><path d="M22.6 29.4 L35.4 16.6" stroke="#dc2626" stroke-width="3.5" stroke-linecap="round"/>',
            // Perintah: panah wajib ke atas, bukan silang plus.
            command: '<rect x="17.5" y="7.5" width="23" height="31" rx="2" fill="#2563eb" stroke="#1e3a8a" stroke-width="1.5"/><path d="M29 33 V17 M21.5 24.5 L29 17 L36.5 24.5" fill="none" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>',
        };

        return window.Leaflet.divIcon({
            className: 'asset-marker-icon', iconSize: [58, 70], iconAnchor: [29, 66], popupAnchor: [0, -62],
            html: `<div class="asset-marker asset-marker--rambu-${kind} asset-marker--${status}${complaintClass}">
                <svg width="58" height="70" viewBox="0 0 58 70" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <ellipse cx="29" cy="65" rx="15" ry="3.5" fill="#0f172a" opacity=".24"/>
                    <polygon points="28,39 24,40 24,61 28,64" fill="${colors.accent}"/>
                    <polygon points="28,39 34,40 34,61 28,64" fill="${colors.body}"/>
                    ${board}
                    ${glyphs[kind]}
                </svg>
                ${badge}
            </div>`,
        });
    };
</script>
