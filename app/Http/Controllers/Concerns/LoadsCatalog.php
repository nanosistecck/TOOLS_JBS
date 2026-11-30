<?php

namespace App\Http\Controllers\Concerns;

use App\Models\DocumentTemplate;
use App\Models\Producer;
use App\Models\Property;

trait LoadsCatalog
{
    private function modelsFor(?int $userId, string $formType): array
    {
        if ($userId === null) {
            return [];
        }

        return DocumentTemplate::forUser($userId)
            ->active()
            ->where('form_type', $formType)
            ->orderBy('name')
            ->get(['id', 'name', 'variant'])
            ->map(fn (DocumentTemplate $template) => [
                'id' => $template->id,
                'name' => $template->name,
                'variant' => $template->variant,
            ])->all();
    }

    private function catalogFor(?int $userId): array
    {
        if ($userId === null) {
            return ['produtores' => [], 'propriedades' => []];
        }

        return [
            'produtores' => Producer::forUser($userId)
                ->orderBy('name')
                ->get(['id', 'name', 'cpf'])
                ->map(fn (Producer $producer) => [
                    'id' => $producer->id,
                    'name' => $producer->name,
                    'cpf' => $producer->cpf,
                ])->all(),
            'propriedades' => Property::forUser($userId)
                ->orderBy('name')
                ->get(['id', 'producer_id', 'name', 'municipio', 'estado'])
                ->map(fn (Property $property) => [
                    'id' => $property->id,
                    'producer_id' => $property->producer_id,
                    'name' => $property->name,
                    'municipio' => $property->municipio,
                    'estado' => $property->estado,
                ])->all(),
        ];
    }
}
