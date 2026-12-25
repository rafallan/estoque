<?php

namespace App\Models;

use App\Enums\StatusSessaoCaixaEnum;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $numero_guiche
 * @property-read Collection<int, SessaoCaixa> $sessoes
 * @property-read SessaoCaixa|null $sessaoAberta
 */
class Caixa extends Model
{
    protected $table = 'caixas';

    protected $fillable = [
        'numero_guiche',
    ];

    protected function casts(): array
    {
        return [
            'numero_guiche' => 'integer',
        ];
    }

    /**
     * @return HasMany<SessaoCaixa, $this>
     */
    public function sessoes(): HasMany
    {
        return $this->hasMany(SessaoCaixa::class, 'caixa_id');
    }

    /**
     * @return HasOne<SessaoCaixa, $this>
     */
    public function sessaoAberta(): HasOne
    {
        return $this->hasOne(SessaoCaixa::class, 'caixa_id')
            ->where('status', StatusSessaoCaixaEnum::ABERTA->value)
            ->latestOfMany('data_abertura');
    }
}
