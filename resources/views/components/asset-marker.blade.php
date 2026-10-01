<script>
    window.assetSignKind = function (value) {
        const text = String(value || '').toLowerCase();
        if (text.includes('peringatan') || text.includes('warning')) return 'warning';
        if (text.includes('larangan') || text.includes('prohibition') || text.includes('dilarang')) return 'prohibition';
        if (text.includes('perintah') || text.includes('command') || text.includes('wajib')) return 'command';
        return 'guide';
    };

    window.assetMarkerIcon = function (asset) {
        const broken = (asset.status || '') === 'rusak';
        if (asset.type === 'lpju') {
            const glowId = /^\d+$/.test(String(asset.id ?? '')) ? `lpju-glow-lpju-${asset.id}` : null;
            const defs = glowId
                ? `<defs><radialGradient id="${glowId}" cx="50%" cy="50%"><stop offset="0" stop-color="#99f6e4" stop-opacity=".65"/><stop offset="1" stop-color="#14b8a6" stop-opacity="0"/></radialGradient></defs>`
                : '';
            const glow = glowId ? `<ellipse cx="42" cy="20" rx="16" ry="13" fill="url(#${glowId})"/>` : '';
            return window.Leaflet.divIcon({
                className: 'asset-marker-icon', iconSize: [58, 76], iconAnchor: [29, 72], popupAnchor: [0, -68],
                html: `<div class="asset-marker asset-marker--lpju ${broken ? 'asset-marker--broken' : ''}">
                    <svg width="58" height="76" viewBox="0 0 58 76" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        ${defs}
                        <ellipse cx="31" cy="71" rx="17" ry="4" fill="#0f172a" opacity=".24"/>
                        <polygon points="25,18 33,20 33,69 25,72" fill="#0f766e"/><polygon points="25,18 18,21 18,69 25,72" fill="#14b8a6"/>
                        <path d="M25 20 C25 12 34 10 43 14 L43 18 C35 15 30 17 30 23" fill="none" stroke="#0f766e" stroke-width="4" stroke-linecap="round"/>
                        <path d="M39 14 L48 17 L42 22 L35 19 Z" fill="#334155"/>${glow}
                        <ellipse cx="42" cy="19" rx="5" ry="3" fill="${broken ? '#94a3b8' : '#ccfbf1'}"/>
                    </svg>
                </div>`,
            });
        }

        const kind = window.assetSignKind(asset.jenis_rambu);

        // Rambu: papan persegi panjang (portrait) di atas tiang pendek.
        // Papan selalu amber #f59e0b agar sejajar dengan legenda dan chip status.
        const board = '<rect x="13" y="3" width="32" height="40" rx="3" fill="#f59e0b" stroke="#92400e" stroke-width="3"/>';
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
            html: `<div class="asset-marker asset-marker--rambu-${kind} ${broken ? 'asset-marker--broken' : ''}">
                <svg width="58" height="70" viewBox="0 0 58 70" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <ellipse cx="29" cy="65" rx="15" ry="3.5" fill="#0f172a" opacity=".24"/>
                    <polygon points="28,39 24,40 24,61 28,64" fill="#f59e0b"/>
                    <polygon points="28,39 34,40 34,61 28,64" fill="#92400e"/>
                    ${board}
                    ${glyphs[kind]}
                </svg>
            </div>`,
        });
    };
</script>
