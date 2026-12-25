<?php

namespace App\Enums;

enum UnidadeMedidaEnum: string
{
    case UN = 'UN';
    case KG = 'KG';
    case L = 'L';

    public function label(): string
    {
        return match ($this) {
            self::UN => 'Unidade (UN)',
            self::KG => 'Quilograma (KG)',
            self::L => 'Litro (L)',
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

