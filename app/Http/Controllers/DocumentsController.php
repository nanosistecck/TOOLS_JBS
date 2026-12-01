<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LoadsCatalog;
use App\Models\DocumentGeneratedFile;
use App\Models\DocumentSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class DocumentsController extends Controller
{
    use LoadsCatalog;

    public function index(Request $request)
    {
        $busca = trim((string) $request->input('busca'));
        $tipo = (string) $request->input('tipo');

        $query = DocumentSubmission::forUser((int) auth()->id())
            ->with('files')
            ->latest();

        if ($tipo !== '') {
            $query->where('form_type', $tipo);
        }

        if ($busca !== '') {
            $query->where(function ($q) use ($busca) {
                $q->where('producer_name', 'like', "%{$busca}%")
                    ->orWhere('producer_cpf', 'like', "%{$busca}%");
            });
        }

        $submissoes = $query->paginate(15)->withQueryString()->through(function (DocumentSubmission $submission) {
            $data = $submission->toArray();
            $raw = $submission->raw_data ?? [];
            $data['property_label'] = $raw['nomeTerra'] ?? $raw['nomeFazenda'] ?? null;

            return $data;
        });

        return Inertia::render('Pages/documents/Historico', [
            'busca' => $busca,
            'tipo' => $tipo,
            'submissoes' => $submissoes,
            'status' => session('status'),
            'totalRegistros' => DocumentSubmission::forUser((int) auth()->id())->count(),
            'canManage' => auth()->user()->can('manageTemplates', DocumentSubmission::class),
        ]);
    }

    public function edit(DocumentSubmission $submission)
    {
        $this->authorize('update', $submission);

        $formType = $submission->form_type;

        return Inertia::render(config("forms.{$formType}.page"), array_merge([
            'UserId' => (int) auth()->id(),
            'RotaPost' => $formType === 'conformidade' ? 'conformidade.gerar' : 'gerar.documentos',
            'form_type' => $formType,
            'form' => config("forms.{$formType}"),
            'defaults' => [
                'estado' => config("forms.{$formType}.fields.estado.default"),
                'sif' => config('documents.sif_by_user.' . auth()->id(), ''),
            ],
            'edicao' => [
                'id' => $submission->id,
                'raw_data' => $submission->raw_data,
                'source_submission_id' => $submission->source_submission_id,
                'produtor_id' => $submission->producer_id,
                'propriedade_id' => $submission->property_id,
            ],
        ], array_merge($this->catalogFor((int) auth()->id()), [
            'modelos' => $this->modelsFor((int) auth()->id(), $formType),
        ])));
    }

    public function show(DocumentSubmission $submission)
    {
        $this->authorize('view', $submission);

        return Inertia::render('Pages/documents/Detalhes', [
            'submissao' => [
                'id' => $submission->id,
                'form_type' => $submission->form_type,
                'producer_name' => $submission->producer_name,
                'producer_cpf' => $submission->producer_cpf,
                'raw_data' => $submission->raw_data,
                'values' => $submission->values,
                'warnings' => $submission->warnings ?? [],
                'status' => $submission->status,
                'created_at' => $submission->created_at->toDateTimeString(),
                'source_submission_id' => $submission->source_submission_id,
            ],
            'arquivos' => $submission->files->map(fn ($file) => [
                'id' => $file->id,
                'file_name' => $file->file_name,
                'download_url' => route('documentos.download', $file),
            ])->all(),
        ]);
    }

    public function destroy(DocumentSubmission $submission)
    {
        $this->authorize('delete', $submission);

        $this->deleteSubmission($submission);

        return redirect()->route('documentos.historico')->with('status', 'Registro excluído.');
    }

    public function destroyAll()
    {
        $submissions = DocumentSubmission::forUser((int) auth()->id())->with('files')->get();

        $total = $submissions->count();

        foreach ($submissions as $submission) {
            $this->deleteSubmission($submission);
        }

        return redirect()->route('documentos.historico')
            ->with('status', "{$total} registros excluídos.");
    }

    private function deleteSubmission(DocumentSubmission $submission): void
    {
        foreach ($submission->files as $file) {
            if (! empty($file->file_path)) {
                Storage::disk('public')->delete($file->file_path);
            }

            $file->delete();
        }

        $submission->delete();
    }

    public function download(DocumentGeneratedFile $file)
    {
        $this->authorize('download', $file->submission);

        // Defesa em profundidade: o arquivo também pertence ao usuário autenticado.
        if ((int) $file->user_id !== (int) auth()->id()) {
            abort(403);
        }

        $absolute = Storage::disk('public')->path($file->file_path);
        if (!is_file($absolute)) {
            abort(404);
        }

        return response()->file($absolute, [
            'Content-Disposition' => 'attachment; filename="' . $file->file_name . '"; filename*=UTF-8\'\'' . rawurlencode($file->file_name),
        ]);
    }
}
