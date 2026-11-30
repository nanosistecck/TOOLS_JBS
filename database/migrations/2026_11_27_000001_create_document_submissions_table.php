<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('form_type');
            $table->string('producer_name');
            $table->string('producer_cpf')->nullable();
            $table->foreignId('source_submission_id')
                ->nullable()
                ->constrained('document_submissions')
                ->nullOnDelete();
            $table->json('raw_data');
            $table->json('values');
            $table->json('warnings')->nullable();
            $table->string('variant')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();

            $table->index(['user_id', 'producer_name']);
            $table->index(['user_id', 'producer_cpf']);
            $table->index(['user_id', 'form_type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_submissions');
    }
};
