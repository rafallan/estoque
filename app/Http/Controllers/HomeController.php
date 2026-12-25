<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Produto;
use App\Models\Promocao;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): Response
    {
        $agora = now();

        // Ofertas ativas públicas (NUNCA expõe preco_custo_medio nem estoque_atual exato)
        $ofertasAtivas = Promocao::query()
            ->with(['produto.categorias:id,nome'])
            ->where('data_inicio', '<=', $agora)
            ->where('data_fim', '>=', $agora)
            ->whereHas('produto')
            ->orderBy('data_fim', 'asc')
            ->get()
            ->map(function (Promocao $promo): array {
                $produto = $promo->produto;
                $precoNormal = (float) $produto->preco_venda;
                $precoPromo = (float) $promo->preco_promocional;
                $descontoPercentual = $precoNormal > 0 && $precoPromo < $precoNormal
                    ? (int) round((($precoNormal - $precoPromo) / $precoNormal) * 100)
                    : 0;

                return [
                    'id' => $promo->id,
                    'produto_id' => $produto->id,
                    'nome' => $produto->nome,
                    'unidade_medida' => $produto->unidade_medida->value,
                    'preco_normal' => $precoNormal,
                    'preco_promocional' => $precoPromo,
                    'desconto_percentual' => $descontoPercentual,
                    'data_fim' => $promo->data_fim->toIso8601String(),
                    'disponivel' => (float) $produto->estoque_atual > 0,
                    'categorias' => $produto->categorias->pluck('nome')->values()->all(),
                ];
            })
            ->values();

        $categorias = Categoria::query()
            ->withCount('produtos')
            ->orderBy('nome')
            ->get()
            ->map(fn (Categoria $cat): array => [
                'id' => $cat->id,
                'nome' => $cat->nome,
                'produtos_count' => $cat->produtos_count,
            ]);

        $produtosVitrine = Produto::query()
            ->with(['categorias:id,nome', 'promocaoAtiva'])
            ->orderBy('nome')
            ->get()
            ->map(function (Produto $produto): array {
                $precoNormal = (float) $produto->preco_venda;
                $precoVigente = $produto->obterPrecoVigente();
                $emPromocao = $produto->promocaoAtiva !== null && $precoVigente < $precoNormal;
                $descontoPercentual = $emPromocao && $precoNormal > 0
                    ? (int) round((($precoNormal - $precoVigente) / $precoNormal) * 100)
                    : 0;

                return [
                    'id' => $produto->id,
                    'nome' => $produto->nome,
                    'unidade_medida' => $produto->unidade_medida->value,
                    'preco_normal' => $precoNormal,
                    'preco_vigente' => $precoVigente,
                    'em_promocao' => $emPromocao,
                    'desconto_percentual' => $descontoPercentual,
                    'disponivel' => (float) $produto->estoque_atual > 0,
                    'categorias' => $produto->categorias->pluck('id')->values()->all(),
                    'categoria_nomes' => $produto->categorias->pluck('nome')->values()->all(),
                ];
            });

        return Inertia::render('Welcome', [
            'ofertas' => $ofertasAtivas,
            'categorias' => $categorias,
            'produtos' => $produtosVitrine,
            'loja' => [
                'nome' => config('app.name', 'SuperMercado PDV'),
                'horario_semana' => 'Segunda a Sábado: 07h às 21h',
                'horario_domingo' => 'Domingos e Feriados: 08h às 14h',
                'formas_pagamento' => ['PIX', 'Cartão de Crédito', 'Cartão de Débito', 'Dinheiro', 'Vale Alimentação'],
            ],
        ]);
    }
}
