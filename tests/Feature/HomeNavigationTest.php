<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeNavigationTest extends TestCase
{
    public function test_home_switches_between_mobile_and_desktop_menus(): void
    {
        $layout = file_get_contents(resource_path('PagesVuejs/components/Layouts/LayoutIndexPages.vue'));

        $this->assertStringContainsString('<NavBarMobile class="d-lg-none" />', $layout);
        $this->assertStringContainsString('<NavBarDesktop class="d-none d-lg-block" />', $layout);

        $desktop = file_get_contents(resource_path('PagesVuejs/components/Navs/NavBarDesktop.vue'));

        $this->assertStringContainsString('NavRouterIndex', $desktop);
        $this->assertStringContainsString('route(Nav.route)', $desktop);

        // A classe d-lg-none só chega ao DOM se o componente tiver raiz única.
        $mobile = file_get_contents(resource_path('PagesVuejs/components/Navs/NavBarMobile.vue'));
        $this->assertStringContainsString('<div class="NavBarMobileRoot">', $mobile);
    }
}
