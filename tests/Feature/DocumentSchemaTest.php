<?php

namespace Tests\Feature;

use Database\Seeders\DocumentsPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DocumentSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_document_tables_have_expected_columns(): void
    {
        $expected = [
            'document_submissions' => [
                'id', 'user_id', 'form_type', 'producer_name', 'producer_cpf',
                'source_submission_id', 'raw_data', 'values', 'warnings',
                'variant', 'status', 'created_at', 'updated_at',
            ],
            'document_generated_files' => [
                'id', 'submission_id', 'user_id', 'template_id', 'template_name',
                'file_name', 'file_path', 'created_at', 'updated_at',
            ],
            'document_templates' => [
                'id', 'user_id', 'name', 'slug', 'form_type', 'variant',
                'file_path', 'original_name', 'tags', 'active', 'uploaded_by',
                'created_at', 'updated_at', 'deleted_at',
            ],
        ];

        foreach ($expected as $table => $columns) {
            $this->assertTrue(
                Schema::hasTable($table),
                "Expected table {$table} to exist"
            );
            $this->assertTrue(
                Schema::hasColumns($table, $columns),
                "Expected {$table} to contain: " . implode(', ', $columns)
            );
        }
    }

    public function test_permission_seeder_creates_manage_permission(): void
    {
        $this->seed(DocumentsPermissionSeeder::class);

        $this->assertDatabaseHas('permissions', [
            'name' => 'documents.templates.manage',
        ]);
    }

    public function test_permission_seeder_is_idempotent(): void
    {
        $this->seed(DocumentsPermissionSeeder::class);
        $this->seed(DocumentsPermissionSeeder::class);

        $this->assertSame(
            1,
            \App\Models\Permission::where('name', 'documents.templates.manage')->count()
        );
    }
}
