<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LoadsCatalog;
use App\Services\DocumentGenerationService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DocxController extends Controller
{
    use LoadsCatalog;

    public function index()
    {
        $user = auth()->user();

        return Inertia::render('Pages/word/index', array_merge([
            'UserId' => $user->id,
            'RotaPost' => 'gerar.documentos',
            'form_type' => 'mdb_garantia',
            'form' => config('forms.mdb_garantia'),
            'defaults' => [
                'estado' => config('forms.mdb_garantia.fields.estado.default'),
                'sif' => config('documents.sif_by_user.' . $user->id, ''),
            ],
        ], array_merge($this->catalogFor($user->id), [
            'modelos' => $this->modelsFor($user->id, 'mdb_garantia'),
        ])));
    }

    public function gerarDocumentos(Request $request)
    {
        $submission = app(DocumentGenerationService::class)->generate(
            'mdb_garantia',
            $request->all(),
            $request->input('modelo')
        );

        return redirect()
            ->route('salvar.documentos')
            ->with('success', true)
            ->with('submission_id', $submission?->id);
    }
}
