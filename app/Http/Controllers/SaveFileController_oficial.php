<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

use Illuminate\Support\Facades\Auth;

class SaveFileController_oficial extends Controller
{
    public function fileSave()
    {
        $Users = auth()->user();
        $UserId = $Users->id;

        // Caminho direto para o diretório onde os arquivos .docx estão localizados
        try {
            // Caminho do diretório
            $diretorioDocumentos = storage_path("app/public/users/$UserId/mdb_garantia/doc_editados");

            // Se não existir, cria com permissão 755
            if (!is_dir($diretorioDocumentos)) {
                if (!mkdir($diretorioDocumentos, 0755, true)) {
                    throw new \Exception("Não foi possível criar o diretório de documentos.");
                }
            }

            // Garantir que o diretório é legível
            if (!is_readable($diretorioDocumentos)) {
                throw new \Exception("O diretório existe, mas não possui permissão de leitura.");
            }

            // Listar arquivos .docx
            $arquivosDocx = array_filter(scandir($diretorioDocumentos), function ($arquivo) {
                return pathinfo($arquivo, PATHINFO_EXTENSION) === 'docx';
            });

            // Caso nenhum arquivo seja encontrado
           /* if (empty($arquivosDocx)) {
                return back()->with('warning', 'Nenhum arquivo .docx foi encontrado no diretório.');
            }*/

        } catch (\Exception $e) {
            // Retorna o erro real ao usuário
            //return back()->with('error', $e->getMessage());
        }

        // Retornar os arquivos para a view Vue.js
        return Inertia::render('Pages/word/savefile', [
            'arquivos' => $arquivosDocx,
            'UserId' => $UserId,
            'url'  => asset("storage/users/$UserId/mdb_garantia/doc_editados"),
        ]);
    }

    public function enviarPorEmail(Request $request)
    {
        $Users = auth()->user();
        $UserId = $Users->id;

        // emailUser: "", emailSendSelect:"" });
        $emailUser = $request->input('emailUser');
        $emailSendSelect = $request->input('emailSendSelect');

        if ($emailSendSelect == "Escolha um email") {
            $emailSendSelect = "";
        }

        if ($emailUser and !$emailSendSelect) {
            $email = $emailUser;
        } else if (!$emailUser and $emailSendSelect) {
            $email = $emailSendSelect;
        } else {
            $email = $emailSendSelect;
        }

        $diretorioDocumentos = storage_path("app/public/users/$UserId/mdb_garantia/doc_editados");

        // Listar arquivos .docx
        $arquivos = array_filter(scandir($diretorioDocumentos), function ($arquivo) {
            return pathinfo($arquivo, PATHINFO_EXTENSION) === 'docx';
        });

        // Verificar se o email e arquivos são válidos
        if (!$email || empty($arquivos)) {
            return response()->json(['message' => 'E-mail ou arquivos não válidos.'], 400);
        }

        $arquivosComCaminho = [];

        foreach ($arquivos as $arquivo) {
            $arquivosComCaminho[] = $diretorioDocumentos . '/' . $arquivo;
        }

        // Enviar e-mail
        Mail::send([], [], function ($message) use ($email, $arquivosComCaminho) {
            $message->to($email)
                ->subject('Arquivos .docx solicitados')
                ->text('Segue em anexo os arquivos .docx que você solicitou.');

            foreach ($arquivosComCaminho as $arquivo) {
                $message->attach($arquivo);
            }
        });

        //return response()->json(['sucesso' => 'Arquivos enviados com sucesso.']);
        return response()->json(['success' => true, 'message' => 'Arquivos enviados com sucesso.']);


    }
}
