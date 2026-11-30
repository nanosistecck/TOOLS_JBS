<?php

namespace Tests\Feature;

use Tests\TestCase;

class HiddenMenuItemsTest extends TestCase
{
    public function test_search_and_more_are_hidden_from_all_menus(): void
    {
        $source = file_get_contents(resource_path('plugins/NavRouterLink.js'));

        $this->assertStringNotContainsString('search.index', $source);
        $this->assertStringNotContainsString('more.index', $source);
        $this->assertStringContainsString('player.search', $source);
        $this->assertStringContainsString('index.home', $source);
        $this->assertStringContainsString('documentos.historico', $source);
    }
}
