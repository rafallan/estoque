<?php

namespace App\Models;

use App\Enums\UnidadeMedidaEnum;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $codigo_barras
 * @property string $nome
 * @property UnidadeMedidaEnum $unidade_medida
 * @property string $preco_custo_medio
 * @property string $preco_venda
 * @property string $estoque_atual
 * @property string $estoque_minimo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Categoria> $categorias
 * @property-read Collection<int, Promocao> $promocoes
 * @property-read Promocao|null $promocaoAtiva
 * @property-read Collection<int, Lote> $lotes
 * @property-read Collection<int, MovimentacaoEstoque> $movimentacoes
 */
class Produto extends Model
{
    protected $table = 'produtos';

    protected $fillable = [
        'codigo_barras',
        'nome',
        'unidade_medida',
        'preco_custo_medio',
        'preco_venda',
        'estoque_atual',
        'estoque_minimo',
    ];

    protected function casts(): array
    {
        return [
            'unidade_medida' => UnidadeMedidaEnum::class,
            'preco_custo_medio' => 'decimal:2',
            'preco_venda' => 'decimal:2',
            'estoque_atual' => 'decimal:3',
            'estoque_minimo' => 'decimal:3',
        ];
    }

    /**
     * @return BelongsToMany<Categoria, $this>
     */
    public function categorias(): BelongsToMany
    {
        return $this->belongsToMany(Categoria::class, 'categoria_produto', 'produto_id', 'categoria_id');
    }

    /**
     * @return HasMany<Promocao, $this>
     */
    public function promocoes(): HasMany
    {
        return $this->hasMany(Promocao::class, 'produto_id');
    }

    /**
     * @return HasOne<Promocao, $this>
     */
    public function promocaoAtiva(): HasOne
    {
        $agora = now();

        return $this->hasOne(Promocao::class, 'produto_id')
            ->where('data_inicio', '<=', $agora)
            ->where('data_fim', '>=', $agora)
            ->orderBy('preco_promocional', 'asc');
    }

    /**
     * @return HasMany<Lote, $this>
     */
    public function lotes(): HasMany
    {
        return $this->hasMany(Lote::class, 'produto_id');
    }

    /**
     * @return HasMany<MovimentacaoEstoque, $this>
     */
    public function movimentacoes(): HasMany
    {
        return $this->hasMany(MovimentacaoEstoque::class, 'produto_id');
    }

    /**
     * Retorna o preço vigente (promocional se houver promoção ativa, ou preco_venda padrão).
     */
    public function obterPrecoVigente(): float
    {
        $agora = now();

        $promocao = $this->relationLoaded('promocaoAtiva')
            ? $this->promocaoAtiva
            : $this->promocoes()
                ->where('data_inicio', '<=', $agora)
                ->where('data_fim', '>=', $agora)
                ->orderBy('preco_promocional', 'asc')
                ->first();

        if ($promocao !== null) {
            return (float) $promocao->preco_promocional;
        }

        return (float) $this->preco_venda;
    }
}
