<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_generated_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')
                ->constrained('document_submissions')
                ->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // FK adicionada em 2026_11_27_000004, depois de document_templates existir (MySQL).
            $table->unsignedBigInteger('template_id')->nullable();
            $table->string('template_name');
            $table->string('file_name');
            $table->string('file_path');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_generated_files');
    }
};
