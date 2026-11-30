<?php

namespace App\Console\Commands;

use App\Models\DocumentTemplate;
use App\Models\User;
use App\Services\DocumentDataProcessor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportLegacyDocumentTemplates extends Command
{
    protected $signature = 'documents:import-legacy';

    protected $description = 'Registra no banco os modelos .docx existentes, sem mover ou apagar arquivos';

    public function handle(DocumentDataProcessor $processor): int
    {
        $imported = 0;
        $conflicts = [];

        foreach (config('forms', []) as $formType => $config) {
            $storageFolder = $config['storage_folder'] ?? $formType;

            foreach ($config['variants'] ?? [] as $variant => $folder) {
                foreach (Storage::disk('public')->directories('users') as $userDirectory) {
                    $userId = basename($userDirectory);
                    if (!ctype_digit($userId) || !User::find((int) $userId)) {
                        continue;
                    }

                    $directory = "{$userDirectory}/{$storageFolder}/{$folder}";
                    foreach (Storage::disk('public')->files($directory) as $path) {
                        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'docx') {
                            continue;
                        }

                        $name = pathinfo($path, PATHINFO_FILENAME);
                        $slug = "{$userId}-" . Str::slug($name) . "-{$formType}-{$variant}";
                        $existing = DocumentTemplate::withTrashed()
                            ->forUser((int) $userId)
                            ->where('slug', $slug)
                            ->first();

                        if ($existing) {
                            if ($existing->file_path !== $path) {
                                $conflicts[] = "{$slug}: {$existing->file_path} x {$path}";
                            }
                            continue;
                        }

                        DocumentTemplate::create([
                            'user_id' => (int) $userId,
                            'name' => $name,
                            'slug' => $slug,
                            'form_type' => $formType,
                            'variant' => $variant,
                            'file_path' => $path,
                            'original_name' => basename($path),
                            'tags' => $processor->detectTags(Storage::disk('public')->path($path)),
                            'active' => true,
                        ]);
                        $imported++;
                    }
                }
            }
        }

        $this->info("Modelos importados: {$imported}");

        foreach ($conflicts as $conflict) {
            $this->warn("Conflito (mantido o primeiro): {$conflict}");
        }

        return self::SUCCESS;
    }
}
