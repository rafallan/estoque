<?php

namespace App\Models;

use App\Enums\StatusSessaoCaixaEnum;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $caixa_id
 * @property int $user_id
 * @property Carbon $data_abertura
 * @property Carbon|null $data_fechamento
 * @property string $saldo_inicial
 * @property string|null $saldo_final
 * @property string|null $saldo_esperado
 * @property string|null $diferenca_caixa
 * @property string|null $observacao_fechamento
 * @property StatusSessaoCaixaEnum $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Caixa $caixa
 * @property-read User $operador
 * @property-read Collection<int, Venda> $vendas
 */
class SessaoCaixa extends Model
{
    protected $table = 'sessoes_caixa';

    protected $fillable = [
        'caixa_id',
        'user_id',
        'data_abertura',
        'data_fechamento',
        'saldo_inicial',
        'saldo_final',
        'saldo_esperado',
        'diferenca_caixa',
        'observacao_fechamento',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'data_abertura' => 'datetime',
            'data_fechamento' => 'datetime',
            'saldo_inicial' => 'decimal:2',
            'saldo_final' => 'decimal:2',
            'saldo_esperado' => 'decimal:2',
            'diferenca_caixa' => 'decimal:2',
            'status' => StatusSessaoCaixaEnum::class,
        ];
    }

    /**
     * @return BelongsTo<Caixa, $this>
     */
    public function caixa(): BelongsTo
    {
        return $this->belongsTo(Caixa::class, 'caixa_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function operador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<Venda, $this>
     */
    public function vendas(): HasMany
    {
        return $this->hasMany(Venda::class, 'sessao_caixa_id');
    }
}
