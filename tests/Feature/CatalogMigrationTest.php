<?php

namespace Tests\Feature;

use App\Models\DocumentSubmission;
use App\Models\Producer;
use App\Models\Property;
use App\Models\User;
use App\Services\CatalogBackfill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_backfill_creates_master_records_and_keeps_generation_values(): void
    {
        $this->assertTrue(class_exists(CatalogBackfill::class));

        $user = User::factory()->create();
        $submission = DocumentSubmission::create([
            'user_id' => $user->id,
            'form_type' => 'mdb_garantia',
            'producer_name' => 'JOÃO SILVA',
            'producer_cpf' => '12345678900',
            'raw_data' => ['nomeTerra' => 'FAZENDA A', 'municipio' => 'BELÉM', 'estado' => 'PARÁ'],
            'values' => [],
            'warnings' => [],
            'variant' => 'limpo',
            'status' => 'ready',
        ]);

        app(CatalogBackfill::class)->run();

        $this->assertSame(1, Producer::forUser($user->id)->count());
        $producer = Producer::forUser($user->id)->first();
        $this->assertSame('JOÃO SILVA', $producer->name);
        $this->assertSame('12345678900', $producer->cpf);

        $this->assertSame(1, Property::forUser($user->id)->count());
        $property = Property::forUser($user->id)->first();
        $this->assertSame('FAZENDA A', $property->name);
        $this->assertSame($producer->id, $property->producer_id);

        $submission->refresh();
        $this->assertSame($producer->id, $submission->producer_id);
        $this->assertSame($property->id, $submission->property_id);
        $this->assertSame('JOÃO SILVA', $submission->producer_name);
        $this->assertSame('FAZENDA A', $submission->raw_data['nomeTerra']);
    }
}
