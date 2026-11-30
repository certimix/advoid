<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prazos', function (Blueprint $table) {
            $table->json('memoria_calculo')->nullable()->after('concluido_em');
            $table->foreignId('confirmado_por')->nullable()->after('memoria_calculo')
                  ->constrained('users')->nullOnDelete();
            $table->timestamp('confirmado_em')->nullable()->after('confirmado_por');
        });
    }

    public function down(): void
    {
        Schema::table('prazos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('confirmado_por');
            $table->dropColumn(['memoria_calculo', 'confirmado_em']);
        });
    }
};
