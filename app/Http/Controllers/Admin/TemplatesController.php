<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateFile;
use App\Models\User;
use App\Services\DocumentTemplateManager;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TemplatesController extends Controller
{
    public function __construct(private DocumentTemplateManager $manager)
    {
    }

    public function index(User $user)
    {
        return $this->render($user);
    }

    public function edit(User $user, DocumentTemplate $template)
    {
        $this->assertTemplateOf($user, $template);

        return $this->render($user, $template);
    }

    public function store(Request $request, User $user)
    {
        $data = $request->validate($this->manager->storeRules(), $this->manager->uploadMessages());

        $uploads = array_merge([$request->file('file')], $request->file('files', []) ?? []);

        $this->manager->create($user, $request->user(), $data, $uploads);

        return redirect()->route('admin.modelos', $user)->with('success', true);
    }

    public function update(Request $request, User $user, DocumentTemplate $template)
    {
        $this->assertTemplateOf($user, $template);

        $data = $request->validate($this->manager->updateRules(), $this->manager->uploadMessages());

        $this->manager->update(
            $user,
            $request->user(),
            $template,
            $data,
            $request->file('files', []) ?? []
        );

        return redirect()->route('admin.modelos', $user)->with('success', true);
    }

    public function destroyFile(User $user, DocumentTemplate $template, DocumentTemplateFile $file)
    {
        $this->assertTemplateOf($user, $template);

        if ($file->template_id !== $template->id || $file->user_id !== $user->id) {
            abort(404);
        }

        $this->manager->removeFile($file);

        return redirect()->route('admin.modelos', $user)->with('success', true);
    }

    public function destroy(User $user, DocumentTemplate $template)
    {
        $this->assertTemplateOf($user, $template);

        $this->manager->delete($template);

        return redirect()->route('admin.modelos', $user)->with('success', true);
    }

    public function toggle(User $user, DocumentTemplate $template)
    {
        $this->assertTemplateOf($user, $template);

        $this->manager->toggle($template);

        return redirect()->route('admin.modelos', $user)->with('success', true);
    }

    private function render(User $user, ?DocumentTemplate $editando = null)
    {
        return Inertia::render('Pages/documents/Modelos', [
            'modelos' => DocumentTemplate::forUser((int) $user->id)->with('files')->get(),
            'editando' => $editando,
            'alvo' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'base_rota' => 'admin.modelos',
            'form_types' => $this->manager->formTypes(),
            'variant_options' => $this->manager->variantOptions($user),
        ]);
    }

    private function assertTemplateOf(User $user, DocumentTemplate $template): void
    {
        if ($template->user_id !== $user->id) {
            abort(404);
        }
    }
}
