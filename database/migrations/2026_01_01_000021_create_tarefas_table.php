<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarefas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escritorio_id')->constrained()->cascadeOnDelete();
            $table->foreignId('processo_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('responsavel_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('titulo');
            $table->text('descricao')->nullable();
            $table->date('data_limite')->nullable();
            $table->string('prioridade')->default('media');
            $table->timestamp('concluida_em')->nullable();
            $table->timestamps();

            $table->index(['escritorio_id', 'concluida_em', 'data_limite']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarefas');
    }
};
