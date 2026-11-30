<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use InvalidArgumentException;
use ZipArchive;

class DocumentDataProcessor
{
    private ?string $nowTime = null;

    public function validate(array|Request $input, string $formType): array
    {
        $rules = [];

        foreach (config("forms.{$formType}.fields", []) as $field => $options) {
            if (!empty($options['rules'])) {
                $rules[$field] = implode('|', $options['rules']);
            }
        }

        if ($input instanceof Request) {
            return $input->validate($rules);
        }

        return \Illuminate\Support\Facades\Validator::make($input, $rules)->validate();
    }

    public function transform(string $formType, array $input): array
    {
        $config = config("forms.{$formType}");

        if (!is_array($config)) {
            throw new InvalidArgumentException("Formulário {$formType} não configurado.");
        }

        $values = [];

        foreach ($config['fields'] ?? [] as $field => $options) {
            $value = $input[$field] ?? null;

            foreach ($options['outputs'] ?? [] as $tag => $transforms) {
                $values[$tag] = $this->apply($value, $transforms);
            }
        }

        foreach ($config['computed'] ?? [] as $tag => $options) {
            $value = array_key_exists('from', $options)
                ? ($input[$options['from']] ?? null)
                : null;
            unset($options['from']);

            $values[$tag] = $this->apply($value, $options);
        }

        return ['raw' => $input, 'values' => $values];
    }

    public function detectTags(string $absolutePath): array
    {
        if (!is_file($absolutePath)) {
            return [];
        }

        $zip = new ZipArchive();
        if ($zip->open($absolutePath) !== true) {
            return [];
        }

        $tags = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (!preg_match('#^word/(document|header\d*|footer\d*)\.xml$#', (string) $name)) {
                continue;
            }

            $xml = $zip->getFromIndex($i);
            if ($xml === false) {
                continue;
            }

            // Macro pode estar dividida entre runs do XML; remover as tags primeiro.
            $text = strip_tags($xml);
            if (preg_match_all('/\$\{([^}]+)\}/u', $text, $matches)) {
                foreach ($matches[1] as $tag) {
                    $tags[trim($tag)] = true;
                }
            }
        }

        $zip->close();

        return array_keys($tags);
    }

    private function apply(mixed $value, array $transforms): string
    {
        foreach ($transforms as $name => $setting) {
            switch ($name) {
                case 'default':
                    if ($value === null || $value === '') {
                        $value = $setting;
                    }
                    break;

                case 'empty':
                    if ($value === null || $value === '') {
                        return (string) $setting;
                    }
                    break;

                case 'upper':
                    if ($setting) {
                        $value = mb_strtoupper((string) $value, 'UTF-8');
                    }
                    break;

                case 'cpf_format':
                    if ($setting && $value !== null && $value !== '') {
                        $digits = preg_replace('/\D/', '', (string) $value);
                        $value = substr($digits, 0, 3) . '.' .
                            substr($digits, 3, 3) . '.' .
                            substr($digits, 6, 3) . '-' .
                            substr($digits, 9, 2);
                    }
                    break;

                case 'cpf_numbers':
                    if ($setting) {
                        $value = preg_replace('/\D/', '', (string) $value);
                    }
                    break;

                case 'date':
                    if ($setting && $value !== null && $value !== '') {
                        $carbon = Carbon::parse($value);
                        if (!empty($transforms['locale'])) {
                            $value = $carbon->locale($transforms['locale'])->translatedFormat($setting);
                        } else {
                            $value = $carbon->format($setting);
                        }
                    }
                    break;

                case 'locale':
                    // Aplicado junto com 'date'.
                    break;

                case 'gtas':
                    if ($setting && $value !== null && $value !== '') {
                        $value = preg_replace('/,\s*/', ', ', mb_strtoupper((string) $value, 'UTF-8'));
                    }
                    break;

                case 'now_time':
                    if ($setting) {
                        $this->nowTime ??= date('H:i:s');
                        $value = $this->nowTime;
                    }
                    break;
            }
        }

        return (string) $value;
    }
}
