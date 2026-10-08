<?php

namespace Tests\Feature;

use Symfony\Component\Process\Process;
use Tests\TestCase;

class SearchableComboboxTest extends TestCase
{
    public function test_sumber_dana_comboboxes_reuse_the_desa_pattern_and_year_is_a_plain_input(): void
    {
        foreach (['lpju', 'rambu'] as $type) {
            $view = file_get_contents(resource_path("views/assets/{$type}/_form.blade.php"));

            // Same ARIA pattern as the desa combobox, two comboboxes per form.
            $this->assertSame(2, substr_count($view, 'role="combobox"'), $type);
            $this->assertSame(2, substr_count($view, 'role="listbox"'), $type);
            $this->assertSame(2, substr_count($view, 'aria-autocomplete="list"'), $type);

            // Labels stay tied to their inputs, and values are carried by hidden inputs.
            foreach ([['sumber_dana_search', 'sumber_dana_id']] as [$inputId, $fieldName]) {
                $this->assertStringContainsString('for="'.$inputId.'"', $view, $type);
                $this->assertStringContainsString('id="'.$inputId.'"', $view, $type);
                $this->assertStringContainsString('name="'.$fieldName.'"', $view, $type);
            }

            // The budget year is typed straight into the form, never picked from a list.
            $this->assertStringContainsString('for="tahun_anggaran"', $view, $type);
            $this->assertStringContainsString('name="tahun_anggaran"', $view, $type);
            $this->assertStringContainsString('type="number"', $view, $type);
            $this->assertStringNotContainsString('Cari tahun', $view, $type);
            $this->assertStringNotContainsString('tahunKeydown', $view, $type);
            $this->assertStringNotContainsString('tahun_search', $view, $type);

            // Keyboard handlers and shared desa CSS classes.
            foreach (['sumberKeydown($event)', 'desa-options', 'desa-option'] as $needle) {
                $this->assertStringContainsString($needle, $view, $type);
            }
        }
    }

    public function test_sumber_dana_search_selection_and_keyboard_navigation(): void
    {
        foreach (['lpju', 'rambu'] as $type) {
            $result = $this->runFormScript($type, 'sumber');

            $this->assertSame('', $result['lookupError'], $type);
            $this->assertSame(['APBD', 'APBN'], $result['all'], $type);

            // Typing filters the list.
            $this->assertSame(['APBD'], $result['searchApbd'], $type);
            $this->assertSame([], $result['searchNoMatch'], $type);

            // Selection writes the raw id (string), never the label.
            $this->assertSame('5', $result['selectedId'], $type);
            $this->assertSame('string', $result['selectedType'], $type);
            $this->assertSame('APBD', $result['selectedLabel'], $type);

            // ArrowDown opens + moves, Enter selects, Escape closes and restores the label.
            $this->assertTrue($result['arrowOpens'], $type);
            $this->assertSame('APBN', $result['enterSelected'], $type);
            $this->assertSame('9', $result['afterEnter'], $type);
            $this->assertTrue($result['escapeClosed'], $type);
            $this->assertSame('APBN', $result['afterEscapeLabel'], $type);

            // Clear removes the value entirely (nothing is sent for it).
            $this->assertSame('', $result['afterClear'], $type);
        }
    }

    public function test_budget_year_is_typed_directly_and_never_looked_up(): void
    {
        foreach (['lpju', 'rambu'] as $type) {
            $result = $this->runFormScript($type, 'tahun');

            // No year options to offer: nothing is fetched and no list survives on the state.
            $this->assertSame([], $result['yearLookups'], $type);
            $this->assertArrayNotHasKey('yearOptions', $result, $type);
            $this->assertArrayNotHasKey('filteredTahun', $result, $type);

            // What the operator types is sent as a number, the API's expected shape.
            $this->assertSame(2024, $result['typedValue'], $type);
            $this->assertSame('number', $result['typedType'], $type);

            // A year outside the field's bounds stays exactly as entered rather than being coerced.
            $this->assertSame(1800, $result['outOfRange'], $type);
        }
    }

    public function test_sumber_dana_lookup_failure_is_reported_without_killing_the_form(): void
    {
        foreach (['lpju', 'rambu'] as $type) {
            $result = $this->runFormScript($type, 'failure', sumberFails: true);

            $this->assertNotSame('', $result['lookupError'], $type);
            $this->assertStringContainsString('sumber dana', $result['lookupError'], $type);
            $this->assertSame([], $result['all'], $type);

            // The rest of the form still initializes: desa lookup, no fatal error.
            $this->assertSame(1, $result['desaCount'], $type);
            $this->assertSame('', $result['error'], $type);
        }
    }

    public function test_edit_mode_syncs_lookup_labels_into_the_search_inputs(): void
    {
        foreach (['lpju', 'rambu'] as $type) {
            $result = $this->runFormScript($type, 'fill');

            $this->assertSame('APBD', $result['sumberLabel'], $type);
            $this->assertSame('5', $result['sumberValue'], $type);
            $this->assertSame(2024, $result['tahunValue'], $type);
            $this->assertSame('number', $result['tahunType'], $type);
        }
    }

