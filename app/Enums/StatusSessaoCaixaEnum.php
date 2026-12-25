<?php

namespace App\Enums;

enum StatusSessaoCaixaEnum: string
{
    case ABERTA = 'ABERTA';
    case FECHADA = 'FECHADA';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

