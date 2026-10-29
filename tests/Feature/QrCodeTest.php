<?php

namespace Tests\Feature;

use App\Http\Controllers\Web\QrCodeController;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\Rambu;
use App\Models\SumberDana;
use App\Models\User;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $kecamatan = Kecamatan::first() ?: Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        Desa::first() ?: Desa::create(['kd_kec' => $kecamatan->kode, 'kd_desa' => '001', 'desa' => 'Kebumen']);
        SumberDana::first() ?: SumberDana::create(['nama_sumber' => 'APBD']);
    }

    public function test_lpju_qr_endpoint_returns_svg_without_authentication(): void
    {
        $asset = $this->lpju();

        $response = $this->get(route('assets.lpju.qr', $asset));

        $response->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertHeader('Content-Disposition', 'inline')
            ->assertSee('<svg', false)
            ->assertDontSee('<!DOCTYPE html>', false)
            ->assertDontSee('Bearer', false)
            ->assertDontSee('Unauthenticated', false);
    }

    public function test_rambu_qr_endpoint_returns_svg_without_authentication(): void
    {
        $asset = Rambu::create([
            'desa_id' => Desa::first()->id, 'sumber_dana_id' => SumberDana::first()->id,
            'jenis_rambu' => 'Peringatan', 'alamat' => 'Jalan Kebumen',
            'latitude' => '-7.678600', 'longitude' => '109.656500', 'status' => 'baik',
            'petugas_id' => User::factory()->create(['role' => 'operator'])->id,
        ]);

        $response = $this->get(route('assets.rambu.qr', $asset));

        $response->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertSee('<svg', false)
            ->assertDontSee('<!DOCTYPE html>', false);
    }

    public function test_unknown_asset_qr_returns_not_found(): void
    {
        $this->get('/assets/lpju/999999/qr')->assertNotFound();
        $this->get('/assets/rambu/999999/qr')->assertNotFound();
    }

    public function test_sticker_is_a_valid_svg_with_call_to_action_logos_and_escaped_code(): void
    {
        $asset = $this->lpju();
        $asset->update(['qr_code' => 'LPJU-<script>']);

        $response = $this->get(route('assets.lpju.qr.sticker', $asset))->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertSee('Lampu padam atau rambu rusak?')
            ->assertSee('Pindai untuk melapor')
            ->assertSee('Kabupaten Kebumen')
            ->assertSee('width="80mm" height="80mm"', false)
            ->assertSee('LPJU-&lt;script&gt;', false)
            ->assertDontSee('LPJU-<script>', false);

        $this->assertSame(3, preg_match_all('/<image [^>]*href="data:image\/png;base64,/', $response->getContent()), 'Kebumen logo, Dishub logo, and the Dishub logo inside the QR.');
        $this->assertNotFalse(simplexml_load_string($response->getContent()), 'The sticker must be well-formed SVG/XML for print shops.');
        $this->assertStringContainsString('stiker-LPJU-script.svg', $response->headers->get('Content-Disposition'));
    }

    public function test_sticker_qr_with_logo_space_still_decodes_to_the_complaint_form(): void
    {
        $asset = $this->lpju();
        $options = QrCodeController::stickerQrOptions();
        $options->outputInterface = QRGdImagePNG::class;
        $options->outputBase64 = false;
        $options->scale = 8;

        $png = (new QRCode($options))->render(QrCodeController::destinationUrl('lpju', $asset->id));
        $decoded = (new QRCode)->readFromBlob($png);

        $this->assertSame(url('/aduan').'?asset_type=lpju&asset_id='.$asset->id, $decoded->data);
    }

    public function test_sticker_is_revalidated_instead_of_cached_stale(): void
    {
        $asset = $this->lpju();

        $first = $this->get(route('assets.lpju.qr.sticker', $asset))->assertOk();
        $this->assertStringContainsString('no-cache', $first->headers->get('Cache-Control'));

        $this->get(route('assets.lpju.qr.sticker', $asset), ['If-None-Match' => $first->headers->get('ETag')])
            ->assertStatus(304);
    }

    public function test_unknown_asset_sticker_returns_not_found(): void
    {
        $this->get('/assets/lpju/999999/qr/stiker')->assertNotFound();
        $this->get('/assets/rambu/999999/qr/stiker')->assertNotFound();
    }

    private function lpju(): Lpju
    {
        return Lpju::create([
            'desa_id' => Desa::first()->id, 'sumber_dana_id' => SumberDana::first()->id,
            'alamat' => 'Jalan Kebumen', 'latitude' => '-7.678600', 'longitude' => '109.656500',
            'status' => 'baik', 'petugas_id' => User::factory()->create(['role' => 'operator'])->id,
        ]);
    }
}
