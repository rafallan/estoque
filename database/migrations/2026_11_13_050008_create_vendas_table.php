<?php

use App\Enums\StatusVendaEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sessao_caixa_id')->constrained('sessoes_caixa')->restrictOnDelete();
            $table->string('numero_cupom')->unique();
            $table->dateTime('data_hora');
            $table->decimal('subtotal', 10, 2);
            $table->decimal('valor_desconto', 10, 2)->default(0);
            $table->decimal('valor_total', 10, 2);
            $table->enum('status', StatusVendaEnum::values())->default(StatusVendaEnum::CONCLUIDA->value);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendas');
    }
};

