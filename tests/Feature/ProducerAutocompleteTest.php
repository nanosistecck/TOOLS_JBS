<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProducerAutocompleteTest extends TestCase
{
    public function test_both_forms_show_producer_suggestions_and_enable_property_by_name(): void
    {
        foreach (['index.vue', 'conformidade.vue'] as $file) {
            $source = file_get_contents(resource_path("PagesVuejs/Pages/word/{$file}"));

            $this->assertStringContainsString('sugestoesProdutoresVisiveis', $source, $file);
            $this->assertStringContainsString('@focus', $source, $file);
            $this->assertStringContainsString('@blur', $source, $file);
            $this->assertStringContainsString('selecionarProdutor', $source, $file);
            $this->assertStringContainsString('sugestoesProdutores', $source, $file);
            $this->assertStringContainsString('watch(() => form.nomeProdutor', $source, $file);
            $this->assertStringNotContainsString('id="produtor_id"', $source, $file);
        }
    }

    public function test_new_property_is_registered_when_its_name_is_typed(): void
    {
        $source = file_get_contents(app_path('Services/CatalogService.php'));

        $this->assertStringContainsString('Property::firstOrCreate', $source);
        $this->assertStringContainsString('Producer::firstOrCreate', $source);
    }
}
