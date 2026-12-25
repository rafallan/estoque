<?php

namespace App\Http\Controllers;

use App\Enums\TipoMovimentoEstoqueEnum;
use App\Models\Lote;
use App\Models\MovimentacaoEstoque;
use App\Models\Produto;
use App\Services\EstoqueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EstoqueController extends Controller
{
    public function __construct(
        protected EstoqueService $estoqueService,
    ) {}

    public function index(Request $request): Response
    {
        $tipoFiltro = $request->query('tipo_movimento');
        $produtoFiltro = $request->query('produto_id');

        $produtos = Produto::query()
            ->with(['lotes' => fn ($q) => $q->orderBy('data_validade', 'asc')])
            ->orderBy('nome')
            ->get()
            ->map(fn (Produto $p): array => [
                'id' => $p->id,
                'codigo_barras' => $p->codigo_barras,
                'nome' => $p->nome,
                'unidade_medida' => $p->unidade_medida->value,
                'preco_custo_medio' => (float) $p->preco_custo_medio,
                'preco_venda' => (float) $p->preco_venda,
                'estoque_atual' => (float) $p->estoque_atual,
                'estoque_minimo' => (float) $p->estoque_minimo,
                'abaixo_minimo' => (float) $p->estoque_atual <= (float) $p->estoque_minimo,
                'lotes' => $p->lotes,
            ]);

        $movimentacoesQuery = MovimentacaoEstoque::query()
            ->with([
                'produto:id,nome,codigo_barras,unidade_medida',
                'lote:id,numero_lote,data_validade',
                'venda:id,numero_cupom',
            ])
            ->latest('data_hora')
            ->latest('id');

        if (! empty($tipoFiltro)) {
            $movimentacoesQuery->where('tipo_movimento', $tipoFiltro);
        }

        if (! empty($produtoFiltro)) {
            $movimentacoesQuery->where('produto_id', $produtoFiltro);
        }

        $movimentacoes = $movimentacoesQuery->paginate(30)->withQueryString();

        $lotes = Lote::query()
            ->with('produto:id,nome,codigo_barras,unidade_medida,estoque_atual')
            ->orderBy('data_validade', 'asc')
            ->get();

        return Inertia::render('Estoque/Index', [
            'produtos' => $produtos,
            'movimentacoes' => $movimentacoes,
            'lotes' => $lotes,
            'tiposMovimento' => TipoMovimentoEstoqueEnum::values(),
            'filtros' => [
                'tipo_movimento' => $tipoFiltro,
                'produto_id' => $produtoFiltro,
            ],
        ]);
    }

    public function registrarEntrada(Request $request): RedirectResponse
    {
        $produtoId = (int) $request->input('produto_id');

        $dados = $request->validate([
            'produto_id' => ['required', 'exists:produtos,id'],
            'quantidade' => ['required', 'numeric', 'min:0.001'],
            'custo_unitario' => ['required', 'numeric', 'min:0'],
            'lote_id' => [
                'nullable',
                Rule::exists('lotes', 'id')->where('produto_id', $produtoId),
            ],
            'numero_lote' => ['nullable', 'required_with:data_validade', 'string', 'max:100'],
            'data_validade' => ['nullable', 'required_with:numero_lote', 'date'],
            'observacao' => ['nullable', 'string', 'max:500'],
        ], [
            'lote_id.exists' => 'O lote selecionado não pertence ao produto escolhido.',
            'numero_lote.required_with' => 'Informe o número do lote junto com a data de validade.',
            'data_validade.required_with' => 'Informe a data de validade junto com o número do lote.',
        ]);

        $this->estoqueService->registrarEntradaCompra(
            produto: (int) $dados['produto_id'],
            quantidade: (float) $dados['quantidade'],
            custoUnitario: (float) $dados['custo_unitario'],
            loteId: isset($dados['lote_id']) ? (int) $dados['lote_id'] : null,
            numeroLote: $dados['numero_lote'] ?? null,
            dataValidade: $dados['data_validade'] ?? null,
            observacao: $dados['observacao'] ?? null,
        );

        return back()->with('success', 'Entrada de mercadoria registrada e custo médio recalculado com sucesso.');
    }

    public function registrarPerda(Request $request): RedirectResponse
    {
        $produtoId = (int) $request->input('produto_id');

        $dados = $request->validate([
            'produto_id' => ['required', 'exists:produtos,id'],
            'quantidade' => ['required', 'numeric', 'min:0.001'],
            'lote_id' => [
                'nullable',
                Rule::exists('lotes', 'id')->where('produto_id', $produtoId),
            ],
            'observacao' => ['nullable', 'string', 'max:500'],
        ], [
            'lote_id.exists' => 'O lote selecionado não pertence ao produto escolhido.',
        ]);

        $this->estoqueService->registrarBaixaPerda(
            produto: (int) $dados['produto_id'],
            quantidade: (float) $dados['quantidade'],
            loteId: isset($dados['lote_id']) ? (int) $dados['lote_id'] : null,
            observacao: $dados['observacao'] ?? null,
        );

        return back()->with('success', 'Baixa de perda/avaria registrada no estoque.');
    }

    public function storeLote(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'produto_id' => ['required', 'exists:produtos,id'],
            'numero_lote' => ['required', 'string', 'max:100'],
            'data_validade' => ['required', 'date'],
        ]);

        Lote::query()->create($dados);

        return back()->with('success', 'Lote cadastrado com sucesso.');
    }

    public function destroyLote(Lote $lote): RedirectResponse
    {
        $lote->delete();

        return back()->with('success', 'Lote removido.');
    }
}
