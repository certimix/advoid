<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendario_forense', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escritorio_id')->constrained('escritorios')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->date('inicio');
            $table->date('fim');
            $table->string('nome', 120);
            $table->string('fonte');
            $table->string('abrangencia', 60)->nullable(); // vazio = vale para todos os tribunais
            $table->timestamps();
            $table->index(['escritorio_id', 'abrangencia', 'inicio']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendario_forense');
    }
};
