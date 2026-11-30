<?php

namespace App\Http\Controllers;

use App\Models\DocumentSubmission;
use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateFile;
use App\Services\DocumentDataProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class DocumentTemplatesController extends Controller
{
    public function __construct(private DocumentDataProcessor $processor)
    {
    }

    public function index()
    {
        $this->authorize('manageTemplates', DocumentSubmission::class);

        return Inertia::render('Pages/documents/Modelos', [
            'modelos' => DocumentTemplate::forUser((int) auth()->id())->with('files')->get(),
            'form_types' => collect(config('forms', []))
                ->map(fn ($config, $key) => ['key' => $key, 'title' => $config['title'] ?? $key])
                ->values()
                ->all(),
            'variant_options' => $this->variantOptions((int) auth()->id()),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('manageTemplates', DocumentSubmission::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'form_type' => ['required', 'string', 'in:' . implode(',', array_keys(config('forms', [])))],
            'variant' => ['required', 'string', 'max:60'],
            'file' => [
                'required',
                'file',
                'mimes:docx,dotx',
                'max:' . (int) config('documents.upload_max_kb', 10240),
            ],
            'files' => ['nullable', 'array', 'max:20'],
            'files.*' => ['file', 'mimes:docx,dotx', 'max:' . (int) config('documents.upload_max_kb', 10240)],
        ], [
            'file.uploaded' => 'Não foi possível enviar o arquivo. Verifique o tamanho e tente novamente.',
            'files.*.uploaded' => 'Não foi possível enviar um dos arquivos. Verifique o tamanho e tente novamente.',
        ]);

        $userId = (int) auth()->id();
        $storageFolder = config("forms.{$data['form_type']}.storage_folder", $data['form_type']);
        $folderName = DocumentTemplate::storageFolderFor($data['form_type'], $data['variant']);
        $directory = "users/{$userId}/{$storageFolder}/{$folderName}";
        $fileName = Str::slug($data['name']) . '-' . Str::lower(Str::random(6)) . '.docx';

        $request->file('file')->storeAs($directory, $fileName, 'public');
        $path = "{$directory}/{$fileName}";

        $template = DocumentTemplate::create([
            'user_id' => $userId,
            'name' => $data['name'],
            'slug' => Str::slug($data['name']) . "-{$data['form_type']}-{$data['variant']}-" . Str::lower(Str::random(6)),
            'form_type' => $data['form_type'],
            'variant' => $data['variant'],
            'file_path' => $path,
            'original_name' => $request->file('file')->getClientOriginalName(),
            'tags' => $this->processor->detectTags(Storage::disk('public')->path($path)),
            'active' => true,
            'uploaded_by' => $userId,
        ]);

        $this->storeFiles($template, array_merge([$request->file('file')], $request->file('files', [])), $directory);

        return redirect()->route('documentos.modelos')->with('success', true);
    }

    private function storeFiles(DocumentTemplate $template, array $uploads, string $directory): void
    {
        foreach ($uploads as $upload) {
            if (!$upload || !$upload->isValid()) {
                continue;
            }

            $fileName = Str::slug(pathinfo($upload->getClientOriginalName(), PATHINFO_FILENAME))
                . '-' . Str::lower(Str::random(6)) . '.docx';
            $upload->storeAs($directory, $fileName, 'public');
            $path = "{$directory}/{$fileName}";

            DocumentTemplateFile::create([
                'user_id' => $template->user_id,
                'template_id' => $template->id,
                'file_path' => $path,
                'original_name' => $upload->getClientOriginalName(),
                'tags' => $this->processor->detectTags(Storage::disk('public')->path($path)),
            ]);
        }
    }

    public function edit(DocumentTemplate $template)
    {
        $this->authorizeTemplate($template);

        return Inertia::render('Pages/documents/Modelos', [
            'modelos' => DocumentTemplate::forUser((int) auth()->id())->with('files')->get(),
            'editando' => $template,
            'form_types' => collect(config('forms', []))
                ->map(fn ($config, $key) => ['key' => $key, 'title' => $config['title'] ?? $key])
                ->values()
                ->all(),
            'variant_options' => $this->variantOptions((int) auth()->id()),
        ]);
    }

    public function update(Request $request, DocumentTemplate $template)
    {
        $this->authorizeTemplate($template);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'active' => ['boolean'],
            'file' => ['nullable', 'file', 'mimes:docx,dotx', 'max:' . (int) config('documents.upload_max_kb', 10240)],
            'files' => ['nullable', 'array', 'max:20'],
            'files.*' => ['file', 'mimes:docx,dotx', 'max:' . (int) config('documents.upload_max_kb', 10240)],
        ]);

        $template->name = $data['name'];
        if (array_key_exists('active', $data)) {
            $template->active = (bool) $data['active'];
        }

        if ($request->hasFile('file')) {
            $request->file('file')->storeAs(
                dirname($template->file_path),
                basename($template->file_path),
                'public'
            );
            $template->original_name = $request->file('file')->getClientOriginalName();
            $template->tags = $this->processor->detectTags(Storage::disk('public')->path($template->file_path));
        }

        $template->save();

        $novos = $request->file('files', []);
        if ($novos) {
            $storageFolder = config("forms.{$template->form_type}.storage_folder", $template->form_type);
            $folderName = DocumentTemplate::storageFolderFor($template->form_type, $template->variant);
            $this->storeFiles($template, $novos, "users/{$template->user_id}/{$storageFolder}/{$folderName}");
        }

        return redirect()->route('documentos.modelos')->with('success', true);
    }

    public function destroyFile(DocumentTemplate $template, DocumentTemplateFile $file)
    {
        $this->authorizeTemplate($template);

        if ($file->template_id !== $template->id || $file->user_id !== (int) auth()->id()) {
            abort(404);
        }

        // Arquivo físico permanece como backup; apenas o vínculo com o modelo é removido.
        $file->delete();

        return redirect()->route('documentos.modelos')->with('success', true);
    }

    public function destroy(DocumentTemplate $template)
    {
        $this->authorizeTemplate($template);

        // Soft delete: o arquivo físico permanece como backup.
        $template->delete();

        return redirect()->route('documentos.modelos')->with('success', true);
    }

    public function toggle(DocumentTemplate $template)
    {
        $this->authorizeTemplate($template);

        $template->active = ! $template->active;
        $template->save();

        return redirect()->route('documentos.modelos')->with('success', true);
    }

    private function variantOptions(int $userId): array
    {
        $options = [];

        foreach (array_keys(config('forms', [])) as $formType) {
            $registered = DocumentTemplate::forUser($userId)
                ->where('form_type', $formType)
                ->distinct()
                ->pluck('variant')
                ->all();

            sort($registered, SORT_NATURAL | SORT_FLAG_CASE);
            $options[$formType] = $registered;
        }

        return $options;
    }

    private function authorizeTemplate(DocumentTemplate $template): void
    {
        $this->authorize('manageTemplates', DocumentSubmission::class);

        if ($template->user_id !== (int) auth()->id()) {
            abort(404);
        }
    }
}
