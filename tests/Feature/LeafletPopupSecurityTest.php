<?php

namespace Tests\Feature;

use Symfony\Component\Process\Process;
use Tests\TestCase;

class LeafletPopupSecurityTest extends TestCase
{
    public function test_asset_map_popup_escapes_api_content_and_rejects_untrusted_photo_urls(): void
    {
        $view = file_get_contents(resource_path('views/assets/map.blade.php'));
        preg_match('/popupHtml\(asset\) \{.*?\n            \},/s', $view, $popupMatch);
        preg_match('/escapeHtml\(value\) \{.*?\n            \},/s', $view, $escapeMatch);
        preg_match('/photoUrl\(value\) \{.*?\n            \},/s', $view, $photoMatch);

        $script = 'const component = {'."\n"
            .$escapeMatch[0]."\n"
            .$photoMatch[0]."\n"
            .$popupMatch[0]."\n"
            .'};'
            .'const output = component.popupHtml({type:"rambu",kode:"<img src=x onerror=alert(1)>",alamat:"<script>alert(1)</script>",status:"<b>rusak</b>",jenis_rambu:"<svg onload=alert(1)>",foto:"foto/rambu/test.jpg"});'
            .'const unsafe = component.popupHtml({type:"lpju",kode:"LPJU-1",alamat:"Jalan",status:"baik",foto:"javascript:alert(1)"});'
            .'process.stdout.write(JSON.stringify({output,unsafe}));';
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
    }

    public function test_complaint_create_popup_escapes_api_content(): void
    {
        $view = file_get_contents(resource_path('views/complaints/create.blade.php'));
        preg_match('/const escapeHtml=.*$/m', $view, $escapeMatch);
        preg_match('/renderAssetMarkers\(assets\)\{.*?\},code\(a\)/', $view, $popupMatch);

        $method = preg_replace('/,code\(a\)$/', '', $popupMatch[0]);
        $script = $escapeMatch[0]."\n"
            .'function '.rtrim($method, ',')."\n"
            .'let html = "";'
            .'const marker = {bindPopup(value){html=value;return this},addTo(){return this}};'
            .'const context = {assetLpjuLayer:{},assetRambuLayer:{},code(){return "<img src=x onerror=alert(1)>"}};'
            .'globalThis.window={Leaflet:{marker(){return marker}},assetMarkerIcon(){return null}};'
            .'renderAssetMarkers.call(context,[{jenis:"lpju",id:1,latitude:1,longitude:1,qr_code:"<svg onload=alert(1)>",alamat:"<script>alert(1)</script>",status:"<b>rusak</b>"}]);'
            .'process.stdout.write(html);';
        $process = new Process(['node', '--input-type=module', '-e', $script]);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $this->assertStringContainsString('&lt;svg onload=alert(1)&gt;', $process->getOutput());
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $process->getOutput());
        $this->assertStringContainsString('&lt;b&gt;rusak&lt;/b&gt;', $process->getOutput());
        $this->assertStringNotContainsString('<script>alert(1)</script>', $process->getOutput());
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
}
