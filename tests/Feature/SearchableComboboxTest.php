<?php

namespace Tests\Feature;

use Symfony\Component\Process\Process;
use Tests\TestCase;

class SearchableComboboxTest extends TestCase
{
    public function test_sumber_dana_and_year_comboboxes_reuse_the_desa_pattern(): void
    {
        foreach (['lpju', 'rambu'] as $type) {
            $view = file_get_contents(resource_path("views/assets/{$type}/_form.blade.php"));

            // Same ARIA pattern as the desa combobox, three comboboxes per form.
            $this->assertSame(3, substr_count($view, 'role="combobox"'), $type);
            $this->assertSame(3, substr_count($view, 'role="listbox"'), $type);
            $this->assertSame(3, substr_count($view, 'aria-autocomplete="list"'), $type);

            // Labels stay tied to their inputs, and values are carried by hidden inputs.
            foreach ([['sumber_dana_search', 'sumber_dana_id'], ['tahun_search', 'tahun_anggaran']] as [$inputId, $fieldName]) {
                $this->assertStringContainsString('for="'.$inputId.'"', $view, $type);
                $this->assertStringContainsString('id="'.$inputId.'"', $view, $type);
                $this->assertStringContainsString('name="'.$fieldName.'"', $view, $type);
            }

            // Keyboard handlers and shared desa CSS classes.
            foreach (['sumberKeydown($event)', 'tahunKeydown($event)', 'desa-options', 'desa-option'] as $needle) {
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

    public function test_year_options_offer_existing_plus_current_and_next_year(): void
    {
        foreach (['lpju', 'rambu'] as $type) {
            $result = $this->runFormScript($type, 'tahun');
            $current = (int) date('Y');

            // Existing years from both assets plus the current and next budget year.
            $this->assertSame(array_values(array_unique([$current + 1, $current, 2026, 2025, 2024])), $result['yearOptions'], $type);

            // Search filters by substring.
            $this->assertSame([2024], $result['search202'], $type);
            $this->assertSame([], $result['searchNoMatch'], $type);

            // The value sent to the API stays a number, never a string.
            $this->assertSame(2024, $result['selectedValue'], $type);
            $this->assertSame('number', $result['selectedType'], $type);

            // Keyboard: ArrowDown opens, Enter selects the highlighted year, Escape closes.
            $this->assertTrue($result['arrowOpens'], $type);
            $this->assertSame('number', $result['enterType'], $type);
            $this->assertTrue($result['escapeClosed'], $type);
            $this->assertSame('2026', $result['afterEscapeLabel'], $type);

            $this->assertSame('', $result['afterClear'], $type);
        }
    }

    public function test_sumber_dana_lookup_failure_is_reported_without_killing_the_form(): void
    {
        foreach (['lpju', 'rambu'] as $type) {
            $result = $this->runFormScript($type, 'failure', sumberFails: true);

            $this->assertNotSame('', $result['lookupError'], $type);
            $this->assertStringContainsString('sumber dana', $result['lookupError'], $type);
            $this->assertSame([], $result['all'], $type);

            // The rest of the form still initializes: desa lookup, year options, no fatal error.
            $this->assertSame(1, $result['desaCount'], $type);
            $this->assertSame('', $result['error'], $type);
            $this->assertNotEmpty($result['yearOptions'], $type);
        }
    }

    public function test_edit_mode_syncs_lookup_labels_into_the_search_inputs(): void
    {
        foreach (['lpju', 'rambu'] as $type) {
            $result = $this->runFormScript($type, 'fill');

            $this->assertSame('APBD', $result['sumberLabel'], $type);
            $this->assertSame('2024', $result['tahunLabel'], $type);
            $this->assertSame('5', $result['sumberValue'], $type);
            $this->assertSame(2024, $result['tahunValue'], $type);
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
            const out = { all: state.lookups.sumberDana.map((source) => source.nama_sumber), yearOptions: state.yearOptions, desaCount: state.lookups.desa.length, lookupError: state.lookupError, error: state.error };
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
                state.tahunSearch = '2024';
                out.search202 = state.filteredTahun;
                state.tahunSearch = 'tidak-ada';
                out.searchNoMatch = state.filteredTahun;

                state.selectTahun(2024);
                out.selectedValue = state.form.tahun_anggaran;
                out.selectedType = typeof state.form.tahun_anggaran;

                state.clearTahun();
                state.openTahun = false;
                state.tahunSearch = '';
                state.tahunKeydown(key('ArrowDown'));
                out.arrowOpens = state.openTahun === true;
                state.tahunKeydown(key('ArrowDown'));
                state.tahunKeydown(key('Enter'));
                out.enterType = typeof state.form.tahun_anggaran;
                state.tahunKeydown(key('Escape'));
                out.escapeClosed = state.openTahun === false;
                out.afterEscapeLabel = state.tahunSearch;
                state.clearTahun();
                out.afterClear = String(state.form.tahun_anggaran);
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
                out.tahunLabel = state.tahunSearch;
                out.sumberValue = String(state.form.sumber_dana_id);
                out.tahunValue = state.form.tahun_anggaran;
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
