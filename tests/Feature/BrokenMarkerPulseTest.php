<?php

namespace Tests\Feature;

use Tests\TestCase;

class BrokenMarkerPulseTest extends TestCase
{
    public function test_rusak_markers_pulse_like_an_earthquake_alert_and_stay_red(): void
    {
        $content = $this->get('/')->assertOk()->getContent();
        $css = file_get_contents(resource_path('css/app.css'));
        $marker = file_get_contents(resource_path('views/components/asset-marker.blade.php'));

        // The broken status keeps its red alert colour on both asset shapes.
        $this->assertStringContainsString('asset-marker--${status}', $marker);
        $this->assertStringContainsString("rusak: { body: '#b91c1c'", $marker);

        // An epicentre pulse: expanding rings anchored at the marker's ground point.
        $this->assertStringContainsString('.asset-marker--rusak::before', $css);
        $this->assertMatchesRegularExpression(
            '/@keyframes asset-marker-pulse \{[^}]*opacity: 0\.7;[^}]*\}[^}]*opacity: 0;/s',
            $css,
            'Rings must fade out as they expand.'
        );
        $this->assertMatchesRegularExpression('/\.asset-marker--rusak::before,[\s\S]{0,80}\.asset-marker--rusak::after \{[\s\S]{0,400}border: 2px solid #ef4444/s', $css);
        $this->assertMatchesRegularExpression('/\.asset-marker--rusak::after \{ animation-delay: 1s;/s', $css, 'Two staggered rings read as a repeating alert.');

        // The motion is ambient, so it must stop for reduced-motion users.
        $this->assertMatchesRegularExpression(
            '/@media \(prefers-reduced-motion: reduce\) \{[\s\S]{0,250}?\.asset-marker--rusak::before, \.asset-marker--rusak::after \{ animation: none;/',
            $css
        );

        // The marker renders its status class on the landing page and the dashboard alike.
        $this->assertStringContainsString('asset-marker--${status}', $content);
    }
}
