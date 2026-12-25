<?php

namespace App\Http\Controllers;

use App\Enums\UnidadeMedidaEnum;
use App\Models\Categoria;
use App\Models\Produto;
use App\Models\Promocao;
use App\Services\EstoqueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProdutoController extends Controller
{
    public function __construct(
        protected EstoqueService $estoqueService,
    ) {}

    public function index(Request $request): Response
    {
        $busca = trim((string) $request->query('busca', ''));
        $categoriaId = $request->query('categoria_id');

        $produtosQuery = Produto::query()
            ->with(['categorias:id,nome', 'promocaoAtiva'])
            ->orderBy('nome');

        if ($busca !== '') {
            $produtosQuery->where(function ($q) use ($busca): void {
                $q->where('nome', 'like', "%{$busca}%")
                    ->orWhere('codigo_barras', 'like', "%{$busca}%");
            });
        }

        if (! empty($categoriaId)) {
            $produtosQuery->whereHas('categorias', fn ($q) => $q->where('categorias.id', $categoriaId));
        }

        $produtos = $produtosQuery
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Produto $p): array => [
                'id' => $p->id,
                'codigo_barras' => $p->codigo_barras,
                'nome' => $p->nome,
                'unidade_medida' => $p->unidade_medida->value,
                'preco_custo_medio' => (float) $p->preco_custo_medio,
                'preco_venda' => (float) $p->preco_venda,
                'preco_vigente' => $p->obterPrecoVigente(),
                'em_promocao' => $p->promocaoAtiva !== null,
                'promocao_ativa' => $p->promocaoAtiva,
                'estoque_atual' => (float) $p->estoque_atual,
                'estoque_minimo' => (float) $p->estoque_minimo,
                'categorias' => $p->categorias,
            ]);

        $produtosSelect = Produto::query()
            ->orderBy('nome')
            ->get(['id', 'nome', 'codigo_barras', 'preco_venda', 'unidade_medida'])
            ->map(fn (Produto $p): array => [
                'id' => $p->id,
                'nome' => $p->nome,
                'codigo_barras' => $p->codigo_barras,
                'preco_venda' => (float) $p->preco_venda,
                'unidade_medida' => $p->unidade_medida->value,
            ]);

        $categorias = Categoria::query()
            ->withCount('produtos')
            ->orderBy('nome')
            ->get();

        $promocoes = Promocao::query()
            ->with('produto:id,nome,codigo_barras,preco_venda,unidade_medida')
            ->orderByDesc('data_fim')
            ->get()
            ->map(fn (Promocao $promo): array => [
                'id' => $promo->id,
                'produto_id' => $promo->produto_id,
                'produto' => $promo->produto,
                'preco_promocional' => (float) $promo->preco_promocional,
                'data_inicio' => $promo->data_inicio->format('Y-m-d\TH:i'),
                'data_fim' => $promo->data_fim->format('Y-m-d\TH:i'),
                'ativa' => $promo->estaAtiva(),
            ]);

        return Inertia::render('Catalogo/Index', [
            'produtos' => $produtos,
            'produtosSelect' => $produtosSelect,
            'categorias' => $categorias,
            'promocoes' => $promocoes,
            'unidadesMedida' => UnidadeMedidaEnum::values(),
            'filtros' => [
                'busca' => $busca,
                'categoria_id' => $categoriaId,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'codigo_barras' => ['required', 'string', 'digits:13', 'unique:produtos,codigo_barras'],
            'nome' => ['required', 'string', 'max:255'],
            'unidade_medida' => ['required', Rule::in(UnidadeMedidaEnum::values())],
            'preco_venda' => ['required', 'numeric', 'min:0.01'],
            'estoque_minimo' => ['required', 'numeric', 'min:0'],
            'categorias' => ['nullable', 'array'],
            'categorias.*' => ['integer', 'exists:categorias,id'],
            'estoque_inicial' => ['nullable', 'numeric', 'min:0'],
            'custo_unitario_inicial' => ['nullable', 'numeric', 'min:0'],
        ], [
            'codigo_barras.digits' => 'O código de barras no padrão EAN-13 deve conter exatamente 13 dígitos numéricos.',
            'codigo_barras.unique' => 'Já existe um produto cadastrado com este código de barras EAN-13.',
        ]);

        $produto = Produto::query()->create([
            'codigo_barras' => $dados['codigo_barras'],
            'nome' => $dados['nome'],
            'unidade_medida' => $dados['unidade_medida'],
            'preco_custo_medio' => 0,
            'preco_venda' => $dados['preco_venda'],
            'estoque_atual' => 0,
            'estoque_minimo' => $dados['estoque_minimo'],
        ]);

        if (! empty($dados['categorias'])) {
            $produto->categorias()->sync($dados['categorias']);
        }

        // Regra 3.2: Nenhuma alteração no estoque_atual ocorre magicamente; passa pelo EstoqueService
        $estoqueInicial = (float) ($dados['estoque_inicial'] ?? 0);
        if ($estoqueInicial > 0 && $request->user()?->can('add_estoque_entrada')) {
            $custoInicial = (float) ($dados['custo_unitario_inicial'] ?? 0);
            $this->estoqueService->registrarEntradaCompra(
                produto: $produto,
                quantidade: $estoqueInicial,
                custoUnitario: $custoInicial,
                observacao: 'Saldo inicial no cadastro do produto',
            );
        }

        return back()->with('success', "Produto \"{$produto->nome}\" cadastrado com sucesso.");
    }

    public function update(Request $request, Produto $produto): RedirectResponse
    {
        $dados = $request->validate([
            'codigo_barras' => ['required', 'string', 'digits:13', Rule::unique('produtos', 'codigo_barras')->ignore($produto->id)],
            'nome' => ['required', 'string', 'max:255'],
            'unidade_medida' => ['required', Rule::in(UnidadeMedidaEnum::values())],
            'preco_venda' => ['required', 'numeric', 'min:0.01'],
            'estoque_minimo' => ['required', 'numeric', 'min:0'],
            'categorias' => ['nullable', 'array'],
            'categorias.*' => ['integer', 'exists:categorias,id'],
        ], [
            'codigo_barras.digits' => 'O código de barras no padrão EAN-13 deve conter exatamente 13 dígitos numéricos.',
            'codigo_barras.unique' => 'Já existe outro produto cadastrado com este código de barras EAN-13.',
        ]);

        $produto->update([
            'codigo_barras' => $dados['codigo_barras'],
            'nome' => $dados['nome'],
            'unidade_medida' => $dados['unidade_medida'],
            'preco_venda' => $dados['preco_venda'],
            'estoque_minimo' => $dados['estoque_minimo'],
        ]);

        $produto->categorias()->sync($dados['categorias'] ?? []);

        return back()->with('success', "Produto \"{$produto->nome}\" atualizado com sucesso.");
    }

    public function destroy(Produto $produto): RedirectResponse
    {
        if ($produto->movimentacoes()->exists()) {
            return back()->with('error', 'Não é possível excluir um produto que já possui histórico de movimentações de estoque ou vendas.');
        }

        $produto->delete();

        return back()->with('success', 'Produto removido do catálogo.');
    }

    public function storeCategoria(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:100', 'unique:categorias,nome'],
        ], [
            'nome.unique' => 'Já existe uma categoria com este nome.',
        ]);

        Categoria::query()->create($dados);

        return back()->with('success', 'Categoria criada com sucesso.');
    }

    public function updateCategoria(Request $request, Categoria $categoria): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:100', Rule::unique('categorias', 'nome')->ignore($categoria->id)],
        ], [
            'nome.unique' => 'Já existe outra categoria com este nome.',
        ]);

        $categoria->update($dados);

        return back()->with('success', 'Categoria atualizada com sucesso.');
    }

    public function destroyCategoria(Categoria $categoria): RedirectResponse
    {
        $categoria->delete();

        return back()->with('success', 'Categoria removida.');
    }

    public function storePromocao(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'produto_id' => ['required', 'exists:produtos,id'],
            'preco_promocional' => ['required', 'numeric', 'min:0.01'],
            'data_inicio' => ['required', 'date'],
            'data_fim' => ['required', 'date', 'after:data_inicio'],
        ], [
            'data_fim.after' => 'A data final da promoção deve ser posterior à data de início.',
        ]);

        /** @var Produto $produto */
        $produto = Produto::query()->findOrFail($dados['produto_id']);
        if ((float) $dados['preco_promocional'] >= (float) $produto->preco_venda) {
            throw ValidationException::withMessages([
                'preco_promocional' => 'O preço promocional deve ser menor que o preço normal de venda (R$ '.number_format((float) $produto->preco_venda, 2, ',', '.').').',
            ]);
        }

        Promocao::query()->create($dados);

        return back()->with('success', 'Promoção temporária cadastrada com sucesso.');
    }

    public function updatePromocao(Request $request, Promocao $promocao): RedirectResponse
    {
        $dados = $request->validate([
            'produto_id' => ['required', 'exists:produtos,id'],
            'preco_promocional' => ['required', 'numeric', 'min:0.01'],
            'data_inicio' => ['required', 'date'],
            'data_fim' => ['required', 'date', 'after:data_inicio'],
        ], [
            'data_fim.after' => 'A data final da promoção deve ser posterior à data de início.',
        ]);

        /** @var Produto $produto */
        $produto = Produto::query()->findOrFail($dados['produto_id']);
        if ((float) $dados['preco_promocional'] >= (float) $produto->preco_venda) {
            throw ValidationException::withMessages([
                'preco_promocional' => 'O preço promocional deve ser menor que o preço normal de venda (R$ '.number_format((float) $produto->preco_venda, 2, ',', '.').').',
            ]);
        }

        $promocao->update($dados);

        return back()->with('success', 'Promoção atualizada com sucesso.');
    }

    public function destroyPromocao(Promocao $promocao): RedirectResponse
    {
        $promocao->delete();

        return back()->with('success', 'Promoção encerrada/removida.');
    }
}
