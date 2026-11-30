<?php

namespace App\Services;

use App\Models\DocumentGeneratedFile;
use App\Models\DocumentSubmission;
use App\Models\DocumentTemplate;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\TemplateProcessor;
use RuntimeException;

class DocumentGenerationService
{
    public function __construct(
        private DocumentDataProcessor $processor,
        private CatalogService $catalog
    ) {
    }

    public function generate(string $formType, array $input, ?string $variant = null): ?DocumentSubmission
    {
        $userId = (int) auth()->id();
        $sourceId = $input['source_submission_id'] ?? null;
        if ($sourceId && !DocumentSubmission::forUser($userId)->whereKey($sourceId)->exists()) {
            $sourceId = null;
        }

        $validated = $this->processor->validate($input, $formType);
        $data = $this->processor->transform($formType, $validated);
        $values = $data['values'];

        // Cadastro mestre é resolvido depois da validação e nunca bloqueia a geração do Word.
        try {
            $master = $this->catalog->resolve($userId, $input, $formType);
        } catch (\Throwable $e) {
            Log::error('Falha ao resolver cadastro mestre: ' . $e->getMessage());
            $master = ['producer_id' => null, 'property_id' => null];
        }

        // Modelo enviado pelo próprio usuário: ID inválido/alheio é ignorado e cai no fallback por variante.
        $selectedModel = null;
        $modelId = $input['modelo_id'] ?? null;
        if ($modelId) {
            $selectedModel = DocumentTemplate::forUser($userId)
                ->active()
                ->where('form_type', $formType)
                ->whereKey($modelId)
                ->first();
        }
        if ($selectedModel) {
            $variant = $selectedModel->variant;
        }

        $variants = config("forms.{$formType}.variants", ['padrao' => 'modelos']);
        $variantKnown = $variant !== null && (
            array_key_exists($variant, $variants)
            || DocumentTemplate::forUser($userId)
                ->active()
                ->where('form_type', $formType)
                ->where('variant', $variant)
                ->exists()
        );
        if ($variant !== null && ! $variantKnown) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'modelo' => 'Modelo inválido.',
            ]);
        }
        $variant ??= array_key_first($variants);
        $folder = DocumentTemplate::storageFolderFor($formType, $variant);
        $storageFolder = config("forms.{$formType}.storage_folder", $formType);
        $base = "users/{$userId}/{$storageFolder}";

        $templates = $this->templates($userId, $formType, $variant, $base, $folder, $selectedModel?->id);
        $stagingDir = "{$base}/staging/" . Str::uuid()->toString();
        $generated = [];
        $warnings = [];

        foreach ($templates as $template) {
            $absolute = Storage::disk('public')->path($template['file_path']);

            if (!is_file($absolute)) {
                throw new RuntimeException("Template {$template['name']} não encontrado.");
            }

            try {
                $processor = new TemplateProcessor($absolute);
            } catch (\Throwable $e) {
                throw new RuntimeException("Erro ao processar template {$template['name']}: " . $e->getMessage(), 0, $e);
            }

            foreach ($values as $tag => $value) {
                $processor->setValue($tag, (string) $value);
            }

            foreach ($this->processor->detectTags($absolute) as $tag) {
                if (!array_key_exists($tag, $values)) {
                    $warnings[] = $tag;
                }
            }

            $stagePath = "{$stagingDir}/" . $this->safeName($template['name']) . '.docx';
            Storage::disk('public')->makeDirectory(dirname($stagePath));
            $processor->saveAs(Storage::disk('public')->path($stagePath));

            $generated[] = ['template' => $template, 'name' => $template['name'], 'stagePath' => $stagePath];
        }

        $submission = $this->persist($userId, $formType, $variant, $data, $generated, $sourceId, $master);

        // Só agora, com todos os arquivos já gerados, os antigos são substituídos.
        $outputDir = "{$base}/doc_editados";
        foreach (Storage::disk('public')->files($outputDir) as $old) {
            if (strtolower(pathinfo($old, PATHINFO_EXTENSION)) === 'docx') {
                Storage::disk('public')->delete($old);
            }
        }
        Storage::disk('public')->makeDirectory($outputDir);

        foreach ($generated as $item) {
            $fileName = $this->fileName($this->safeName($item['template']['name']), $data, $formType);
            $finalPath = "{$outputDir}/{$fileName}";
            Storage::disk('public')->move($item['stagePath'], $finalPath);

            if ($submission && $item['file_id']) {
                DocumentGeneratedFile::where('id', $item['file_id'])->update([
                    'file_name' => $fileName,
                    'file_path' => $finalPath,
                ]);
            }
        }

        if ($submission) {
            $submission->update(['status' => 'ready', 'warnings' => array_values(array_unique($warnings))]);
        }

        Storage::disk('public')->deleteDirectory($stagingDir);

        return $submission;
    }

    private function templates(int $userId, string $formType, string $variant, string $base, string $folder, ?int $templateId = null): array
    {
        try {
            $query = DocumentTemplate::forUser($userId)
                ->active()
                ->where('form_type', $formType)
                ->where('variant', $variant);
            if ($templateId) {
                $query->whereKey($templateId);
            }
            $records = $query->with('files')->get();
        } catch (\Throwable $e) {
            Log::error('Falha ao consultar modelos no banco: ' . $e->getMessage());
            $records = collect();
        }

        if ($records->isNotEmpty()) {
            return $records->flatMap(function (DocumentTemplate $t) {
                if ($t->files->isEmpty()) {
                    return [[
                        'id' => $t->id,
                        'name' => $t->name,
                        'file_path' => $t->file_path,
                    ]];
                }

                return $t->files->map(fn ($file) => [
                    'id' => $t->id,
                    'name' => pathinfo($file->original_name, PATHINFO_FILENAME) ?: $t->name,
                    'file_path' => $file->file_path,
                ])->all();
            })->values()->all();
        }

        // Compatibilidade: modelos ainda não importados continuam funcionando.
        $templates = [];
        foreach (Storage::disk('public')->files("{$base}/{$folder}") as $path) {
            if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'docx') {
                continue;
            }
            $templates[] = [
                'id' => null,
                'name' => pathinfo($path, PATHINFO_FILENAME),
                'file_path' => $path,
            ];
        }

        return $templates;
    }

    private function persist(
        int $userId,
        string $formType,
        string $variant,
        array $data,
        array &$generated,
        ?int $sourceId = null,
        array $master = []
    ): ?DocumentSubmission {
        try {
            return DB::transaction(function () use ($userId, $formType, $variant, $data, &$generated, $sourceId, $master) {
                $submission = DocumentSubmission::create([
                    'user_id' => $userId,
                    'form_type' => $formType,
                    'producer_id' => $master['producer_id'] ?? null,
                    'property_id' => $master['property_id'] ?? null,
                    'producer_name' => $data['values']['nomeProdutor'] ?? '',
                    'producer_cpf' => $data['values']['cpfAss']
                        ?? (isset($data['raw']['cpf']) ? preg_replace('/\D/', '', (string) $data['raw']['cpf']) : null),
                    'source_submission_id' => $sourceId,
                    'raw_data' => $data['raw'],
                    'values' => $data['values'],
                    'warnings' => [],
                    'variant' => $variant,
                    'status' => 'pending',
                ]);

                foreach ($generated as &$item) {
                    $file = DocumentGeneratedFile::create([
                        'submission_id' => $submission->id,
                        'user_id' => $userId,
                        'template_id' => $item['template']['id'],
                        'template_name' => $item['name'],
                        'file_name' => pathinfo($item['stagePath'], PATHINFO_BASENAME),
                        'file_path' => $item['stagePath'],
                    ]);
                    $item['file_id'] = $file->id;
                }
                unset($item);

                $farm = $data['values']['nomeTerra'] ?? $data['values']['nomeFazenda']
                    ?? $data['raw']['nomeTerra'] ?? $data['raw']['nomeFazenda'] ?? null;
                $identity = DocumentSubmission::identityFor(
                    $formType,
                    (string) ($data['values']['nomeProdutor'] ?? ''),
                    $farm
                );

                foreach (DocumentSubmission::forUser($userId)->where('form_type', $formType)->get() as $previous) {
                    if ($previous->id !== $submission->id && $previous->identity() === $identity) {
                        $previous->delete();
                    }
                }

                return $submission;
            });
        } catch (\Throwable $e) {
            // A geração do Word não pode depender do banco (spec §16.7).
            Log::error('Falha ao persistir submissão de documento: ' . $e->getMessage());
            foreach ($generated as &$item) {
                $item['file_id'] = null;
            }
            unset($item);

            return null;
        }
    }

    private function fileName(string $templateName, array $data, string $formType): string
    {
        $producer = $this->safeName($data['values']['nomeProdutor'] ?? 'sem-produtor');
        $name = "{$templateName} - {$producer}";

        if ($formType === 'conformidade' && !empty($data['raw']['dataAtual'])) {
            $name .= ' - ' . Carbon::parse($data['raw']['dataAtual'])->format('Y.m.d');
        }

        return $name . '.docx';
    }

    private function safeName(string $name): string
    {
        $name = preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]/', '', $name);
        $name = str_replace('..', '', (string) $name);
        $name = trim($name);

        return $name !== '' ? $name : 'sem-produtor';
    }
}
