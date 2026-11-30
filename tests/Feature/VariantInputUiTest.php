<?php

namespace Tests\Feature;

use Tests\TestCase;

class VariantInputUiTest extends TestCase
{
    public function test_variant_field_is_a_free_text_input_with_suggestions(): void
    {
        $source = file_get_contents(resource_path('PagesVuejs/Pages/documents/Modelos.vue'));

        $this->assertStringContainsString('variant_options', $source);
        $this->assertStringContainsString('<datalist', $source);
        $this->assertStringContainsString('v-model="upload.variant"', $source);
        $this->assertStringContainsString('autocomplete="off"', $source);
        $this->assertStringContainsString('Escolha uma variante existente', $source);
        $this->assertStringNotContainsString('<select id="variant"', $source);
    }
}
