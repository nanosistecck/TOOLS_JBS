<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PhpOffice\PhpWord\TemplateProcessor;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class GenericDocxController extends Controller
{
    public function gerar(Request $request)
    {
        $formKey = $request->input('form');

        // Caminho do arquivo JSON da configuração
        $configPath = storage_path("app/forms/{$formKey}.json");

        if (!file_exists($configPath)) {
            return response()->json(['error' => "Configuração {$formKey} não encontrada"], 404);
        }

        // Carrega configuração JSON
        $config = json_decode(file_get_contents($configPath), true);

        $fields = $config["fields"];

        // ---------------------------
        // 1. Validar campos dinamicamente
        // ---------------------------
        $rules = [];

        foreach ($fields as $input => $opt) {
            if (!isset($opt["required"])) continue;
            if ($opt["required"] === true) {
                $rules[$input] = "required";
            }
        }

        $request->validate($rules);

        // ---------------------------
        // 2. Processar automaticamente todos os campos
        // ---------------------------
        $values = [];

        foreach ($fields as $input => $opt) {
            $value = $request->input($input);

            // Default se estiver vazio
            if (!$value && isset($opt["default"])) {
                $value = $opt["default"];
            }

            // Caixa alta
            if (isset($opt["upper"]) && $opt["upper"] === true) {
                $value = mb_strtoupper($value);
            }

            // Data formatada
            if (isset($opt["date"]) && $value) {
                $value = Carbon::parse($value)->format($opt["date"]);
            }

            // CPF formatado
            if (isset($opt["cpf_format"]) && $value) {
                $v = preg_replace("/\D/", "", $value);
                $value = substr($v, 0, 3) . "." . substr($v, 3, 3) . "." . substr($v, 6, 3) . "-" . substr($v, 9, 2);
            }

            // CPF só números
            if (isset($opt["cpf_numbers"]) && $value) {
                $value = preg_replace("/\D/", "", $value);
            }

            // Campo de hora atual
            if (isset($opt["now_time"])) {
                $value = date("H:i:s");
            }

            // Guarda para mapear no Word
            $values[$opt["tag"]] = $value;
        }

        // ---------------------------
        // 3. Carregar templates do Word
        // ---------------------------

        $templateFolder = public_path("storage/app/" . $config["template_folder"] . "/");

        foreach ($config["template_files"] as $fileName) {

            $templateFile = $templateFolder . $fileName;

            if (!file_exists($templateFile)) {
                return response()->json(['error' => "Template {$fileName} não encontrado"], 404);
            }

            $processor = new TemplateProcessor($templateFile);

            // Preencher todas tags AUTOMATICAMENTE
            foreach ($values as $tag => $value) {
                $processor->setValue($tag, $value);
            }

            // Salva o arquivo
            $outputName = "documentos/{$fileName}-{$request->input('nomeProdutor')}.docx";
            $outputPath = public_path("storage/app/public/" . $outputName);

            File::ensureDirectoryExists(dirname($outputPath));

            $processor->saveAs($outputPath);
        }

        return response()->json([
            "success" => true,
            "message" => "Documentos gerados!",
        ]);
    }
}
