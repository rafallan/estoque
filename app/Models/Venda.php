<?php

namespace App\Models;

use App\Enums\StatusVendaEnum;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $sessao_caixa_id
 * @property string $numero_cupom
 * @property Carbon $data_hora
 * @property string $subtotal
 * @property string $valor_desconto
 * @property string $valor_total
 * @property StatusVendaEnum $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SessaoCaixa $sessaoCaixa
 * @property-read Collection<int, VendaItem> $itens
 * @property-read Collection<int, VendaPagamento> $pagamentos
 * @property-read Collection<int, MovimentacaoEstoque> $movimentacoesEstoque
 */
class Venda extends Model
{
    protected $table = 'vendas';

    protected $fillable = [
        'sessao_caixa_id',
        'numero_cupom',
        'data_hora',
        'subtotal',
        'valor_desconto',
        'valor_total',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'data_hora' => 'datetime',
            'subtotal' => 'decimal:2',
            'valor_desconto' => 'decimal:2',
            'valor_total' => 'decimal:2',
            'status' => StatusVendaEnum::class,
        ];
    }

    /**
     * @return BelongsTo<SessaoCaixa, $this>
     */
    public function sessaoCaixa(): BelongsTo
    {
        return $this->belongsTo(SessaoCaixa::class, 'sessao_caixa_id');
    }

    /**
     * @return HasMany<VendaItem, $this>
     */
    public function itens(): HasMany
    {
        return $this->hasMany(VendaItem::class, 'venda_id');
    }

    /**
     * @return HasMany<VendaPagamento, $this>
     */
    public function pagamentos(): HasMany
    {
        return $this->hasMany(VendaPagamento::class, 'venda_id');
    }

    /**
     * @return HasMany<MovimentacaoEstoque, $this>
     */
    public function movimentacoesEstoque(): HasMany
    {
        return $this->hasMany(MovimentacaoEstoque::class, 'venda_id');
    }
}
