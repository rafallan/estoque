<?php

namespace App\Enums;

enum FormaPagamentoEnum: string
{
    case PIX = 'PIX';
    case CARTAO_CREDITO = 'CARTAO_CREDITO';
    case CARTAO_DEBITO = 'CARTAO_DEBITO';
    case DINHEIRO = 'DINHEIRO';
    case VALE_ALIMENTACAO = 'VALE_ALIMENTACAO';

    public function label(): string
    {
        return match ($this) {
            self::PIX => 'PIX',
            self::CARTAO_CREDITO => 'Cartão de Crédito',
            self::CARTAO_DEBITO => 'Cartão de Débito',
            self::DINHEIRO => 'Dinheiro',
            self::VALE_ALIMENTACAO => 'Vale Alimentação',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

