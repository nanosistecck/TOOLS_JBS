<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use Illuminate\Support\Facades\Auth;




// Requer o PHPWord manualmente, caso o autoload não funcione
///use phpOffice\phpWord\src\PhpWord\TemplateProcessor.php;
require_once base_path('app/phpoffice/phpword/src/PhpWord/TemplateProcessor.php');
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
                // Caminho do diretório onde os arquivos estão salvos
        date_default_timezone_set('America/Sao_Paulo');

        $Users = auth()->user();
        $UserId = $Users->id;

        $dirGeral = "storage/app/public/users/$UserId/mdb_garantia";

        
        $diretorio = $dirGeral . '/doc_editados';

        // Apagar todos os arquivos .docx no diretório antes de salvar o novo arquivo
        $arquivos = glob(public_path($diretorio) . '/*.docx');

        foreach ($arquivos as $arquivo) {
            if (File::exists($arquivo)) {
                File::delete($arquivo);
            }
        }
        //<!-- TOTAL DO ABATE, DATA DO ABATE, DATA DO EMBARQUE, NUMEROS DO GTA
        // Validação dos dados de entrada
        try {
            $request->validate([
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
        } catch (\Throwable $th) {
            return response()->json(['erro' => false, 'verificar o formulario: ' . $th]);
        }


        // Pegando os dados validados
        $nomeProdutor = mb_strtoupper($request->input('nomeProdutor'));
        $cpf = preg_replace("/\D/", "", $request->input('cpf')); // Remove caracteres não numéricos do CPF
        $cpfLimpo = $cpf;
        $cpf = substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2); // Formata o CPF


        $sif = $request->input('sif');
        $nomeTerra = mb_strtoupper($request->input('nomeTerra'));
        $municipio = mb_strtoupper($request->input('municipio'));
        $estado = mb_strtoupper($request->input('estado'));


        if ($request->input('dataAbate')) {
            $dataAbate = Carbon::parse($request->input('dataAbate'))->format('d/m/Y');
        } else {
            $dataAbate = "_____/____/______";
        }

        if ($request->input('dataAssinatura')) {
            $dataAssinatura = Carbon::parse($request->input('dataAssinatura'))->format('d/m/Y');
        } else {
            $dataAssinatura = "_____/____/______";
        }

        if ($request->input('totalAbater')) {
            $totalAbater = $request->input('totalAbater');
        } else {
            $totalAbater = "_______";
        }

        if ($request->input('dataEmbarque')) {
            $dataEmbarque = Carbon::parse($request->input('dataEmbarque'))->format('d/m/Y');
        } else {
            $dataEmbarque = "_____/_____/______";
        }

        if ($request->input('numeroGTAs')) {
            $numeroGTAs = mb_strtoupper($request->input('numeroGTAs'));
            $numeroGTAs = preg_replace('/,\s*/', ', ', $numeroGTAs);
        } else {
            $numeroGTAs = "___________________________________________________________________";
        }


        $dateAss = Carbon::parse($request->input('dataAssinatura'))->format('Y.m.d');
        $hora = date('H:i:s');

        $arquivos = [];
        $modelo = $request->input('modelo');
        //$templates = ['MODELO B.docx', 'CARTA DE GARANTIA.docx', 'CADASTRO DE ASSINATURAS.docx'];
        //$dirGeral = "storage/app/public/users/3/mdb_garantia";

        if ($modelo == "limpo") {
            $diretorioDocumentos = public_path($dirGeral . '/modelos/');
        } else if ($modelo == "ass_g") {
            $diretorioDocumentos = public_path($dirGeral . '/modelos_g/');
        } else if ($modelo == "digital") {
            $diretorioDocumentos = public_path($dirGeral . '/modelos_d/');
        } else {
            $diretorioDocumentos = public_path($dirGeral . '/modelos/');
        }


        // Listar arquivos .docx
        $templates = array_filter(scandir($diretorioDocumentos), function ($arquivo) use ($diretorioDocumentos) {
            return is_file($diretorioDocumentos . $arquivo) && pathinfo($arquivo, PATHINFO_EXTENSION) === 'docx';
        });

        $templates = array_values($templates);

        foreach ($templates as $template) {
            $caminhoModelo = $diretorioDocumentos . $template;

            if (!file_exists($caminhoModelo)) {
                return response()->json(['error' => "O arquivo {$template} não foi encontrado.: {$diretorioDocumentos} --- {$caminhoModelo}"], 404);
            }

            // Processa o modelo e preenche os campos
            try {
                $templateProcessor = new TemplateProcessor($caminhoModelo);
            } catch (\Throwable $th) {
                echo "erro: " . $th;
            }

            // Processando o documento
            $templateProcessor->setValue('nomeProdutor', $nomeProdutor);
            $templateProcessor->setValue('cpf', $cpf);
            $templateProcessor->setValue('cpfAss', $cpfLimpo);
            $templateProcessor->setValue('sif', $sif);
            $templateProcessor->setValue('nomeTerra', $nomeTerra);
            $templateProcessor->setValue('municipio', $municipio);
            $templateProcessor->setValue('estado', $estado);
            $templateProcessor->setValue('totalAbater', $totalAbater);
            $templateProcessor->setValue('diaAbate', $dataAbate);
            $templateProcessor->setValue('D_Embarque', $dataEmbarque);
            $templateProcessor->setValue('numeroGTAs', $numeroGTAs);
            $templateProcessor->setValue('dataAssinatura', $dataAssinatura);
            $templateProcessor->setValue('dateAss', $dateAss);
            $templateProcessor->setValue('horaMs', $hora);

            //$dirGeral = "storage/app/public/users/3/mdb_garantia";
            // Nome do arquivo preenchido
            $nomeArquivo = 'doc_editados/' . pathinfo($template, PATHINFO_FILENAME) . " - $nomeProdutor.docx";
            $caminhoArquivo = public_path($dirGeral . "/{$nomeArquivo}");

            // Criar a pasta, se não existir
            if (!file_exists(public_path($diretorio))) {
                mkdir(public_path($diretorio), 0777, true);
            }



            // Salvar o arquivo preenchido
            $templateProcessor->saveAs($caminhoArquivo);

            // Adiciona o caminho do arquivo ao array de resposta
            //$arquivos[] = asset("storage/{$nomeArquivo}");
        }

        //return response()->json(['success' => true, 'files' => $arquivos]);
        return redirect()->route('salvar.documentos')->with('success', true);


    }
}
