<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginAppearanceTest extends TestCase
{
    public function test_login_uses_glassmorphism_and_theme_tokens(): void
    {
        // Login.vue delega os estilos para auth.css e usa classes globais de app.css.
        $vue = file_get_contents(resource_path('PagesVuejs/Auth/Login.vue'));
        $authCss = file_get_contents(resource_path('css/Componentes/auth.css'));
        $globalCss = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('login-card glass-panel', $vue);
        $this->assertStringContainsString('visually-hidden', $vue);
        $this->assertStringContainsString('.glass-panel {', $globalCss);
        $this->assertStringContainsString('var(--surface-glass)', $authCss);
        $this->assertStringContainsString('var(--text)', $authCss);
        $this->assertStringContainsString('.btn-docs--primary {', $authCss);
        $this->assertStringNotContainsString('fundo_login.jpg', $vue . $authCss . $globalCss);
        $this->assertStringNotContainsString('--doc-primary', $vue . $authCss . $globalCss);
    }
}
