<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renders_for_guests_without_a_panel_login_link(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Lihat kondisi LPJU, rambu, dan APIL')
            ->assertSee('Kirim aduan')
            ->assertSee('Ringkasan aset');

        $content = $response->getContent();

        $this->assertStringNotContainsString('Masuk panel', $content);
        $this->assertMatchesRegularExpression('/<a[^>]*href="[^"]*\/aduan"[^>]*>Kirim aduan<\/a>/', $content);
        $this->assertStringNotContainsString('Masuk ke dashboard', $content);
        $this->assertStringNotContainsString('auth-card', $content);
        $this->assertStringNotContainsString('g-recaptcha', $content);
    }

    public function test_home_explains_the_service_in_plain_language(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Lampu Penerangan Jalan Umum')
            ->assertSee('laporkan kalau ada masalah')
            ->assertSee('Ada yang padam atau rusak?')
            ->assertSee(route('complaints.create'));
    }

    public function test_home_uses_a_compact_floating_navbar(): void
    {
        $content = $this->get('/')->assertOk()->getContent();

        // Floating pill nav (inset from edges), not a full-width heavy topbar.
        $this->assertStringContainsString('class="landing-nav"', $content);
        $this->assertStringContainsString('class="landing-nav__bar"', $content);
        $this->assertStringContainsString('landing-nav__links', $content);
        $this->assertStringNotContainsString('class="landing-topbar"', $content);

        $css = file_get_contents(resource_path('css/app.css'));
        // Cap: nav bar <= 3.25rem (52px) content height, inset from top by 1rem.
        $this->assertMatchesRegularExpression('/\.landing-nav__bar \{[^}]*min-height: 3\.25rem/s', $css);
        $this->assertMatchesRegularExpression('/\.landing-nav \{[^}]*top: 1rem/s', $css);
        // Brand mark inside the nav is the compact variant, not the 2.75rem hero mark.
        $this->assertStringContainsString('auth-brand__mark--nav', $content);
        $this->assertMatchesRegularExpression('/\.auth-brand__mark--nav \{[^}]*width: 2\.1rem/s', $css);

        // Single-line links with 44px touch targets.
        $this->assertMatchesRegularExpression('/\.landing-nav__link \{[^}]*min-height: 2\.75rem/s', $css);
        $this->assertMatchesRegularExpression('/\.landing-nav__links \{[^}]*white-space: nowrap/s', $css);

        // The primary intent (aduan) is one button-styled link; login stays a text link.
        $this->assertStringContainsString('landing-nav__aduan', $content);
    }

    public function test_home_reveal_animation_is_single_load_and_respects_reduced_motion(): void
    {
        $content = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('data-landing-reveal="nav"', $content);
        $this->assertStringContainsString('data-landing-reveal="content"', $content);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('@keyframes landing-rise', $css);
        $this->assertStringContainsString('animation: none;', $css, 'Reveal must be disabled under reduced motion.');
        // No scroll-driven or looping animation on the page.
        $this->assertStringNotContainsString('animation-iteration-count: infinite', $css);
    }

    public function test_home_shows_a_summary_of_numbers_instead_of_an_asset_list(): void
    {
        $content = $this->get('/')->assertOk()->getContent();

        // Summary cards with count-up targets, no asset table.
        $this->assertStringContainsString('x-text="display.lpju"', $content);
        $this->assertStringContainsString('x-text="display.rambu"', $content);
        $this->assertStringContainsString('LPJU', $content);
        $this->assertStringContainsString('Rambu', $content);

        // The long asset list/table must be gone.
        $this->assertStringNotContainsString('<table', $content);
        $this->assertStringNotContainsString('template x-for="asset', $content);
        $this->assertStringNotContainsString('role="tablist"', $content);
    }

    public function test_home_is_a_full_screen_map_with_a_light_floating_panel(): void
    {
        $content = $this->get('/')->assertOk()->getContent();

        $mapAt = strpos($content, 'id="landing-asset-map"');
        $panelAt = strpos($content, 'class="landing-panel"');
        $this->assertNotFalse($mapAt, 'Map missing.');
        $this->assertNotFalse($panelAt, 'Floating panel missing.');
        $this->assertGreaterThan($mapAt, $panelAt, 'The panel overlays the map (rendered after it).');
        $this->assertGreaterThan($panelAt, strpos($content, 'class="landing-summary"'), 'Summary lives in the panel.');
        $this->assertStringContainsString('class="landing-legend"', $content);

        // Steps to report open in a dialog instead of sections below the map.
        $this->assertStringContainsString('Melapor cukup tiga langkah', $content);
        $this->assertStringNotContainsString('class="landing-section', $content);
        $this->assertStringNotContainsString('class="landing-hero"', $content);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertMatchesRegularExpression('/\.landing-page \{[^}]*height: 100dvh; overflow: hidden/s', $css);
        $this->assertMatchesRegularExpression('/\.landing-map \{[^}]*position: absolute; inset: 0/s', $css);
        // Light surfaces only: no dark navy page or panels.
        preg_match_all('/\.landing-(?:page|shell|panel|nav__bar|legend) \{[^}]*\}/', $css, $rules);
        $this->assertNotEmpty($rules[0]);
        foreach ($rules[0] as $rule) {
            $this->assertStringNotContainsString('#0b1120', $rule);
            $this->assertStringNotContainsString('rgb(11 17 32', $rule);
        }
        $this->assertMatchesRegularExpression('/\.landing-panel \{[^}]*background: rgb\(255 255 255/s', $css);
    }

    public function test_home_map_uses_the_shared_marker_component_with_escaped_popups(): void
    {
        $content = $this->get('/')->assertOk()->getContent();

        // Shared marker component drives status colours and asset shapes.
        $this->assertStringContainsString('window.assetMarkerIcon(item)', $content);
        $this->assertStringContainsString('window.assetMarkerIcon = function (asset)', file_get_contents(resource_path('views/components/asset-marker.blade.php')));
        $this->assertStringContainsString('.landing-map .asset-marker', file_get_contents(resource_path('css/app.css')));

        // Popup escaping follows the same standard used elsewhere.
        $this->assertStringContainsString('popupHtml(asset)', $content);
        $this->assertStringContainsString('escapeHtml(value)', $content);
        $this->assertStringContainsString('bindPopup(this.popupHtml(item))', $content);
    }

    public function test_home_loads_every_mapped_asset_and_registered_totals_in_one_request(): void
    {
        $result = $this->runSummaryScript(
            totals: ['lpju' => 900, 'rambu' => 120],
            rows: ['lpju' => [['id' => 1, 'qr_code' => 'LPJU-0001', 'alamat' => 'A', 'status' => 'baik', 'latitude' => '-7.6', 'longitude' => '109.6']], 'rambu' => []],
        );

        // Markers come from the clustered map endpoint, so there is no 500-per-type cap any more.
        $this->assertSame(['/peta/data'], $result['requested']);
        $this->assertSame(1, $result['calls']);
        $this->assertSame(900, $result['metaLpju']);
        $this->assertSame(1020, $result['total']);
        $this->assertSame(1, $result['markerRows'], 'Rows loaded for markers.');
        $this->assertTrue($result['truncated'], 'Registered assets without coordinates => note below the map.');
        $this->assertSame(1, $result['markersRendered'], 'Shared marker component produced a marker.');
        $this->assertSame(1, $result['clusteredMarkers'], 'Markers are added to the cluster layer in one batch.');
    }

    public function test_home_popup_escapes_untrusted_asset_content(): void
    {
        $result = $this->runSummaryScript(totals: ['lpju' => 0, 'rambu' => 0], popupProbe: true);

        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $result['popup']);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $result['popup']);
        $this->assertStringContainsString('&lt;svg onload=alert(1)&gt;', $result['popup']);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $result['popup']);
        $this->assertStringNotContainsString('<img src=x', $result['popup']);
    }

    public function test_home_never_renders_private_fields(): void
    {
        $content = $this->get('/')->assertOk()->getContent();

        foreach (['petugas', 'sumberDana', 'sumber_dana', 'kontak_pelapor', 'nama_pelapor', 'password', 'foto'] as $field) {
            $this->assertStringNotContainsString("asset.{$field}", $content, "Landing page must not read asset.{$field}.");
        }
        // Coordinates are used only to place markers; they are never rendered as text.
        $this->assertStringNotContainsString('x-text="asset.latitude', $content);
        $this->assertStringNotContainsString('x-text="asset.longitude', $content);
    }

    public function test_home_shares_the_auth_visual_identity_and_keeps_the_map(): void
    {
        $content = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('auth-brand', $content);
        $this->assertStringContainsString('logo-kabupaten-kebumen.png', $content);
        $this->assertStringContainsString('id="landing-asset-map"', $content);
        $this->assertStringContainsString('auth-legend-dot--baik', $content);
        $this->assertStringContainsString('auth-legend-dot--rusak', $content);
        $this->assertStringNotContainsString('login-asset-map', $content);
    }

    public function test_home_counts_with_a_single_reveal_animation_and_honours_reduced_motion(): void
    {
        $brokenRows = ['lpju' => [['id' => 1, 'status' => 'rusak', 'latitude' => '-7.6', 'longitude' => '109.6'], ['id' => 2, 'status' => 'rusak', 'latitude' => '-7.6', 'longitude' => '109.6']], 'rambu' => []];
        $animated = $this->runSummaryScript(totals: ['lpju' => 120, 'rambu' => 45], reducedMotion: false, rows: $brokenRows);
        $this->assertGreaterThan(1, $animated['frameCount'], 'The number reveal runs as an animation.');
        $this->assertLessThan(1000, $animated['countDuration'], 'Reveal must finish in under a second.');
        $this->assertLessThan($animated['finalLpju'], $animated['firstFrameLpju'] ?? 0, 'Counting starts below the final number.');
        $this->assertSame(120, $animated['finalLpju']);
        $this->assertSame(45, $animated['finalRambu']);
        $this->assertSame(2, $animated['finalRusak'], 'The broken-asset count reveals together with the totals.');

        $still = $this->runSummaryScript(totals: ['lpju' => 120, 'rambu' => 45], reducedMotion: true);
        $this->assertSame(0, $still['frameCount'], 'No counting when prefers-reduced-motion is active.');
        $this->assertSame(120, $still['finalLpju'], 'Reduced motion shows the final number straight away.');
        $this->assertSame(45, $still['finalRambu']);
    }

    public function test_home_reads_registered_totals_from_the_map_endpoint(): void
    {
        $result = $this->runSummaryScript(totals: ['lpju' => 900, 'rambu' => 120]);

        $this->assertSame(900, $result['metaLpju']);
        $this->assertSame(120, $result['metaRambu']);
        $this->assertSame(1020, $result['total']);
    }

    public function test_home_counts_asset_conditions_from_loaded_rows(): void
    {
        $result = $this->runSummaryScript(
            totals: ['lpju' => 10, 'rambu' => 2],
            rows: [
                'lpju' => [
                    ['id' => 1, 'status' => 'baik', 'latitude' => -7.6, 'longitude' => 109.6],
                    ['id' => 2, 'status' => 'rusak', 'latitude' => -7.6, 'longitude' => 109.6],
                    ['id' => 3, 'status' => 'toString', 'latitude' => -7.6, 'longitude' => 109.6],
                ],
                'rambu' => [
                    ['id' => 1, 'status' => 'perbaikan', 'latitude' => -7.6, 'longitude' => 109.6],
                    ['id' => 2, 'status' => 'baik', 'latitude' => -7.6, 'longitude' => 109.6],
                ],
            ],
        );

        $this->assertSame(['baik' => 2, 'perbaikan' => 1, 'rusak' => 1], $result['statusCounts']);
        $this->assertSame('Berdasarkan 5 dari 12 aset terdaftar.', $result['statusLabel']);
    }

    public function test_home_search_finds_assets_by_code_or_street(): void
    {
        $result = $this->runSummaryScript(
            totals: ['lpju' => 2, 'rambu' => 1],
            rows: [
                'lpju' => [
                    ['id' => 1, 'qr_code' => 'LPJU-0001', 'alamat' => 'Jalan Mawar 3', 'status' => 'baik', 'latitude' => -7.6, 'longitude' => 109.6],
                    ['id' => 2, 'qr_code' => 'LPJU-0002', 'alamat' => 'Jalan Melati', 'status' => 'rusak', 'latitude' => -7.6, 'longitude' => 109.6],
                ],
                'rambu' => [
                    ['id' => 7, 'qr_code' => null, 'alamat' => 'jalan mawar ujung', 'status' => 'perbaikan', 'latitude' => -7.6, 'longitude' => 109.6],
                ],
            ],
        );

        $this->assertSame(['LPJU-0001', 'RAMBU-0007'], array_column($result['search']['found'], 'kode'));
        $this->assertSame(['lpju-1', 'rambu-7'], array_column($result['search']['found'], 'key'));
        $this->assertSame([], $result['search']['tooShort'], 'Search starts at two characters.');
    }

    public function test_home_shows_the_empty_state_when_no_assets_are_registered(): void
    {
        $result = $this->runSummaryScript(totals: ['lpju' => 0, 'rambu' => 0]);

        $this->assertFalse($result['loading']);
        $this->assertSame('', $result['error']);
        $this->assertSame(0, $result['total']);

        $content = $this->get('/')->getContent();
        $this->assertStringContainsString('Belum ada aset yang terdaftar.', $content);
    }

    public function test_home_shows_an_error_state_with_retry_when_the_public_endpoint_fails(): void
    {
        $result = $this->runSummaryScript(fails: true);

        $this->assertFalse($result['loading']);
        $this->assertStringContainsString('Ringkasan aset gagal dimuat.', $result['error']);
        $this->assertSame(0, $result['total']);

        $content = $this->get('/')->getContent();
        $this->assertStringContainsString('Coba lagi', $content);
        $this->assertStringContainsString('Ringkasan aset gagal dimuat.', $content);
    }

    public function test_leaflet_maps_and_clusters_stay_outside_alpine_reactivity(): void
    {
        $views = ['welcome.blade.php', 'complaints/create.blade.php', 'partials/asset-map-panel.blade.php'];

        foreach ($views as $view) {
            $content = file_get_contents(resource_path("views/{$view}"));
            $this->assertStringContainsString('window.assetClusterLayer().addTo(map)', $content, "{$view} must attach the cluster to the raw map.");
            $this->assertStringNotContainsString('assetClusterLayer().addTo(this.map)', $content, "Through the Alpine proxy Leaflet leaks marker zoom listeners and zoom animation stalls ({$view}).");
        }

        // Peta yang disimpan di state Alpine harus ditandai non-reaktif: Leaflet yang dipanggil lewat
        // proxy (fitBounds, setView) membungkus marker dan cluster, lalu marker hilang setelah zoom.
        foreach (['welcome.blade.php', 'complaints/create.blade.php', 'partials/asset-map-panel.blade.php'] as $view) {
            $content = file_get_contents(resource_path("views/{$view}"));
            $this->assertMatchesRegularExpression('/map\.__v_skip = true;\s*(?:\/\/[^\n]*\s*)*this\.map = map;/', $content, "{$view} must keep the Leaflet map out of Alpine reactivity.");
        }
    }

    public function test_home_only_calls_the_public_map_endpoint(): void
    {
        $content = $this->get('/')->assertOk()->getContent();

        foreach (['/api/lpju', '/api/rambu', '/api/summary', '/api/user', '/api/admin', '/api/aduan'] as $endpoint) {
            $this->assertStringNotContainsString($endpoint, $content, "Landing page must not call {$endpoint}.");
        }
        $this->assertStringContainsString('/peta/data', $content);
    }

    public function test_home_draws_no_boundary_mask_over_the_map(): void
    {
        $result = $this->runSummaryScript(totals: ['lpju' => 0, 'rambu' => 0]);

        // The landing map shows tiles and markers only: no dark overlay outside
        // the regency and no boundary line. Both caused a visible band to flash
        // across the map during zoom-out animations.
        $this->assertSame([], $result['outsidePolygons'], 'The outside mask must not be drawn.');
        $this->assertSame([], $result['boundaryLines'], 'The boundary line must not be drawn.');

        $content = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('data/batas-kebumen.geojson', $content, 'The landing page must not fetch the boundary file.');
        $this->assertStringNotContainsString('applyOutsideMask', $content);
        $this->assertStringNotContainsString('fillRule', $content);

        // Markers still render without the boundary data.
        $withRows = $this->runSummaryScript(
            totals: ['lpju' => 3, 'rambu' => 1],
            rows: ['lpju' => [['id' => 1, 'latitude' => '-7.6', 'longitude' => '109.6']], 'rambu' => []],
        );
        $this->assertSame(1, $withRows['markersRendered']);
        $this->assertSame([], $withRows['outsidePolygons']);
    }

    /**
     * Runs the landing summary component against a stubbed public endpoint.
     *
     * @param  array<string, int>  $totals
     * @param  array<string, array<int, array<string, mixed>>>  $rows
     * @return array<string, mixed>
     */
    private function runSummaryScript(array $totals = [], bool $fails = false, bool $reducedMotion = false, array $rows = [], bool $popupProbe = false): array
    {
        $view = file_get_contents(resource_path('views/welcome.blade.php'));
        preg_match('/function publicAssetDirectory\(\) \{.*?\n\}/s', $view, $match);
        $this->assertNotEmpty($match, 'publicAssetDirectory component not found in landing page.');

        $popupProbeJs = <<<'JS'
out.popup = state.popupHtml({type:"rambu",kode:"<img src=x onerror=alert(1)>",alamat:"<script>alert(1)</script>",status:"<b>rusak</b>",jenis_rambu:"<svg onload=alert(1)>",desa:{desa:"Kebumen"}});
JS;
        $script = 'const FAILS = '.($fails ? 'true' : 'false').';'."\n"
            .'const TOTALS = '.json_encode($totals).';'."\n"
            .'const REDUCED = '.($reducedMotion ? 'true' : 'false').';'."\n"
            .'let frames = 0; let requested = []; let clusteredMarkers = 0; let firstFrameLpju = null; let fakeNow = 0; let markerIcons = 0; let outsidePolygons = []; let boundaryLines = [];'."\n"
            .'const REAL_NOW = Date.now; Date.now = () => fakeNow;'."\n"
            .'globalThis.document = { getElementById: () => ({}) };'."\n"
            .'const ROWS = '.json_encode($rows).';'.'
'
            .'globalThis.window = {'
            .'matchMedia: (q) => ({ matches: REDUCED && q.includes("reduce") }),'
            .'setTimeout: (fn) => fn(),'
            .'requestAnimationFrame: (fn) => { frames += 1; fakeNow += 15; fn(); if (frames === 2) firstFrameLpju = stateRef.display.lpju; },'
            .'Leaflet: { map: () => ({ setView() {}, fitBounds() {}, invalidateSize() {}, attributionControl: { setPrefix() {} } }), control: { zoom: () => ({ addTo() {} }) }, tileLayer: () => ({ addTo() { return this; } }), layerGroup: () => ({ clearLayers() {}, addTo() { return this; } }), latLngBounds: (points) => points, marker: () => ({ bindTooltip() { return this; }, bindPopup() { return this; }, addTo() { return this; } }), polygon: (rings, options) => { outsidePolygons.push({ rings, options }); return { addTo() { return this; } }; }, geoJSON: (geojson, options) => { boundaryLines.push({ geojson, options }); return { addTo() { return this; } }; } },'
            .'axios: { get: (url) => {'
            .'if (FAILS) return Promise.reject(new Error("network"));'
            .'requested.push(url);'
            .'const data = ["lpju", "rambu"].flatMap((type) => (ROWS[type] || []).map((row) => ({ ...row, jenis: type })));'
            .'return Promise.resolve({ data: { data, total_lpju: TOTALS.lpju ?? (ROWS.lpju || []).length, total_rambu: TOTALS.rambu ?? (ROWS.rambu || []).length } });'
            .'} } };'
            .'globalThis.window.assetClusterLayer = () => ({ addTo() { return this; }, clearLayers() {}, addLayers(markers) { clusteredMarkers += markers.length; } });'
            .'globalThis.window.assetMarkerIcon = (item) => { markerIcons += 1; return { html: item.type }; };'.'
'
            .$match[0].'
'
            .'const state = publicAssetDirectory();'
            .'state.$watch = () => {};'
            .'globalThis.window.stateRef = state;'
            .'state.countDuration = 40;'
            .'state.init().then(() => {'
            .'const out = {'
            .'loading: state.loading, error: state.error, total: state.total,'
            .'metaLpju: state.meta.lpju, metaRambu: state.meta.rambu,'
            .'firstFrameLpju: firstFrameLpju, frameCount: frames,'
            .'finalLpju: state.display.lpju, finalRambu: state.display.rambu, finalRusak: state.display.rusak,'
            .'calls: state.calls, requested: requested, clusteredMarkers: clusteredMarkers,'
            .'markerRows: state.markerRows, truncated: state.truncated,'
            .'markersRendered: markerIcons, outsidePolygons: outsidePolygons, boundaryLines: boundaryLines,'
            .'countDuration: state.countDuration, animated: frames > 1, statusCounts: state.statusCounts, statusLabel: state.statusLabel,'
            .'search: (() => { state.query = "jalan mawar"; const found = state.searchResults; state.query = "r"; const tooShort = state.searchResults; state.query = ""; return { found, tooShort }; })(),'
            .'};'
            .($popupProbe ? $popupProbeJs : '')."\n"
            .'process.stdout.write(JSON.stringify(out));'
            .'}).catch((e) => { console.error(e); process.exit(1); });';

        if (getenv('DUMP_LANDING_JS')) {
            file_put_contents('/tmp/landing_probe.js', $script);
        }

        $process = new Process(['node', '--input-type=module', '-e', $script]);
        $process->setTimeout(30);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());

        return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    }
}
