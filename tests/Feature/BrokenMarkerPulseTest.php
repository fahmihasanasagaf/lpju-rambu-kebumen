<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Aset rusak cukup ditandai warna merah (tanpa cincin, agar peta ringan); denyut hanya untuk aset dengan aduan baru.
 */
class BrokenMarkerPulseTest extends TestCase
{
    public function test_rusak_markers_stay_red_and_only_new_complaints_pulse(): void
    {
        $content = $this->get('/')->assertOk()->getContent();
        $css = file_get_contents(resource_path('css/app.css'));
        $marker = file_get_contents(resource_path('views/components/asset-marker.blade.php'));

        $this->assertStringContainsString('asset-marker--${status}', $marker);
        $this->assertStringContainsString("rusak: { body: '#b91c1c'", $marker);
        $this->assertStringNotContainsString('.asset-marker--rusak::before', $css);

        $this->assertMatchesRegularExpression('/\.asset-marker--aduan::after \{[^}]*border: 2px solid #ef4444;[^}]*animation: asset-marker-pulse/', $css);
        $this->assertMatchesRegularExpression(
            '/@media \(prefers-reduced-motion: reduce\) \{[\s\S]{0,250}?\.asset-marker--aduan::before, \.asset-marker--aduan::after \{ animation: none;/',
            $css
        );

        $this->assertStringContainsString('asset-marker--${status}', $content);
    }
}
