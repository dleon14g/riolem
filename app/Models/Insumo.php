<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Insumo o material del taller (RQ06).
 */
#[Fillable(['nombre', 'categoria', 'unidad', 'cantidad_disponible', 'stock_minimo', 'observaciones'])]
class Insumo extends Model
{
    protected $table = 'insumos';

    public const CATEGORIA_TELA = 'Tela';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad_disponible' => 'decimal:2',
            'stock_minimo' => 'decimal:2',
        ];
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoStock::class)->latest('id');
    }

    public function alertas(): HasMany
    {
        return $this->hasMany(Alerta::class);
    }

    /**
     * ¿El stock está en o por debajo del mínimo configurado? (CU-25)
     */
    public function tieneStockBajo(): bool
    {
        return (float) $this->stock_minimo > 0
            && (float) $this->cantidad_disponible <= (float) $this->stock_minimo;
    }

    /**
     * Cantidad con su unidad para mostrar en pantalla.
     */
    public function cantidadConUnidad(?float $cantidad = null): string
    {
        $valor = $cantidad ?? (float) $this->cantidad_disponible;
        $texto = rtrim(rtrim(number_format($valor, 2, ',', '.'), '0'), ',');

        return trim($texto.' '.($this->unidad ?? ''));
    }

    /**
     * Filtro de búsqueda por nombre o categoría (RQ10).
     */
    public function scopeBuscar(Builder $consulta, ?string $termino): Builder
    {
        if (blank($termino)) {
            return $consulta;
        }

        return $consulta->where(function (Builder $sub) use ($termino) {
            $sub->where('nombre', 'like', "%{$termino}%")
                ->orWhere('categoria', 'like', "%{$termino}%");
        });
    }

    /**
     * Telas: los insumos que se pueden elegir en las líneas de pedido.
     */
    public function scopeTelas(Builder $consulta): Builder
    {
        return $consulta->where('categoria', self::CATEGORIA_TELA);
    }

    /**
     * Solo insumos con stock bajo (CU-25).
     */
    public function scopeConStockBajo(Builder $consulta): Builder
    {
        return $consulta->where('stock_minimo', '>', 0)
            ->whereColumn('cantidad_disponible', '<=', 'stock_minimo');
    }
}
