<?php

namespace App\Http\Controllers\Concerns;

use App\Models\DocumentSubmission;
use Illuminate\Http\Request;

trait ListsGeneratedFiles
{
    private function submissionFor(Request $request, string $formType, int $userId): ?DocumentSubmission
    {
        $query = DocumentSubmission::forUser($userId)
            ->where('form_type', $formType)
            ->with('files');

        $id = $request->input('submissao') ?? session('submission_id');
        if ($id) {
            $found = (clone $query)->find($id);
            if ($found) {
                return $found;
            }
        }

        return $query->where('status', 'ready')->latest()->first();
    }

    private function fileNames(?DocumentSubmission $submission, string $folder, int $userId): array
    {
        if ($submission) {
            return array_values($submission->files->pluck('file_name')->all());
        }

        // Compatibilidade: nenhuma submissão gravada ainda, usar o diretório atual.
        $directory = storage_path("app/public/users/{$userId}/{$folder}/doc_editados");
        if (!is_dir($directory)) {
            return [];
        }

        return array_values(array_filter(
            scandir($directory),
            fn ($file) => pathinfo($file, PATHINFO_EXTENSION) === 'docx'
        ));
    }

    private function absoluteFiles(?DocumentSubmission $submission, string $folder, int $userId): array
    {
        $directory = storage_path("app/public/users/{$userId}/{$folder}/doc_editados");

        if ($submission && $submission->files->isNotEmpty()) {
            return $submission->files->map(
                fn ($file) => storage_path('app/public/' . $file->file_path)
            )->all();
        }

        return array_map(
            fn ($name) => $directory . '/' . $name,
            $this->fileNames(null, $folder, $userId)
        );
    }

    private function recipientEmail(Request $request): string
    {
        $emailUser = trim((string) $request->input('emailUser'));
        $emailSelect = (string) $request->input('emailSendSelect');

        if ($emailSelect === 'Escolha um email') {
            $emailSelect = '';
        }

        // Preserva a prioridade do código anterior: seleção, depois campo livre.
        return $emailSelect ?: ($emailUser ?: (string) (auth()->user()->email ?? ''));
    }
}
