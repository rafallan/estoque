<?php

namespace App\Enums;

enum StatusVendaEnum: string
{
    case CONCLUIDA = 'CONCLUIDA';
    case CANCELADA = 'CANCELADA';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

