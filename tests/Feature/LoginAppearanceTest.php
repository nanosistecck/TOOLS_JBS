<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginAppearanceTest extends TestCase
{
    public function test_login_uses_glassmorphism_and_theme_tokens(): void
    {
        $source = file_get_contents(resource_path('PagesVuejs/Auth/Login.vue'));

        $this->assertStringContainsString('glass-panel', $source);
        $this->assertStringContainsString('var(--surface-glass)', $source);
        $this->assertStringContainsString('var(--text)', $source);
        $this->assertStringContainsString('visually-hidden', $source);
        $this->assertStringContainsString('.btn-docs--primary {', $source);
        $this->assertStringNotContainsString('fundo_login.jpg', $source);
        $this->assertStringNotContainsString('--doc-primary', $source);
    }
}
