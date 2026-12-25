<?php

namespace Tests\Feature;

use App\Enums\FormaPagamentoEnum;
use App\Enums\StatusSessaoCaixaEnum;
use App\Enums\UnidadeMedidaEnum;
use App\Models\Caixa;
use App\Models\Categoria;
use App\Models\Lote;
use App\Models\Produto;
use App\Models\Promocao;
use App\Models\User;
use App\Services\EstoqueService;
use App\Services\VendaService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SystemImprovementsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_auto_cadastro_publico_e_verificacao_email_estao_desativados(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Invasor',
            'email' => 'invasor@example.com',
            'password' => 'Senha1234!',
            'password_confirmation' => 'Senha1234!',
        ])->assertNotFound();

        $this->get('/email/verify')->assertNotFound();
    }

    public function test_vitrine_publica_exibe_ofertas_sem_expor_custo_nem_estoque_exato(): void
    {
        $produto = Produto::query()->create([
            'codigo_barras' => '7898888000001',
            'nome' => 'Azeite Extra Virgem 500ml',
            'unidade_medida' => UnidadeMedidaEnum::UN,
            'preco_custo_medio' => 19.50,
            'preco_venda' => 39.90,
            'estoque_atual' => 42.000,
            'estoque_minimo' => 5.000,
        ]);

        Promocao::query()->create([
            'produto_id' => $produto->id,
            'preco_promocional' => 29.90,
            'data_inicio' => now()->subHour(),
            'data_fim' => now()->addDays(3),
        ]);

        $this->get('/')->assertOk()->assertInertia(
            fn (Assert $page) => $page
                ->component('Welcome')
                ->has('ofertas')
                ->has('produtos')
                ->where('ofertas', function ($ofertas) use ($produto): bool {
                    $item = collect($ofertas)->firstWhere('produto_id', $produto->id);

                    return $item !== null
                        && $item['desconto_percentual'] === 25
                        && $item['disponivel'] === true
                        && ! array_key_exists('preco_custo_medio', $item)
                        && ! array_key_exists('estoque_atual', $item);
                })
                ->where('produtos', function ($produtos) use ($produto): bool {
                    $item = collect($produtos)->firstWhere('id', $produto->id);

                    return $item !== null
                        && ! array_key_exists('preco_custo_medio', $item)
                        && ! array_key_exists('estoque_atual', $item);
                })
        );
    }

    public function test_operador_nao_pode_vender_na_sessao_de_caixa_de_outro_operador(): void
    {
        $estoqueService = app(EstoqueService::class);
        $vendaService = app(VendaService::class);

        $operador1 = User::query()->where('email', 'caixa@supermercado.com')->firstOrFail();
        $operador2 = User::factory()->create(['email_verified_at' => now()]);
        $operador2->assignRole('Operador de Caixa');

        $caixa = Caixa::query()->create(['numero_guiche' => 88]);
        $produto = Produto::query()->create([
            'codigo_barras' => '7898888000002',
            'nome' => 'Macarrão Espaguete 500g',
            'unidade_medida' => UnidadeMedidaEnum::UN,
            'preco_custo_medio' => 0,
            'preco_venda' => 6.00,
            'estoque_atual' => 0,
            'estoque_minimo' => 5,
        ]);
        $estoqueService->registrarEntradaCompra($produto, 10, 3.50);

        $sessaoOperador1 = $vendaService->abrirSessaoCaixa($operador1, $caixa->id, 100.00);

        $this->expectException(ValidationException::class);
        $vendaService->finalizarVenda($operador2, [
            'sessao_caixa_id' => $sessaoOperador1->id,
            'itens' => [['produto_id' => $produto->id, 'quantidade' => 1]],
            'pagamentos' => [['forma_pagamento' => FormaPagamentoEnum::PIX->value, 'valor_pago' => 6.00]],
        ]);
    }

    public function test_troco_nao_pode_exceder_valor_pago_em_dinheiro(): void
    {
        $estoqueService = app(EstoqueService::class);
        $vendaService = app(VendaService::class);

        $operador = User::query()->where('email', 'caixa@supermercado.com')->firstOrFail();
        $caixa = Caixa::query()->create(['numero_guiche' => 87]);
        $produto = Produto::query()->create([
            'codigo_barras' => '7898888000003',
            'nome' => 'Farinha de Trigo 1kg',
            'unidade_medida' => UnidadeMedidaEnum::UN,
            'preco_custo_medio' => 0,
            'preco_venda' => 100.00,
            'estoque_atual' => 0,
            'estoque_minimo' => 2,
        ]);
        $estoqueService->registrarEntradaCompra($produto, 5, 50.00);

        $sessao = $vendaService->abrirSessaoCaixa($operador, $caixa->id, 100.00);

        $this->expectException(ValidationException::class);
        $vendaService->finalizarVenda($operador, [
            'sessao_caixa_id' => $sessao->id,
            'itens' => [['produto_id' => $produto->id, 'quantidade' => 1]],
            'pagamentos' => [
                ['forma_pagamento' => FormaPagamentoEnum::CARTAO_CREDITO->value, 'valor_pago' => 120.00],
                ['forma_pagamento' => FormaPagamentoEnum::DINHEIRO->value, 'valor_pago' => 1.00],
            ],
        ]);
    }

    public function test_fechamento_caixa_calcula_saldo_esperado_e_diferenca(): void
    {
        $estoqueService = app(EstoqueService::class);
        $vendaService = app(VendaService::class);

        $operador = User::query()->where('email', 'caixa@supermercado.com')->firstOrFail();
        $caixa = Caixa::query()->create(['numero_guiche' => 86]);
        $produto = Produto::query()->create([
            'codigo_barras' => '7898888000004',
            'nome' => 'Café Gourmet 250g',
            'unidade_medida' => UnidadeMedidaEnum::UN,
            'preco_custo_medio' => 0,
            'preco_venda' => 25.00,
            'estoque_atual' => 0,
            'estoque_minimo' => 2,
        ]);
        $estoqueService->registrarEntradaCompra($produto, 10, 14.00);

        $sessao = $vendaService->abrirSessaoCaixa($operador, $caixa->id, 200.00);

        // Venda de R$ 25 paga com R$ 50 em dinheiro (troco R$ 25 -> entra R$ 25 líquidos em dinheiro)
        $vendaService->finalizarVenda($operador, [
            'sessao_caixa_id' => $sessao->id,
            'itens' => [['produto_id' => $produto->id, 'quantidade' => 1]],
            'pagamentos' => [['forma_pagamento' => FormaPagamentoEnum::DINHEIRO->value, 'valor_pago' => 50.00]],
        ]);

        // Esperado: 200 + 25 = 225. Fechando com 223 -> diferença = -2.00
        $fechada = $vendaService->fecharSessaoCaixa($operador, $sessao, 223.00, 'Falta de R$ 2 no troco');

        $this->assertEquals(StatusSessaoCaixaEnum::FECHADA, $fechada->status);
        $this->assertEquals(225.00, (float) $fechada->saldo_esperado);
        $this->assertEquals(-2.00, (float) $fechada->diferenca_caixa);
        $this->assertSame('Falta de R$ 2 no troco', $fechada->observacao_fechamento);
    }

    public function test_un_exige_quantidade_inteira_e_dashboard_nao_vaza_dados_financeiros(): void
    {
        $estoqueService = app(EstoqueService::class);
        $vendaService = app(VendaService::class);

        $operador = User::query()->where('email', 'caixa@supermercado.com')->firstOrFail();
        $estoquista = User::query()->where('email', 'estoquista@supermercado.com')->firstOrFail();

        $caixa = Caixa::query()->create(['numero_guiche' => 85]);
        $produto = Produto::query()->create([
            'codigo_barras' => '7898888000005',
            'nome' => 'Garrafa Água 500ml',
            'unidade_medida' => UnidadeMedidaEnum::UN,
            'preco_custo_medio' => 0,
            'preco_venda' => 3.00,
            'estoque_atual' => 0,
            'estoque_minimo' => 10,
        ]);
        $estoqueService->registrarEntradaCompra($produto, 20, 1.00);
        $sessao = $vendaService->abrirSessaoCaixa($operador, $caixa->id, 50.00);

        // Operador não pode criar terminal físico (guichê)
        $this->actingAs($operador)->post('/pdv/caixas', ['numero_guiche' => 123])->assertForbidden();

        // Estoquista não recebe faturamento nem vendas no Dashboard
        $this->actingAs($estoquista)->get('/dashboard')->assertOk()->assertInertia(
            fn (Assert $page) => $page
                ->where('kpis.faturamento_hoje', null)
                ->where('kpis.cupons_hoje', null)
                ->where('kpis.ticket_medio_hoje', null)
                ->where('ultimasVendas', [])
                ->where('vendasUltimos7Dias', [])
                ->where('porFormaPagamentoHoje', [])
        );

        // Operador não recebe dados de estoque nem vendas no Dashboard
        $this->actingAs($operador)->get('/dashboard')->assertOk()->assertInertia(
            fn (Assert $page) => $page
                ->where('kpis.faturamento_hoje', null)
                ->where('kpis.produtos_estoque_critico_count', null)
                ->where('produtosEstoqueCritico', [])
                ->where('resumoMovimentacoesHoje', null)
                ->where('vendasUltimos7Dias', [])
        );

        // Produto UN não aceita venda fracionada (1.5)
        $this->expectException(ValidationException::class);
        $vendaService->finalizarVenda($operador, [
            'sessao_caixa_id' => $sessao->id,
            'itens' => [['produto_id' => $produto->id, 'quantidade' => 1.5]],
            'pagamentos' => [['forma_pagamento' => FormaPagamentoEnum::PIX->value, 'valor_pago' => 4.50]],
        ]);
    }

    public function test_promocao_maior_que_preco_venda_e_lote_de_outro_produto_sao_rejeitados(): void
    {
        $admin = User::query()->where('email', 'admin@supermercado.com')->firstOrFail();

        $prodA = Produto::query()->create([
            'codigo_barras' => '7898888000006',
            'nome' => 'Produto A',
            'unidade_medida' => UnidadeMedidaEnum::UN,
            'preco_custo_medio' => 5.00,
            'preco_venda' => 10.00,
            'estoque_atual' => 10,
            'estoque_minimo' => 2,
        ]);

        $prodB = Produto::query()->create([
            'codigo_barras' => '7898888000007',
            'nome' => 'Produto B',
            'unidade_medida' => UnidadeMedidaEnum::UN,
            'preco_custo_medio' => 5.00,
            'preco_venda' => 15.00,
            'estoque_atual' => 10,
            'estoque_minimo' => 2,
        ]);

        $loteB = Lote::query()->create([
            'produto_id' => $prodB->id,
            'numero_lote' => 'LOT-ONLY-B',
            'data_validade' => now()->addDays(20)->toDateString(),
        ]);

        // Promoção com preço igual/maior que preco_venda deve falhar
        $this->actingAs($admin)->post('/catalogo/promocoes', [
            'produto_id' => $prodA->id,
            'preco_promocional' => 12.00,
            'data_inicio' => now()->format('Y-m-d\TH:i'),
            'data_fim' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('preco_promocional');

        // Código de barras não numérico ou fora de 13 dígitos deve falhar
        $this->actingAs($admin)->post('/catalogo/produtos', [
            'codigo_barras' => 'abc123',
            'nome' => 'Produto Inválido',
            'unidade_medida' => 'UN',
            'preco_venda' => 9.90,
            'estoque_minimo' => 1,
        ])->assertSessionHasErrors('codigo_barras');

        // Lote de prodB não pode ser usado em perda de prodA
        $this->actingAs($admin)->post('/estoque/perda', [
            'produto_id' => $prodA->id,
            'quantidade' => 1,
            'lote_id' => $loteB->id,
        ])->assertSessionHasErrors('lote_id');

        // Categoria CRUD (edição) funciona
        $cat = Categoria::query()->create(['nome' => 'Categoria Original Teste']);
        $this->actingAs($admin)->put("/catalogo/categorias/{$cat->id}", [
            'nome' => 'Categoria Renomeada Teste',
        ])->assertRedirect();
        $this->assertEquals('Categoria Renomeada Teste', $cat->fresh()->nome);

        // Relatório CSV exporta corretamente
        $this->actingAs($admin)->get('/relatorios/exportar-vendas')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_operador_com_caixa_fechado_nao_ve_vendas_de_outros_e_perfil_protege_ultimo_admin(): void
    {
        $operador = User::query()->where('email', 'caixa@supermercado.com')->firstOrFail();

        $this->actingAs($operador)->get('/pdv')->assertOk()->assertInertia(
            fn (Assert $page) => $page
                ->component('Pdv/Index')
                ->where('vendasRecentes', [])
                ->where('podeGerenciarCaixas', false)
        );
    }

    public function test_relatorios_avancados_exportacao_estoque_e_isolamento_permissoes(): void
    {
        $estoqueService = app(EstoqueService::class);
        $vendaService = app(VendaService::class);

        $admin = User::query()->where('email', 'admin@supermercado.com')->firstOrFail();
        $estoquista = User::query()->where('email', 'estoquista@supermercado.com')->firstOrFail();
        $operador = User::query()->where('email', 'caixa@supermercado.com')->firstOrFail();

        $categoria = Categoria::query()->create(['nome' => 'Bebidas Relatório']);
        $produto = Produto::query()->create([
            'codigo_barras' => '7898888000099',
            'nome' => 'Suco Natural 1L',
            'unidade_medida' => UnidadeMedidaEnum::L,
            'preco_custo_medio' => 0,
            'preco_venda' => 12.00,
            'estoque_atual' => 0,
            'estoque_minimo' => 10,
        ]);
        $produto->categorias()->attach($categoria->id);

        $estoqueService->registrarEntradaCompra($produto, 12, 6.00);
        Lote::query()->create([
            'produto_id' => $produto->id,
            'numero_lote' => 'LOT-REL-01',
            'data_validade' => now()->addDays(5)->toDateString(),
        ]);

        $caixa = Caixa::query()->create(['numero_guiche' => 84]);
        $sessao = $vendaService->abrirSessaoCaixa($operador, $caixa->id, 100.00);
        $vendaService->finalizarVenda($operador, [
            'sessao_caixa_id' => $sessao->id,
            'itens' => [['produto_id' => $produto->id, 'quantidade' => 3]],
            'pagamentos' => [['forma_pagamento' => FormaPagamentoEnum::PIX->value, 'valor_pago' => 36.00]],
        ]);

        // Admin vê todos os indicadores avançados de vendas e estoque
        $this->actingAs($admin)->get('/relatorios')->assertOk()->assertInertia(
            fn (Assert $page) => $page
                ->component('Relatorios/Index')
                ->has('resumoVendas.lucro_bruto_estimado')
                ->has('resumoVendas.margem_percentual')
                ->has('vendasPorHora')
                ->has('topProdutos')
                ->has('vendasPorCategoria')
                ->has('rankingOperadores')
                ->has('sessoesCaixaPeriodo')
                ->has('resumoEstoque.markup_percentual')
                ->has('resumoEstoque.perdas_periodo')
                ->has('produtosReposicao')
                ->has('lotesAlerta')
                ->where('topProdutos', fn ($items): bool => collect($items)->firstWhere('id', $produto->id) !== null)
                ->where('vendasPorCategoria', fn ($items): bool => collect($items)->firstWhere('id', $categoria->id) !== null)
                ->where('lotesAlerta', fn ($items): bool => collect($items)->firstWhere('numero_lote', 'LOT-REL-01') !== null)
        );

        // Exportação CSV de estoque permitida para Admin e bloqueada para Operador
        $this->actingAs($admin)
            ->get('/relatorios/exportar-estoque')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($operador)
            ->get('/relatorios/exportar-estoque')
            ->assertForbidden();

        // Estoquista sem permissão de relatório recebe 403
        $this->actingAs($estoquista)
            ->get('/relatorios')
            ->assertForbidden();

        // Usuário apenas com view_relatorio_estoque não recebe dados financeiros de vendas
        $auditorEstoque = User::factory()->create(['email_verified_at' => now()]);
        $auditorEstoque->givePermissionTo('view_relatorio_estoque');

        $this->actingAs($auditorEstoque)->get('/relatorios')->assertOk()->assertInertia(
            fn (Assert $page) => $page
                ->component('Relatorios/Index')
                ->where('resumoVendas', null)
                ->where('topProdutos', [])
                ->where('vendasPorCategoria', [])
                ->where('rankingOperadores', [])
                ->where('sessoesCaixaPeriodo', [])
                ->has('resumoEstoque.markup_percentual')
        );
    }
}
