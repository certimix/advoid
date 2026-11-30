<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alertas_enviados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('dia', 10);
            $table->timestamps();

            $table->unique(['user_id', 'dia']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alertas_enviados');
    }
};
