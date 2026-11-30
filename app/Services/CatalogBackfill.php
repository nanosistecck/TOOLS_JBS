<?php

namespace App\Services;

use App\Models\Producer;
use App\Models\Property;
use App\Support\NameNormalizer;
use Illuminate\Support\Facades\DB;

class CatalogBackfill
{
    public function run(): void
    {
        DB::table('document_submissions')
            ->orderBy('id')
            ->chunkById(100, function ($submissions) {
                foreach ($submissions as $submission) {
                    $raw = json_decode((string) ($submission->raw_data ?? ''), true);
                    $raw = is_array($raw) ? $raw : [];

                    $producerName = $submission->producer_name ?: ($raw['nomeProdutor'] ?? null);
                    if (!$producerName) {
                        continue;
                    }

                    $producer = Producer::firstOrCreate(
                        [
                            'user_id' => $submission->user_id,
                            'name' => NameNormalizer::normalize($producerName),
                        ],
                        ['cpf' => $submission->producer_cpf ?: ($raw['cpf'] ?? null)]
                    );

                    $propertyName = $raw['nomeTerra'] ?? $raw['nomeFazenda'] ?? null;
                    $propertyId = null;

                    if ($propertyName) {
                        $property = Property::firstOrCreate(
                            [
                                'user_id' => $submission->user_id,
                                'producer_id' => $producer->id,
                                'name' => NameNormalizer::normalize($propertyName),
                            ],
                            [
                                'municipio' => $raw['municipio'] ?? null,
                                'estado' => $raw['estado'] ?? null,
                            ]
                        );
                        $propertyId = $property->id;
                    }

                    DB::table('document_submissions')
                        ->where('id', $submission->id)
                        ->update([
                            'producer_id' => $producer->id,
                            'property_id' => $propertyId,
                        ]);
                }
            });
    }
}
