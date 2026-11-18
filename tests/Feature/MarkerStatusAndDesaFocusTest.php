<?php

namespace Tests\Feature;

use Symfony\Component\Process\Process;
use Tests\TestCase;

class MarkerStatusAndDesaFocusTest extends TestCase
{
    public function test_marker_icon_colors_follow_status_for_both_asset_types(): void
    {
        $view = file_get_contents(resource_path('views/components/asset-marker.blade.php'));
        preg_match('/window\.assetSignKind = function \(value\) \{.*?\n {4}\};/s', $view, $signMatch);
        preg_match('/window\.assetMarkerIcon = function \(asset\) \{.*?\n {4}\};/s', $view, $iconMatch);
        $this->assertNotEmpty($signMatch, 'assetSignKind builder not found in view.');
        $this->assertNotEmpty($iconMatch, 'assetMarkerIcon builder not found in view.');

        $script = 'globalThis.window={Leaflet:{divIcon(options){return options}}};'."\n"
            .$signMatch[0]."\n"
            .$iconMatch[0]."\n"
            .'const out={};'
            .'for (const status of ["baik","rusak","perbaikan","","unknown"]) {'
            .'const key=status||"empty";'
            .'out["lpju_"+key]=window.assetMarkerIcon({type:"lpju",id:42,status}).html;'
            .'out["rambu_"+key]=window.assetMarkerIcon({type:"rambu",id:7,status,jenis_rambu:"Rambu Dilarang Parkir"}).html;'
            .'}'
            .'process.stdout.write(JSON.stringify(out));';
        $result = $this->runNode($script);
        $markers = json_decode($result, true, flags: JSON_THROW_ON_ERROR);

        // Baik (and any unknown status) renders the normal teal marker.
        $this->assertStringContainsString('asset-marker--baik', $markers['lpju_baik']);
        $this->assertStringContainsString('#14b8a6', $markers['lpju_baik']);
        $this->assertStringContainsString('asset-marker--baik', $markers['lpju_empty']);
        $this->assertStringContainsString('#14b8a6', $markers['lpju_empty']);
        $this->assertStringContainsString('asset-marker--baik', $markers['lpju_unknown']);
        $this->assertStringContainsString('#14b8a6', $markers['rambu_baik']);

        // Rusak renders red, perbaikan renders amber/yellow.
        $this->assertStringContainsString('asset-marker--rusak', $markers['lpju_rusak']);
        $this->assertStringContainsString('#ef4444', $markers['lpju_rusak']);
        $this->assertStringContainsString('asset-marker--rusak', $markers['rambu_rusak']);
        $this->assertStringContainsString('#ef4444', $markers['rambu_rusak']);
        $this->assertStringContainsString('asset-marker--perbaikan', $markers['lpju_perbaikan']);
        $this->assertStringContainsString('#f59e0b', $markers['lpju_perbaikan']);
        $this->assertStringContainsString('asset-marker--perbaikan', $markers['rambu_perbaikan']);
        $this->assertStringContainsString('#f59e0b', $markers['rambu_perbaikan']);

        // Status is encoded by color alone; the old opacity-only modifier is gone.
        $this->assertStringNotContainsString('asset-marker--broken', $result);
        $this->assertStringNotContainsString('opacity:0.75', $markers['lpju_rusak']);

        // Asset type is encoded by shape: LPJU is a lamp post, Rambu is a sign board.
        $this->assertStringContainsString('asset-marker--lpju', $markers['lpju_rusak']);
        $this->assertStringNotContainsString('asset-marker--rambu', $markers['lpju_rusak']);
        $this->assertStringContainsString('asset-marker--rambu-prohibition', $markers['rambu_rusak']);
        $this->assertStringNotContainsString('asset-marker--lpju', $markers['rambu_rusak']);
    }

