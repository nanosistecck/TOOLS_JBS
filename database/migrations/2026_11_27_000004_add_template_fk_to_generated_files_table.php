<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite não permite ADD CONSTRAINT depois da criação da tabela;
        // a integridade referencial é verificada pelos testes de aplicação.
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        try {
            Schema::table('document_generated_files', function (Blueprint $table) {
                $table->foreign('template_id')
                    ->references('id')
                    ->on('document_templates')
                    ->nullOnDelete();
            });
        } catch (\Throwable $e) {
            // Constraint já existente em instalações que rodaram a migration antiga.
            report($e);
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('document_generated_files', function (Blueprint $table) {
            $table->dropForeign(['template_id']);
        });
    }
};
