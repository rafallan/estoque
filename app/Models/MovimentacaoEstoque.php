<?php

namespace App\Models;

use App\Enums\TipoMovimentoEstoqueEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $produto_id
 * @property int|null $lote_id
 * @property int|null $venda_id
 * @property TipoMovimentoEstoqueEnum $tipo_movimento
 * @property string $quantidade
 * @property string $custo_unitario
 * @property Carbon $data_hora
 * @property string|null $observacao
 * @property-read Produto $produto
 * @property-read Lote|null $lote
 * @property-read Venda|null $venda
 */
class MovimentacaoEstoque extends Model
{
    protected $table = 'movimentacoes_estoque';

    protected $fillable = [
        'produto_id',
        'lote_id',
        'venda_id',
        'tipo_movimento',
        'quantidade',
        'custo_unitario',
        'data_hora',
        'observacao',
    ];

    protected function casts(): array
    {
        return [
            'tipo_movimento' => TipoMovimentoEstoqueEnum::class,
            'quantidade' => 'decimal:3',
            'custo_unitario' => 'decimal:2',
            'data_hora' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Produto, $this>
     */
    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'produto_id');
    }

    /**
     * @return BelongsTo<Lote, $this>
     */
    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class, 'lote_id');
    }

    /**
     * @return BelongsTo<Venda, $this>
     */
    public function venda(): BelongsTo
    {
        return $this->belongsTo(Venda::class, 'venda_id');
    }
}
