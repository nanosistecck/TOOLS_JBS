<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConfirmDialogAppearanceTest extends TestCase
{
    public function test_confirm_dialog_uses_centered_frosted_glass_and_accessible_pattern(): void
    {
        $source = file_get_contents(resource_path('PagesVuejs/components/Modals/ConfirmDialog.vue'));

        $this->assertStringContainsString('<Teleport', $source);
        $this->assertStringContainsString('role="dialog"', $source);
        $this->assertStringContainsString('aria-modal="true"', $source);
        $this->assertStringContainsString('aria-labelledby', $source);
        $this->assertStringContainsString('aria-describedby', $source);
        $this->assertStringContainsString('backdrop-filter: blur(', $source);
        $this->assertStringContainsString('var(--surface-glass)', $source);
        $this->assertStringContainsString('var(--error)', $source);
        $this->assertStringContainsString('prefers-reduced-motion', $source);
        $this->assertStringContainsString('Escape', $source);
        $this->assertStringContainsString('place-items: center', $source);
        $this->assertStringNotContainsString('outline: none', $source);
    }

    public function test_confirm_dialog_is_globally_registered(): void
    {
        $source = file_get_contents(base_path('resources/js/componentsJs/Modals.js'));

        $this->assertStringContainsString('ConfirmDialog', $source);
    }
}