    public function test_solar_lpju_and_warning_light_apil_get_their_own_marker_shape(): void
    {
        $view = file_get_contents(resource_path('views/components/asset-marker.blade.php'));
        preg_match('/window\.assetMarkerIcon = function \(asset\) \{.*?\n {4}\};/s', $view, $iconMatch);

        $script = 'globalThis.window={Leaflet:{divIcon(options){return options}}};'."\n"
            .$iconMatch[0]."\n"
            .'const html=(asset)=>window.assetMarkerIcon({id:1,status:"baik",...asset}).html;'
            .'process.stdout.write(JSON.stringify({'
            .'surya:html({type:"lpju",jenis_lpju:"Panel surya 3 in 1"}),biasa:html({type:"lpju",jenis_lpju:"Biasa"}),'
            .'warning:html({type:"apil",jenis_apil:"Lampu satu warna (warning light)"}),dua:html({type:"apil",jenis_apil:"Lampu dua warna"}),tiga:html({type:"apil",jenis_apil:"Lampu tiga warna"}),lama:html({type:"apil"})'
            .'}));';
        $markers = json_decode($this->runNode($script), true, flags: JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('asset-marker--surya', $markers['surya']);
        $this->assertStringNotContainsString('asset-marker--surya', $markers['biasa']);
        $this->assertStringContainsString('asset-marker--apil-warning', $markers['warning']);
        $this->assertSame(0, substr_count($markers['warning'], '#ef4444'), 'Warning light hanya lampu kuning.');
        $this->assertStringContainsString('asset-marker--apil-dua', $markers['dua']);
        $this->assertStringContainsString('asset-marker--apil-tiga', $markers['tiga']);
        // APIL lama tanpa jenis tetap memakai lampu tiga warna.
        $this->assertStringContainsString('asset-marker--apil-tiga', $markers['lama']);
    }

    public function test_map_legends_describe_status_colors_and_shape_based_types(): void
    {
        $mapPanel = file_get_contents(resource_path('views/partials/asset-map-panel.blade.php'));
        $this->assertStringContainsString('@include(\'partials.asset-map-filters\')', $mapPanel);
        $this->assertStringContainsString('Status baik', $mapPanel);
        $this->assertStringContainsString('Dalam perbaikan', $mapPanel);
        $this->assertStringContainsString('Status rusak', $mapPanel);
        $this->assertStringContainsString('Bentuk marker membedakan LPJU', $mapPanel);
        $this->assertStringNotContainsString('Tiang LPJU', $mapPanel);
        $this->assertStringNotContainsString('bg-amber-500"></span> Rambu', $mapPanel);
        $this->assertStringContainsString('Warna marker = status', $mapPanel);

        $dashboard = file_get_contents(resource_path('views/dashboard/index.blade.php'));
        $this->assertStringContainsString('@include(\'partials.asset-map-panel\', [\'hideAssetMapHeader\' => true])', $dashboard);
        $this->assertStringContainsString('Bentuk marker membedakan LPJU', file_get_contents(resource_path('views/partials/asset-map-panel.blade.php')));
        $this->assertStringNotContainsString('dashboardMapPreview', $dashboard);
        $this->assertStringNotContainsString('dashboard-asset-map', $dashboard);
        $this->assertStringNotContainsString('Buka peta aset', $dashboard);
        $this->assertStringNotContainsString('Buka peta lengkap', $dashboard);

        $filters = file_get_contents(resource_path('views/partials/asset-map-filters.blade.php'));
        foreach (['Cari kode / alamat', 'Jenis aset', 'Kecamatan', 'Status', 'Tahun anggaran', 'Reset filter', 'Fokus Kebumen'] as $filterLabel) {
            $this->assertStringContainsString($filterLabel, $filters);
        }

        $landing = file_get_contents(resource_path('views/welcome.blade.php'));
        $this->assertStringContainsString('auth-legend-dot--baik', $landing);
        $this->assertStringContainsString('auth-legend-dot--perbaikan', $landing);
        $this->assertStringContainsString('auth-legend-dot--rusak', $landing);
        $this->assertStringNotContainsString('auth-legend-dot--lpju', $landing);
        $this->assertStringNotContainsString('auth-legend-dot--rambu', $landing);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('.auth-legend-dot--rusak', $css);
        $this->assertStringNotContainsString('.asset-marker--broken', $css);
        $this->assertStringNotContainsString('.auth-legend-dot--lpju', $css);
    }

    public function test_selecting_desa_focuses_map_without_touching_asset_coordinates(): void
    {
        foreach (['lpju', 'rambu'] as $type) {
            $markers = $this->desaFocusResults($type);

            // A valid desa focuses the map but never writes coordinates or the marker.
            $this->assertSame([[-7.521, 109.453], 13], $markers['valid']['setView'][0] ?? null);
            $this->assertSame('', $markers['valid']['form']['latitude'], $type);
            $this->assertSame('', $markers['valid']['form']['longitude'], $type);
            $this->assertNull($markers['valid']['marker']);
            $this->assertSame('12', $markers['valid']['form']['desa_id']);

            // Missing or invalid desa coordinates leave the map alone.
            $this->assertCount(0, $markers['missingCoords']['setView'], $type);
            $this->assertCount(0, $markers['outOfRange']['setView'], $type);

            // A location the user already placed (or an asset being edited) is preserved.
            $this->assertCount(0, $markers['existingCoordinates']['setView'], $type);
            $this->assertSame('-7.600000', $markers['existingCoordinates']['form']['latitude'], $type);
            // An already-placed marker also keeps the view, even without coordinate state.
            $this->assertCount(0, $markers['existingMarker']['setView'], $type);
            $this->assertNotNull($markers['existingMarker']['marker'], $type);
        }
    }

    /**
     * Picks a desa the way the searchable select does (writes form.desa_id, which the form
     * watches) and runs focusOnDesa from the form view against a stubbed Leaflet map.
     *
     * @return array<string, array<string, mixed>>
     */
    private function desaFocusResults(string $type): array
    {
        $view = file_get_contents(resource_path("views/assets/{$type}/_form.blade.php"));
        $this->assertStringContainsString("\$watch('form.desa_id', (id) => this.focusOnDesa(", $view, "{$type}: choosing a desa must focus the map.");
        $scriptStart = strpos($view, 'function '.$type.'Form(');
        $this->assertNotFalse($scriptStart, "Form factory not found in {$type} view.");
        $methods = substr($view, $scriptStart);
        // The method definition, not the call inside init()'s $watch.
        $focus = $this->extractObjectMethod(substr($methods, (int) strpos($methods, 'focusOnDesa(desa) {')), 'focusOnDesa');
        $this->assertNotEmpty($focus, "focusOnDesa helper not found in {$type} form.");

        $script = 'const component = {'.$focus.'};'
            .'component.selectDesa=function(d){this.form.desa_id=String(d.id);this.focusOnDesa(d);};'."\n"
            .'const desa={id:12,desa:"Karangsari",latitude:"-7.521",longitude:"109.453"};'
            .'function state(overrides){'
            .'const setView=[];'
            .'const base=Object.assign(Object.create(component),{'
            .'form:{desa_id:"",latitude:"",longitude:""},desaSearch:"x",openDesa:true,activeDesaIndex:3,'
            .'desaLabel:(d)=>`${d.desa} - k`,locationMarker:null,'
            .'map:{setView:(latlng,zoom)=>setView.push([latlng,zoom])},setView});'
            .'return Object.assign(base, overrides||{});}'
            .'const out={};'
            .'{const s=state();component.selectDesa.call(s,desa);'
            .'out.valid={setView:s.setView,form:s.form,marker:s.locationMarker};}'
            .'{const s=state();component.selectDesa.call(s,{id:3,desa:"Tanpa",latitude:null,longitude:null});'
            .'out.missingCoords={setView:s.setView};}'
            .'{const s=state();component.selectDesa.call(s,{id:4,desa:"Jauh",latitude:"120",longitude:"10"});'
            .'out.outOfRange={setView:s.setView};}'
            .'{const s=state({form:{desa_id:"",latitude:"-7.600000",longitude:"109.600000"}});'
            .'component.selectDesa.call(s,desa);'
            .'out.existingCoordinates={setView:s.setView,form:s.form};}'
            .'{const s=state({locationMarker:{id:"marker"}});'
            .'component.selectDesa.call(s,desa);'
            .'out.existingMarker={setView:s.setView,form:s.form,marker:s.locationMarker};}'
            .'process.stdout.write(JSON.stringify(out));';

        return json_decode($this->runNode($script), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Extracts one `name(args) { ... }` object-literal method, counting braces
     * outside backtick templates so template bodies are not cut short.
     */
    private function extractObjectMethod(string $view, string $name): string
    {
        $start = strpos($view, $name.'(');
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
                    return trim(substr($view, $start, $i - $start + 1));
                }
            }
        }

        return '';
    }

    private function runNode(string $script): string
    {
        $process = new Process(['node', '--input-type=module', '-e', $script]);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());

        return $process->getOutput();
    }
}
