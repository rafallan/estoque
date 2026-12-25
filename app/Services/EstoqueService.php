<?php

namespace App\Services;

use App\Enums\TipoMovimentoEstoqueEnum;
use App\Models\Lote;
use App\Models\MovimentacaoEstoque;
use App\Models\Produto;
use App\Models\Venda;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EstoqueService
{
    /**
     * Registra entrada de compra de mercadoria, recalculando dinamicamente o preço de custo médio
     * e atualizando o estoque_atual através de movimentacoes_estoque.
     */
    public function registrarEntradaCompra(
        Produto|int $produto,
        float $quantidade,
        float $custoUnitario,
        ?int $loteId = null,
        ?string $numeroLote = null,
        ?string $dataValidade = null,
        ?string $observacao = null,
    ): MovimentacaoEstoque {
        if ($quantidade <= 0) {
            throw ValidationException::withMessages([
                'quantidade' => 'A quantidade de entrada deve ser maior que zero.',
            ]);
        }

        if ($custoUnitario < 0) {
            throw ValidationException::withMessages([
                'custo_unitario' => 'O custo unitário não pode ser negativo.',
            ]);
        }

        $temNumeroLote = $numeroLote !== null && trim($numeroLote) !== '';
        $temDataValidade = $dataValidade !== null && trim($dataValidade) !== '';

        if ($loteId === null && ($temNumeroLote xor $temDataValidade)) {
            throw ValidationException::withMessages([
                'numero_lote' => 'Para cadastrar um novo lote, informe o número do lote e a data de validade juntos.',
            ]);
        }

        return DB::transaction(function () use ($produto, $quantidade, $custoUnitario, $loteId, $numeroLote, $dataValidade, $temNumeroLote, $temDataValidade, $observacao) {
            $produtoId = $produto instanceof Produto ? $produto->id : $produto;

            /** @var Produto $produtoModel */
            $produtoModel = Produto::query()->lockForUpdate()->findOrFail($produtoId);

            if ($loteId !== null) {
                $this->validarLoteDoProduto($loteId, $produtoModel->id);
            } elseif ($temNumeroLote && $temDataValidade) {
                $lote = Lote::query()->create([
                    'produto_id' => $produtoModel->id,
                    'numero_lote' => trim((string) $numeroLote),
                    'data_validade' => trim((string) $dataValidade),
                ]);
                $loteId = $lote->id;
            }

            $estoqueAnterior = max(0.0, (float) $produtoModel->estoque_atual);
            $custoMedioAnterior = (float) $produtoModel->preco_custo_medio;
            $novoEstoque = round($estoqueAnterior + $quantidade, 3);

            $novoCustoMedio = $novoEstoque > 0
                ? round((($estoqueAnterior * $custoMedioAnterior) + ($quantidade * $custoUnitario)) / $novoEstoque, 2)
                : round($custoUnitario, 2);

            $produtoModel->update([
                'estoque_atual' => $novoEstoque,
                'preco_custo_medio' => $novoCustoMedio,
            ]);

            return MovimentacaoEstoque::query()->create([
                'produto_id' => $produtoModel->id,
                'lote_id' => $loteId,
                'venda_id' => null,
                'tipo_movimento' => TipoMovimentoEstoqueEnum::ENTRADA_COMPRA,
                'quantidade' => round($quantidade, 3),
                'custo_unitario' => round($custoUnitario, 2),
                'data_hora' => now(),
                'observacao' => $this->normalizarObservacao($observacao),
            ]);
        });
    }

    /**
     * Registra baixa de estoque por venda (chamado pelo VendaService).
     */
    public function registrarSaidaVenda(
        Produto|int $produto,
        float $quantidade,
        Venda|int $venda,
        ?int $loteId = null,
        ?string $observacao = null,
    ): MovimentacaoEstoque {
        if ($quantidade <= 0) {
            throw ValidationException::withMessages([
                'quantidade' => 'A quantidade vendida deve ser maior que zero.',
            ]);
        }

        return DB::transaction(function () use ($produto, $quantidade, $venda, $loteId, $observacao) {
            $produtoId = $produto instanceof Produto ? $produto->id : $produto;
            $vendaId = $venda instanceof Venda ? $venda->id : $venda;

            /** @var Produto $produtoModel */
            $produtoModel = Produto::query()->lockForUpdate()->findOrFail($produtoId);

            if ($loteId !== null) {
                $this->validarLoteDoProduto($loteId, $produtoModel->id);
            }

            $estoqueAtual = (float) $produtoModel->estoque_atual;

            if ($estoqueAtual < $quantidade) {
                throw ValidationException::withMessages([
                    'estoque' => "Estoque insuficiente para o produto \"{$produtoModel->nome}\". Disponível: {$produtoModel->estoque_atual} {$produtoModel->unidade_medida->value}.",
                ]);
            }

            $novoEstoque = round($estoqueAtual - $quantidade, 3);

            $produtoModel->update([
                'estoque_atual' => $novoEstoque,
            ]);

            return MovimentacaoEstoque::query()->create([
                'produto_id' => $produtoModel->id,
                'lote_id' => $loteId,
                'venda_id' => $vendaId,
                'tipo_movimento' => TipoMovimentoEstoqueEnum::SAIDA_VENDA,
                'quantidade' => round($quantidade, 3),
                'custo_unitario' => (float) $produtoModel->preco_custo_medio,
                'data_hora' => now(),
                'observacao' => $this->normalizarObservacao($observacao),
            ]);
        });
    }

    /**
     * Registra estorno de estoque decorrente de cancelamento de venda.
     */
    public function registrarEstornoVenda(
        Produto|int $produto,
        float $quantidade,
        Venda|int $venda,
        ?int $loteId = null,
        ?string $observacao = null,
    ): MovimentacaoEstoque {
        if ($quantidade <= 0) {
            throw ValidationException::withMessages([
                'quantidade' => 'A quantidade de estorno deve ser maior que zero.',
            ]);
        }

        return DB::transaction(function () use ($produto, $quantidade, $venda, $loteId, $observacao) {
            $produtoId = $produto instanceof Produto ? $produto->id : $produto;
            $vendaId = $venda instanceof Venda ? $venda->id : $venda;

            /** @var Produto $produtoModel */
            $produtoModel = Produto::query()->lockForUpdate()->findOrFail($produtoId);

            if ($loteId !== null) {
                $this->validarLoteDoProduto($loteId, $produtoModel->id);
            }

            $novoEstoque = round((float) $produtoModel->estoque_atual + $quantidade, 3);

            $produtoModel->update([
                'estoque_atual' => $novoEstoque,
            ]);

            return MovimentacaoEstoque::query()->create([
                'produto_id' => $produtoModel->id,
                'lote_id' => $loteId,
                'venda_id' => $vendaId,
                'tipo_movimento' => TipoMovimentoEstoqueEnum::ESTORNO_VENDA,
                'quantidade' => round($quantidade, 3),
                'custo_unitario' => (float) $produtoModel->preco_custo_medio,
                'data_hora' => now(),
                'observacao' => $this->normalizarObservacao($observacao),
            ]);
        });
    }

    /**
     * Registra baixa de estoque por perda, quebra, vencimento ou avaria.
     */
    public function registrarBaixaPerda(
        Produto|int $produto,
        float $quantidade,
        ?int $loteId = null,
        ?string $observacao = null,
    ): MovimentacaoEstoque {
        if ($quantidade <= 0) {
            throw ValidationException::withMessages([
                'quantidade' => 'A quantidade de baixa deve ser maior que zero.',
            ]);
        }

        return DB::transaction(function () use ($produto, $quantidade, $loteId, $observacao) {
            $produtoId = $produto instanceof Produto ? $produto->id : $produto;

            /** @var Produto $produtoModel */
            $produtoModel = Produto::query()->lockForUpdate()->findOrFail($produtoId);

            if ($loteId !== null) {
                $this->validarLoteDoProduto($loteId, $produtoModel->id);
            }

            $estoqueAtual = (float) $produtoModel->estoque_atual;

            if ($estoqueAtual < $quantidade) {
                throw ValidationException::withMessages([
                    'quantidade' => "A quantidade de baixa ({$quantidade}) excede o estoque atual ({$produtoModel->estoque_atual}) do produto \"{$produtoModel->nome}\".",
                ]);
            }

            $novoEstoque = round($estoqueAtual - $quantidade, 3);

            $produtoModel->update([
                'estoque_atual' => $novoEstoque,
            ]);

            return MovimentacaoEstoque::query()->create([
                'produto_id' => $produtoModel->id,
                'lote_id' => $loteId,
                'venda_id' => null,
                'tipo_movimento' => TipoMovimentoEstoqueEnum::BAIXA_PERDA,
                'quantidade' => round($quantidade, 3),
                'custo_unitario' => (float) $produtoModel->preco_custo_medio,
                'data_hora' => now(),
                'observacao' => $this->normalizarObservacao($observacao),
            ]);
        });
    }

    private function validarLoteDoProduto(int $loteId, int $produtoId): void
    {
        $pertence = Lote::query()
            ->where('id', $loteId)
            ->where('produto_id', $produtoId)
            ->exists();

        if (! $pertence) {
            throw ValidationException::withMessages([
                'lote_id' => 'O lote selecionado não pertence ao produto informado.',
            ]);
        }
    }

    private function normalizarObservacao(?string $observacao): ?string
    {
        if ($observacao === null) {
            return null;
        }

        $limpo = trim($observacao);

        return $limpo !== '' ? mb_substr($limpo, 0, 500) : null;
    }
}
