{{--
    Kartu kode aset dengan pratinjau stiker QR dan tombol cetak/unduh, dipakai di detail LPJU, Rambu, dan APIL.

    <x-asset-sticker />   lalu sebarkan ...assetStickerActions('lpju') ke data Alpine induk.

    Induk wajib punya `item` (aset dari API) dan `code(item)`.
--}}
@once
    <script>
        function assetStickerActions(type) {
            const version = @js((string) filemtime(resource_path('views/qr/sticker.blade.php')));
            // 80 mm pada 600 dpi, cukup tajam untuk dicetak ulang dari file PNG.
            const pngSize = 1890;

            return {
                qrError: '',
                downloadingQr: false,
                stickerUrl() { return `/assets/${type}/${this.item?.id}/qr/stiker?v=${version}`; },
                stickerName(extension) { return `stiker-${this.item?.qr_code || this.code(this.item)}.${extension}`; },
                printQr() {
                    const sticker = window.open(this.stickerUrl(), '_blank');
                    sticker?.addEventListener('load', () => sticker.print());
                },
                downloadSvg() {
                    const link = document.createElement('a');
                    link.href = this.stickerUrl();
                    link.download = this.stickerName('svg');
                    link.click();
                },
                async downloadQr() {
                    this.downloadingQr = true;
                    let svgUrl = null;
                    try {
                        const svg = await (await fetch(this.stickerUrl())).text();
                        const sized = svg.replace('width="80mm" height="80mm"', `width="${pngSize}" height="${pngSize}"`);
                        svgUrl = URL.createObjectURL(new Blob([sized], { type: 'image/svg+xml' }));
                        const image = new Image();
                        image.src = svgUrl;
                        await image.decode();
                        const canvas = document.createElement('canvas');
                        canvas.width = canvas.height = pngSize;
                        canvas.getContext('2d').drawImage(image, 0, 0, pngSize, pngSize);
                        const blob = await new Promise((resolve, reject) => canvas.toBlob((png) => png ? resolve(png) : reject(new Error('png')), 'image/png'));
                        const link = document.createElement('a');
                        link.href = URL.createObjectURL(blob);
                        link.download = this.stickerName('png');
                        link.click();
                        setTimeout(() => URL.revokeObjectURL(link.href), 1000);
                    } catch {
                        // Peramban yang gagal mengubah SVG ke PNG tetap mendapat file SVG.
                        this.downloadSvg();
                    } finally {
                        if (svgUrl) URL.revokeObjectURL(svgUrl);
                        this.downloadingQr = false;
                    }
                },
            };
        }
    </script>
@endonce

<div {{ $attributes->merge(['class' => 'mb-5 rounded-xl border border-teal-100 bg-teal-50 p-4']) }}>
    <p class="detail-label">Kode aset</p>
    <p class="mt-1 text-lg font-semibold text-navy-900" x-text="item?.qr_code || code(item)"></p>
    <div class="mt-3 flex flex-wrap gap-2">
        <button type="button" @click="printQr()" class="action-button">Cetak stiker</button>
        <button type="button" @click="downloadQr()" :disabled="downloadingQr" class="action-button-primary" x-text="downloadingQr ? 'Menyiapkan...' : 'Unduh PNG'">Unduh PNG</button>
        <button type="button" @click="downloadSvg()" class="action-button">Unduh SVG</button>
    </div>
    <p class="mt-2 text-xs text-slate-600">Stiker 8 x 8 cm. PNG untuk dikirim lewat WhatsApp, SVG untuk percetakan.</p>
    <div class="mt-3 flex justify-center">
        <img :src="stickerUrl()" :alt="`Stiker lapor aset ${item?.qr_code || code(item)}`" class="h-64 w-64 rounded-xl shadow-sm" loading="lazy" x-on:error="qrError = 'QR gagal dimuat. Coba muat ulang halaman.'">
    </div>
    <p x-show="qrError" class="mt-2 text-center text-xs text-red-600" x-text="qrError"></p>
</div>
