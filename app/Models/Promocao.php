<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $produto_id
 * @property string $preco_promocional
 * @property Carbon $data_inicio
 * @property Carbon $data_fim
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Produto $produto
 */
class Promocao extends Model
{
    protected $table = 'promocoes';

    protected $fillable = [
        'produto_id',
        'preco_promocional',
        'data_inicio',
        'data_fim',
    ];

    protected function casts(): array
    {
        return [
            'preco_promocional' => 'decimal:2',
            'data_inicio' => 'datetime',
            'data_fim' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Produto, $this>
     */
    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'produto_id');
    }

    public function estaAtiva(): bool
    {
        $agora = now();

        return $this->data_inicio <= $agora && $this->data_fim >= $agora;
    }
}
