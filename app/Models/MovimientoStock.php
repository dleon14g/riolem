<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Movimiento de stock de un insumo: ingreso o egreso (CU-23, CU-24).
 */
#[Fillable(['insumo_id', 'user_id', 'pedido_id', 'tipo', 'cantidad', 'observaciones'])]
class MovimientoStock extends Model
{
    protected $table = 'movimientos_stock';

    public const TIPO_INGRESO = 'ingreso';
    public const TIPO_EGRESO = 'egreso';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
        ];
    }

    public function insumo(): BelongsTo
    {
        return $this->belongsTo(Insumo::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Pedido que originó el movimiento (vacío si fue manual).
     */
    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function esIngreso(): bool
    {
        return $this->tipo === self::TIPO_INGRESO;
    }
}
