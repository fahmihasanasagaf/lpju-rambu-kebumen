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

<template x-if="item">
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-border bg-white p-5 shadow-sm']) }}>
    <p class="font-semibold text-navy-900">Stiker QR</p>
    <p class="mt-1 text-xs text-slate-600">Tempel di tiang agar warga bisa melapor. Ukuran 8 x 8 cm.</p>
    <img :src="stickerUrl()" :alt="`Stiker lapor aset ${item?.qr_code || code(item)}`" class="mx-auto mt-4 h-56 w-56 rounded-xl shadow-sm" loading="lazy" x-on:error="qrError = 'QR gagal dimuat. Coba muat ulang halaman.'">
    <p x-show="qrError" class="mt-2 text-center text-xs text-red-600" x-text="qrError"></p>
    <x-button variant="primary" @click="printQr()" class="mt-4 w-full">Cetak stiker</x-button>
    <div class="mt-2 grid grid-cols-2 gap-2">
        <x-button class="bg-white" @click="downloadQr()" ::disabled="downloadingQr" x-text="downloadingQr ? 'Menyiapkan...' : 'Unduh PNG'">Unduh PNG</x-button>
        <x-button class="bg-white" @click="downloadSvg()">Unduh SVG</x-button>
    </div>
    <p class="mt-2 text-xs text-slate-600">PNG untuk dikirim lewat WhatsApp, SVG untuk percetakan.</p>
</div>
</template>
