<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AlpineBindingTest extends TestCase
{
    /**
     * `:style` berupa teks menimpa seluruh atribut style, termasuk `display: none` dari x-show,
     * sehingga elemen yang seharusnya tersembunyi (misalnya tooltip grafik dashboard) langsung tampil.
     * Elemen ber-x-show wajib memakai `:style` bentuk objek, misalnya `:style="{ bottom: ... }"`.
     */
    public function test_elements_with_x_show_bind_style_as_an_object(): void
    {
        foreach (File::allFiles(resource_path('views')) as $view) {
            preg_match_all('/<[a-zA-Z][^<>]*?(?::style|x-bind:style)="([^"]*)"[^<>]*>/s', $view->getContents(), $tags, PREG_SET_ORDER);
            foreach ($tags as [$tag, $value]) {
                if (str_contains($tag, 'x-show')) {
                    $this->assertStringStartsWith('{', trim($value), "{$view->getRelativePathname()}: {$tag}");
                }
            }
        }
    }
}
