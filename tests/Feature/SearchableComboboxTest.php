<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class SearchableComboboxTest extends TestCase
{
    public function test_open_combobox_is_raised_above_the_fields_below_it(): void
    {
        // Daftar pilihan yang terbuka tidak boleh tertutup kolom berikutnya (misalnya Desa di atas Sumber dana di HP).
        $component = file_get_contents(resource_path('views/components/searchable-select.blade.php'));
        $this->assertStringContainsString(":style=\"open ? 'z-index: 45' : ''\"", $component);

        // Tambalan z-index per halaman tidak dipakai lagi; urutan tumpukan diatur komponen.
        foreach (File::allFiles(resource_path('views')) as $view) {
            $this->assertDoesNotMatchRegularExpression('/<x-searchable-select [^>]*class="[^"]*\bz-\d+/', $view->getContents(), $view->getRelativePathname());
        }
    }

    public function test_component_renders_an_accessible_combobox_bound_to_the_parent_model(): void
    {
        $html = (string) $this->blade(
            '<x-searchable-select id="sumber_dana_search" label="Sumber dana" model="form.sumber_dana_id" options="sumberOptions" required error="fieldErrors.sumber_dana_id" />'
        );

        $this->assertStringContainsString('x-modelable="value"', $html);
        $this->assertStringContainsString('x-model="form.sumber_dana_id"', $html);
        $this->assertStringContainsString('searchableSelect(() => sumberOptions', $html);
        $this->assertStringContainsString('for="sumber_dana_search"', $html);
        $this->assertStringContainsString('role="combobox"', $html);
        $this->assertStringContainsString('role="listbox"', $html);
        $this->assertStringContainsString('aria-autocomplete="list"', $html);
        $this->assertStringContainsString('x-text="fieldErrors.sumber_dana_id"', $html);
        $this->assertStringContainsString('<span class="text-red-500">*</span>', $html);
    }

    public function test_asset_forms_reuse_the_component_for_desa_and_sumber_dana_and_type_the_year(): void
    {
        foreach (['lpju', 'rambu'] as $type) {
            $form = file_get_contents(resource_path("views/assets/{$type}/_form.blade.php"));
            $this->assertStringContainsString('<x-pemasangan-aset />', $form, $type);
            $view = $form.file_get_contents(resource_path('views/components/pemasangan-aset.blade.php'));

            $this->assertSame(2, substr_count($view, '<x-searchable-select'), $type);
            $this->assertStringContainsString('model="form.desa_id" options="desaOptions"', $view, $type);
            $this->assertStringContainsString('model="form.sumber_dana_id" options="sumberOptions"', $view, $type);
            $this->assertStringNotContainsString('sumberKeydown', $view, "{$type}: combobox logic lives in the component only.");

            // The budget year is typed straight into the form, never picked from a list.
            $this->assertStringContainsString('name="tahun_anggaran"', $view, $type);
            $this->assertStringContainsString('type="number"', $view, $type);
        }
    }

    public function test_component_filters_selects_and_handles_the_keyboard(): void
    {
        $result = $this->runComponentScript(<<<'JS'
            const select = searchableSelect(() => items, 'sumber');
            out.all = select.items.map((item) => item.label);

            select.query = 'apbd';
            out.searchApbd = select.matches.map((item) => item.label);
            select.query = 'tidak-ada';
            out.searchNoMatch = select.matches.map((item) => item.label);

            select.choose(select.items[0]);
            out.selectedValue = select.value;
            out.selectedType = typeof select.value;
            out.selectedLabel = select.query;
            // Reopening without typing lists every option, not just the chosen label.
            select.show();
            out.reopened = select.matches.length;
            select.close();

            select.clear();
            select.keydown(key('ArrowDown'));
            out.arrowOpens = select.open === true;
            select.keydown(key('ArrowDown'));
            select.keydown(key('Enter'));
            out.enterSelected = select.query;
            out.afterEnter = select.value;
            select.keydown(key('Escape'));
            out.escapeClosed = select.open === false;
            out.afterEscapeLabel = select.query;
            select.clear();
            out.afterClear = select.value;

            // Options can arrive after the component started (lookups load asynchronously).
            const late = searchableSelect(() => lateItems, 'late');
            late.value = '9';
            lateItems.push({ value: 9, label: 'APBN' });
            out.lateLabel = late.selected?.label;
        JS);

        $this->assertSame(['APBD', 'APBN'], $result['all']);
        $this->assertSame(['APBD'], $result['searchApbd']);
        $this->assertSame([], $result['searchNoMatch']);
        $this->assertSame('5', $result['selectedValue']);
        $this->assertSame('string', $result['selectedType']);
        $this->assertSame('APBD', $result['selectedLabel']);
        $this->assertSame(2, $result['reopened']);
        $this->assertTrue($result['arrowOpens']);
        $this->assertSame('APBN', $result['enterSelected']);
        $this->assertSame('9', $result['afterEnter']);
        $this->assertTrue($result['escapeClosed']);
        $this->assertSame('APBN', $result['afterEscapeLabel']);
        $this->assertSame('', $result['afterClear']);
        $this->assertSame('APBN', $result['lateLabel']);
    }

    public function test_asset_forms_build_options_and_survive_a_failed_sumber_dana_lookup(): void
    {
        foreach (['lpju', 'rambu'] as $type) {
            $ok = $this->runFormScript($type, sumberFails: false);
            $this->assertSame([['value' => 1, 'label' => 'Kebumen — Kebumen']], $ok['desaOptions'], $type);
            $this->assertSame(['APBD', 'APBN'], array_column($ok['sumberOptions'], 'label'), $type);
            $this->assertSame('', $ok['lookupError'], $type);
            $this->assertSame([], $ok['requested'], "{$type}: the budget year is typed, never looked up.");

            $failed = $this->runFormScript($type, sumberFails: true);
            $this->assertStringContainsString('sumber dana', $failed['lookupError'], $type);
            $this->assertSame([], $failed['sumberOptions'], $type);
            $this->assertSame(1, count($failed['desaOptions']), "{$type}: the rest of the form still initializes.");
            $this->assertSame('', $failed['error'], $type);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function runComponentScript(string $body): array
    {
        $component = file_get_contents(resource_path('views/components/searchable-select.blade.php'));
        preg_match('/function searchableSelect\(source, id\) \{.*?\n {8}\}/s', $component, $match);
        $this->assertNotEmpty($match, 'searchableSelect() not found in the component.');

        $script = $match[0]."\n"
            .'const key = (name) => ({ key: name, preventDefault() {} });'
            .'const items = [{ value: 5, label: "APBD" }, { value: 9, label: "APBN" }];'
            .'const lateItems = [];'
            .'const out = {};'
            .$body."\n"
            .'process.stdout.write(JSON.stringify(out));';

        return $this->runNode($script);
    }

    /**
     * @return array<string, mixed>
     */
    private function runFormScript(string $type, bool $sumberFails): array
    {
        $view = file_get_contents(resource_path("views/assets/{$type}/_form.blade.php"));
        preg_match('/function '.$type.'Form\([^)]*\) \{.*?\n\}/s', $view, $match);
        $this->assertNotEmpty($match, "Factory for {$type} form not found.");

        $script = 'const requested = [];'
            .'const handler = (url) => {'
            .'if (url === "/referensi/desa") return Promise.resolve({data:[{id:1,desa:"Kebumen",kecamatan:{kecamatan:"Kebumen"}}]});'
            .'if (url === "/referensi/sumber-dana") return '.($sumberFails ? 'Promise.reject(new Error("network"))' : 'Promise.resolve({data:[{id:5,nama_sumber:"APBD"},{id:9,nama_sumber:"APBN"}]})').';'
            .'requested.push(url); return Promise.reject(new Error("unexpected url: " + url));'
            .'};'
            .'globalThis.window = { axios: { get: (url) => handler(url) }, isiAlamatDariPeta: () => ({ jalanTerdeteksi: "", mencariJalan: false }) };'."\n"
            .$match[0]."\n"
            .'const state = '.$type.'Form(false, null);'
            .'state.$watch = () => {};'
            .'state.init().then(() => process.stdout.write(JSON.stringify({'
            .'desaOptions: state.desaOptions, sumberOptions: state.sumberOptions,'
            .'lookupError: state.lookupError, error: state.error, requested,'
            .'}))).catch((error) => { console.error(error); process.exit(1); });';

        return $this->runNode($script);
    }

    /**
     * @return array<string, mixed>
     */
    private function runNode(string $script): array
    {
        $process = new Process(['node', '--input-type=module', '-e', $script]);
        $process->setTimeout(30);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());

        return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    }
}
