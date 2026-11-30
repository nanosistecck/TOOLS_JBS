<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LoadsCatalog;
use App\Services\DocumentGenerationService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ConformidadeController extends Controller
{
    use LoadsCatalog;

    public function index()
    {
        $user = auth()->user();

        return Inertia::render('Pages/word/conformidade', array_merge([
            'UserId' => $user->id,
            'RotaPost' => 'conformidade.gerar',
            'form_type' => 'conformidade',
            'form' => config('forms.conformidade'),
        ], array_merge($this->catalogFor($user->id), [
            'modelos' => $this->modelsFor($user->id, 'conformidade'),
        ])));
    }

    public function gerar(Request $request)
    {
        $submission = app(DocumentGenerationService::class)->generate(
            'conformidade',
            $request->all(),
            $request->input('modelo', 'padrao')
        );

        return redirect()
            ->route('conformidade.salvar')
            ->with('success', true)
            ->with('submission_id', $submission?->id);
    }
}
