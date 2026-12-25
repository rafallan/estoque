<?php

namespace App\Http\Controllers;

use App\Enums\StatusVendaEnum;
use App\Models\Lote;
use App\Models\MovimentacaoEstoque;
use App\Models\Produto;
use App\Models\SessaoCaixa;
use App\Models\Venda;
use App\Models\VendaPagamento;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RelatorioController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $isAdmin = $user !== null && $user->hasRole('Admin');
        $podeVerVendas = $isAdmin || ($user !== null && $user->can('view_relatorio_vendas'));
        $podeVerEstoque = $isAdmin || ($user !== null && $user->can('view_relatorio_estoque'));

        $dataInicio = (string) $request->query('data_inicio', now()->subDays(29)->toDateString());
        $dataFim = (string) $request->query('data_fim', now()->toDateString());

        $inicioCarbon = Carbon::parse($dataInicio)->startOfDay();
        $fimCarbon = Carbon::parse($dataFim)->endOfDay();

        if ($fimCarbon->lessThan($inicioCarbon)) {
            [$inicioCarbon, $fimCarbon] = [$fimCarbon->copy()->startOfDay(), $inicioCarbon->copy()->endOfDay()];
            $dataInicio = $inicioCarbon->toDateString();
            $dataFim = $fimCarbon->toDateString();
        }

        // Período anterior equivalente para cálculo de variação percentual
        $diasPeriodo = max(1, (int) $inicioCarbon->diffInDays($fimCarbon) + 1);
        $inicioAnterior = $inicioCarbon->copy()->subDays($diasPeriodo)->startOfDay();
        $fimAnterior = $inicioCarbon->copy()->subSecond();

        $resumoVendas = null;
        $porFormaPagamento = [];
        $vendasPorDia = [];
        $vendasPorHora = [];
        $topProdutos = [];
        $vendasPorCategoria = [];
        $rankingOperadores = [];
        $sessoesCaixaPeriodo = [];
        $vendasDetalhadas = null;

        if ($podeVerVendas) {
            $vendasPeriodoQuery = Venda::query()
                ->whereBetween('data_hora', [$inicioCarbon, $fimCarbon]);

            $vendasConcluidasQuery = (clone $vendasPeriodoQuery)
                ->where('status', StatusVendaEnum::CONCLUIDA->value);

            $faturamentoTotal = (float) (clone $vendasConcluidasQuery)->sum('valor_total');
            $descontosConcedidos = (float) (clone $vendasConcluidasQuery)->sum('valor_desconto');
            $qtdVendasConcluidas = (clone $vendasConcluidasQuery)->count();
            $qtdVendasCanceladas = (clone $vendasPeriodoQuery)
                ->where('status', StatusVendaEnum::CANCELADA->value)
                ->count();
            $ticketMedio = $qtdVendasConcluidas > 0 ? $faturamentoTotal / $qtdVendasConcluidas : 0.0;

            // Estimativa de CMV e lucro bruto com base no custo médio atual
            $custoItensVendidos = (float) DB::table('venda_itens')
                ->join('vendas', 'vendas.id', '=', 'venda_itens.venda_id')
                ->join('produtos', 'produtos.id', '=', 'venda_itens.produto_id')
                ->where('vendas.status', StatusVendaEnum::CONCLUIDA->value)
                ->whereBetween('vendas.data_hora', [$inicioCarbon, $fimCarbon])
                ->selectRaw('COALESCE(SUM(venda_itens.quantidade * produtos.preco_custo_medio), 0) as total_custo')
                ->value('total_custo');

            $lucroBrutoEstimado = $faturamentoTotal - $custoItensVendidos;
            $margemLiquidaPercent = $faturamentoTotal > 0 ? ($lucroBrutoEstimado / $faturamentoTotal) * 100 : 0.0;

            // Comparação com período anterior equivalente
            $anteriorQuery = Venda::query()
                ->where('status', StatusVendaEnum::CONCLUIDA->value)
                ->whereBetween('data_hora', [$inicioAnterior, $fimAnterior]);

            $faturamentoAnterior = (float) (clone $anteriorQuery)->sum('valor_total');
            $cuponsAnterior = (clone $anteriorQuery)->count();
            $ticketAnterior = $cuponsAnterior > 0 ? $faturamentoAnterior / $cuponsAnterior : 0.0;

            $resumoVendas = [
                'faturamento_total' => round($faturamentoTotal, 2),
                'faturamento_anterior' => round($faturamentoAnterior, 2),
                'variacao_faturamento' => $this->calcularVariacao($faturamentoTotal, $faturamentoAnterior),
                'descontos_concedidos' => round($descontosConcedidos, 2),
                'qtd_concluidas' => $qtdVendasConcluidas,
                'qtd_anterior' => $cuponsAnterior,
                'variacao_cupons' => $this->calcularVariacao((float) $qtdVendasConcluidas, (float) $cuponsAnterior),
                'qtd_canceladas' => $qtdVendasCanceladas,
                'ticket_medio' => round($ticketMedio, 2),
                'variacao_ticket' => $this->calcularVariacao($ticketMedio, $ticketAnterior),
                'custo_estimado' => round($custoItensVendidos, 2),
                'lucro_bruto_estimado' => round($lucroBrutoEstimado, 2),
                'margem_percentual' => round($margemLiquidaPercent, 1),
                'dias_periodo' => $diasPeriodo,
            ];

            $porFormaPagamento = VendaPagamento::query()
                ->select(
                    'forma_pagamento',
                    DB::raw('SUM(valor_pago - troco) as total_liquido'),
                    DB::raw('COUNT(*) as quantidade_transacoes'),
                )
                ->whereHas('venda', function ($q) use ($inicioCarbon, $fimCarbon): void {
                    $q->where('status', StatusVendaEnum::CONCLUIDA->value)
                        ->whereBetween('data_hora', [$inicioCarbon, $fimCarbon]);
                })
                ->groupBy('forma_pagamento')
                ->orderByDesc('total_liquido')
                ->get()
                ->map(fn (VendaPagamento $vp): array => [
                    'forma_pagamento' => $vp->forma_pagamento->value,
                    'total_liquido' => round((float) $vp->getAttribute('total_liquido'), 2),
                    'quantidade_transacoes' => (int) $vp->getAttribute('quantidade_transacoes'),
                    'percentual' => $faturamentoTotal > 0
                        ? round(((float) $vp->getAttribute('total_liquido') / $faturamentoTotal) * 100, 1)
                        : 0.0,
                ])
                ->all();

            $vendasPorDia = (clone $vendasConcluidasQuery)
                ->select(
                    DB::raw('DATE(data_hora) as dia'),
                    DB::raw('SUM(valor_total) as total'),
                    DB::raw('COUNT(*) as cupons'),
                )
                ->groupBy(DB::raw('DATE(data_hora)'))
                ->orderBy('dia', 'asc')
                ->get()
                ->map(fn ($row): array => [
                    'dia' => (string) $row->getAttribute('dia'),
                    'total' => round((float) $row->getAttribute('total'), 2),
                    'cupons' => (int) $row->getAttribute('cupons'),
                ])
                ->all();

            $horasMap = [];
            $porHoraRaw = (clone $vendasConcluidasQuery)
                ->select(
                    DB::raw('HOUR(data_hora) as hora'),
                    DB::raw('SUM(valor_total) as total'),
                    DB::raw('COUNT(*) as cupons'),
                )
                ->groupBy(DB::raw('HOUR(data_hora)'))
                ->orderBy('hora', 'asc')
                ->get();

            foreach ($porHoraRaw as $row) {
                $hora = (int) $row->getAttribute('hora');
                $horasMap[$hora] = [
                    'hora' => $hora,
                    'label' => sprintf('%02dh', $hora),
                    'total' => round((float) $row->getAttribute('total'), 2),
                    'cupons' => (int) $row->getAttribute('cupons'),
                ];
            }

            if ($horasMap !== []) {
                $horaMin = min(array_keys($horasMap));
                $horaMax = max(array_keys($horasMap));
                $inicioFaixa = min(7, $horaMin);
                $fimFaixa = max(21, $horaMax);
                for ($h = $inicioFaixa; $h <= $fimFaixa; $h++) {
                    $vendasPorHora[] = $horasMap[$h] ?? [
                        'hora' => $h,
                        'label' => sprintf('%02dh', $h),
                        'total' => 0.0,
                        'cupons' => 0,
                    ];
                }
            }

            $topProdutos = DB::table('venda_itens')
                ->join('vendas', 'vendas.id', '=', 'venda_itens.venda_id')
                ->join('produtos', 'produtos.id', '=', 'venda_itens.produto_id')
                ->where('vendas.status', StatusVendaEnum::CONCLUIDA->value)
                ->whereBetween('vendas.data_hora', [$inicioCarbon, $fimCarbon])
                ->selectRaw('
                    produtos.id,
                    produtos.nome,
                    produtos.codigo_barras,
                    produtos.unidade_medida,
                    produtos.preco_custo_medio,
                    SUM(venda_itens.quantidade) as quantidade_vendida,
                    SUM(venda_itens.subtotal_item) as receita_total,
                    SUM(venda_itens.quantidade * produtos.preco_custo_medio) as custo_total
                ')
                ->groupBy('produtos.id', 'produtos.nome', 'produtos.codigo_barras', 'produtos.unidade_medida', 'produtos.preco_custo_medio')
                ->orderByDesc('receita_total')
                ->limit(10)
                ->get()
                ->map(function ($row) use ($faturamentoTotal): array {
                    $receita = round((float) $row->receita_total, 2);
                    $custo = round((float) $row->custo_total, 2);
                    $lucro = round($receita - $custo, 2);

                    return [
                        'id' => (int) $row->id,
                        'nome' => (string) $row->nome,
                        'codigo_barras' => (string) $row->codigo_barras,
                        'unidade_medida' => (string) $row->unidade_medida,
                        'quantidade_vendida' => round((float) $row->quantidade_vendida, 3),
                        'receita_total' => $receita,
                        'custo_total' => $custo,
                        'lucro_estimado' => $lucro,
                        'margem_percentual' => $receita > 0 ? round(($lucro / $receita) * 100, 1) : 0.0,
                        'participacao' => $faturamentoTotal > 0 ? round(($receita / $faturamentoTotal) * 100, 1) : 0.0,
                    ];
                })
                ->all();

            $vendasPorCategoria = DB::table('venda_itens')
                ->join('vendas', 'vendas.id', '=', 'venda_itens.venda_id')
                ->join('categoria_produto', 'categoria_produto.produto_id', '=', 'venda_itens.produto_id')
                ->join('categorias', 'categorias.id', '=', 'categoria_produto.categoria_id')
                ->where('vendas.status', StatusVendaEnum::CONCLUIDA->value)
                ->whereBetween('vendas.data_hora', [$inicioCarbon, $fimCarbon])
                ->selectRaw('
                    categorias.id,
                    categorias.nome,
                    SUM(venda_itens.subtotal_item) as receita_total,
                    SUM(venda_itens.quantidade) as itens_vendidos
                ')
                ->groupBy('categorias.id', 'categorias.nome')
                ->orderByDesc('receita_total')
                ->get()
                ->map(fn ($row): array => [
                    'id' => (int) $row->id,
                    'nome' => (string) $row->nome,
                    'receita_total' => round((float) $row->receita_total, 2),
                    'itens_vendidos' => round((float) $row->itens_vendidos, 3),
                    'participacao' => $faturamentoTotal > 0
                        ? round(((float) $row->receita_total / $faturamentoTotal) * 100, 1)
                        : 0.0,
                ])
                ->all();

            $rankingOperadores = DB::table('vendas')
                ->join('sessoes_caixa', 'sessoes_caixa.id', '=', 'vendas.sessao_caixa_id')
                ->join('users', 'users.id', '=', 'sessoes_caixa.user_id')
                ->whereBetween('vendas.data_hora', [$inicioCarbon, $fimCarbon])
                ->selectRaw("
                    users.id,
                    users.name,
                    users.email,
                    SUM(CASE WHEN vendas.status = 'CONCLUIDA' THEN 1 ELSE 0 END) as qtd_concluidas,
                    SUM(CASE WHEN vendas.status = 'CANCELADA' THEN 1 ELSE 0 END) as qtd_canceladas,
                    SUM(CASE WHEN vendas.status = 'CONCLUIDA' THEN vendas.valor_total ELSE 0 END) as total_vendido
                ")
                ->groupBy('users.id', 'users.name', 'users.email')
                ->orderByDesc('total_vendido')
                ->get()
                ->map(function ($row): array {
                    $concluidas = (int) $row->qtd_concluidas;
                    $total = round((float) $row->total_vendido, 2);

                    return [
                        'id' => (int) $row->id,
                        'name' => (string) $row->name,
                        'email' => (string) $row->email,
                        'qtd_concluidas' => $concluidas,
                        'qtd_canceladas' => (int) $row->qtd_canceladas,
                        'total_vendido' => $total,
                        'ticket_medio' => $concluidas > 0 ? round($total / $concluidas, 2) : 0.0,
                    ];
                })
                ->all();

            $sessoesCaixaPeriodo = SessaoCaixa::query()
                ->with(['caixa:id,numero_guiche', 'operador:id,name'])
                ->whereBetween('data_abertura', [$inicioCarbon, $fimCarbon])
                ->latest('data_abertura')
                ->limit(30)
                ->get()
                ->map(fn (SessaoCaixa $s): array => [
                    'id' => $s->id,
                    'guiche' => $s->caixa->numero_guiche,
                    'operador' => $s->operador->name,
                    'data_abertura' => $s->data_abertura->toIso8601String(),
                    'data_fechamento' => $s->data_fechamento?->toIso8601String(),
                    'saldo_inicial' => (float) $s->saldo_inicial,
                    'saldo_esperado' => $s->saldo_esperado !== null ? (float) $s->saldo_esperado : null,
                    'saldo_final' => $s->saldo_final !== null ? (float) $s->saldo_final : null,
                    'diferenca_caixa' => $s->diferenca_caixa !== null ? (float) $s->diferenca_caixa : null,
                    'observacao_fechamento' => $s->observacao_fechamento,
                    'status' => $s->status->value,
                ])
                ->all();

            $vendasDetalhadas = (clone $vendasPeriodoQuery)
                ->with([
                    'sessaoCaixa.caixa',
                    'sessaoCaixa.operador:id,name',
                    'pagamentos',
                    'itens.produto:id,nome,codigo_barras,unidade_medida',
                ])
                ->latest('data_hora')
                ->paginate(20)
                ->withQueryString();
        }

        $resumoEstoque = null;
        $resumoMovimentacoes = [];
        $produtosReposicao = [];
        $lotesAlerta = [];

        if ($podeVerEstoque) {
            $produtosEstoque = Produto::query()->orderBy('nome')->get();
            $valorCustoTotalEstoque = 0.0;
            $valorVendaPotencialEstoque = 0.0;

            foreach ($produtosEstoque as $prod) {
                $qtd = max(0.0, (float) $prod->estoque_atual);
                $valorCustoTotalEstoque += $qtd * (float) $prod->preco_custo_medio;
                $valorVendaPotencialEstoque += $qtd * (float) $prod->preco_venda;
            }

            $perdasPeriodo = (float) MovimentacaoEstoque::query()
                ->where('tipo_movimento', 'BAIXA_PERDA')
                ->whereBetween('data_hora', [$inicioCarbon, $fimCarbon])
                ->selectRaw('COALESCE(SUM(quantidade * custo_unitario), 0) as total')
                ->value('total');

            $produtosReposicaoCollection = $produtosEstoque
                ->filter(fn (Produto $p): bool => (float) $p->estoque_atual <= (float) $p->estoque_minimo)
                ->sortBy(fn (Produto $p): float => (float) $p->estoque_minimo > 0
                    ? (float) $p->estoque_atual / (float) $p->estoque_minimo
                    : 0.0);

            $produtosReposicao = $produtosReposicaoCollection
                ->take(15)
                ->map(fn (Produto $p): array => [
                    'id' => $p->id,
                    'nome' => $p->nome,
                    'codigo_barras' => $p->codigo_barras,
                    'unidade_medida' => $p->unidade_medida->value,
                    'estoque_atual' => (float) $p->estoque_atual,
                    'estoque_minimo' => (float) $p->estoque_minimo,
                    'custo_reposicao_estimado' => round(
                        max(0.0, (float) $p->estoque_minimo - (float) $p->estoque_atual) * (float) $p->preco_custo_medio,
                        2
                    ),
                ])
                ->values()
                ->all();

            $hoje = now()->startOfDay();
            $lotesAlerta = Lote::query()
                ->with('produto:id,nome,codigo_barras,unidade_medida,estoque_atual')
                ->whereDate('data_validade', '<=', now()->addDays(15)->toDateString())
                ->orderBy('data_validade', 'asc')
                ->limit(15)
                ->get()
                ->map(function (Lote $lote) use ($hoje): array {
                    $validade = Carbon::parse($lote->data_validade)->startOfDay();
                    $diasRestantes = (int) $hoje->diffInDays($validade, false);

                    return [
                        'id' => $lote->id,
                        'numero_lote' => $lote->numero_lote,
                        'data_validade' => $validade->format('d/m/Y'),
                        'dias_restantes' => $diasRestantes,
                        'produto_nome' => $lote->produto->nome,
                        'codigo_barras' => $lote->produto->codigo_barras,
                    ];
                })
                ->all();

            $margemPotencial = $valorVendaPotencialEstoque - $valorCustoTotalEstoque;

            $resumoEstoque = [
                'custo_total_imobilizado' => round($valorCustoTotalEstoque, 2),
                'venda_potencial_total' => round($valorVendaPotencialEstoque, 2),
                'margem_potencial_bruta' => round($margemPotencial, 2),
                'markup_percentual' => $valorCustoTotalEstoque > 0
                    ? round(($margemPotencial / $valorCustoTotalEstoque) * 100, 1)
                    : 0.0,
                'total_skus' => $produtosEstoque->count(),
                'produtos_abaixo_minimo' => $produtosReposicaoCollection->count(),
                'perdas_periodo' => round($perdasPeriodo, 2),
                'lotes_alerta_count' => count($lotesAlerta),
            ];

            $resumoMovimentacoes = MovimentacaoEstoque::query()
                ->select(
                    'tipo_movimento',
                    DB::raw('COUNT(*) as total_registros'),
                    DB::raw('SUM(quantidade) as total_unidades'),
                    DB::raw('SUM(quantidade * custo_unitario) as valor_custo_movimentado'),
                )
                ->whereBetween('data_hora', [$inicioCarbon, $fimCarbon])
                ->groupBy('tipo_movimento')
                ->get()
                ->map(fn (MovimentacaoEstoque $m): array => [
                    'tipo_movimento' => $m->tipo_movimento->value,
                    'total_registros' => (int) $m->getAttribute('total_registros'),
                    'total_unidades' => round((float) $m->getAttribute('total_unidades'), 3),
                    'valor_custo_movimentado' => round((float) $m->getAttribute('valor_custo_movimentado'), 2),
                ])
                ->all();
        }

        return Inertia::render('Relatorios/Index', [
            'filtros' => [
                'data_inicio' => $dataInicio,
                'data_fim' => $dataFim,
            ],
            'resumoVendas' => $resumoVendas,
            'porFormaPagamento' => $porFormaPagamento,
            'vendasPorDia' => $vendasPorDia,
            'vendasPorHora' => $vendasPorHora,
            'topProdutos' => $topProdutos,
            'vendasPorCategoria' => $vendasPorCategoria,
            'rankingOperadores' => $rankingOperadores,
            'sessoesCaixaPeriodo' => $sessoesCaixaPeriodo,
            'vendasDetalhadas' => $vendasDetalhadas,
            'resumoEstoque' => $resumoEstoque,
            'resumoMovimentacoes' => $resumoMovimentacoes,
            'produtosReposicao' => $produtosReposicao,
            'lotesAlerta' => $lotesAlerta,
        ]);
    }

    public function exportarVendas(Request $request): StreamedResponse
    {
        $dataInicio = (string) $request->query('data_inicio', now()->subDays(29)->toDateString());
        $dataFim = (string) $request->query('data_fim', now()->toDateString());
        $filename = "vendas_{$dataInicio}_a_{$dataFim}.csv";

        return response()->streamDownload(function () use ($dataInicio, $dataFim): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Cupom', 'Data/Hora', 'Guiche', 'Operador', 'Status', 'Subtotal', 'Desconto', 'Total', 'Pagamentos'], ';');

            Venda::query()
                ->with(['sessaoCaixa.caixa', 'sessaoCaixa.operador:id,name', 'pagamentos'])
                ->whereDate('data_hora', '>=', $dataInicio)
                ->whereDate('data_hora', '<=', $dataFim)
                ->latest('data_hora')
                ->chunk(200, function ($vendas) use ($handle): void {
                    foreach ($vendas as $venda) {
                        $pagamentosTexto = $venda->pagamentos
                            ->map(fn ($p): string => $p->forma_pagamento->value.': '.number_format((float) $p->valor_pago, 2, ',', '.'))
                            ->join(' | ');

                        fputcsv($handle, [
                            $venda->numero_cupom,
                            $venda->data_hora->format('d/m/Y H:i:s'),
                            $venda->sessaoCaixa->caixa->numero_guiche,
                            $venda->sessaoCaixa->operador->name,
                            $venda->status->value,
                            number_format((float) $venda->subtotal, 2, ',', '.'),
                            number_format((float) $venda->valor_desconto, 2, ',', '.'),
                            number_format((float) $venda->valor_total, 2, ',', '.'),
                            $pagamentosTexto,
                        ], ';');
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportarEstoque(): StreamedResponse
    {
        $filename = 'posicao_estoque_'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['EAN-13', 'Produto', 'Unidade', 'Estoque Atual', 'Estoque Minimo', 'Custo Medio', 'Preco Venda', 'Custo Total Imobilizado', 'Status'], ';');

            Produto::query()
                ->orderBy('nome')
                ->chunk(200, function ($produtos) use ($handle): void {
                    foreach ($produtos as $prod) {
                        $estoque = (float) $prod->estoque_atual;
                        $minimo = (float) $prod->estoque_minimo;
                        $custo = (float) $prod->preco_custo_medio;
                        $status = $estoque <= $minimo ? 'REPOSICAO CRITICA' : 'OK';

                        fputcsv($handle, [
                            $prod->codigo_barras,
                            $prod->nome,
                            $prod->unidade_medida->value,
                            number_format($estoque, 3, ',', '.'),
                            number_format($minimo, 3, ',', '.'),
                            number_format($custo, 2, ',', '.'),
                            number_format((float) $prod->preco_venda, 2, ',', '.'),
                            number_format(max(0.0, $estoque) * $custo, 2, ',', '.'),
                            $status,
                        ], ';');
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function calcularVariacao(float $atual, float $anterior): ?float
    {
        if ($anterior <= 0.0) {
            return $atual > 0.0 ? 100.0 : null;
        }

        return round((($atual - $anterior) / $anterior) * 100, 1);
    }
}
