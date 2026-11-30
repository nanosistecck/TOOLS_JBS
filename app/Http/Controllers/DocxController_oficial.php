<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use PhpOffice\PhpWord\TemplateProcessor;

class DocxController_oficial extends Controller
{
    public function index()
    {
        $Users = auth()->user();

        return Inertia::render('Pages/word/index', [
            'UserId' => $Users->id,
            'RotaPost' => "gerar.documentos",
        ]);
    }

    public function gerarDocumentos(Request $request)
    {
        date_default_timezone_set('America/Sao_Paulo');

        // 1) Diretórios base
        $dirGeral = $this->getUserBaseDirectory();

        // 2) Limpar arquivos antigos
        $this->limparArquivosAntigos($dirGeral);

        // 3) Validar formulário
        $dados = $this->validarFormulario($request);

        // 4) Preparar dados para o template
        $dadosFormatados = $this->prepararDados($dados);

        // 5) Selecionar pasta dos modelos
        $diretorioModelos = $this->resolverDiretorioModelo($dirGeral, $dados['modelo']);

        // 6) Listar templates .docx
        $templates = $this->listarTemplates($diretorioModelos);

        // 7) Processar e salvar arquivos
        $this->processarDocumentos($templates, $diretorioModelos, $dirGeral, $dadosFormatados);

        return redirect()->route('salvar.documentos')->with('success', true);
    }

    // ===========================================================
    // ---------------------- FUNÇÕES NOVAS ----------------------
    // ===========================================================

    private function getUserBaseDirectory()
    {
        $UserId = auth()->id();
        $relativePath = "users/$UserId/mdb_garantia";

        if (!Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->makeDirectory($relativePath, 0755, true);
        }

        return storage_path("app/public/$relativePath");
    }

    private function limparArquivosAntigos($dirGeral)
    {
        $diretorio = $dirGeral . '/doc_editados';

        if (!file_exists($diretorio)) {
            mkdir($diretorio, 0777, true);
        }

        $arquivos = glob($diretorio . '/*.docx');

        foreach ($arquivos as $arquivo) {
            if (File::exists($arquivo)) {
                File::delete($arquivo);
            }
        }
    }

    private function validarFormulario(Request $request)
    {
        return $request->validate([
            'nomeProdutor' => 'required|string',
            'cpf' => 'required|string',
            'sif' => 'required|string',
            'nomeTerra' => 'required|string',
            'municipio' => 'required|string',
            'estado' => 'required|string',
            'totalAbater' => 'nullable|numeric',
            'dataAbate' => 'nullable|date',
            'dataEmbarque' => 'nullable|date',
            'numeroGTAs' => 'nullable|string',
            'dataAssinatura' => 'required|date',
            'modelo' => 'required|string'
        ]);
    }

    private function prepararDados($dados)
    {
        $cpfLimpo = preg_replace("/\D/", "", $dados['cpf']);

        return [
            'nomeProdutor'  => mb_strtoupper($dados['nomeProdutor']),
            'cpfLimpo'      => $cpfLimpo,
            'cpf'           => substr($cpfLimpo, 0, 3) . '.' . substr($cpfLimpo, 3, 3) . '.' . substr($cpfLimpo, 6, 3) . '-' . substr($cpfLimpo, 9, 2),
            'sif'           => $dados['sif'],
            'nomeTerra'     => mb_strtoupper($dados['nomeTerra']),
            'municipio'     => mb_strtoupper($dados['municipio']),
            'estado'        => mb_strtoupper($dados['estado']),
            'totalAbater'   => $dados['totalAbater'] ?? "_______",
            'dataAbate'     => $dados['dataAbate'] ? Carbon::parse($dados['dataAbate'])->format('d/m/Y') : "_____/____/______",
            'dataEmbarque'  => $dados['dataEmbarque'] ? Carbon::parse($dados['dataEmbarque'])->format('d/m/Y') : "_____/_____/______",
            'numeroGTAs'    => $dados['numeroGTAs'] ? preg_replace('/,\s*/', ', ', mb_strtoupper($dados['numeroGTAs'])) : "___________________________________________________________________",
            'dataAssinatura'=> Carbon::parse($dados['dataAssinatura'])->format('d/m/Y'),
            'dateAss'       => Carbon::parse($dados['dataAssinatura'])->format('Y.m.d'),
            'hora'          => date('H:i:s'),
            'modelo'        => $dados['modelo']
        ];
    }

    private function resolverDiretorioModelo($dirGeral, $modelo)
    {
        return match($modelo) {
            'limpo'   => $dirGeral . '/modelos/',
            'ass_g'   => $dirGeral . '/modelos_g/',
            'digital' => $dirGeral . '/modelos_d/',
            default   => $dirGeral . '/modelos/',
        };
    }

    private function listarTemplates($diretorio)
    {
        return array_values(array_filter(
            scandir($diretorio),
            fn($arquivo) => is_file($diretorio . $arquivo) && pathinfo($arquivo, PATHINFO_EXTENSION) === 'docx'
        ));
    }

    private function processarDocumentos($templates, $diretorioModelos, $dirGeral, $dados)
    {
        foreach ($templates as $template) {

            $caminhoModelo = $diretorioModelos . $template;
            $templateProcessor = new TemplateProcessor($caminhoModelo);

            foreach ($dados as $key => $value) {
                if ($key !== 'modelo') {
                    $templateProcessor->setValue($key, $value);
                }
            }

            $nomeArquivo = 'doc_editados/' . pathinfo($template, PATHINFO_FILENAME) . " - {$dados['nomeProdutor']}.docx";
            $caminhoArquivo = $dirGeral . "/{$nomeArquivo}";

            $templateProcessor->saveAs($caminhoArquivo);
        }
    }
}

