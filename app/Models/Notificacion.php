<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Notificación enviada por mensajería (RQ08, CU-28).
 */
#[Fillable(['alerta_id', 'canal', 'destino', 'mensaje', 'estado', 'error'])]
class Notificacion extends Model
{
    protected $table = 'notificaciones';

    public const ESTADO_ENVIADA = 'enviada';
    public const ESTADO_ERROR = 'error';

    public function alerta(): BelongsTo
    {
        return $this->belongsTo(Alerta::class);
    }

    public function fueEnviada(): bool
    {
        return $this->estado === self::ESTADO_ENVIADA;
    }

    public function scopeConError(Builder $consulta): Builder
    {
        return $consulta->where('estado', self::ESTADO_ERROR);
    }
}
