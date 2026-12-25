<?php

namespace Database\Seeders;

use App\Enums\UnidadeMedidaEnum;
use App\Models\Caixa;
use App\Models\Categoria;
use App\Models\Produto;
use App\Models\Promocao;
use App\Services\EstoqueService;
use Illuminate\Database\Seeder;

class SupermercadoDemoSeeder extends Seeder
{
    public function run(EstoqueService $estoqueService): void
    {
        // 1. Terminais de Caixa Físicos (Guichês)
        foreach ([1, 2, 3, 4] as $numeroGuiche) {
            Caixa::query()->firstOrCreate(['numero_guiche' => $numeroGuiche]);
        }

        // 2. Categorias
        $nomesCategorias = [
            'Mercearia',
            'Hortifruti',
            'Açougue & Frios',
            'Bebidas',
            'Laticínios',
            'Limpeza & Higiene',
        ];

        $categorias = [];
        foreach ($nomesCategorias as $nome) {
            $categorias[$nome] = Categoria::query()->firstOrCreate(['nome' => $nome]);
        }

        // 3. Produtos de Demonstração (UN, KG, L) com códigos EAN-13
        $catalogo = [
            [
                'codigo_barras' => '7891000100103',
                'nome' => 'Arroz Tipo 1 Camil 5kg',
                'unidade_medida' => UnidadeMedidaEnum::UN,
                'preco_venda' => 29.90,
                'estoque_minimo' => 20.000,
                'categorias' => ['Mercearia'],
                'entrada_inicial' => ['quantidade' => 60.000, 'custo_unitario' => 21.50],
                'promocao' => ['preco_promocional' => 26.90, 'dias' => 7],
            ],
            [
                'codigo_barras' => '7891000100202',
                'nome' => 'Feijão Carioca Kicaldo 1kg',
                'unidade_medida' => UnidadeMedidaEnum::UN,
                'preco_venda' => 8.99,
                'estoque_minimo' => 30.000,
                'categorias' => ['Mercearia'],
                'entrada_inicial' => ['quantidade' => 85.000, 'custo_unitario' => 5.80],
            ],
            [
                'codigo_barras' => '7891000100301',
                'nome' => 'Óleo de Soja Liza 900ml',
                'unidade_medida' => UnidadeMedidaEnum::UN,
                'preco_venda' => 7.49,
                'estoque_minimo' => 25.000,
                'categorias' => ['Mercearia'],
                'entrada_inicial' => ['quantidade' => 18.000, 'custo_unitario' => 5.10], // Abaixo do mínimo para alerta!
            ],
            [
                'codigo_barras' => '7891000200100',
                'nome' => 'Banana Prata Selecionada (KG)',
                'unidade_medida' => UnidadeMedidaEnum::KG,
                'preco_venda' => 6.99,
                'estoque_minimo' => 15.000,
                'categorias' => ['Hortifruti'],
                'entrada_inicial' => [
                    'quantidade' => 45.500,
                    'custo_unitario' => 3.90,
                    'numero_lote' => 'LOT-HORT-01',
                    'data_validade' => now()->addDays(5)->format('Y-m-d'),
                ],
                'promocao' => ['preco_promocional' => 5.49, 'dias' => 3],
            ],
            [
                'codigo_barras' => '7891000200209',
                'nome' => 'Tomate Italiano (KG)',
                'unidade_medida' => UnidadeMedidaEnum::KG,
                'preco_venda' => 9.90,
                'estoque_minimo' => 10.000,
                'categorias' => ['Hortifruti'],
                'entrada_inicial' => [
                    'quantidade' => 28.250,
                    'custo_unitario' => 5.60,
                    'numero_lote' => 'LOT-HORT-02',
                    'data_validade' => now()->addDays(6)->format('Y-m-d'),
                ],
            ],
            [
                'codigo_barras' => '7891000300107',
                'nome' => 'Contra Filé Bovino Resfriado (KG)',
                'unidade_medida' => UnidadeMedidaEnum::KG,
                'preco_venda' => 49.90,
                'estoque_minimo' => 12.000,
                'categorias' => ['Açougue & Frios'],
                'entrada_inicial' => [
                    'quantidade' => 32.800,
                    'custo_unitario' => 34.50,
                    'numero_lote' => 'LOT-FRIG-88',
                    'data_validade' => now()->addDays(10)->format('Y-m-d'),
                ],
                'promocao' => ['preco_promocional' => 44.90, 'dias' => 5],
            ],
            [
                'codigo_barras' => '7891000400104',
                'nome' => 'Leite Integral Italac (L)',
                'unidade_medida' => UnidadeMedidaEnum::L,
                'preco_venda' => 5.79,
                'estoque_minimo' => 48.000,
                'categorias' => ['Laticínios', 'Bebidas'],
                'entrada_inicial' => [
                    'quantidade' => 120.000,
                    'custo_unitario' => 3.85,
                    'numero_lote' => 'LOT-LAT-204',
                    'data_validade' => now()->addDays(45)->format('Y-m-d'),
                ],
            ],
            [
                'codigo_barras' => '7894900011517',
                'nome' => 'Refrigerante Coca-Cola 2L',
                'unidade_medida' => UnidadeMedidaEnum::UN,
                'preco_venda' => 11.99,
                'estoque_minimo' => 36.000,
                'categorias' => ['Bebidas'],
                'entrada_inicial' => ['quantidade' => 96.000, 'custo_unitario' => 8.20],
            ],
            [
                'codigo_barras' => '7891000600108',
                'nome' => 'Detergente Líquido Ypê Neutro 500ml',
                'unidade_medida' => UnidadeMedidaEnum::UN,
                'preco_venda' => 2.89,
                'estoque_minimo' => 40.000,
                'categorias' => ['Limpeza & Higiene'],
                'entrada_inicial' => ['quantidade' => 25.000, 'custo_unitario' => 1.75], // Abaixo do mínimo para alerta!
            ],
        ];

        foreach ($catalogo as $item) {
            $produto = Produto::query()->firstOrCreate(
                ['codigo_barras' => $item['codigo_barras']],
                [
                    'nome' => $item['nome'],
                    'unidade_medida' => $item['unidade_medida'],
                    'preco_custo_medio' => 0,
                    'preco_venda' => $item['preco_venda'],
                    'estoque_atual' => 0,
                    'estoque_minimo' => $item['estoque_minimo'],
                ]
            );

            $idsCategorias = collect($item['categorias'])
                ->map(fn (string $nomeCat) => $categorias[$nomeCat]->id)
                ->all();
            $produto->categorias()->sync($idsCategorias);

            // Se ainda não possui movimentações, registrar a entrada inicial via EstoqueService
            if ($produto->movimentacoes()->count() === 0 && isset($item['entrada_inicial'])) {
                $entrada = $item['entrada_inicial'];
                $estoqueService->registrarEntradaCompra(
                    produto: $produto,
                    quantidade: (float) $entrada['quantidade'],
                    custoUnitario: (float) $entrada['custo_unitario'],
                    numeroLote: $entrada['numero_lote'] ?? null,
                    dataValidade: $entrada['data_validade'] ?? null,
                );
            }

            if (isset($item['promocao']) && $produto->promocoes()->count() === 0) {
                Promocao::query()->create([
                    'produto_id' => $produto->id,
                    'preco_promocional' => $item['promocao']['preco_promocional'],
                    'data_inicio' => now()->subDay(),
                    'data_fim' => now()->addDays($item['promocao']['dias']),
                ]);
            }
        }
    }
}
