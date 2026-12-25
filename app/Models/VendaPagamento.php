<?php

namespace App\Models;

use App\Enums\FormaPagamentoEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $venda_id
 * @property FormaPagamentoEnum $forma_pagamento
 * @property string $valor_pago
 * @property string $troco
 * @property-read Venda $venda
 */
class VendaPagamento extends Model
{
    protected $table = 'venda_pagamentos';

    protected $fillable = [
        'venda_id',
        'forma_pagamento',
        'valor_pago',
        'troco',
    ];

    protected function casts(): array
    {
        return [
            'forma_pagamento' => FormaPagamentoEnum::class,
            'valor_pago' => 'decimal:2',
            'troco' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Venda, $this>
     */
    public function venda(): BelongsTo
    {
        return $this->belongsTo(Venda::class, 'venda_id');
    }
}
