<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminNavigationTest extends TestCase
{
    public function test_nav_exposes_admin_item_behind_master_flag(): void
    {
        $source = file_get_contents(resource_path('plugins/NavRouterLink.js'));

        $this->assertStringContainsString('admin.usuarios.index', $source);
        $this->assertStringContainsString('masterOnly: true', $source);
        $this->assertStringContainsString('navIndexFor', $source);
    }

    public function test_both_navigation_bars_use_the_filtered_list(): void
    {
        $desktop = file_get_contents(resource_path('PagesVuejs/components/Navs/NavBarDesktop.vue'));
        $mobile = file_get_contents(resource_path('PagesVuejs/components/Navs/NavBarMobile.vue'));

        $this->assertStringContainsString('navIndexFor', $desktop);
        $this->assertStringContainsString('navIndexFor', $mobile);
        $this->assertStringContainsString('is_master', $desktop);
        $this->assertStringContainsString('is_master', $mobile);
    }
}
