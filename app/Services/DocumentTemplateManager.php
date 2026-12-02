<?php

namespace App\Services;

use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateFile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentTemplateManager
{
    public function __construct(private DocumentDataProcessor $processor)
    {
    }

    public function formTypes(): array
    {
        return collect(config('forms', []))
            ->map(fn ($config, $key) => ['key' => $key, 'title' => $config['title'] ?? $key])
            ->values()
            ->all();
    }

    public function variantOptions(User $owner): array
    {
        $options = [];

        foreach (array_keys(config('forms', [])) as $formType) {
            $registered = DocumentTemplate::forUser((int) $owner->id)
                ->where('form_type', $formType)
                ->distinct()
                ->pluck('variant')
                ->all();

            sort($registered, SORT_NATURAL | SORT_FLAG_CASE);
            $options[$formType] = $registered;
        }

        return $options;
    }

    public function storeRules(): array
    {
        $max = 'max:' . (int) config('documents.upload_max_kb', 10240);

        return [
            'name' => ['required', 'string', 'max:150'],
            'form_type' => ['required', 'string', 'in:' . implode(',', array_keys(config('forms', [])))],
            'variant' => ['required', 'string', 'max:60'],
            'file' => ['required', 'file', 'mimes:docx,dotx', $max],
            'files' => ['nullable', 'array', 'max:20'],
            'files.*' => ['file', 'mimes:docx,dotx', $max],
        ];
    }

    public function updateRules(): array
    {
        $max = 'max:' . (int) config('documents.upload_max_kb', 10240);

        return [
            'name' => ['required', 'string', 'max:150'],
            'active' => ['boolean'],
            'file' => ['nullable', 'file', 'mimes:docx,dotx', $max],
            'files' => ['nullable', 'array', 'max:20'],
            'files.*' => ['file', 'mimes:docx,dotx', $max],
        ];
    }

    public function uploadMessages(): array
    {
        return [
            'file.uploaded' => 'Não foi possível enviar o arquivo. Verifique o tamanho e tente novamente.',
            'files.*.uploaded' => 'Não foi possível enviar um dos arquivos. Verifique o tamanho e tente novamente.',
        ];
    }

    public function storageDirectoryFor(User $owner, string $formType, string $variant): string
    {
        $storageFolder = config("forms.{$formType}.storage_folder", $formType);
        $folderName = DocumentTemplate::storageFolderFor($formType, $variant);

        return "users/{$owner->id}/{$storageFolder}/{$folderName}";
    }

    /**
     * @param  UploadedFile[]  $uploads  arquivo principal seguido dos adicionais
     */
    public function create(User $owner, User $actor, array $data, array $uploads): DocumentTemplate
    {
        $directory = $this->storageDirectoryFor($owner, $data['form_type'], $data['variant']);
        $fileName = Str::slug($data['name']) . '-' . Str::lower(Str::random(6)) . '.docx';

        /** @var UploadedFile $main */
        $main = $uploads[0];
        $main->storeAs($directory, $fileName, 'public');
        $path = "{$directory}/{$fileName}";

        $template = DocumentTemplate::create([
            'user_id' => $owner->id,
            'name' => $data['name'],
            'slug' => Str::slug($data['name']) . "-{$data['form_type']}-{$data['variant']}-" . Str::lower(Str::random(6)),
            'form_type' => $data['form_type'],
            'variant' => $data['variant'],
            'file_path' => $path,
            'original_name' => $main->getClientOriginalName(),
            'tags' => $this->processor->detectTags(Storage::disk('public')->path($path)),
            'active' => true,
            'uploaded_by' => $actor->id,
        ]);

        $this->storeFiles($owner, $template, array_values(array_filter($uploads)), $directory);

        return $template;
    }

    /**
     * @param  UploadedFile[]  $uploads  apenas os arquivos adicionais
     */
    public function update(User $owner, User $actor, DocumentTemplate $template, array $data, array $uploads): void
    {
        $template->name = $data['name'];

        if (array_key_exists('active', $data)) {
            $template->active = (bool) $data['active'];
        }

        $replacement = $data['file'] ?? null;

        if ($replacement instanceof UploadedFile) {
            $replacement->storeAs(
                dirname($template->file_path),
                basename($template->file_path),
                'public'
            );
            $template->original_name = $replacement->getClientOriginalName();
            $template->tags = $this->processor->detectTags(Storage::disk('public')->path($template->file_path));
        }

        $template->save();

        $extras = array_values(array_filter($uploads));

        if ($extras) {
            $directory = $this->storageDirectoryFor($owner, $template->form_type, $template->variant);
            $this->storeFiles($owner, $template, $extras, $directory);
        }
    }

    public function toggle(DocumentTemplate $template): void
    {
        $template->active = ! $template->active;
        $template->save();
    }

    public function delete(DocumentTemplate $template): void
    {
        // Soft delete: o arquivo físico permanece como backup.
        $template->delete();
    }

    public function removeFile(DocumentTemplateFile $file): void
    {
        // O arquivo físico permanece como backup; apenas o vínculo é removido.
        $file->delete();
    }

    private function storeFiles(User $owner, DocumentTemplate $template, array $uploads, string $directory): void
    {
        foreach ($uploads as $upload) {
            if (! $upload instanceof UploadedFile || ! $upload->isValid()) {
                continue;
            }

            $fileName = Str::slug(pathinfo($upload->getClientOriginalName(), PATHINFO_FILENAME))
                . '-' . Str::lower(Str::random(6)) . '.docx';
            $upload->storeAs($directory, $fileName, 'public');
            $path = "{$directory}/{$fileName}";

            DocumentTemplateFile::create([
                'user_id' => $owner->id,
                'template_id' => $template->id,
                'file_path' => $path,
                'original_name' => $upload->getClientOriginalName(),
                'tags' => $this->processor->detectTags(Storage::disk('public')->path($path)),
            ]);
        }
    }
}
