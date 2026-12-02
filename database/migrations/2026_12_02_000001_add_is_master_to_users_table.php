<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_master')->default(false)->after('email');
        });

        // Em banco já existente, o primeiro usuário cadastrado vira o master.
        // Em instalação nova a tabela está vazia; o evento User::created assume.
        $first = DB::table('users')->orderBy('id')->first();

        if ($first) {
            DB::table('users')->where('id', $first->id)->update(['is_master' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_master');
        });
    }
};