    /**
     * Runs a form factory's sumber/tahun combobox logic in Node against stubbed lookups.
     *
     * @return array<string, mixed>
     */
    private function runFormScript(string $type, string $scenario, bool $sumberFails = false): array
    {
        $view = file_get_contents(resource_path("views/assets/{$type}/_form.blade.php"));
        $factory = $this->extractFactory($view, $type);
        $this->assertNotEmpty($factory, "Factory for {$type} form not found.");

        $script = 'const SUMBER_FAILS = '.($sumberFails ? 'true' : 'false').';'."\n"
            .'const handler = (url) => {'
            .'if (url === "/api/desa") return Promise.resolve({data:[{id:1,desa:"Kebumen",kecamatan:{kecamatan:"Kebumen"}}]});'
            .'if (url === "/api/sumber-dana") return SUMBER_FAILS ? Promise.reject(new Error("network")) : Promise.resolve({data:[{id:5,nama_sumber:"APBD"},{id:9,nama_sumber:"APBN"}]});'
            .'if (url === "/api/lpju") return Promise.resolve({data:[2025,2024]});'
            .'if (url === "/api/rambu") return Promise.resolve({data:[2026]});'
            .'return Promise.reject(new Error("unexpected url: " + url));'
            .'};'
            .'globalThis.window = { axios: { get: (url) => handler(url) } };'."\n"
            .$factory."\n"
            .$this->buildScenario($type, $scenario);

        $process = new Process(['node', '--input-type=module', '-e', $script]);
        $process->setTimeout(30);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());

        return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    }

    private function buildScenario(string $type, string $scenario): string
    {
        $head = <<<JS
        const key = (name) => ({ key: name, preventDefault() {} });
        const main = async () => {
            const state = {$type}Form(false, null);
            await state.init();
            const out = { all: state.lookups.sumberDana.map((source) => source.nama_sumber), yearLookups: state.lookups.years || [], desaCount: state.lookups.desa.length, lookupError: state.lookupError, error: state.error };
        JS;

        $body = match ($scenario) {
            'sumber' => <<<'JS'
                state.sumberSearch = 'apbd';
                out.searchApbd = state.filteredSumber.map((source) => source.nama_sumber);
                state.sumberSearch = 'tidak-ada';
                out.searchNoMatch = state.filteredSumber.map((source) => source.nama_sumber);

                state.selectSumber(state.lookups.sumberDana[0]);
                out.selectedId = state.form.sumber_dana_id;
                out.selectedType = typeof state.form.sumber_dana_id;
                out.selectedLabel = state.sumberSearch;

                state.clearSumber();
                state.openSumber = false;
                state.sumberKeydown(key('ArrowDown'));
                out.arrowOpens = state.openSumber === true;
                state.sumberKeydown(key('ArrowDown'));
                state.sumberKeydown(key('Enter'));
                out.enterSelected = state.sumberSearch;
                out.afterEnter = state.form.sumber_dana_id;
                state.sumberKeydown(key('Escape'));
                out.escapeClosed = state.openSumber === false;
                out.afterEscapeLabel = state.sumberSearch;
                state.clearSumber();
                out.afterClear = String(state.form.sumber_dana_id);
                process.stdout.write(JSON.stringify(out));
                };
                main().catch((error) => { console.error(error); process.exit(1); });
                JS,
            'tahun' => <<<'JS'
                state.form.tahun_anggaran = 2024;
                out.typedValue = state.form.tahun_anggaran;
                out.typedType = typeof state.form.tahun_anggaran;
                state.form.tahun_anggaran = 1800;
                out.outOfRange = state.form.tahun_anggaran;
                process.stdout.write(JSON.stringify(out));
                };
                main().catch((error) => { console.error(error); process.exit(1); });
                JS,
            'failure' => <<<'JS'
                out.lookupError = state.lookupError;
                out.all = state.lookups.sumberDana.map((source) => source.nama_sumber);
                process.stdout.write(JSON.stringify(out));
                };
                main().catch((error) => { console.error(error); process.exit(1); });
                JS,
            'fill' => <<<'JS'
                state.fill({ desa_id: 1, sumber_dana_id: 5, tahun_anggaran: 2024, alamat: 'Jl. Contoh' });
                out.sumberLabel = state.sumberSearch;
                out.sumberValue = String(state.form.sumber_dana_id);
                out.tahunValue = state.form.tahun_anggaran;
                out.tahunType = typeof state.form.tahun_anggaran;
                process.stdout.write(JSON.stringify(out));
                };
                main().catch((error) => { console.error(error); process.exit(1); });
                JS,
            default => throw new \InvalidArgumentException("Unknown scenario: {$scenario}"),
        };

        return $head."\n".$body;
    }

    private function extractFactory(string $view, string $type): string
    {
        $pattern = '/function '.$type.'Form\([^)]*\) \{.*?\n\}/s';
        preg_match($pattern, $view, $matches);

        return $matches[0] ?? '';
    }
}
