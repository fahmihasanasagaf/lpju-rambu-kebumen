<?php

namespace Tests\Feature;

use Symfony\Component\Process\Process;
use Tests\TestCase;

class LeafletPopupSecurityTest extends TestCase
{
    public function test_asset_map_popup_escapes_api_content_and_rejects_untrusted_photo_urls(): void
    {
        $view = file_get_contents(resource_path('views/partials/asset-map-panel.blade.php'));
        preg_match('/popupHtml\(asset[^)]*\) \{.*?\n            \},/s', $view, $popupMatch);
        preg_match('/escapeHtml\(value\) \{.*?\n            \},/s', $view, $escapeMatch);
        preg_match('/photoUrl\(value\) \{.*?\n            \},/s', $view, $photoMatch);

        $script = 'const component = {'."\n"
            .$escapeMatch[0]."\n"
            .$photoMatch[0]."\n"
            .$popupMatch[0]."\n"
            .'};'
            .'const output = component.popupHtml({type:"rambu",kode:"<img src=x onerror=alert(1)>",alamat:"<script>alert(1)</script>",status:"<b>rusak</b>",jenis_rambu:"<svg onload=alert(1)>",foto:"foto/rambu/test.jpg"});'
            .'const unsafe = component.popupHtml({type:"lpju",kode:"LPJU-1",alamat:"Jalan",status:"baik",foto:"javascript:alert(1)"});'
            .'const complaints = component.popupHtml({type:"lpju",kode:"LPJU-2",alamat:"Jalan",status:"baik",aduan_terbuka:1},[{id:"5\\"><script>x</script>",kategori_aduan:"<img src=x onerror=alert(2)>",status_aduan:"baru",tanggal_aduan:"2026-10-01"}]);'
            .'process.stdout.write(JSON.stringify({output,unsafe,complaints}));';
        $process = new Process(['node', '--input-type=module', '-e', $script]);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $result = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $result['output']);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $result['output']);
        $this->assertStringContainsString('&lt;svg onload=alert(1)&gt;', $result['output']);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $result['output']);
        $this->assertStringContainsString('href="/storage/foto/rambu/test.jpg"', $result['output']);
        $this->assertStringNotContainsString('javascript:', $result['unsafe']);
        $this->assertStringNotContainsString('<a ', $result['unsafe']);
        $this->assertStringContainsString('Aduan warga belum selesai', $result['complaints']);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(2)&gt;', $result['complaints']);
        $this->assertStringNotContainsString('<script>x</script>', $result['complaints']);
        $this->assertStringContainsString('href="/complaints/NaN"', $result['complaints'], 'Non-numeric complaint ids never reach the link.');
    }

    public function test_complaint_create_popup_escapes_api_content(): void
    {
        $script = $this->complaintCreateScript()
            .'let html = "";'
            .'const marker = {bindPopup(value){html=value;return this},on(){return this},addTo(){return this}};'
            .'globalThis.window={Leaflet:{marker(){return marker}},assetMarkerIcon(){return null}};'
            .'const state = complaintCreate();'
            .'state.assetLpjuLayer = {}; state.assetRambuLayer = {};'
            .'state.code = () => "<img src=x onerror=alert(1)>";'
            .'state.renderAssetMarkers([{jenis:"lpju",id:1,latitude:1,longitude:1,qr_code:"<svg onload=alert(1)>",alamat:"<script>alert(1)</script>",status:"<b>rusak</b>"}]);'
            .'process.stdout.write(html);';
        $process = new Process(['node', '--input-type=module', '-e', $script]);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $this->assertStringContainsString('&lt;svg onload=alert(1)&gt;', $process->getOutput());
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $process->getOutput());
        $this->assertStringContainsString('&lt;b&gt;rusak&lt;/b&gt;', $process->getOutput());
        $this->assertStringNotContainsString('<script>alert(1)</script>', $process->getOutput());
    }

    public function test_clicking_a_complaint_map_marker_selects_that_asset(): void
    {
        $script = $this->complaintCreateScript()
            .'const clicks = [];'
            .'const fakeMarker = () => ({bindPopup(){return this},bindTooltip(){return this},on(event, handler){clicks.push(handler);return this},addTo(){return this},setLatLng(){}});'
            .'globalThis.window={Leaflet:{marker: fakeMarker},assetMarkerIcon(){return null},locationMarkerIcon(){return null}};'
            .'const state = complaintCreate();'
            .'state.$nextTick = () => Promise.resolve();'
            .'state.map = {setView(){},panTo(){}};'
            .'state.assetLpjuLayer = {}; state.assetRambuLayer = {};'
            .'state.assets = [{type:"lpju",id:4,alamat:"Jalan Lpju",latitude:-7.6,longitude:109.6}];'
            .'state.form.kategori_aduan = "lampu_mati";'
            .'state.renderAssetMarkers([{jenis:"rambu",id:9,qr_code:"RAMBU-0009",alamat:"Jalan Rambu",latitude:-7.7,longitude:109.7,status:"rusak"}]);'
            .'await clicks[0]();'
            .'process.stdout.write(JSON.stringify({form: state.form, selected: state.selected?.qr_code, assets: state.assets.length}));';
        $process = new Process(['node', '--input-type=module', '-e', $script]);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $result = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('rambu', $result['form']['jenis_aset']);
        $this->assertSame('9', $result['form']['aset_id']);
        $this->assertSame('RAMBU-0009', $result['selected']);
        $this->assertSame('Jalan Rambu', $result['form']['alamat_kejadian']);
        $this->assertSame('', $result['form']['kategori_aduan'], 'LPJU-only category is cleared after switching to rambu.');
        $this->assertSame(2, $result['assets'], 'Marker assets outside the dropdown list are added to it.');
    }

    private function complaintCreateScript(): string
    {
        $view = file_get_contents(resource_path('views/complaints/create.blade.php'));
        preg_match('/const escapeHtml = .*$/m', $view, $escapeMatch);
        preg_match('/function complaintCreate\(\) \{.*?\n\}/s', $view, $componentMatch);
        $this->assertNotEmpty($escapeMatch, 'escapeHtml helper not found.');
        $this->assertNotEmpty($componentMatch, 'complaintCreate component not found.');

        return $escapeMatch[0]."\n".$componentMatch[0]."\n";
    }

    public function test_complaint_detail_popup_escapes_api_content(): void
    {
        $view = file_get_contents(resource_path('views/complaints/show.blade.php'));
        preg_match('/const escapeHtml=.*$/m', $view, $escapeMatch);
        preg_match('/this\.marker\.bindPopup\(`.*?`\)/', $view, $popupMatch);

        $script = $escapeMatch[0]."\n"
            .'let html = "";'
            .'const item = {id:12,status_aduan:"<script>alert(1)</script>",aset_type:"Rambu"};'
            .'const context = {item,code(){return "<img src=x onerror=alert(1)>"},type(){return "<b>Rambu</b>"}};'
            .'context.marker = {bindPopup(value){html=value}};'
            .str_replace('this.', 'context.', $popupMatch[0])."\n"
            .'process.stdout.write(html);';
        $process = new Process(['node', '--input-type=module', '-e', $script]);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $process->getOutput());
        $this->assertStringContainsString('&lt;b&gt;Rambu&lt;/b&gt;', $process->getOutput());
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $process->getOutput());
        $this->assertStringNotContainsString('<script>alert(1)</script>', $process->getOutput());
    }

    public function test_marker_icon_omits_svg_glow_when_asset_id_is_not_digits_only(): void
    {
        $view = file_get_contents(resource_path('views/components/asset-marker.blade.php'));
        preg_match('/window\.assetMarkerIcon = function \(asset\) \{.*?\n    \};/s', $view, $iconMatch);
        $this->assertNotEmpty($iconMatch, 'assetMarkerIcon builder not found in view.');

        $script = 'globalThis.window={Leaflet:{divIcon(options){return options}}};'."\n"
            .$iconMatch[0]."\n"
            .'const safe = window.assetMarkerIcon({type:"lpju",id:42,status:"baik"});'
            .'const unsafe = window.assetMarkerIcon({type:"lpju",id:"\"><img src=x onerror=alert(1)>",status:"baik"});'
            .'const missing = window.assetMarkerIcon({type:"lpju",status:"baik"});'
            .'process.stdout.write(JSON.stringify({safe:safe.html,unsafe:unsafe.html,missing:missing.html}));';
        $process = new Process(['node', '--input-type=module', '-e', $script]);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $result = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('id="lpju-glow-lpju-42"', $result['safe']);
        $this->assertStringNotContainsString('radialGradient', $result['unsafe']);
        $this->assertStringNotContainsString('url(#', $result['unsafe']);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $result['unsafe']);
        $this->assertStringNotContainsString('radialGradient', $result['missing']);
        $this->assertStringContainsString('asset-marker--lpju', $result['unsafe'], 'Marker still renders without the glow.');
    }

    public function test_complaint_detail_photo_url_accepts_only_allowed_storage_paths(): void
    {
        $view = file_get_contents(resource_path('views/complaints/show.blade.php'));
        $photoMatch = [$this->extractMethod($view, 'photoUrl')];
        $this->assertNotEmpty($photoMatch[0], 'photoUrl helper not found in view.');

        $script = 'function '.$photoMatch[0]."\n"
            .'const cases = {'
            .'allowed: photoUrl("foto/lpju/a_1.JPG"),'
            .'leadingSlash: photoUrl("/foto/lpju/a.jpg"),'
            .'traversal: photoUrl("foto/../../etc/passwd"),'
            .'protocolRelative: photoUrl("//evil.example/x.jpg"),'
            .'external: photoUrl("https://evil.example/x.jpg"),'
            .'javascript: photoUrl("javascript:alert(1)"),'
            .'wrongExtension: photoUrl("foto/lpju/shell.php"),'
            .'};'
            .'process.stdout.write(JSON.stringify(cases));';
        $process = new Process(['node', '--input-type=module', '-e', $script]);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $cases = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('/storage/foto/lpju/a_1.JPG', $cases['allowed']);
        $this->assertSame('/storage/foto/lpju/a.jpg', $cases['leadingSlash']);
        $this->assertNull($cases['traversal']);
        $this->assertNull($cases['protocolRelative']);
        $this->assertNull($cases['external']);
        $this->assertNull($cases['javascript']);
        $this->assertNull($cases['wrongExtension']);
    }

    /**
     * Extracts one `name(...) { ... }` method from a minified single-line script,
     * counting braces outside backtick templates so bodies such as
     * `return \`/storage/${path}\`` are not cut short.
     */
    private function extractMethod(string $view, string $name): string
    {
        $start = strrpos($view, $name.'(');
        if ($start === false) {
            return '';
        }

        $braceStart = strpos($view, '{', $start);
        if ($braceStart === false) {
            return '';
        }

        $depth = 0;
        $inTemplate = false;
        for ($i = $braceStart, $length = strlen($view); $i < $length; $i++) {
            $character = $view[$i];
            if ($character === '`') {
                $inTemplate = ! $inTemplate;
            } elseif (! $inTemplate && $character === '{') {
                $depth++;
            } elseif (! $inTemplate && $character === '}') {
                $depth--;
                if ($depth === 0) {
                    return substr($view, $start, $i - $start + 1);
                }
            }
        }

        return '';
    }
}
