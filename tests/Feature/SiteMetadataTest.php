<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteMetadataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['app.url' => 'https://tool.nanosistecck.com.br']);
    }

    public function test_public_about_page_describes_the_service_without_login_or_javascript(): void
    {
        $response = $this->get('/sobre?ref=empresa')->assertOk();
        $response->assertSee('Formulários e documentos para o trabalho de escritório.')
            ->assertSee('BusinessApplication')
            ->assertSee('content="index, follow"', false)
            ->assertSee('href="https://tool.nanosistecck.com.br/sobre"', false)
            ->assertSee('content="https://tool.nanosistecck.com.br/icons/tools-forms-512.png"', false)
            ->assertDontSee('Tocare Music');

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $response->getContent(), $matches);
        $schema = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('WebApplication', $schema['@type']);
        $this->assertSame('https://tool.nanosistecck.com.br', $schema['url']);
    }

    public function test_login_has_consistent_metadata_and_a_public_information_link(): void
    {
        $this->get('/login?email=privado@example.com')->assertOk()
            ->assertSee('content="noindex, follow"', false)
            ->assertSee('href="https://tool.nanosistecck.com.br/login"', false)
            ->assertSee('Sobre o Tools Forms')
            ->assertDontSee('Letras de musicas')
            ->assertDontSee('com.brpwa');
    }

    public function test_sitemap_only_contains_the_public_presentation(): void
    {
        $this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>https://tool.nanosistecck.com.br/sobre</loc>', false)
            ->assertDontSee('/documentos');
    }

    public function test_private_documents_still_require_authentication(): void
    {
        $this->get('/documentos/modelos')->assertRedirect(route('login'));
        $this->get('/documentos/historico')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get('/documentos/modelos')
            ->assertOk()->assertSee('content="noindex, follow"', false);
    }

    public function test_both_public_manifests_describe_business_productivity(): void
    {
        foreach (['manifest.json', 'manifest.webmanifest'] as $file) {
            $manifest = json_decode(file_get_contents(public_path($file)), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame('Tools Forms', $manifest['name']);
            $this->assertSame(['business', 'productivity'], $manifest['categories']);
        }
    }
}
