<?php

namespace App\Enums;

enum TipoMovimentoEstoqueEnum: string
{
    case ENTRADA_COMPRA = 'ENTRADA_COMPRA';
    case SAIDA_VENDA = 'SAIDA_VENDA';
    case ESTORNO_VENDA = 'ESTORNO_VENDA';
    case BAIXA_PERDA = 'BAIXA_PERDA';

    public function label(): string
    {
        return match ($this) {
            self::ENTRADA_COMPRA => 'Entrada de Compra',
            self::SAIDA_VENDA => 'Saída por Venda',
            self::ESTORNO_VENDA => 'Estorno de Venda',
            self::BAIXA_PERDA => 'Baixa por Perda/Avaria',
        };
    }

    public function isEntrada(): bool
    {
        return in_array($this, [self::ENTRADA_COMPRA, self::ESTORNO_VENDA], true);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

