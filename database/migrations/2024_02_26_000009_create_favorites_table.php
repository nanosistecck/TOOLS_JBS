<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            // Campo legado: a tabela songs não existe mais neste projeto.
            // Sem foreign key para não quebrar migrate no MySQL.
            $table->unsignedBigInteger('song_id');
            $table->timestamps();

            // Garante que um usuário não pode favoritar a mesma música duas vezes
            $table->unique(['user_id', 'song_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('favorites');
    }
}; 