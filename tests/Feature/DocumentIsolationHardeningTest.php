<?php

namespace Tests\Feature;

use App\Models\DocumentGeneratedFile;
use App\Models\DocumentSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentIsolationHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_file_cannot_be_downloaded_by_a_user_who_does_not_own_it(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $submission = DocumentSubmission::create([
            'user_id' => $owner->id,
            'form_type' => 'mdb_garantia',
            'producer_name' => 'JOÃO SILVA',
            'raw_data' => [],
            'values' => [],
            'warnings' => [],
            'variant' => 'limpo',
            'status' => 'ready',
        ]);

        $path = "users/{$owner->id}/mdb_garantia/doc_editados/TESTE.docx";
        Storage::disk('public')->put($path, 'conteúdo');

        $file = DocumentGeneratedFile::create([
            'submission_id' => $submission->id,
            'user_id' => $other->id,
            'template_name' => 'TESTE',
            'file_name' => 'TESTE.docx',
            'file_path' => $path,
        ]);

        $this->actingAs($owner)
            ->get(route('documentos.download', $file))
            ->assertForbidden();
    }
}
