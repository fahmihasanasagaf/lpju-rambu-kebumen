<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Apil;
use App\Models\Lpju;
use App\Models\Rambu;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Response;

class QrCodeController extends Controller
{
    /** Lebar ruang logo di tengah QR stiker, dalam modul. */
    private const STICKER_LOGO_MODULES = 11;

    public function lpju(string $id): Response
    {
        $asset = Lpju::findOrFail($id);

        return $this->render(self::destinationUrl('lpju', $asset->id));
    }

    public function rambu(string $id): Response
    {
        $asset = Rambu::findOrFail($id);

        return $this->render(self::destinationUrl('rambu', $asset->id));
    }

    public function apil(string $id): Response
    {
        return $this->render(self::destinationUrl('apil', Apil::findOrFail($id)->id));
    }

    public function lpjuSticker(string $id): Response
    {
        $asset = Lpju::findOrFail($id);

        return $this->sticker('lpju', $asset->id, $asset->qr_code);
    }

    public function rambuSticker(string $id): Response
    {
        $asset = Rambu::findOrFail($id);

        return $this->sticker('rambu', $asset->id, $asset->qr_code);
    }

    public function apilSticker(string $id): Response
    {
        $asset = Apil::findOrFail($id);

        return $this->sticker('apil', $asset->id, $asset->qr_code);
    }

    /**
     * Pengaturan QR stiker: koreksi kesalahan H dengan ruang kosong di tengah untuk logo Dishub.
     */
    public static function stickerQrOptions(): QROptions
    {
        $options = new QROptions;
        $options->outputInterface = QRMarkupSVG::class;
        $options->outputBase64 = false;
        $options->svgAddXmlHeader = false;
        $options->eccLevel = EccLevel::H;
        $options->quietzoneSize = 2;
        $options->addLogoSpace = true;
        $options->logoSpaceWidth = self::STICKER_LOGO_MODULES;
        $options->logoSpaceHeight = self::STICKER_LOGO_MODULES;
        $options->drawLightModules = false;
        $options->connectPaths = true;

        return $options;
    }

    public static function destinationUrl(string $type, int $id): string
    {
        return url('/aduan').'?'.http_build_query(['asset_type' => $type, 'asset_id' => $id]);
    }

    /**
     * Stiker 8x8 cm siap tempel: ajakan melapor, logo Kebumen & Dishub, QR berlogo, dan kode aset.
     * QR memakai koreksi kesalahan H dengan ruang logo kosong di tengah agar tetap terbaca.
     */
    private function sticker(string $type, int $id, ?string $qrCode): Response
    {
        $options = self::stickerQrOptions();

        $qr = new QRCode($options);
        $qr->addByteSegment(self::destinationUrl($type, $id));
        $matrix = $qr->getQRMatrix();
        $qrSvg = (new QRMarkupSVG($options, $matrix))->dump();

        $code = $qrCode ?: strtoupper($type).'-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
        $svg = view('qr.sticker', [
            'code' => $code,
            'qrSvg' => $qrSvg,
            'modules' => $matrix->getSize(),
            'logoModules' => self::STICKER_LOGO_MODULES,
            'kebumenLogo' => $this->dataUri('images/logo-kabupaten-kebumen-sm.png'),
            'dishubLogo' => $this->dataUri('images/logo-dishub-sm.png'),
        ])->render();

        // no-cache + ETag: browser selalu menanyakan versi terbaru, tetapi cukup 304 bila stiker tidak berubah.
        $response = response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, no-cache',
            'Content-Disposition' => 'inline; filename="stiker-'.preg_replace('/[^A-Za-z0-9-]/', '', $code).'.svg"',
        ])->setEtag(hash('sha256', $svg));
        $response->isNotModified(request());

        return $response;
    }

    private function dataUri(string $publicPath): string
    {
        return 'data:image/png;base64,'.base64_encode((string) file_get_contents(public_path($publicPath)));
    }

    private function render(string $url): Response
    {
        $options = new QROptions;
        $options->outputInterface = QRMarkupSVG::class;
        $options->outputBase64 = false;
        $svg = (new QRCode($options))->render($url);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=3600',
            'Content-Disposition' => 'inline',
        ]);
    }
}
