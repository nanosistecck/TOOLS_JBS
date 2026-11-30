<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ListsGeneratedFiles;
use App\Mail\DocumentsReady;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class ConformidadeFilesController extends Controller
{
    use ListsGeneratedFiles;

    public function fileSave(Request $request)
    {
        $userId = (int) auth()->id();
        $submission = $this->submissionFor($request, 'conformidade', $userId);
        $arquivos = $this->fileNames($submission, 'conformidade_ntbr', $userId);

        return Inertia::render('Pages/word/conformidadeSavefile', [
            'arquivos' => $arquivos,
            'UserId' => $userId,
            'url' => asset("storage/users/{$userId}/conformidade_ntbr/doc_editados"),
            'submissao' => $submission ? [
                'id' => $submission->id,
                'producer_name' => $submission->producer_name,
                'created_at' => $submission->created_at->toDateTimeString(),
            ] : null,
            'emailRecipients' => config('documents.email_recipients', []),
            'download_links' => $submission
                ? $submission->files->mapWithKeys(fn ($file) => [
                    $file->file_name => route('documentos.download', $file),
                ])->all()
                : [],
        ]);
    }

    public function enviarPorEmail(Request $request)
    {
        $userId = (int) auth()->id();
        $submission = $this->submissionFor($request, 'conformidade', $userId);
        $email = $this->recipientEmail($request);
        $arquivos = $this->absoluteFiles($submission, 'conformidade_ntbr', $userId);

        if (!$email || empty($arquivos)) {
            return response()->json(['message' => 'E-mail ou arquivos não válidos.'], 400);
        }

        Mail::to($email)->send(new DocumentsReady($arquivos));

        return response()->json(['success' => true, 'message' => 'Arquivos enviados com sucesso.']);
    }
}
