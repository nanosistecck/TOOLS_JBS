<?php

namespace Tests\Feature;

use Tests\TestCase;

class TopBarStackingTest extends TestCase
{
    public function test_all_fixed_top_bars_stack_above_page_content(): void
    {
        $files = [
            'PagesVuejs/components/Navs/NavbarTop.vue',
            'PagesVuejs/components/Navs/NavBarSubPage.vue',
            'PagesVuejs/components/Navs/NavBarPageAcess.vue',
            'PagesVuejs/components/Navs/NavBarDesktop.vue',
        ];

        foreach ($files as $file) {
            $this->assertStringContainsString('z-index: 1000;', file_get_contents(resource_path($file)), $file);
        }
    }
}
