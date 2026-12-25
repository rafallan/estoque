<?php

namespace App\Http\Controllers;

use App\Enums\StatusSessaoCaixaEnum;
use App\Enums\StatusVendaEnum;
use App\Models\Lote;
use App\Models\MovimentacaoEstoque;
use App\Models\Produto;
use App\Models\Promocao;
use App\Models\SessaoCaixa;
use App\Models\Venda;
use App\Models\VendaPagamento;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $isAdmin = $user !== null && $user->hasRole('Admin');

        $podeVerVendas = $isAdmin || ($user !== null && $user->can('view_relatorio_vendas'));
        $podeVerEstoque = $isAdmin || ($user !== null && $user->can('view_estoque'));
        $podeVerCatalogo = $isAdmin || ($user !== null && $user->can('view_produtos'));
        $podeOperarPdv = $isAdmin || ($user !== null && $user->can('operate_pdv'));

        $hoje = now()->startOfDay();
        $ontemInicio = now()->subDay()->startOfDay();
        $ontemFim = now()->subDay()->endOfDay();
        $agora = now();

        $produtosEstoqueCritico = [];
        $lotesProximosVencimento = [];
        $ultimasMovimentacoes = [];
        $resumoMovimentacoesHoje = [
            'ENTRADA_COMPRA' => 0,
            'SAIDA_VENDA' => 0,
            'ESTORNO_VENDA' => 0,
            'BAIXA_PERDA' => 0,
        ];
        $produtosCriticosCount = 0;
        $lotesAlertaCount = 0;
        $lotesVencidosCount = 0;

        if ($podeVerEstoque) {
            $produtosCriticosCollection = Produto::query()
                ->whereColumn('estoque_atual', '<=', 'estoque_minimo')
                ->orderByRaw('CASE WHEN estoque_minimo > 0 THEN estoque_atual / estoque_minimo ELSE 0 END ASC')
                ->orderBy('estoque_atual', 'asc')
                ->get(['id', 'codigo_barras', 'nome', 'unidade_medida', 'estoque_atual', 'estoque_minimo']);

            $produtosCriticosCount = $produtosCriticosCollection->count();
            $produtosEstoqueCritico = $produtosCriticosCollection->take(8)->values()->all();

            $lotesQuery = Lote::query()
                ->with('produto:id,nome,codigo_barras,estoque_atual,unidade_medida')
                ->whereDate('data_validade', '<=', now()->addDays(15)->toDateString())
                ->orderBy('data_validade', 'asc');

            $lotesAlertaCount = (clone $lotesQuery)->count();
            $lotesVencidosCount = Lote::query()
                ->whereDate('data_validade', '<', $hoje->toDateString())
                ->count();

            $lotesProximosVencimento = $lotesQuery
                ->limit(8)
                ->get()
                ->map(function (Lote $lote) use ($hoje): array {
                    $validade = Carbon::parse($lote->data_validade)->startOfDay();
                    $diasRestantes = (int) $hoje->diffInDays($validade, false);

                    return [
                        'id' => $lote->id,
                        'numero_lote' => $lote->numero_lote,
                        'data_validade' => $validade->format('d/m/Y'),
                        'dias_restantes' => $diasRestantes,
                        'produto' => $lote->produto ? [
                            'id' => $lote->produto->id,
                            'nome' => $lote->produto->nome,
                            'codigo_barras' => $lote->produto->codigo_barras,
                            'estoque_atual' => $lote->produto->estoque_atual,
                            'unidade_medida' => $lote->produto->unidade_medida->value,
                        ] : null,
                    ];
                })
                ->all();

            $ultimasMovimentacoes = MovimentacaoEstoque::query()
                ->with(['produto:id,nome,unidade_medida', 'lote:id,numero_lote'])
                ->latest('data_hora')
                ->limit(8)
                ->get()
                ->all();

            $movsHoje = MovimentacaoEstoque::query()
                ->select('tipo_movimento', DB::raw('COUNT(*) as total'))
                ->where('data_hora', '>=', $hoje)
                ->groupBy('tipo_movimento')
                ->get();

            foreach ($movsHoje as $mov) {
                $tipo = $mov->tipo_movimento->value;
                if (array_key_exists($tipo, $resumoMovimentacoesHoje)) {
                    $resumoMovimentacoesHoje[$tipo] = (int) $mov->getAttribute('total');
                }
            }
        }

        $totalProdutos = null;
        $promocoesAtivasCount = null;
        if ($podeVerCatalogo || $podeVerVendas) {
            $totalProdutos = Produto::query()->count();
            $promocoesAtivasCount = Promocao::query()
                ->where('data_inicio', '<=', $agora)
                ->where('data_fim', '>=', $agora)
                ->count();
        }

        $faturamentoHoje = null;
        $faturamentoOntem = null;
        $variacaoFaturamentoHoje = null;
        $ticketMedioHoje = null;
        $cuponsHoje = null;
        $ultimasVendas = [];
        $vendasUltimos7Dias = [];
        $porFormaPagamentoHoje = [];

        if ($podeVerVendas) {
            $vendasHojeQuery = Venda::query()
                ->where('status', StatusVendaEnum::CONCLUIDA->value)
                ->where('data_hora', '>=', $hoje);

            $faturamentoHoje = round((float) (clone $vendasHojeQuery)->sum('valor_total'), 2);
            $cuponsHoje = (clone $vendasHojeQuery)->count();
            $ticketMedioHoje = $cuponsHoje > 0 ? round($faturamentoHoje / $cuponsHoje, 2) : 0.0;

            $faturamentoOntem = round((float) Venda::query()
                ->where('status', StatusVendaEnum::CONCLUIDA->value)
                ->whereBetween('data_hora', [$ontemInicio, $ontemFim])
                ->sum('valor_total'), 2);

            if ($faturamentoOntem > 0) {
                $variacaoFaturamentoHoje = round((($faturamentoHoje - $faturamentoOntem) / $faturamentoOntem) * 100, 1);
            } elseif ($faturamentoHoje > 0) {
                $variacaoFaturamentoHoje = 100.0;
            }

            // Série contínua dos últimos 7 dias para gráfico
            $inicio7Dias = now()->subDays(6)->startOfDay();
            $serieRaw = Venda::query()
                ->where('status', StatusVendaEnum::CONCLUIDA->value)
                ->where('data_hora', '>=', $inicio7Dias)
                ->select(
                    DB::raw('DATE(data_hora) as dia'),
                    DB::raw('SUM(valor_total) as total'),
                    DB::raw('COUNT(*) as cupons'),
                )
                ->groupBy(DB::raw('DATE(data_hora)'))
                ->get()
                ->keyBy(fn ($row): string => (string) $row->getAttribute('dia'));

            $diasSemana = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
            for ($i = 6; $i >= 0; $i--) {
                $diaCarbon = now()->subDays($i);
                $chave = $diaCarbon->toDateString();
                $row = $serieRaw->get($chave);

                $vendasUltimos7Dias[] = [
                    'dia' => $chave,
                    'label' => $diaCarbon->format('d/m'),
                    'weekday' => $diasSemana[$diaCarbon->dayOfWeek],
                    'total' => $row ? round((float) $row->getAttribute('total'), 2) : 0.0,
                    'cupons' => $row ? (int) $row->getAttribute('cupons') : 0,
                    'is_hoje' => $i === 0,
                ];
            }

            // Mix de pagamentos de hoje
            $porFormaPagamentoHoje = VendaPagamento::query()
                ->select(
                    'forma_pagamento',
                    DB::raw('SUM(valor_pago - troco) as total_liquido'),
                    DB::raw('COUNT(*) as qtd'),
                )
                ->whereHas('venda', function ($q) use ($hoje): void {
                    $q->where('status', StatusVendaEnum::CONCLUIDA->value)
                        ->where('data_hora', '>=', $hoje);
                })
                ->groupBy('forma_pagamento')
                ->orderByDesc('total_liquido')
                ->get()
                ->map(fn (VendaPagamento $vp): array => [
                    'forma_pagamento' => $vp->forma_pagamento->value,
                    'total_liquido' => round((float) $vp->getAttribute('total_liquido'), 2),
                    'qtd' => (int) $vp->getAttribute('qtd'),
                    'percentual' => $faturamentoHoje > 0
                        ? round(((float) $vp->getAttribute('total_liquido') / $faturamentoHoje) * 100, 1)
                        : 0.0,
                ])
                ->all();

            $ultimasVendas = Venda::query()
                ->with(['sessaoCaixa.caixa', 'sessaoCaixa.operador:id,name', 'pagamentos'])
                ->latest('data_hora')
                ->limit(8)
                ->get()
                ->all();
        }

        $sessoesAbertas = [];
        $caixasAbertosCount = null;
        if ($podeVerVendas || $podeOperarPdv) {
            $sessoesQuery = SessaoCaixa::query()
                ->with(['caixa', 'operador:id,name,email'])
                ->where('status', StatusSessaoCaixaEnum::ABERTA->value);

            if (! $podeVerVendas && $user !== null) {
                $sessoesQuery->where('user_id', $user->id);
            }

            $sessoesAbertas = $sessoesQuery->get()->all();
            $caixasAbertosCount = count($sessoesAbertas);
        }

        $minhaSessaoAberta = null;
        if ($podeOperarPdv && $user !== null) {
            $minhaSessaoAberta = SessaoCaixa::query()
                ->with('caixa')
                ->where('user_id', $user->id)
                ->where('status', StatusSessaoCaixaEnum::ABERTA->value)
                ->latest('data_abertura')
                ->first();
        }

        return Inertia::render('Dashboard', [
            'kpis' => [
                'total_produtos' => $totalProdutos,
                'produtos_estoque_critico_count' => $podeVerEstoque ? $produtosCriticosCount : null,
                'lotes_alerta_count' => $podeVerEstoque ? $lotesAlertaCount : null,
                'lotes_vencidos_count' => $podeVerEstoque ? $lotesVencidosCount : null,
                'faturamento_hoje' => $faturamentoHoje,
                'faturamento_ontem' => $faturamentoOntem,
                'variacao_faturamento_hoje' => $variacaoFaturamentoHoje,
                'ticket_medio_hoje' => $ticketMedioHoje,
                'cupons_hoje' => $cuponsHoje,
                'caixas_abertos_count' => $caixasAbertosCount,
                'promocoes_ativas_count' => $promocoesAtivasCount,
            ],
            'minhaSessaoAberta' => $minhaSessaoAberta,
            'produtosEstoqueCritico' => $produtosEstoqueCritico,
            'lotesProximosVencimento' => $lotesProximosVencimento,
            'sessoesAbertas' => $sessoesAbertas,
            'ultimasMovimentacoes' => $ultimasMovimentacoes,
            'resumoMovimentacoesHoje' => $podeVerEstoque ? $resumoMovimentacoesHoje : null,
            'ultimasVendas' => $ultimasVendas,
            'vendasUltimos7Dias' => $vendasUltimos7Dias,
            'porFormaPagamentoHoje' => $porFormaPagamentoHoje,
        ]);
    }
}
