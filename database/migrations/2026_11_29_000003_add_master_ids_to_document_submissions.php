<?php

use App\Services\CatalogBackfill;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_submissions', function (Blueprint $table) {
            // Sem FK física: SQLite exigiria rebuild da tabela. O isolamento é garantido no código.
            $table->unsignedBigInteger('producer_id')->nullable()->after('producer_cpf');
            $table->unsignedBigInteger('property_id')->nullable()->after('producer_id');

            $table->index(['user_id', 'producer_id', 'property_id']);
        });

        app(CatalogBackfill::class)->run();
    }

    public function down(): void
    {
        Schema::table('document_submissions', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'producer_id', 'property_id']);
            $table->dropColumn(['producer_id', 'property_id']);
        });
    }
};
