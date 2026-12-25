<?php

namespace App\Http\Controllers;

use App\Enums\FormaPagamentoEnum;
use App\Enums\StatusSessaoCaixaEnum;
use App\Models\Caixa;
use App\Models\Produto;
use App\Models\SessaoCaixa;
use App\Models\Venda;
use App\Services\VendaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PdvController extends Controller
{
    public function __construct(
        protected VendaService $vendaService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isSupervisor = $user->hasAnyRole(['Admin', 'Gerente']);

        $sessaoAtiva = SessaoCaixa::query()
            ->with(['caixa', 'operador:id,name,email'])
            ->where('user_id', $user->id)
            ->where('status', StatusSessaoCaixaEnum::ABERTA->value)
            ->latest('data_abertura')
            ->first();

        $resumoSessao = $sessaoAtiva !== null
            ? $this->vendaService->calcularResumoSessao($sessaoAtiva)
            : null;

        $caixas = Caixa::query()
            ->with(['sessaoAberta.operador:id,name,email'])
            ->orderBy('numero_guiche')
            ->get()
            ->map(function (Caixa $caixa) use ($isSupervisor): array {
                $sessaoAberta = $caixa->sessaoAberta;

                return [
                    'id' => $caixa->id,
                    'numero_guiche' => $caixa->numero_guiche,
                    'sessao_aberta' => $sessaoAberta !== null ? [
                        'id' => $sessaoAberta->id,
                        'user_id' => $sessaoAberta->user_id,
                        'data_abertura' => $sessaoAberta->data_abertura->toIso8601String(),
                        'saldo_inicial' => (float) $sessaoAberta->saldo_inicial,
                        'operador' => $sessaoAberta->operador,
                        'resumo' => $isSupervisor ? $this->vendaService->calcularResumoSessao($sessaoAberta) : null,
                    ] : null,
                ];
            });

        $produtos = Produto::query()
            ->with('promocaoAtiva')
            ->orderBy('nome')
            ->get()
            ->map(fn (Produto $p): array => [
                'id' => $p->id,
                'codigo_barras' => $p->codigo_barras,
                'nome' => $p->nome,
                'unidade_medida' => $p->unidade_medida->value,
                'preco_tabela' => (float) $p->preco_venda,
                'preco_vigente' => $p->obterPrecoVigente(),
                'em_promocao' => $p->promocaoAtiva !== null,
                'estoque_atual' => (float) $p->estoque_atual,
            ]);

        // Corrige vazamento: operador com caixa fechado NÃO pode ver vendas de outros operadores
        $vendasRecentes = [];
        if ($isSupervisor || $sessaoAtiva !== null) {
            $vendasRecentesQuery = Venda::query()
                ->with(['itens.produto:id,nome,codigo_barras,unidade_medida', 'pagamentos', 'sessaoCaixa.caixa', 'sessaoCaixa.operador:id,name'])
                ->latest('data_hora')
                ->limit(25);

            if (! $isSupervisor) {
                $vendasRecentesQuery->where('sessao_caixa_id', $sessaoAtiva->id);
            }

            $vendasRecentes = $vendasRecentesQuery->get()->all();
        }

        return Inertia::render('Pdv/Index', [
            'sessaoAtiva' => $sessaoAtiva,
            'resumoSessao' => $resumoSessao,
            'caixas' => $caixas,
            'produtos' => $produtos,
            'vendasRecentes' => $vendasRecentes,
            'formasPagamento' => FormaPagamentoEnum::values(),
            'podeGerenciarCaixas' => $isSupervisor,
        ]);
    }

    public function abrirCaixa(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'caixa_id' => ['required', 'exists:caixas,id'],
            'saldo_inicial' => ['required', 'numeric', 'min:0'],
        ]);

        $this->vendaService->abrirSessaoCaixa(
            operador: $request->user(),
            caixaId: (int) $dados['caixa_id'],
            saldoInicial: (float) $dados['saldo_inicial'],
        );

        return back()->with('success', 'Sessão de caixa aberta com sucesso. Bom trabalho!');
    }

    public function fecharCaixa(Request $request, SessaoCaixa $sessaoCaixa): RedirectResponse
    {
        $dados = $request->validate([
            'saldo_final' => ['required', 'numeric', 'min:0'],
            'observacao' => ['nullable', 'string', 'max:500'],
        ]);

        $sessaoFechada = $this->vendaService->fecharSessaoCaixa(
            usuario: $request->user(),
            sessao: $sessaoCaixa,
            saldoFinal: (float) $dados['saldo_final'],
            observacao: $dados['observacao'] ?? null,
        );

        $diferenca = (float) ($sessaoFechada->diferenca_caixa ?? 0);
        $textoDif = match (true) {
            $diferenca > 0 => ' Sobra de R$ '.number_format($diferenca, 2, ',', '.').'.',
            $diferenca < 0 => ' Quebra de R$ '.number_format(abs($diferenca), 2, ',', '.').'.',
            default => ' Caixa fechou exato!',
        };

        return back()->with('success', "Sessão de caixa encerrada com sucesso.{$textoDif}");
    }

    public function storeCaixa(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'numero_guiche' => ['required', 'integer', 'min:1', 'unique:caixas,numero_guiche'],
        ], [
            'numero_guiche.unique' => 'Já existe um terminal cadastrado com este número de guichê.',
        ]);

        Caixa::query()->create($dados);

        return back()->with('success', "Terminal Guichê #{$dados['numero_guiche']} cadastrado.");
    }

    public function finalizarVenda(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'sessao_caixa_id' => ['nullable', 'exists:sessoes_caixa,id'],
            'valor_desconto' => ['nullable', 'numeric', 'min:0'],
            'itens' => ['required', 'array', 'min:1'],
            'itens.*.produto_id' => ['required', 'exists:produtos,id'],
            'itens.*.quantidade' => ['required', 'numeric', 'min:0.001'],
            'itens.*.valor_desconto_item' => ['nullable', 'numeric', 'min:0'],
            'pagamentos' => ['required', 'array', 'min:1'],
            'pagamentos.*.forma_pagamento' => ['required', Rule::in(FormaPagamentoEnum::values())],
            'pagamentos.*.valor_pago' => ['required', 'numeric', 'min:0.01'],
        ]);

        $venda = $this->vendaService->finalizarVenda($request->user(), $dados);

        return back()
            ->with('success', "Venda {$venda->numero_cupom} concluída! Total: R$ ".number_format((float) $venda->valor_total, 2, ',', '.'))
            ->with('venda_concluida', [
                'id' => $venda->id,
                'numero_cupom' => $venda->numero_cupom,
                'data_hora' => $venda->data_hora->format('d/m/Y H:i:s'),
                'guiche' => $venda->sessaoCaixa->caixa->numero_guiche,
                'operador' => $venda->sessaoCaixa->operador->name,
                'subtotal' => (float) $venda->subtotal,
                'valor_desconto' => (float) $venda->valor_desconto,
                'valor_total' => (float) $venda->valor_total,
                'itens' => $venda->itens->map(fn ($item): array => [
                    'nome' => $item->produto->nome,
                    'codigo_barras' => $item->produto->codigo_barras,
                    'unidade_medida' => $item->produto->unidade_medida->value,
                    'quantidade' => (float) $item->quantidade,
                    'preco_unitario_praticado' => (float) $item->preco_unitario_praticado,
                    'valor_desconto_item' => (float) $item->valor_desconto_item,
                    'subtotal_item' => (float) $item->subtotal_item,
                ])->values()->all(),
                'pagamentos' => $venda->pagamentos->map(fn ($pag): array => [
                    'forma_pagamento' => $pag->forma_pagamento->value,
                    'valor_pago' => (float) $pag->valor_pago,
                    'troco' => (float) $pag->troco,
                ])->values()->all(),
            ]);
    }

    public function cancelarVenda(Request $request, Venda $venda): RedirectResponse
    {
        $vendaCancelada = $this->vendaService->cancelarVenda($request->user(), $venda);

        return back()->with('success', "Cupom {$vendaCancelada->numero_cupom} cancelado e itens estornados ao estoque.");
    }
}
