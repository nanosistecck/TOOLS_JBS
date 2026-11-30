<?php

namespace App\Services;

use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateFile;

class TemplateFilesBackfill
{
    public function run(): void
    {
        DocumentTemplate::query()
            ->withTrashed()
            ->orderBy('id')
            ->chunkById(100, function ($templates) {
                foreach ($templates as $template) {
                    if (!$template->file_path) {
                        continue;
                    }

                    $exists = DocumentTemplateFile::where('template_id', $template->id)
                        ->where('file_path', $template->file_path)
                        ->exists();
                    if ($exists) {
                        continue;
                    }

                    DocumentTemplateFile::create([
                        'user_id' => $template->user_id,
                        'template_id' => $template->id,
                        'file_path' => $template->file_path,
                        'original_name' => $template->original_name ?: basename($template->file_path),
                        'tags' => $template->tags,
                    ]);
                }
            });
    }
}
