<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProducerSectionTest extends TestCase
{
    public function test_master_selects_live_inside_the_producer_section(): void
    {
        $cases = [
            'index.vue' => 3,
            'conformidade.vue' => 2,
        ];

        foreach ($cases as $file => $expectedSections) {
            $source = file_get_contents(resource_path("PagesVuejs/Pages/word/{$file}"));

            $this->assertStringNotContainsString('Produtor e propriedade', $source, $file);
            $this->assertStringNotContainsString('id="produtor_id"', $source, $file);
            $this->assertStringNotContainsString('id="propriedade_id"', $source, $file);
            $this->assertSame($expectedSections, substr_count($source, '<section class="form-section">'), $file);
        }
    }
}
