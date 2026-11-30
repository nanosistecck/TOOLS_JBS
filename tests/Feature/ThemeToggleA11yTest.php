<?php

namespace Tests\Feature;

use Tests\TestCase;

class ThemeToggleA11yTest extends TestCase
{
    public function test_toggle_has_stable_name_because_aria_pressed_conveys_state(): void
    {
        $source = file_get_contents(resource_path('PagesVuejs/components/Buttons/ThemeToggle.vue'));

        // Nome estável + aria-pressed: o estado não pode contradizer o rótulo.
        $this->assertStringContainsString('aria-label="Tema escuro"', $source);
        $this->assertStringNotContainsString(':aria-label=', $source);
        $this->assertStringNotContainsString(':title=', $source);
        $this->assertStringContainsString(':aria-pressed="theme === \'dark\'"', $source);
    }
}
