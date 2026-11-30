<?php

namespace App\Support;

class NameNormalizer
{
    public static function normalize(?string $value): string
    {
        $value = trim((string) $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return mb_strtoupper($value);
    }
}
