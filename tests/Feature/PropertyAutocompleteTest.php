<?php

namespace Tests\Feature;

use Tests\TestCase;

class PropertyAutocompleteTest extends TestCase
{
    public function test_both_forms_show_property_suggestions_from_the_catalog(): void
    {
        $cases = [
            'index.vue' => 'nomeTerra',
            'conformidade.vue' => 'nomeFazenda',
        ];

        foreach ($cases as $file => $field) {
            $source = file_get_contents(resource_path("PagesVuejs/Pages/word/{$file}"));

            $this->assertStringContainsString('sugestoesPropriedadesVisiveis', $source, $file);
            $this->assertStringContainsString('sugestoesPropriedades', $source, $file);
            $this->assertStringContainsString('selecionarPropriedade', $source, $file);
            $this->assertMatchesRegularExpression(
                '/const sugestoesPropriedades = computed\(\(\) => \{[\s\S]*?if \(!produtor\) return \[\];/',
                $source,
                $file
            );
            $this->assertStringContainsString('aoPerderFocoPropriedade', $source, $file);
            $this->assertStringContainsString("v-model=\"form.{$field}\"", $source, $file);
            $this->assertStringContainsString("id=\"{$field}\"", $source, $file);
        }
    }
}
