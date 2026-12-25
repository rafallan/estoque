<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $venda_id
 * @property int $produto_id
 * @property string $quantidade
 * @property string $preco_unitario_praticado
 * @property string $valor_desconto_item
 * @property string $subtotal_item
 * @property-read Venda $venda
 * @property-read Produto $produto
 */
class VendaItem extends Model
{
    protected $table = 'venda_itens';

    protected $fillable = [
        'venda_id',
        'produto_id',
        'quantidade',
        'preco_unitario_praticado',
        'valor_desconto_item',
        'subtotal_item',
    ];

    protected function casts(): array
    {
        return [
            'quantidade' => 'decimal:3',
            'preco_unitario_praticado' => 'decimal:2',
            'valor_desconto_item' => 'decimal:2',
            'subtotal_item' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Venda, $this>
     */
    public function venda(): BelongsTo
    {
        return $this->belongsTo(Venda::class, 'venda_id');
    }

    /**
     * @return BelongsTo<Produto, $this>
     */
    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'produto_id');
    }
}
