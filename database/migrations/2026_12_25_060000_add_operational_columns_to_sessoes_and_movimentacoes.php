<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sessoes_caixa', function (Blueprint $table) {
            $table->decimal('saldo_esperado', 10, 2)->nullable()->after('saldo_final');
            $table->decimal('diferenca_caixa', 10, 2)->nullable()->after('saldo_esperado');
            $table->string('observacao_fechamento', 500)->nullable()->after('diferenca_caixa');
        });

        Schema::table('movimentacoes_estoque', function (Blueprint $table) {
            $table->string('observacao', 500)->nullable()->after('data_hora');
        });
    }

    public function down(): void
    {
        Schema::table('sessoes_caixa', function (Blueprint $table) {
            $table->dropColumn(['saldo_esperado', 'diferenca_caixa', 'observacao_fechamento']);
        });

        Schema::table('movimentacoes_estoque', function (Blueprint $table) {
            $table->dropColumn('observacao');
        });
    }
};
