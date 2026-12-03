<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Alerta automática del sistema (RQ07): stock bajo o pedido demorado.
 */
#[Fillable(['tipo', 'insumo_id', 'pedido_id', 'detalle', 'estado', 'resuelta_por', 'resuelta_en'])]
class Alerta extends Model
{
    protected $table = 'alertas';

    public const TIPO_STOCK_BAJO = 'stock_bajo';
    public const TIPO_PEDIDO_DEMORADO = 'pedido_demorado';

    public const ESTADO_ACTIVA = 'activa';
    public const ESTADO_RESUELTA = 'resuelta';

    /**
     * @var array<string, string>
     */
    public const TIPOS = [
        self::TIPO_STOCK_BAJO => 'Stock bajo',
        self::TIPO_PEDIDO_DEMORADO => 'Pedido demorado',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'resuelta_en' => 'datetime',
        ];
    }

    public function insumo(): BelongsTo
    {
        return $this->belongsTo(Insumo::class);
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function resueltaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resuelta_por');
    }

    public function notificaciones(): HasMany
    {
        return $this->hasMany(Notificacion::class);
    }

    public function etiquetaTipo(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    public function estaActiva(): bool
    {
        return $this->estado === self::ESTADO_ACTIVA;
    }

    /**
     * Marca la alerta como resuelta (CU-50).
     */
    public function cerrar(User $usuario): void
    {
        $this->update([
            'estado' => self::ESTADO_RESUELTA,
            'resuelta_por' => $usuario->id,
            'resuelta_en' => now(),
        ]);
    }

    public function scopeActivas(Builder $consulta): Builder
    {
        return $consulta->where('estado', self::ESTADO_ACTIVA);
    }
}
