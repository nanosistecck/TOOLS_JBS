<?php

namespace App\Http\Controllers;

use App\Models\DocumentSubmission;
use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateFile;
use App\Services\DocumentTemplateManager;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DocumentTemplatesController extends Controller
{
    public function __construct(private DocumentTemplateManager $manager)
    {
    }

    public function index()
    {
        $this->authorize('manageTemplates', DocumentSubmission::class);

        return $this->render(auth()->user());
    }

    public function store(Request $request)
    {
        $this->authorize('manageTemplates', DocumentSubmission::class);

        $data = $request->validate($this->manager->storeRules(), $this->manager->uploadMessages());

        $uploads = array_merge([$request->file('file')], $request->file('files', []) ?? []);

        $this->manager->create($request->user(), $request->user(), $data, $uploads);

        return redirect()->route('documentos.modelos')->with('success', true);
    }

    public function edit(DocumentTemplate $template)
    {
        $this->authorizeTemplate($template);

        return $this->render(auth()->user(), $template);
    }

    public function update(Request $request, DocumentTemplate $template)
    {
        $this->authorizeTemplate($template);

        $data = $request->validate($this->manager->updateRules(), $this->manager->uploadMessages());

        $this->manager->update(
            $request->user(),
            $request->user(),
            $template,
            $data,
            $request->file('files', []) ?? []
        );

        return redirect()->route('documentos.modelos')->with('success', true);
    }

    public function destroyFile(DocumentTemplate $template, DocumentTemplateFile $file)
    {
        $this->authorizeTemplate($template);

        if ($file->template_id !== $template->id || $file->user_id !== (int) auth()->id()) {
            abort(404);
        }

        $this->manager->removeFile($file);

        return redirect()->route('documentos.modelos')->with('success', true);
    }

    public function destroy(DocumentTemplate $template)
    {
        $this->authorizeTemplate($template);

        $this->manager->delete($template);

        return redirect()->route('documentos.modelos')->with('success', true);
    }

    public function toggle(DocumentTemplate $template)
    {
        $this->authorizeTemplate($template);

        $this->manager->toggle($template);

        return redirect()->route('documentos.modelos')->with('success', true);
    }

    private function render($owner, ?DocumentTemplate $editando = null)
    {
        return Inertia::render('Pages/documents/Modelos', [
            'modelos' => DocumentTemplate::forUser((int) $owner->id)->with('files')->get(),
            'editando' => $editando,
            'alvo' => null,
            'base_rota' => 'documentos.modelos',
            'form_types' => $this->manager->formTypes(),
            'variant_options' => $this->manager->variantOptions($owner),
        ]);
    }

    private function authorizeTemplate(DocumentTemplate $template): void
    {
        $this->authorize('manageTemplates', DocumentSubmission::class);

        if ($template->user_id !== (int) auth()->id()) {
            abort(404);
        }
    }
}
