<?php

namespace Tests\Feature;

use App\Enums\FormaPagamentoEnum;
use App\Enums\StatusVendaEnum;
use App\Enums\TipoMovimentoEstoqueEnum;
use App\Enums\UnidadeMedidaEnum;
use App\Models\Caixa;
use App\Models\Produto;
use App\Models\Promocao;
use App\Models\User;
use App\Services\EstoqueService;
use App\Services\VendaService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SupermercadoDomainTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_estoque_service_recalcula_custo_medio_e_registra_movimentacoes(): void
    {
        $estoqueService = app(EstoqueService::class);

        $produto = Produto::query()->create([
            'codigo_barras' => '7899999000001',
            'nome' => 'Café Torrado e Moído 500g',
            'unidade_medida' => UnidadeMedidaEnum::UN,
            'preco_custo_medio' => 0,
            'preco_venda' => 18.90,
            'estoque_atual' => 0,
            'estoque_minimo' => 10,
        ]);

        // 1ª Entrada: 10 unidades a R$ 10,00 -> Custo médio = 10,00
        $estoqueService->registrarEntradaCompra($produto, 10, 10.00);
        $produto->refresh();

        $this->assertEquals(10.000, (float) $produto->estoque_atual);
        $this->assertEquals(10.00, (float) $produto->preco_custo_medio);

        // 2ª Entrada: 10 unidades a R$ 20,00 -> Custo médio = ((10*10) + (10*20)) / 20 = 15,00
        $estoqueService->registrarEntradaCompra($produto, 10, 20.00);
        $produto->refresh();

        $this->assertEquals(20.000, (float) $produto->estoque_atual);
        $this->assertEquals(15.00, (float) $produto->preco_custo_medio);

        // Baixa por perda/avaria: 2 unidades
        $estoqueService->registrarBaixaPerda($produto, 2);
        $produto->refresh();

        $this->assertEquals(18.000, (float) $produto->estoque_atual);
        $this->assertEquals(3, $produto->movimentacoes()->count());
    }

    public function test_pdv_aplica_promocao_imobiliza_preco_aceita_multiplos_pagamentos_e_permite_estorno_pelo_gerente(): void
    {
        $estoqueService = app(EstoqueService::class);
        $vendaService = app(VendaService::class);

        $operador = User::query()->where('email', 'caixa@supermercado.com')->firstOrFail();
        $gerente = User::query()->where('email', 'gerente@supermercado.com')->firstOrFail();

        $caixa = Caixa::query()->create(['numero_guiche' => 99]);

        $produto = Produto::query()->create([
            'codigo_barras' => '7899999000002',
            'nome' => 'Queijo Mussarela Fatiado (KG)',
            'unidade_medida' => UnidadeMedidaEnum::KG,
            'preco_custo_medio' => 0,
            'preco_venda' => 50.00,
            'estoque_atual' => 0,
            'estoque_minimo' => 5.000,
        ]);

        $estoqueService->registrarEntradaCompra($produto, 20.000, 32.00);

        // Criar promoção ativa de R$ 50,00 por R$ 40,00/KG
        Promocao::query()->create([
            'produto_id' => $produto->id,
            'preco_promocional' => 40.00,
            'data_inicio' => now()->subHour(),
            'data_fim' => now()->addDay(),
        ]);

        // Abrir sessão de caixa com R$ 150,00 de troco
        $sessao = $vendaService->abrirSessaoCaixa($operador, $caixa->id, 150.00);

        // Vender 1.500 KG -> Total deve ser 1.5 * 40.00 = R$ 60,00 (metade PIX, metade Cartão de Crédito)
        $venda = $vendaService->finalizarVenda($operador, [
            'sessao_caixa_id' => $sessao->id,
            'itens' => [
                [
                    'produto_id' => $produto->id,
                    'quantidade' => 1.500,
                ],
            ],
            'pagamentos' => [
                [
                    'forma_pagamento' => FormaPagamentoEnum::PIX->value,
                    'valor_pago' => 30.00,
                ],
                [
                    'forma_pagamento' => FormaPagamentoEnum::CARTAO_CREDITO->value,
                    'valor_pago' => 30.00,
                ],
            ],
        ]);

        $this->assertEquals(60.00, (float) $venda->valor_total);
        $this->assertEquals(40.00, (float) $venda->itens->first()->preco_unitario_praticado);
        $this->assertCount(2, $venda->pagamentos);

        $produto->refresh();
        $this->assertEquals(18.500, (float) $produto->estoque_atual);

        // Operador de caixa NÃO pode cancelar venda já emitida
        $this->expectException(ValidationException::class);
        try {
            $vendaService->cancelarVenda($operador, $venda);
        } finally {
            // Gerente cancela a venda e o estoque retorna para 20.000 KG via ESTORNO_VENDA
            $vendaCancelada = $vendaService->cancelarVenda($gerente, $venda);
            $this->assertEquals(StatusVendaEnum::CANCELADA, $vendaCancelada->status);

            $produto->refresh();
            $this->assertEquals(20.000, (float) $produto->estoque_atual);

            $this->assertDatabaseHas('movimentacoes_estoque', [
                'produto_id' => $produto->id,
                'venda_id' => $venda->id,
                'tipo_movimento' => TipoMovimentoEstoqueEnum::ESTORNO_VENDA->value,
            ]);
        }
    }
}
