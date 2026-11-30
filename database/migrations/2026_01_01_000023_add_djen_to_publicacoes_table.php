<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publicacoes', function (Blueprint $table) {
            $table->string('origem')->default('manual');
            $table->string('externo_id', 64)->nullable();
            $table->date('data_disponibilizacao')->nullable();
            $table->string('link', 1000)->nullable();

            $table->unique(['escritorio_id', 'externo_id']);
        });
    }

    public function down(): void
    {
        Schema::table('publicacoes', function (Blueprint $table) {
            $table->dropUnique(['escritorio_id', 'externo_id']);
            $table->dropColumn(['origem', 'externo_id', 'data_disponibilizacao', 'link']);
        });
    }
};
