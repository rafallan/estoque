<?php

use App\Enums\UnidadeMedidaEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produtos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_barras', 13)->unique();
            $table->string('nome');
            $table->enum('unidade_medida', UnidadeMedidaEnum::values())->default(UnidadeMedidaEnum::UN->value);
            $table->decimal('preco_custo_medio', 10, 2)->default(0);
            $table->decimal('preco_venda', 10, 2);
            $table->decimal('estoque_atual', 10, 3)->default(0);
            $table->decimal('estoque_minimo', 10, 3)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produtos');
    }
};

