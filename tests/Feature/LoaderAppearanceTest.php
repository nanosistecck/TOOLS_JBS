<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoaderAppearanceTest extends TestCase
{
    public function test_loading_and_splash_share_a_technological_mark(): void
    {
        $mark = file_get_contents(resource_path('PagesVuejs/components/Applications/LoadingMark.vue'));
        $this->assertStringContainsString('stroke-dasharray', $mark);
        $this->assertStringContainsString('build', $mark);
        $this->assertStringContainsString('aria-hidden', $mark);

        foreach (['Loading.vue', 'CapaAbertura.vue'] as $file) {
            $source = file_get_contents(resource_path("PagesVuejs/components/Applications/{$file}"));
            $this->assertStringContainsString('LoadingMark', $source, $file);
            $this->assertStringContainsString('prefers-reduced-motion', $source, $file);
            $this->assertStringNotContainsString('#3498db', $source, $file);
        }

        $splash = file_get_contents(resource_path('PagesVuejs/components/Applications/CapaAbertura.vue'));
        $this->assertStringNotContainsString('linear-gradient(135deg', $splash);
        $this->assertStringContainsString('jaViuCapa', $splash);
    }
}
