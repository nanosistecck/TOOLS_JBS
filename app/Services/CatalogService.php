<?php

namespace App\Services;

use App\Models\Producer;
use App\Models\Property;
use App\Support\NameNormalizer;

class CatalogService
{
    public function resolve(int $userId, array $input, string $formType): array
    {
        $producer = $this->resolveProducer($userId, $input);
        $property = $this->resolveProperty($userId, $input, $formType, $producer);

        return [
            'producer_id' => $producer?->id,
            'property_id' => $property?->id,
        ];
    }

    private function resolveProducer(int $userId, array $input): ?Producer
    {
        $selectedId = $input['produtor_id'] ?? null;
        $producer = $selectedId
            ? Producer::forUser($userId)->whereKey($selectedId)->first()
            : null;

        $name = NameNormalizer::normalize($input['nomeProdutor'] ?? null);
        $cpf = $input['cpf'] ?? null;

        if ($producer) {
            $changes = [];
            if ($name !== '' && $producer->name !== $name) {
                $changes['name'] = $name;
            }
            if ($cpf !== null && $producer->cpf !== $cpf) {
                $changes['cpf'] = $cpf;
            }
            if ($changes) {
                $producer->update($changes);
            }

            return $producer;
        }

        if ($name === '') {
            return null;
        }

        $producer = Producer::firstOrCreate(
            ['user_id' => $userId, 'name' => $name],
            ['cpf' => $cpf]
        );

        if ($cpf !== null && $producer->cpf !== $cpf) {
            $producer->update(['cpf' => $cpf]);
        }

        return $producer;
    }

    private function resolveProperty(int $userId, array $input, string $formType, ?Producer $producer): ?Property
    {
        if (!$producer) {
            return null;
        }

        $selectedId = $input['propriedade_id'] ?? null;
        $property = $selectedId
            ? Property::forUser($userId)->whereKey($selectedId)->first()
            : null;
        if ($property && $property->producer_id !== $producer->id) {
            $property = null;
        }

        $field = $formType === 'conformidade' ? 'nomeFazenda' : 'nomeTerra';
        $name = NameNormalizer::normalize($input[$field] ?? null);
        $municipio = $input['municipio'] ?? null;
        $estado = $input['estado'] ?? null;

        if ($property) {
            $changes = [];
            if ($name !== '' && $property->name !== $name) {
                $changes['name'] = $name;
            }
            if ($municipio !== null && $property->municipio !== $municipio) {
                $changes['municipio'] = $municipio;
            }
            if ($estado !== null && $property->estado !== $estado) {
                $changes['estado'] = $estado;
            }
            if ($changes) {
                $property->update($changes);
            }

            return $property;
        }

        if ($name === '') {
            return null;
        }

        $property = Property::firstOrCreate(
            ['user_id' => $userId, 'producer_id' => $producer->id, 'name' => $name],
            ['municipio' => $municipio, 'estado' => $estado]
        );

        $updates = [];
        if ($municipio !== null && $property->municipio !== $municipio) {
            $updates['municipio'] = $municipio;
        }
        if ($estado !== null && $property->estado !== $estado) {
            $updates['estado'] = $estado;
        }
        if ($updates) {
            $property->update($updates);
        }

        return $property;
    }
}
