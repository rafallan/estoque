<?php

namespace App\Services;

use App\Enums\FormaPagamentoEnum;
use App\Enums\StatusSessaoCaixaEnum;
use App\Enums\StatusVendaEnum;
use App\Enums\UnidadeMedidaEnum;
use App\Models\Caixa;
use App\Models\Produto;
use App\Models\SessaoCaixa;
use App\Models\User;
use App\Models\Venda;
use App\Models\VendaItem;
use App\Models\VendaPagamento;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VendaService
{
    public function __construct(
        protected EstoqueService $estoqueService,
    ) {}

    /**
     * Abre uma sessão de caixa para o operador autenticado.
     */
    public function abrirSessaoCaixa(User $operador, int $caixaId, float $saldoInicial): SessaoCaixa
    {
        if ($saldoInicial < 0) {
            throw ValidationException::withMessages([
                'saldo_inicial' => 'O saldo inicial de troco não pode ser negativo.',
            ]);
        }

        return DB::transaction(function () use ($operador, $caixaId, $saldoInicial) {
            $sessaoOperadorAberta = SessaoCaixa::query()
                ->where('user_id', $operador->id)
                ->where('status', StatusSessaoCaixaEnum::ABERTA->value)
                ->first();

            if ($sessaoOperadorAberta !== null) {
                throw ValidationException::withMessages([
                    'caixa_id' => 'Você já possui uma sessão de caixa aberta.',
                ]);
            }

            /** @var Caixa $caixa */
            $caixa = Caixa::query()->lockForUpdate()->findOrFail($caixaId);

            $sessaoGuicheAberta = SessaoCaixa::query()
                ->where('caixa_id', $caixa->id)
                ->where('status', StatusSessaoCaixaEnum::ABERTA->value)
                ->first();

            if ($sessaoGuicheAberta !== null) {
                throw ValidationException::withMessages([
                    'caixa_id' => "O Guichê #{$caixa->numero_guiche} já está em uso por outro operador.",
                ]);
            }

            return SessaoCaixa::query()->create([
                'caixa_id' => $caixa->id,
                'user_id' => $operador->id,
                'data_abertura' => now(),
                'saldo_inicial' => round($saldoInicial, 2),
                'status' => StatusSessaoCaixaEnum::ABERTA,
            ]);
        });
    }

    /**
     * Calcula o resumo financeiro da sessão para conferência de fechamento.
     *
     * @return array{
     *     saldo_inicial: float,
     *     total_vendas_concluidas: float,
     *     qtd_vendas_concluidas: int,
     *     qtd_vendas_canceladas: int,
     *     total_dinheiro_liquido: float,
     *     saldo_esperado: float,
     *     por_forma_pagamento: array<string, float>
     * }
     */
    public function calcularResumoSessao(SessaoCaixa $sessao): array
    {
        $vendasQuery = Venda::query()->where('sessao_caixa_id', $sessao->id);

        $qtdConcluidas = (clone $vendasQuery)
            ->where('status', StatusVendaEnum::CONCLUIDA->value)
            ->count();

        $qtdCanceladas = (clone $vendasQuery)
            ->where('status', StatusVendaEnum::CANCELADA->value)
            ->count();

        $totalVendas = (float) (clone $vendasQuery)
            ->where('status', StatusVendaEnum::CONCLUIDA->value)
            ->sum('valor_total');

        $porForma = [];
        foreach (FormaPagamentoEnum::values() as $forma) {
            $porForma[$forma] = 0.0;
        }

        $pagamentos = VendaPagamento::query()
            ->select(
                'forma_pagamento',
                DB::raw('SUM(valor_pago - troco) as total_liquido'),
            )
            ->whereHas('venda', function ($q) use ($sessao): void {
                $q->where('sessao_caixa_id', $sessao->id)
                    ->where('status', StatusVendaEnum::CONCLUIDA->value);
            })
            ->groupBy('forma_pagamento')
            ->get();

        foreach ($pagamentos as $pagamento) {
            $porForma[$pagamento->forma_pagamento->value] = round((float) $pagamento->getAttribute('total_liquido'), 2);
        }

        $saldoInicial = round((float) $sessao->saldo_inicial, 2);
        $totalDinheiroLiquido = round($porForma[FormaPagamentoEnum::DINHEIRO->value] ?? 0.0, 2);
        $saldoEsperado = round($saldoInicial + $totalDinheiroLiquido, 2);

        return [
            'saldo_inicial' => $saldoInicial,
            'total_vendas_concluidas' => round($totalVendas, 2),
            'qtd_vendas_concluidas' => $qtdConcluidas,
            'qtd_vendas_canceladas' => $qtdCanceladas,
            'total_dinheiro_liquido' => $totalDinheiroLiquido,
            'saldo_esperado' => $saldoEsperado,
            'por_forma_pagamento' => $porForma,
        ];
    }

    /**
     * Fecha uma sessão de caixa aberta gravando o saldo esperado e a diferença (sobra/quebra).
     */
    public function fecharSessaoCaixa(
        User $usuario,
        SessaoCaixa $sessao,
        float $saldoFinal,
        ?string $observacao = null,
    ): SessaoCaixa {
        if ($saldoFinal < 0) {
            throw ValidationException::withMessages([
                'saldo_final' => 'O saldo final não pode ser negativo.',
            ]);
        }

        return DB::transaction(function () use ($usuario, $sessao, $saldoFinal, $observacao) {
            /** @var SessaoCaixa $sessaoLocked */
            $sessaoLocked = SessaoCaixa::query()->lockForUpdate()->findOrFail($sessao->id);

            if ($sessaoLocked->status !== StatusSessaoCaixaEnum::ABERTA) {
                throw ValidationException::withMessages([
                    'sessao' => 'Esta sessão de caixa já está fechada.',
                ]);
            }

            // Apenas o próprio operador ou um Gerente/Admin pode fechar o caixa
            if ($sessaoLocked->user_id !== $usuario->id && ! $usuario->hasAnyRole(['Admin', 'Gerente'])) {
                throw ValidationException::withMessages([
                    'sessao' => 'Você não tem permissão para fechar a sessão de caixa de outro operador.',
                ]);
            }

            $resumo = $this->calcularResumoSessao($sessaoLocked);
            $saldoFinalRounded = round($saldoFinal, 2);
            $diferenca = round($saldoFinalRounded - $resumo['saldo_esperado'], 2);
            $obsLimpa = $observacao !== null && trim($observacao) !== '' ? mb_substr(trim($observacao), 0, 500) : null;

            $sessaoLocked->update([
                'data_fechamento' => now(),
                'saldo_final' => $saldoFinalRounded,
                'saldo_esperado' => $resumo['saldo_esperado'],
                'diferenca_caixa' => $diferenca,
                'observacao_fechamento' => $obsLimpa,
                'status' => StatusSessaoCaixaEnum::FECHADA,
            ]);

            return $sessaoLocked->refresh();
        });
    }

    /**
     * Realiza uma venda no PDV, imobilizando o preço vigente, registrando múltiplos pagamentos
     * e disparando a baixa de estoque para cada item.
     *
     * @param  array{
     *     sessao_caixa_id?: int,
     *     valor_desconto?: float,
     *     itens: list<array{produto_id: int, quantidade: float, valor_desconto_item?: float}>,
     *     pagamentos: list<array{forma_pagamento: string, valor_pago: float}>
     * }  $dados
     */
    public function finalizarVenda(User $operador, array $dados): Venda
    {
        return DB::transaction(function () use ($operador, $dados) {
            // Garante que a sessão pertence ao próprio operador autenticado
            $sessaoQuery = SessaoCaixa::query()
                ->lockForUpdate()
                ->where('status', StatusSessaoCaixaEnum::ABERTA->value)
                ->where('user_id', $operador->id);

            if (! empty($dados['sessao_caixa_id'])) {
                $sessaoQuery->where('id', $dados['sessao_caixa_id']);
            }

            /** @var SessaoCaixa|null $sessao */
            $sessao = $sessaoQuery->first();

            if ($sessao === null) {
                throw ValidationException::withMessages([
                    'sessao_caixa' => 'Nenhuma sessão de caixa ABERTA vinculada ao seu usuário foi encontrada. Abra seu caixa antes de registrar vendas.',
                ]);
            }

            if (empty($dados['itens'])) {
                throw ValidationException::withMessages([
                    'itens' => 'A venda deve conter pelo menos um item.',
                ]);
            }

            if (empty($dados['pagamentos'])) {
                throw ValidationException::withMessages([
                    'pagamentos' => 'Informe pelo menos uma forma de pagamento.',
                ]);
            }

            // Consolida eventuais linhas duplicadas do mesmo produto no cupom
            /** @var array<int, array{produto_id: int, quantidade: float, valor_desconto_item: float}> $itensConsolidados */
            $itensConsolidados = [];
            foreach ($dados['itens'] as $itemInput) {
                $produtoId = (int) $itemInput['produto_id'];
                $quantidade = round((float) $itemInput['quantidade'], 3);
                $descontoItem = round((float) ($itemInput['valor_desconto_item'] ?? 0), 2);

                if ($quantidade <= 0) {
                    throw ValidationException::withMessages([
                        'itens' => 'A quantidade de todos os itens deve ser maior que zero.',
                    ]);
                }

                if ($descontoItem < 0) {
                    throw ValidationException::withMessages([
                        'itens' => 'O desconto do item não pode ser negativo.',
                    ]);
                }

                if (isset($itensConsolidados[$produtoId])) {
                    $itensConsolidados[$produtoId]['quantidade'] = round($itensConsolidados[$produtoId]['quantidade'] + $quantidade, 3);
                    $itensConsolidados[$produtoId]['valor_desconto_item'] = round($itensConsolidados[$produtoId]['valor_desconto_item'] + $descontoItem, 2);
                } else {
                    $itensConsolidados[$produtoId] = [
                        'produto_id' => $produtoId,
                        'quantidade' => $quantidade,
                        'valor_desconto_item' => $descontoItem,
                    ];
                }
            }

            $descontoGeral = round((float) ($dados['valor_desconto'] ?? 0), 2);
            if ($descontoGeral < 0) {
                throw ValidationException::withMessages([
                    'valor_desconto' => 'O desconto geral não pode ser negativo.',
                ]);
            }

            $temDescontoManual = $descontoGeral > 0;
            $itensPreparados = [];
            $subtotalVenda = 0.0;

            foreach ($itensConsolidados as $itemInput) {
                /** @var Produto $produto */
                $produto = Produto::query()
                    ->with('promocaoAtiva')
                    ->lockForUpdate()
                    ->findOrFail($itemInput['produto_id']);

                $quantidade = $itemInput['quantidade'];
                $descontoItem = $itemInput['valor_desconto_item'];

                if ($descontoItem > 0) {
                    $temDescontoManual = true;
                }

                if ($produto->unidade_medida === UnidadeMedidaEnum::UN && abs($quantidade - round($quantidade)) > 0.0001) {
                    throw ValidationException::withMessages([
                        'itens' => "O produto \"{$produto->nome}\" é vendido por Unidade (UN) e exige quantidade inteira.",
                    ]);
                }

                // Regra de Ouro do PDV: preço vigente no instante exato da venda
                $precoUnitarioPraticado = $produto->obterPrecoVigente();
                $valorBrutoItem = round($precoUnitarioPraticado * $quantidade, 2);

                if ($descontoItem > $valorBrutoItem) {
                    throw ValidationException::withMessages([
                        'itens' => "O desconto no item \"{$produto->nome}\" não pode exceder seu valor total.",
                    ]);
                }

                $subtotalItem = round($valorBrutoItem - $descontoItem, 2);
                $subtotalVenda = round($subtotalVenda + $subtotalItem, 2);

                $itensPreparados[] = [
                    'produto' => $produto,
                    'quantidade' => $quantidade,
                    'preco_unitario_praticado' => $precoUnitarioPraticado,
                    'valor_desconto_item' => $descontoItem,
                    'subtotal_item' => $subtotalItem,
                ];
            }

            if ($temDescontoManual && ! $operador->can('apply_custom_discount')) {
                throw ValidationException::withMessages([
                    'valor_desconto' => 'Você não possui permissão (apply_custom_discount) para aplicar descontos manuais.',
                ]);
            }

            if ($descontoGeral > $subtotalVenda) {
                throw ValidationException::withMessages([
                    'valor_desconto' => 'O desconto geral não pode ser maior que o subtotal da venda.',
                ]);
            }

            $valorTotalVenda = round($subtotalVenda - $descontoGeral, 2);

            // Validar múltiplos pagamentos e garantir que o troco nunca exceda o valor pago em Dinheiro
            $totalPago = 0.0;
            $totalDinheiro = 0.0;
            foreach ($dados['pagamentos'] as $pagamentoInput) {
                $forma = FormaPagamentoEnum::from($pagamentoInput['forma_pagamento']);
                $valorPago = round((float) $pagamentoInput['valor_pago'], 2);

                if ($valorPago <= 0) {
                    throw ValidationException::withMessages([
                        'pagamentos' => 'O valor pago em cada método de pagamento deve ser maior que zero.',
                    ]);
                }

                $totalPago = round($totalPago + $valorPago, 2);

                if ($forma === FormaPagamentoEnum::DINHEIRO) {
                    $totalDinheiro = round($totalDinheiro + $valorPago, 2);
                }
            }

            if ($totalPago < $valorTotalVenda) {
                $faltante = number_format($valorTotalVenda - $totalPago, 2, ',', '.');
                throw ValidationException::withMessages([
                    'pagamentos' => "Valor pago insuficiente. Ainda faltam R$ {$faltante} para cobrir o total da venda.",
                ]);
            }

            $trocoTotal = round($totalPago - $valorTotalVenda, 2);

            if ($trocoTotal > 0) {
                if ($totalDinheiro <= 0) {
                    throw ValidationException::withMessages([
                        'pagamentos' => 'Pagamentos que excedem o valor total da compra (com troco) só são permitidos quando há pagamento em Dinheiro.',
                    ]);
                }

                if ($trocoTotal > $totalDinheiro) {
                    $excesso = number_format($trocoTotal - $totalDinheiro, 2, ',', '.');
                    throw ValidationException::withMessages([
                        'pagamentos' => "O troco não pode ultrapassar o valor pago em Dinheiro. Reduza os demais meios de pagamento em R$ {$excesso}.",
                    ]);
                }
            }

            $numeroCupom = sprintf(
                'CUP-%s-%04d',
                now()->format('YmdHis'),
                random_int(1, 9999)
            );

            $venda = Venda::query()->create([
                'sessao_caixa_id' => $sessao->id,
                'numero_cupom' => $numeroCupom,
                'data_hora' => now(),
                'subtotal' => $subtotalVenda,
                'valor_desconto' => $descontoGeral,
                'valor_total' => $valorTotalVenda,
                'status' => StatusVendaEnum::CONCLUIDA,
            ]);

            foreach ($itensPreparados as $item) {
                VendaItem::query()->create([
                    'venda_id' => $venda->id,
                    'produto_id' => $item['produto']->id,
                    'quantidade' => $item['quantidade'],
                    'preco_unitario_praticado' => $item['preco_unitario_praticado'],
                    'valor_desconto_item' => $item['valor_desconto_item'],
                    'subtotal_item' => $item['subtotal_item'],
                ]);

                // Disparar baixa no estoque registrando SAIDA_VENDA em movimentacoes_estoque
                $this->estoqueService->registrarSaidaVenda(
                    produto: $item['produto'],
                    quantidade: $item['quantidade'],
                    venda: $venda,
                    observacao: "Venda {$numeroCupom}",
                );
            }

            // Distribui o troco exclusivamente entre linhas de DINHEIRO sem jamais exceder o valor da própria linha
            $trocoRestanteParaAtribuir = $trocoTotal;
            foreach ($dados['pagamentos'] as $pagamentoInput) {
                $forma = FormaPagamentoEnum::from($pagamentoInput['forma_pagamento']);
                $valorPago = round((float) $pagamentoInput['valor_pago'], 2);
                $trocoLinha = 0.0;

                if ($trocoRestanteParaAtribuir > 0 && $forma === FormaPagamentoEnum::DINHEIRO) {
                    $trocoLinha = min($valorPago, $trocoRestanteParaAtribuir);
                    $trocoRestanteParaAtribuir = round($trocoRestanteParaAtribuir - $trocoLinha, 2);
                }

                VendaPagamento::query()->create([
                    'venda_id' => $venda->id,
                    'forma_pagamento' => $forma,
                    'valor_pago' => $valorPago,
                    'troco' => round($trocoLinha, 2),
                ]);
            }

            return $venda->load(['itens.produto', 'pagamentos', 'sessaoCaixa.caixa', 'sessaoCaixa.operador']);
        });
    }

    /**
     * Cancela uma venda concluída (exclusivo para Gerente/Admin com permissão cancel_venda)
     * e realiza o estorno de todos os itens no estoque.
     */
    public function cancelarVenda(User $autorizador, Venda $venda): Venda
    {
        if (! $autorizador->can('cancel_venda')) {
            throw ValidationException::withMessages([
                'permissao' => 'Apenas Gerentes ou Administradores podem cancelar uma venda.',
            ]);
        }

        return DB::transaction(function () use ($autorizador, $venda) {
            /** @var Venda $vendaLocked */
            $vendaLocked = Venda::query()->with('itens')->lockForUpdate()->findOrFail($venda->id);

            if ($vendaLocked->status === StatusVendaEnum::CANCELADA) {
                throw ValidationException::withMessages([
                    'venda' => 'Esta venda já se encontra cancelada.',
                ]);
            }

            $vendaLocked->update([
                'status' => StatusVendaEnum::CANCELADA,
            ]);

            foreach ($vendaLocked->itens as $item) {
                $this->estoqueService->registrarEstornoVenda(
                    produto: $item->produto_id,
                    quantidade: (float) $item->quantidade,
                    venda: $vendaLocked,
                    observacao: "Cancelamento {$vendaLocked->numero_cupom} por {$autorizador->name}",
                );
            }

            return $vendaLocked->load(['itens.produto', 'pagamentos']);
        });
    }
}
