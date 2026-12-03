<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tipo de prenda del catálogo del taller.
 */
#[Fillable(['nombre', 'metros_tela', 'activo'])]
class TipoPrenda extends Model
{
    protected $table = 'tipos_prenda';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'metros_tela' => 'decimal:2',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PedidoItem::class, 'tipo_prenda_id');
    }

    /**
     * ¿Hay que elegir tela en las líneas de pedido de esta prenda?
     */
    public function llevaTela(): bool
    {
        return (float) $this->metros_tela > 0;
    }

    /**
     * Receta: avíos que lleva una unidad de esta prenda (hilo, botones…),
     * con la cantidad por unidad en el pivot. La tela va aparte: se elige en
     * cada línea del pedido y se descuentan metros_tela por unidad.
     */
    public function insumos(): BelongsToMany
    {
        return $this->belongsToMany(Insumo::class, 'recetas')
            ->withPivot('cantidad')
            ->withTimestamps();
    }

    /**
     * Solo tipos habilitados para nuevos pedidos.
     */
    public function scopeActivos(Builder $consulta): Builder
    {
        return $consulta->where('activo', true);
    }
}
